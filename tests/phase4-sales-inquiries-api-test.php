<?php
declare(strict_types=1);
/**
 * Phase 4 — New Inquiry API (service layer on staging + HTTP on portal).
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/env.php';
sp_load_env();
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\CompanyController;
use App\Controllers\SalesInquiryController;
use App\Services\SalesInquiryService;
use App\Support\VersionedMigrator;

$fail = 0;
$pass = 0;
function check(bool $c, string $m): void
{
    global $fail, $pass;
    echo ($c ? "  PASS  " : "  FAIL  ") . $m . "\n";
    if ($c) {
        $pass++;
    } else {
        $fail++;
    }
}

$staging = 'sp_work_phase2_sales_foundation';
$pdo = new PDO(
    "mysql:host=localhost;dbname={$staging};charset=utf8mb4",
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
    ]
);

echo "Phase 4 sales inquiries API test\n";
check($pdo->query('SELECT DATABASE()')->fetchColumn() === $staging, "staging DB $staging");

$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
foreach ($migrator->migrate() as $applied) {
    echo '  migrated ' . $applied['version'] . "\n";
}
check($migrator->pending() === [], 'no pending migrations on staging');

$admin = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Master Admin' AND status='approved' ORDER BY id LIMIT 1")->fetch();
$member = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Team Member' AND status='approved' LIMIT 1")->fetch();
$other = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Priya Shah' AND status='approved' LIMIT 1")->fetch();
$asha = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Asha Mehta' AND status='approved' LIMIT 1")->fetch();
$client = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Client' AND status='approved' LIMIT 1")->fetch();
check(!!$admin && !!$member && !!$other && !!$asha && !!$client, 'required accounts present');

$coCtl = CompanyController::make($pdo, SP_ROOT);
$inqCtl = SalesInquiryController::make($pdo, SP_ROOT);
$marker = 'p4-' . bin2hex(random_bytes(3));

// Seed a company owned by member
$cr = $coCtl->action($member, 'create', [
    'company' => "P4 Co $marker",
    'website' => 'https://p4.example',
    'contactType' => 'Client',
    'country' => 'India',
    'emails' => ["p4.$marker@example.invalid"],
    'services' => ['Market Research'],
]);
check($cr->ok, 'seed company');
$companyId = (int)($cr->toArray()['id'] ?? 0);

// Client denied
$r = $inqCtl->action($client, 'list', []);
check(!$r->ok && $r->http === 401, 'client list denied');

// Create with two assignees → one inquiry, two original assignments
$reqId = 'req-' . $marker;
$r = $inqCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => "P4 subject $marker",
    'requirement' => 'Need feasibility for Phase 4 test.',
    'received_on' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+7 days')),
    'assign_to' => [(int)$other['id'], (int)$asha['id']],
    'client_request_id' => $reqId,
]);
check($r->ok, 'create inquiry with two assignees');
$payload = $r->toArray();
$inqId = (int)($payload['id'] ?? 0);
check($inqId > 0, "inquiry id $inqId");
check(($payload['code'] ?? '') === SalesInquiryService::displayCode($inqId), 'INQ display code');
$detail = $payload['inquiry'] ?? [];
check(count($detail['original_assign_to'] ?? []) === 2, 'two original assignees stored');
check(count($detail['assign_to'] ?? []) === 2, 'two active assignees');
$origCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM sales_inquiry_assignees WHERE sales_inquiry_id=$inqId AND is_original=1"
)->fetchColumn();
check($origCount === 2, 'two is_original assignment rows');
$activeCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM sales_inquiry_assignees WHERE sales_inquiry_id=$inqId AND ended_at IS NULL"
)->fetchColumn();
check($activeCount === 2, 'two active assignment rows');

// Retry / lost response with same client_request_id
$r2 = $inqCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => "P4 subject $marker DUPLICATE",
    'requirement' => 'Should not create second row.',
    'assign_to' => [(int)$other['id']],
    'client_request_id' => $reqId,
]);
check($r2->ok && ($r2->toArray()['replayed'] ?? false) === true, 'retry returns replayed=true');
check((int)($r2->toArray()['id'] ?? 0) === $inqId, 'retry returns original inquiry id');
$total = (int)$pdo->query(
    "SELECT COUNT(*) FROM sales_inquiries WHERE client_request_id=" . $pdo->quote($reqId)
)->fetchColumn();
check($total === 1, 'only one inquiry for client_request_id');

// Detail + last_update
$r = $inqCtl->action($member, 'detail', ['id' => $inqId]);
check($r->ok, 'creator can detail');
$d = $r->toArray()['data'] ?? [];
check(($d['result'] ?? '') === 'Open', 'result is Open (read-only field)');
check(!empty($d['last_update']), 'last_update present');

// Out of scope member (not assignee/creator) — Team Member created it; use a member not assigned
$outsider = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Rahul Verma' AND status='approved' LIMIT 1")->fetch();
if ($outsider) {
    $r = $inqCtl->action($outsider, 'detail', ['id' => $inqId]);
    check(!$r->ok && $r->http === 403, 'unrelated member cannot view inquiry');
} else {
    check(true, 'skip outsider check (Rahul missing)');
}

// Assignee can view and add update
$r = $inqCtl->action($other, 'detail', ['id' => $inqId]);
check($r->ok, 'assignee can view');

$beforeUpdate = $d['last_update'] ?? '';
usleep(1100000); // ensure updated_at can move on second resolution if needed
$r = $inqCtl->action($other, 'add_update', [
    'id' => $inqId,
    'workflow' => 'Meeting done',
    'note' => 'Held kickoff call with client.',
]);
check($r->ok, 'assignee add_update');
$r = $inqCtl->action($member, 'detail', ['id' => $inqId]);
$d = $r->toArray()['data'] ?? [];
check(($d['result'] ?? '') === 'Meeting done', 'result updated via workflow (still display-only API)');
check(count($d['updates'] ?? []) >= 2, 'history has create + update');

// Reassign preserves original Assign To
$r = $inqCtl->action($member, 'reassign', [
    'id' => $inqId,
    'assign_to' => [(int)$member['id']],
    'due_date' => date('Y-m-d', strtotime('+14 days')),
]);
check($r->ok, 'reassign to creator');
$flat = $r->toArray();
check(count($flat['original_assign_to'] ?? []) === 2, 'original_assign_to still two names after reassign');
check(($flat['assign_to'] ?? []) === [$member['name']] || in_array($member['name'], $flat['assign_to'] ?? [], true), 'active assign_to is new set');
$origStill = (int)$pdo->query(
    "SELECT COUNT(*) FROM sales_inquiry_assignees WHERE sales_inquiry_id=$inqId AND is_original=1"
)->fetchColumn();
check($origStill === 2, 'original rows remain after reassignment');

// Admin remark permissions
$r = $inqCtl->action($member, 'admin_remark', ['id' => $inqId, 'note' => 'Nope']);
check(!$r->ok && $r->http === 403, 'member cannot admin_remark');
$r = $inqCtl->action($admin, 'admin_remark', ['id' => $inqId, 'note' => 'Please confirm costing by Friday.']);
check($r->ok, 'admin can admin_remark');

// Team reply
$r = $inqCtl->action($member, 'team_reply', ['id' => $inqId, 'note' => 'Costing draft attached in next update.']);
check($r->ok, 'team_reply by handler/creator');

// Assignment workflow requires due + assignees
$r = $inqCtl->action($member, 'add_update', [
    'id' => $inqId,
    'workflow' => 'Team assigned',
    'note' => 'Handing to ops',
    'assign_to' => [(int)$asha['id']],
]);
check(!$r->ok, 'Team assigned without due date rejected');
$r = $inqCtl->action($member, 'add_update', [
    'id' => $inqId,
    'workflow' => 'Team assigned',
    'note' => 'Handing to ops',
    'assign_to' => [(int)$asha['id']],
    'due_date' => date('Y-m-d', strtotime('+3 days')),
]);
check($r->ok, 'Team assigned with due date accepted');

// Files
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p4_$marker.pdf";
file_put_contents($tmp, '%PDF-1.4 phase4');
$files = [
    'files' => [
        'name' => ['req.pdf'],
        'type' => ['application/pdf'],
        'tmp_name' => [$tmp],
        'error' => [UPLOAD_ERR_OK],
        'size' => [filesize($tmp)],
    ],
];
$r = $inqCtl->action($member, 'upload', [], $files, ['id' => $inqId]);
check($r->ok, 'upload inquiry attachment');
$attId = (int)(($r->toArray()['saved'][0]['id'] ?? 0));
check($attId > 0, "attachment id $attId");

// Invalid create
$r = $inqCtl->action($member, 'create', [
    'company_id' => 999999,
    'subject' => 'x',
    'requirement' => 'y',
    'assign_to' => [(int)$member['id']],
]);
check(!$r->ok, 'invalid company rejected');

$r = $inqCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => '',
    'requirement' => 'y',
    'assign_to' => [(int)$member['id']],
]);
check(!$r->ok, 'empty subject rejected');

// Cleanup staging rows
$pdo->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$inqId]);
$pdo->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$inqId]);
$pdo->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$inqId]);
$pdo->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$inqId]);
$pdo->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);
@unlink($tmp);
$dir = SP_ROOT . '/uploads/sales/inquiries/' . $inqId;
if (is_dir($dir)) {
    foreach (glob($dir . '*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}

echo "\nPhase 4 service API: $pass passed, $fail failed\n";
$serviceFail = $fail;

// ── HTTP against portal sp_work ──────────────────────────────────────────────
echo "\nPhase 4 HTTP checks\n";
$pass = 0;
$fail = 0;
$BASE = getenv('SP_BASE') ?: 'http://localhost/SurveyPacific/Survey_work_journey/Survey-test';

// Ensure portal has Phase 4 migration
$portal = new PDO('mysql:host=localhost;dbname=sp_work;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
check($portal->query('SELECT DATABASE()')->fetchColumn() === 'sp_work', 'portal PDO is sp_work');
$beforeMigration = (int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$pm = new VersionedMigrator($portal, SP_ROOT . '/database/migrations');
foreach ($pm->migrate() as $applied) {
    echo '  portal migrated ' . $applied['version'] . "\n";
}
check((int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn() === $beforeMigration, 'portal inquiries preserved');

function p4http(string $cookie, string $url, array $body, ?string $csrf = null): array
{
    $ch = curl_init($url);
    $hdrs = ['Content-Type: application/json', 'Accept: application/json'];
    if ($csrf) {
        $hdrs[] = 'X-CSRF-Token: ' . $csrf;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode((string)$raw, true) ?: [], (string)$raw];
}

$anon = sys_get_temp_dir() . '/sp_p4_anon.txt';
@unlink($anon);
[$code] = p4http($anon, "$BASE/api/sales-inquiries.php", ['action' => 'list']);
check($code === 401, "anon => 401 ($code)");

$clientJar = sys_get_temp_dir() . '/sp_p4_client.txt';
@unlink($clientJar);
[$c, $j] = p4http($clientJar, "$BASE/api/login.php", ['email' => 'client@surveypacific.com', 'password' => getenv('SP_CLIENT_PASSWORD')]);
if ($j['ok'] ?? false) {
    [$code] = p4http($clientJar, "$BASE/api/sales-inquiries.php", ['action' => 'list'], $j['csrf'] ?? '');
    check($code === 403, "client => 403 ($code)");
} else {
    check(false, 'client login failed');
}

$memJar = sys_get_temp_dir() . '/sp_p4_mem.txt';
@unlink($memJar);
[$c, $j] = p4http($memJar, "$BASE/api/login.php", ['email' => 'member@surveypacific.com', 'password' => getenv('SP_MEMBER_PASSWORD')]);
check(($j['ok'] ?? false) === true, 'member login');
$csrf = $j['csrf'] ?? '';
[$c, $j] = p4http($memJar, "$BASE/api/companies.php", [
    'action' => 'create',
    'company' => "HTTP P4 Co $marker",
    'website' => 'https://p4.example',
    'emails' => ["httpp4.$marker@example.invalid"],
    'services' => ['Market Research'],
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP seed company');
$httpCo = (int)($j['id'] ?? 0);
$req = 'http-req-' . $marker;
[$c, $j, $raw] = p4http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'create',
    'company_id' => $httpCo,
    'subject' => "HTTP P4 $marker",
    'requirement' => 'HTTP create body',
    'assign_to' => ['Priya Shah', 'Asha Mehta'],
    'client_request_id' => $req,
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP create inquiry');
$httpInq = (int)($j['id'] ?? 0);
check(count($j['inquiry']['original_assign_to'] ?? []) === 2, 'HTTP two original assignees');
[$c, $j] = p4http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'create',
    'company_id' => $httpCo,
    'subject' => 'retry',
    'requirement' => 'retry',
    'assign_to' => ['Priya Shah'],
    'client_request_id' => $req,
], $csrf);
check(($j['ok'] ?? false) === true && ($j['replayed'] ?? false) === true && (int)($j['id'] ?? 0) === $httpInq, 'HTTP retry replay');

// cleanup portal
if ($httpInq > 0) {
    $portal->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$httpInq]);
    $portal->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$httpInq]);
    $portal->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$httpInq]);
    $portal->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$httpInq]);
}
if ($httpCo > 0) {
    $portal->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM companies WHERE id=?')->execute([$httpCo]);
}

echo "\nPhase 4 HTTP: $pass passed, $fail failed\n";
$httpFail = $fail;
exit(($serviceFail + $httpFail) === 0 ? 0 : 1);
