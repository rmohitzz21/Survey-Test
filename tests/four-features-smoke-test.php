<?php
declare(strict_types=1);
/**
 * Smoke: Sales Team → New Inquiry → Launch Project → Internal Task
 * Service on sp_work_phase2_sales_foundation; HTTP gates/journey on portal sp_work.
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

function ffhttp(string $cookie, string $url, array $body = [], ?string $csrf = null, string $method = 'POST'): array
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
    return [$code, json_decode((string)$raw, true) ?: []];
}

$staging = 'sp_work_phase2_sales_foundation';
$pdo = new PDO(
    "mysql:host=localhost;dbname={$staging};charset=utf8mb4",
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
    ]
);

echo "Four features smoke — service ($staging)\n";
check($pdo->query('SELECT DATABASE()')->fetchColumn() === $staging, "staging DB $staging");
$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
foreach ($migrator->migrate() as $applied) {
    echo '  migrated ' . $applied['version'] . "\n";
}
check($migrator->pending() === [], 'migrations current');

$admin = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role IN ('Master Admin','Admin') AND status='approved' ORDER BY FIELD(role,'Master Admin','Admin'), id LIMIT 1")->fetch();
$member = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Team Member' AND status='approved' LIMIT 1")->fetch();
$assignee = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Priya Shah' AND status='approved' LIMIT 1")->fetch();
$client = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Client' AND status='approved' LIMIT 1")->fetch();
check(!!$admin && !!$member && !!$assignee && !!$client, 'role accounts present');

$coCtl = CompanyController::make($pdo, SP_ROOT);
$salesCtl = SalesInquiryController::make($pdo, SP_ROOT);
$inqCtl = InquiryController::make($pdo, SP_ROOT);
$marker = 'ff-' . bin2hex(random_bytes(3));
$beforeInq = (int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();

// 1 Sales Team
echo "\n[1] Sales Team\n";
$cr = $coCtl->action($member, 'create', [
    'company' => "FF Co $marker",
    'contactType' => 'Client',
    'country' => 'India',
    'person' => 'FF Contact',
    'website' => 'https://ff.example',
    'emails' => ["ff.$marker@example.invalid"],
    'services' => ['Market Research'],
]);
check($cr->ok, 'create company');
$companyId = (int)($cr->toArray()['id'] ?? 0);
$cd = $coCtl->action($member, 'detail', ['id' => $companyId]);
check($cd->ok && ($cd->toArray()['data']['company_name'] ?? '') === "FF Co $marker", 'company detail');
$or = $coCtl->action($member, 'outreach', ['id' => $companyId, 'result' => 'Email sent']);
check($or->ok, 'company outreach');
check(!$coCtl->action($client, 'list', [])->ok, 'client denied companies');

// 2 New Inquiry
echo "\n[2] New Inquiry\n";
$sr = $salesCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => "FF subject $marker",
    'requirement' => "FF requirement $marker",
    'received_on' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+7 days')),
    'assign_to' => [(int)$assignee['id'], (int)$member['id']],
    'client_request_id' => 'ff-req-' . $marker,
]);
check($sr->ok, 'create sales inquiry');
$salesId = (int)($sr->toArray()['id'] ?? 0);
$up = $salesCtl->action($assignee, 'add_update', [
    'id' => $salesId,
    'workflow' => 'Meeting done',
    'note' => 'FF discovery call done.',
]);
check($up->ok, 'sales workflow update');
check(!$salesCtl->action($client, 'list', [])->ok, 'client denied sales');

// 3 Launch Project
echo "\n[3] Launch Project\n";
$lr = $salesCtl->action($member, 'launch', [
    'id' => $salesId,
    'assignTo' => [$assignee['name'], $member['name']],
    'dueDate' => date('Y-m-d', strtotime('+14 days')),
    'taskInstruction' => 'FF kickoff from sales.',
]);
check($lr->ok, 'launch from sales');
$projectId = (string)($lr->toArray()['id'] ?? '');
check($projectId !== '', "project id $projectId");
$retry = $salesCtl->action($admin, 'launch', ['id' => $salesId]);
check($retry->ok && !empty($retry->toArray()['replayed']), 'launch retry idempotent');
$board = $inqCtl->list($member)->toArray()['data'] ?? [];
$boardIds = array_map(static fn($r) => (string)($r['id'] ?? ''), $board);
check(in_array($projectId, $boardIds, true), 'launched project on board list');
$src = $pdo->prepare('SELECT source_sales_inquiry_id, inquiry_type FROM inquiries WHERE id=?');
$src->execute([$projectId]);
$row = $src->fetch();
check((int)($row['source_sales_inquiry_id'] ?? 0) === $salesId, 'source_sales_inquiry_id set');
check(($row['inquiry_type'] ?? '') === 'Client Project', 'type Client Project');
check(can_access_inquiry($pdo, $projectId, $assignee), 'assignee can access project');

// 4 Internal Task
echo "\n[4] Internal Task\n";
$bad = $inqCtl->create($member, [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "FF internal bad $marker",
    'requirement' => 'missing due time',
    'assignTo' => [$member['name']],
    'dueDate' => date('d M Y'),
]);
check(!$bad->ok, 'internal without due time rejected');
$ok = $inqCtl->create($member, [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "FF internal $marker",
    'requirement' => 'FF internal ops task',
    'assignTo' => [$member['name']],
    'dueDate' => date('d M Y'),
    'dueTime' => '15:30',
]);
check($ok->ok, 'internal with due time created');
$internalId = (string)($ok->toArray()['id'] ?? '');
$ir = $pdo->prepare('SELECT inquiry_type, due_time, source_sales_inquiry_id FROM inquiries WHERE id=?');
$ir->execute([$internalId]);
$internal = $ir->fetch();
check(($internal['inquiry_type'] ?? '') === 'Internal Usage', 'internal type');
check(($internal['due_time'] ?? '') === '15:30', 'internal due_time');
check($internal['source_sales_inquiry_id'] === null, 'internal has NULL source');
$board2 = array_map(static fn($r) => (string)($r['id'] ?? ''), $inqCtl->list($member)->toArray()['data'] ?? []);
check(in_array($internalId, $board2, true), 'internal on board list');

// Cleanup service rows
foreach ([$internalId, $projectId] as $pid) {
    if ($pid === '') {
        continue;
    }
    $pdo->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM inquiry_attachments WHERE inquiry_id=?')->execute([$pid]);
    $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$pid]);
}
$pdo->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);
check((int)$pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn() === $beforeInq, 'staging inquiry count restored');

$serviceFail = $fail;
$servicePass = $pass;
echo "\nService: $servicePass passed, $serviceFail failed\n";

// HTTP portal
echo "\nFour features smoke — HTTP (sp_work)\n";
$pass = 0;
$fail = 0;
$BASE = getenv('SP_BASE') ?: 'http://localhost/SurveyPacific/Survey_work_journey/Survey-test';
$portal = new PDO('mysql:host=localhost;dbname=sp_work;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$portalBefore = (int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
check($portal->query('SELECT DATABASE()')->fetchColumn() === 'sp_work', 'expected portal database');

$anon = sys_get_temp_dir() . '/sp_ff_anon.txt';
@unlink($anon);
[$code] = ffhttp($anon, "$BASE/api/companies.php", ['action' => 'list']);
check($code === 401, "anon companies 401 ($code)");

$memJar = sys_get_temp_dir() . '/sp_ff_mem.txt';
@unlink($memJar);
[$c, $j] = ffhttp($memJar, "$BASE/api/login.php", ['email' => 'member@surveypacific.com', 'password' => getenv('SP_MEMBER_PASSWORD')]);
check(($j['ok'] ?? false) === true, 'member login');
$csrf = $j['csrf'] ?? '';

[$c, $j] = ffhttp($memJar, "$BASE/api/companies.php", [
    'action' => 'create',
    'company' => "HTTP FF Co $marker",
    'emails' => ["httpff.$marker@example.invalid"],
    'services' => ['Market Research'],
    'website' => 'https://httpff.example',
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP Sales Team create');
$httpCo = (int)($j['id'] ?? 0);

[$c, $j] = ffhttp($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'create',
    'company_id' => $httpCo,
    'subject' => "HTTP FF $marker",
    'requirement' => 'HTTP four-feature requirement',
    'due_date' => date('Y-m-d', strtotime('+5 days')),
    'assign_to' => ['Team Member', 'Priya Shah'],
    'client_request_id' => 'http-ff-' . $marker,
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP New Inquiry create');
$httpSales = (int)($j['id'] ?? 0);

[$c, $j] = ffhttp($memJar, "$BASE/api/sales-inquiries.php", [
    'action' => 'launch',
    'id' => $httpSales,
    'assignTo' => ['Team Member'],
    'dueDate' => date('Y-m-d', strtotime('+12 days')),
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP Launch Project');
$httpProject = (string)($j['id'] ?? '');

[$c, $j] = ffhttp($memJar, "$BASE/api/inquiries.php", [], $csrf, 'GET');
$ids = array_map(static fn($r) => (string)($r['id'] ?? ''), $j['data'] ?? []);
check(($j['ok'] ?? false) === true && in_array($httpProject, $ids, true), 'HTTP board has launched project');

[$c, $j] = ffhttp($memJar, "$BASE/api/inquiries.php", [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "HTTP FF internal $marker",
    'requirement' => 'HTTP internal task',
    'assignTo' => ['Team Member'],
    'dueDate' => date('d M Y'),
    'dueTime' => '16:45',
], $csrf);
check(($j['ok'] ?? false) === true, 'HTTP Internal Task create');
$httpInternal = (string)($j['id'] ?? '');

// cleanup portal
foreach ([$httpInternal, $httpProject] as $pid) {
    if ($pid === '') {
        continue;
    }
    $portal->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$pid]);
    $portal->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$pid]);
    $portal->prepare('DELETE FROM inquiry_attachments WHERE inquiry_id=?')->execute([$pid]);
    $portal->prepare('DELETE FROM follow_ups WHERE inquiry_id=?')->execute([$pid]);
    $portal->prepare('DELETE FROM inquiries WHERE id=?')->execute([$pid]);
}
if ($httpSales > 0) {
    $portal->prepare('DELETE FROM sales_attachments WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$httpSales]);
    $portal->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$httpSales]);
}
if ($httpCo > 0) {
    $portal->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$httpCo]);
    $portal->prepare('DELETE FROM companies WHERE id=?')->execute([$httpCo]);
}
check((int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn() === $portalBefore, 'portal inquiries reconciled');

$httpFail = $fail;
$httpPass = $pass;
echo "\nHTTP: $httpPass passed, $httpFail failed\n";

// UI wiring
echo "\nUI wiring\n";
$pass = 0;
$fail = 0;
$salesUi = (string)file_get_contents(SP_ROOT . '/views/sales-team.php');
$inqUi = (string)file_get_contents(SP_ROOT . '/views/new-inquiry.php');
$app = (string)file_get_contents(SP_ROOT . '/includes/portal/app-script.php');
check(str_contains($salesUi, 'api/companies.php') && str_contains($salesUi, '$root'), 'Sales Team API + $root');
check(str_contains($inqUi, 'api/sales-inquiries.php') && str_contains($inqUi, 'addForm.company_id'), 'New Inquiry API + company_id');
$topbar = file_get_contents(SP_ROOT . '/includes/portal/_part_topbar.php');
check(str_contains($topbar, 'boardCreateLabel') && str_contains($topbar, 'openAddInquiry()') && str_contains($app, "'Add Internal Task' : 'Add Project'"), 'project and internal task board controls');
check(str_contains($app, "dashBoard: 'client'") && str_contains($app, 'Internal Usage'), 'Launch/Internal board split');
check(str_contains($app, 'boardActive') && str_contains($app, 'journeyStats'), 'Dashboard home boardActive + journeyStats');
$homeUi = (string)file_get_contents(SP_ROOT . '/views/home.php');
$pages = (string)file_get_contents(SP_ROOT . '/includes/portal/pages.php');
check(str_contains($homeUi, "view==='dashboard' && !boardActive") && str_contains($homeUi, 'journeyStats.companies'), 'home.php welcome stats');
check(str_contains($pages, "'view'  => 'home.php'") && str_contains($pages, "'journey_stats' => true"), 'pages.php dashboard → home + journey_stats');
$uiFail = $fail;
$uiPass = $pass;
echo "UI: $uiPass passed, $uiFail failed\n";

$totalFail = $serviceFail + $httpFail + $uiFail;
echo "\nFOUR FEATURES TOTAL: " . ($totalFail === 0 ? 'ALL PASSED' : "$totalFail failed") . "\n";
exit($totalFail > 0 ? 1 : 0);
