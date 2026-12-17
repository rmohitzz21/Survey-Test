<?php
declare(strict_types=1);
/**
 * Phase 7 — Full staging journey: company → sales inquiry → launch → board.
 * Service layer on sp_work_phase2_sales_foundation + HTTP on the same disposable schema.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/env.php';
sp_load_env();
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\CompanyController;
use App\Controllers\InquiryController;
use App\Controllers\SalesInquiryController;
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

function p7http(string $cookie, string $url, array $body = [], ?string $csrf = null, string $method = 'POST'): array
{
    $ch = curl_init($url);
    $hdrs = ['Accept: application/json'];
    if (strtoupper($method) === 'POST') {
        $hdrs[] = 'Content-Type: application/json';
        if ($csrf) {
            $hdrs[] = 'X-CSRF-Token: ' . $csrf;
        }
    }
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_TIMEOUT => 25,
    ];
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode((string)$raw, true) ?: [], (string)$raw];
}

$staging = (string)getenv('SP_PHASE7_DB');
$BASE = (string)getenv('SP_BASE');
if (!preg_match('/^sp_review_[a-f0-9]+$/D', $staging) || !preg_match('~^http://127[.]0[.]0[.]1:[0-9]+$~D', $BASE)) {
    throw new RuntimeException('Use a disposable sp_review_<hex> schema and isolated loopback portal.');
}
// A disposable portal fixture must expose its actual SELECT DATABASE() at this probe.
if (trim((string)@file_get_contents($BASE . '/p7-target.php')) !== $staging) {
    throw new RuntimeException('HTTP portal did not confirm the disposable database.');
}
require_once SP_ROOT . '/includes/db.php';
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $staging) {
    throw new RuntimeException('Application database differs from disposable target.');
}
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

echo "Phase 7 journey — service (staging)\n";
check($pdo->query('SELECT DATABASE()')->fetchColumn() === $staging, "staging DB $staging");

$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
foreach ($migrator->migrate() as $applied) {
    echo '  migrated ' . $applied['version'] . "\n";
}
check($migrator->pending() === [], 'no pending migrations on staging');

$admin = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Admin' AND status='approved' ORDER BY id LIMIT 1")->fetch();
$member = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Team Member' AND status='approved' LIMIT 1")->fetch();
$assignee = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Priya Shah' AND status='approved' LIMIT 1")->fetch();
$outsider = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Rahul Verma' AND status='approved' LIMIT 1")->fetch();
$client = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Client' AND status='approved' LIMIT 1")->fetch();
check(!!$admin && !!$member && !!$assignee && !!$client, 'required role accounts present');

$beforeProjects = (int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$beforeSales = (int)$pdo->query('SELECT COUNT(*) FROM sales_inquiries')->fetchColumn();
$beforeCos = (int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();

$coCtl = CompanyController::make($pdo, SP_ROOT);
$salesCtl = SalesInquiryController::make($pdo, SP_ROOT);
$inqCtl = InquiryController::make($pdo, SP_ROOT);
$marker = 'p7-' . bin2hex(random_bytes(3));

// 1) Company
$cr = $coCtl->action($member, 'create', [
    'company' => "P7 Journey Co $marker",
    'contactType' => 'Client',
    'country' => 'India',
    'person' => 'Journey Contact',
    'website' => 'https://p7.example',
    'phone' => '99999 00000',
    'emails' => ["p7.$marker@example.invalid", "ops.p7.$marker@example.invalid"],
    'services' => ['Market Research', 'Online Surveys & Panels'],
    'notes' => 'Phase 7 journey company',
]);
check($cr->ok, '1 create company');
$companyId = (int)($cr->toArray()['id'] ?? 0);
$coDetail = $coCtl->action($member, 'detail', ['id' => $companyId])->toArray()['data'] ?? [];
check(($coDetail['company_name'] ?? '') === "P7 Journey Co $marker", '1 company detail readable');
check(count($coDetail['emails'] ?? []) >= 1, '1 company emails stored');

// Client cannot list companies
$r = $coCtl->action($client, 'list', []);
check(!$r->ok && $r->http === 401, '1 client denied company list');

// 2) Sales inquiry + workflow
$sr = $salesCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => "P7 India DM study $marker",
    'requirement' => "Phase 7 journey requirement for $marker. Need N=200 India DMs.",
    'received_on' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+14 days')),
    'assign_to' => [(int)$assignee['id'], (int)$member['id']],
    'client_request_id' => 'p7-req-' . $marker,
]);
check($sr->ok, '2 create sales inquiry');
$salesId = (int)($sr->toArray()['id'] ?? 0);
$sales = $sr->toArray()['inquiry'] ?? [];
check(count($sales['original_assign_to'] ?? []) === 2, '2 original assignees');

$r = $salesCtl->action($assignee, 'add_update', [
    'id' => $salesId,
    'workflow' => 'Meeting done',
    'note' => 'Held discovery call with client for Phase 7 journey.',
]);
check($r->ok, '2 assignee workflow update');
$r = $salesCtl->action($admin, 'admin_remark', [
    'id' => $salesId,
    'note' => 'Approved for launch after costing.',
]);
check($r->ok, '2 admin remark');

if ($outsider) {
    $r = $salesCtl->action($outsider, 'detail', ['id' => $salesId]);
    check(!$r->ok && $r->http === 403, '2 outsider cannot view sales inquiry');
} else {
    check(false, '2 missing outsider sales view');
}

$r = $salesCtl->action($client, 'list', []);
check(!$r->ok && $r->http === 401, '2 client denied sales list');

// Company attachment round-trip
$tmpCo = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p7co_$marker.pdf";
file_put_contents($tmpCo, '%PDF-1.4 phase7 company');
$up = $coCtl->action($member, 'upload', [], [
    'files' => [
        'name' => ['brief.pdf'],
        'type' => ['application/pdf'],
        'tmp_name' => [$tmpCo],
        'error' => [UPLOAD_ERR_OK],
        'size' => [filesize($tmpCo)],
    ],
], ['id' => $companyId]);
check($up->ok, '2 company file upload');

// 3) Launch → board project
$lr = $salesCtl->action($member, 'launch', [
    'id' => $salesId,
    'assignTo' => [$assignee['name'], $member['name']],
    'dueDate' => date('Y-m-d', strtotime('+21 days')),
    'taskInstruction' => 'Deliver Phase 7 journey project from sales handoff.',
]);
check($lr->ok, '3 launch project');
$projectId = (string)($lr->toArray()['id'] ?? '');
check($projectId !== '', "3 project id $projectId");
check(empty($lr->toArray()['replayed']), '3 first launch not replayed');

$retry = $salesCtl->action($admin, 'launch', ['id' => $salesId]);
check($retry->ok && !empty($retry->toArray()['replayed']), '3 admin launch retry replays');
check((string)($retry->toArray()['id'] ?? '') === $projectId, '3 retry same project');

$salesDetail = $salesCtl->action($member, 'detail', ['id' => $salesId])->toArray()['data'] ?? [];
check(($salesDetail['launched_project_id'] ?? null) === $projectId, '3 sales linked to project');
check(($salesDetail['result'] ?? '') === 'PM assigned', '3 sales result PM assigned');

// 4) Board visibility by role
$boardMember = $inqCtl->list($member)->toArray()['data'] ?? [];
$boardAssignee = $inqCtl->list($assignee)->toArray()['data'] ?? [];
$boardAdmin = $inqCtl->list($admin)->toArray()['data'] ?? [];
$idsFor = static function (array $rows): array {
    return array_map(static fn($r) => (string)($r['id'] ?? ''), $rows);
};
check(in_array($projectId, $idsFor($boardMember), true), '4 creator sees project on board');
check(in_array($projectId, $idsFor($boardAssignee), true), '4 assignee sees project on board');
check(in_array($projectId, $idsFor($boardAdmin), true), '4 admin sees project on board');
check(can_access_inquiry($pdo, $projectId, $member), '4 can_access creator');
check(can_access_inquiry($pdo, $projectId, $assignee), '4 can_access assignee');
check(can_access_inquiry($pdo, $projectId, $admin), '4 can_access admin');
if ($outsider) {
    check(!can_access_inquiry($pdo, $projectId, $outsider), '4 outsider no board access');
} else {
    check(false, '4 missing outsider board access');
}
check(!can_access_inquiry($pdo, $projectId, $client), '4 client no board access');

$projRow = $pdo->prepare('SELECT source_sales_inquiry_id, inquiry_type, company, email_subject FROM inquiries WHERE id=?');
$projRow->execute([$projectId]);
$proj = $projRow->fetch();
check((int)($proj['source_sales_inquiry_id'] ?? 0) === $salesId, '4 source_sales_inquiry_id on board row');
check(($proj['inquiry_type'] ?? '') === 'Client Project', '4 board type Client Project');
check(str_contains((string)($proj['company'] ?? ''), 'P7 Journey Co'), '4 company name on board');

$again = $salesCtl->action($member, 'create', ['client_request_id'=>'p7-req-' . $marker]);
check($again->ok && !empty($again->toArray()['replayed']), 'sales creation retry returns the same inquiry');
$alerts = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE account_id=? AND title LIKE ? AND body LIKE ?");
$hasAlerts = static function ($account, $title, $count) use ($alerts, $marker) {
    $alerts->execute([$account['id'], $title . '%', '%' . $marker . '%']);
    check((int)$alerts->fetchColumn() === $count, "$title notifications for " . $account['role']);
};
$hasAlerts($admin, 'New lead', 1);
$hasAlerts($member, 'New lead', 1);
$hasAlerts($member, 'New inquiry', 1);
$hasAlerts($assignee, 'New inquiry', 1);
$hasAlerts($client, 'New inquiry', 0);
$hasAlerts($outsider, 'New inquiry', 0);

$assigned = $salesCtl->action($member, 'reassign', ['id'=>$salesId,'assign_to'=>[$assignee['id']]]);
check($assigned->ok, 'sales reassignment');
$hasAlerts($assignee, 'Inquiry assigned', 1);
$changed = $salesCtl->action($member, 'add_update', [
    'id'=>$salesId,'workflow'=>'Hold','note'=>'Testing update assignment',
    'assign_to'=>[$member['id']], 'due_date'=>date('Y-m-d', strtotime('+1 day'))
]);
check($changed->ok, 'sales update with assignment');
$hasAlerts($member, 'Inquiry assigned', 1);
$hasAlerts($outsider, 'Inquiry assigned', 0);

// Internal task path (same board family)
$internalInput = [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "P7 internal $marker",
    'requirement' => 'Internal ops follow-up for Phase 7.',
    'assignTo' => [$member['name']],
    'dueDate' => date('d M Y'),
    'dueTime' => '16:00',
];
foreach (['', '24:00', '11:60', '99:99'] as $badTime) {
    $bad = $inqCtl->create($member, ['dueTime'=>$badTime] + $internalInput);
    check(!$bad->ok && $bad->http === 400, "reject invalid internal deadline $badTime");
}
$internal = $inqCtl->create($member, $internalInput);
check($internal->ok, '4 create internal task');
$internalId = (string)($internal->toArray()['id'] ?? '');
$internalBoard = $idsFor($inqCtl->list($member)->toArray()['data'] ?? []);
check(in_array($internalId, $internalBoard, true), '4 internal task on board list');

// Trace chain integrity
$chainCo = $pdo->prepare('SELECT company_id FROM sales_inquiries WHERE id=?');
$chainCo->execute([$salesId]);
check((int)$chainCo->fetchColumn() === $companyId, '5 chain company→sales');
$chainLaunch = $pdo->prepare('SELECT id FROM inquiries WHERE source_sales_inquiry_id=?');
$chainLaunch->execute([$salesId]);
check((string)$chainLaunch->fetchColumn() === $projectId, '5 chain sales→project');

// Cleanup staging disposable rows
foreach ([$internalId, $projectId] as $pid) {
    if ($pid === '') {
        continue;
    }
    $pdo->prepare('DELETE FROM notifications WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM inquiry_attachments WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$pid]);
}
$pdo->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_attachments WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);
@unlink($tmpCo);
foreach ([
    SP_ROOT . '/uploads/sales/companies/' . $companyId,
    SP_ROOT . '/uploads/sales/inquiries/' . $salesId,
] as $dir) {
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }
}

check((int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn() === $beforeProjects, '5 staging inquiries count restored');
check((int)$pdo->query('SELECT COUNT(*) FROM sales_inquiries')->fetchColumn() === $beforeSales, '5 staging sales count restored');
check((int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn() === $beforeCos, '5 staging companies count restored');

echo "\nPhase 7 service: $pass passed, $fail failed\n";
$serviceFail = $fail;

// ── UI wiring smoke (Phase 5 deferred register evidence, static) ─────────────
echo "\nPhase 7 UI wiring smoke\n";
$pass = 0;
$fail = 0;
$salesUi = (string)file_get_contents(SP_ROOT . '/views/sales-team.php');
$inqUi = (string)file_get_contents(SP_ROOT . '/views/new-inquiry.php');
$pages = (string)file_get_contents(SP_ROOT . '/includes/portal/pages.php');
check(str_contains($salesUi, 'api/companies.php') && str_contains($salesUi, 'init()'), 'sales-team live API + init');
check(str_contains($inqUi, 'api/sales-inquiries.php') && str_contains($inqUi, 'addForm.company_id'), 'new-inquiry live API + company_id');
$portalJs = (string)file_get_contents(SP_ROOT . '/includes/portal/app-script.php');
$nav = file_get_contents(SP_ROOT . '/includes/portal/nav.php');
$bar = file_get_contents(SP_ROOT . '/includes/portal/_part_topbar.php');
check(str_contains($nav, "'Add Project', 'briefcase', null, 'danger', 'client'")
    && str_contains($nav, "'Add Internal Task', 'check-square', null, 'danger', 'internal'")
    && str_contains($bar, '@click="openAddInquiry()"')
    && str_contains($portalJs, "body.action = 'launch'")
    && !str_contains($inqUi, '@click="openLaunchProjectForm(row)"'), 'separate Add Project and Add Internal Task entries');
check(str_contains($pages, "'sales_team'") && str_contains($pages, "'new_inquiry'"), 'pages register sales + new inquiry');
check(preg_match("/'sales_team'[\\s\\S]*?'staff_only'\\s*=>\\s*true/", $pages) === 1, 'sales_team staff_only');
check(preg_match("/'new_inquiry'[\\s\\S]*?'staff_only'\\s*=>\\s*true/", $pages) === 1, 'new_inquiry staff_only');
echo "Phase 7 UI smoke: $pass passed, $fail failed\n";
$uiFail = $fail;

// ── HTTP portal journey on sp_work ───────────────────────────────────────────
echo "\nPhase 7 HTTP journey (disposable portal)\n";
$pass = 0;
$fail = 0;


$portal = new PDO("mysql:host=localhost;dbname={$staging};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
check($portal->query('SELECT DATABASE()')->fetchColumn() === $staging, 'portal PDO matches disposable schema');
$pm = new VersionedMigrator($portal, SP_ROOT . '/database/migrations');
foreach ($pm->migrate() as $applied) {
    echo '  portal migrated ' . $applied['version'] . "\n";
}
$portalBefore = (int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
check($portalBefore === $beforeProjects, "portal matches initial inquiry count (got $portalBefore)");

$anon = sys_get_temp_dir() . '/sp_p7_anon.txt';
@unlink($anon);
[$code] = p7http($anon, "$BASE/api/companies.php", ['action' => 'list']);
check($code === 401, "anon companies => 401 ($code)");

$clientJar = sys_get_temp_dir() . '/sp_p7_client.txt';
@unlink($clientJar);
[$c, $j] = p7http($clientJar, "$BASE/api/login.php", ['email' => 'client@surveypacific.com', 'password' => getenv('SP_CLIENT_PASSWORD')]);
if ($j['ok'] ?? false) {
    $csrfClient = $j['csrf'] ?? '';
    [$code] = p7http($clientJar, "$BASE/api/sales-inquiries.php", ['action' => 'list'], $csrfClient);
    check($code === 403, "client sales list denied ($code)");
    [$code] = p7http($clientJar, "$BASE/api/companies.php", ['action' => 'list'], $csrfClient);
    check($code === 403, "client companies denied ($code)");
} else {
    check(false, 'client login failed');
}

$memJar = sys_get_temp_dir() . '/sp_p7_mem.txt';
@unlink($memJar);
[$c, $j] = p7http($memJar, "$BASE/api/login.php", ['email' => 'member@surveypacific.com', 'password' => getenv('SP_MEMBER_PASSWORD')]);
check(($j['ok'] ?? false) === true, 'member login');
$csrf = $j['csrf'] ?? '';

[$c, $j] = p7http($memJar, "$BASE/api/companies.php", [
    'action' => 'create',
    'company' => "HTTP P7 Co $marker",
    'country' => 'India',
    'person' => 'HTTP Contact',
    'website' => 'https://httpp7.example',
    'emails' => ["httpp7.$marker@example.invalid"],
    'services' => ['Market Research'],
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP create company');
$httpCo = (int)($j['id'] ?? 0);

[$c, $j] = p7http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'create',
    'company_id' => $httpCo,
    'subject' => "HTTP P7 $marker",
    'requirement' => 'HTTP Phase 7 journey requirement body.',
    'due_date' => date('Y-m-d', strtotime('+10 days')),
    'assign_to' => ['Team Member', 'Priya Shah'],
    'client_request_id' => 'http-p7-' . $marker,
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP create sales inquiry');
$httpSales = (int)($j['id'] ?? 0);

[$c, $j] = p7http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'add_update',
    'id' => $httpSales,
    'workflow' => 'Proposal submitted',
    'note' => 'Costing shared with client for HTTP journey.',
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP sales update');

[$c, $j] = p7http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'launch',
    'id' => $httpSales,
    'assignTo' => ['Team Member', 'Priya Shah'],
    'dueDate' => date('Y-m-d', strtotime('+20 days')),
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP launch project');
$httpProject = (string)($j['id'] ?? '');
check($httpProject !== '', "HTTP project id $httpProject");

[$c, $j] = p7http($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'launch',
    'id' => $httpSales,
], $csrf);
check(($j['ok'] ?? false) === true && ($j['replayed'] ?? false) === true, 'HTTP launch retry replay');

[$c, $j] = p7http($memJar, "$BASE/api/inquiries.php", [], $csrf, 'GET');
check(($j['ok'] ?? false) === true, 'HTTP board list ok');
$boardIds = array_map(static fn($r) => (string)($r['id'] ?? ''), $j['data'] ?? []);
check(in_array($httpProject, $boardIds, true), 'HTTP launched project on board list');

$src = $portal->prepare('SELECT source_sales_inquiry_id FROM inquiries WHERE id=?');
$src->execute([$httpProject]);
check((int)$src->fetchColumn() === $httpSales, 'HTTP board row linked to sales inquiry');

// Admin can see via login
$adminJar = sys_get_temp_dir() . '/sp_p7_admin.txt';
@unlink($adminJar);
[$c, $j] = p7http($adminJar, "$BASE/api/login.php", ['email' => 'admin@surveypacific.com', 'password' => getenv('SP_ADMIN_PASSWORD')]);
check(($j['ok'] ?? false) === true, 'admin login');
[$c, $j] = p7http($adminJar, "$BASE/api/inquiries.php", [], $j['csrf'] ?? '', 'GET');
$adminIds = array_map(static fn($r) => (string)($r['id'] ?? ''), $j['data'] ?? []);
check(in_array($httpProject, $adminIds, true), 'admin board includes launched project');

$portal->prepare("DELETE FROM notifications WHERE inquiry_id IS NULL AND body LIKE ?")->execute(['%' . $marker . '%']);
// Cleanup portal disposable rows
if ($httpProject !== '') {
    $portal->prepare('DELETE FROM notifications WHERE inquiry_id=?')->execute([$httpProject]);
    $portal->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$httpProject]);
    $portal->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$httpProject]);
    $portal->prepare('DELETE FROM inquiry_attachments WHERE inquiry_id=?')->execute([$httpProject]);
    $portal->prepare('DELETE FROM inquiries WHERE id=?')->execute([$httpProject]);
}
if ($httpSales > 0) {
    $portal->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$httpSales]);
}
if ($httpCo > 0) {
    $portal->prepare('DELETE FROM sales_attachments WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM companies WHERE id=?')->execute([$httpCo]);
}

$portalAfter = (int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
check($portalAfter === $portalBefore, "portal inquiries reconciled ($portalAfter)");

echo "Phase 7 HTTP: $pass passed, $fail failed\n";
$httpFail = $fail;

$totalFail = $serviceFail + $uiFail + $httpFail;
echo "\nPhase 7 TOTAL: " . ($totalFail === 0 ? 'ALL PASSED' : "$totalFail failed") . "\n";
exit($totalFail > 0 ? 1 : 0);
