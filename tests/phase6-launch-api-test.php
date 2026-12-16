<?php
declare(strict_types=1);
/**
 * Phase 6 — Launch Project from sales inquiry + Internal Task due rules.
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

echo "Phase 6 launch + internal due rules\n";
check($pdo->query('SELECT DATABASE()')->fetchColumn() === $staging, "staging DB $staging");

$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
foreach ($migrator->migrate() as $applied) {
    echo '  migrated ' . $applied['version'] . "\n";
}
check($migrator->pending() === [], 'no pending migrations on staging');
check(
    (bool)$pdo->query("SHOW COLUMNS FROM inquiries LIKE 'source_sales_inquiry_id'")->fetch(),
    'source_sales_inquiry_id column present'
);

$admin = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Master Admin' AND status='approved' ORDER BY id LIMIT 1")->fetch();
$member = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Team Member' AND status='approved' LIMIT 1")->fetch();
$other = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Priya Shah' AND status='approved' LIMIT 1")->fetch();
$outsider = $pdo->query("SELECT id,name,role,status FROM accounts WHERE name='Rahul Verma' AND status='approved' LIMIT 1")->fetch();
check(!!$admin && !!$member && !!$other, 'required accounts present');

$coCtl = CompanyController::make($pdo, SP_ROOT);
$salesCtl = SalesInquiryController::make($pdo, SP_ROOT);
$inqCtl = InquiryController::make($pdo, SP_ROOT);
$marker = 'p6-' . bin2hex(random_bytes(3));

$cr = $coCtl->action($member, 'create', [
    'company' => "P6 Co $marker",
    'contactType' => 'Client',
    'country' => 'India',
    'person' => 'P6 Contact',
    'website' => 'https://p6.example',
    'emails' => ["p6.$marker@example.invalid"],
    'services' => ['Market Research'],
]);
check($cr->ok, 'seed company');
$companyId = (int)($cr->toArray()['id'] ?? 0);

$sr = $salesCtl->action($member, 'create', [
    'company_id' => $companyId,
    'subject' => "P6 launch subject $marker",
    'requirement' => 'Need India feasibility for Phase 6 launch test.',
    'received_on' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+7 days')),
    'assign_to' => [(int)$other['id']],
    'client_request_id' => 'p6-req-' . $marker,
]);
check($sr->ok, 'seed sales inquiry');
$salesId = (int)($sr->toArray()['id'] ?? 0);
check($salesId > 0, "sales inquiry id $salesId");

if ($outsider) {
    $r = $salesCtl->action($outsider, 'launch', ['id' => $salesId, 'assignTo' => [$other['name']]]);
    check(!$r->ok && $r->http === 403, 'outsider cannot launch');
} else {
    check(true, 'skip outsider launch (Rahul missing)');
}

$r = $salesCtl->action($member, 'launch', [
    'id' => $salesId,
    'assignTo' => [$other['name'], $member['name']],
    'dueDate' => date('Y-m-d', strtotime('+10 days')),
    'taskInstruction' => 'Kick off after sales handoff.',
]);
check($r->ok, 'creator can launch');
$launch = $r->toArray();
$projectId = (string)($launch['id'] ?? '');
check($projectId !== '', "project id $projectId");
check(empty($launch['replayed']), 'first launch not replayed');
check((int)($launch['source_sales_inquiry_id'] ?? 0) === $salesId, 'source sales id linked');

$row = $pdo->prepare('SELECT source_sales_inquiry_id, inquiry_type, email_subject, company FROM inquiries WHERE id=?');
$row->execute([$projectId]);
$proj = $row->fetch();
check($proj && (int)$proj['source_sales_inquiry_id'] === $salesId, 'DB source_sales_inquiry_id set');
check(($proj['inquiry_type'] ?? '') === 'Client Project', 'launched as Client Project');
check(str_contains((string)($proj['email_subject'] ?? ''), 'P6 launch subject'), 'subject carried over');
check(str_contains((string)($proj['company'] ?? ''), 'P6 Co'), 'company carried over');

$steps = (int)$pdo->query(
    "SELECT COUNT(*) FROM inquiry_steps WHERE inquiry_id=" . $pdo->quote($projectId)
)->fetchColumn();
check($steps === 2, "two first-task steps ($steps)");

$detail = $salesCtl->action($member, 'detail', ['id' => $salesId])->toArray()['data'] ?? [];
check(($detail['launched_project_id'] ?? null) === $projectId, 'detail exposes launched_project_id');
check(($detail['result'] ?? '') === 'PM assigned', 'sales result set to PM assigned');

$r2 = $salesCtl->action($member, 'launch', [
    'id' => $salesId,
    'assignTo' => [$member['name']],
]);
check($r2->ok && !empty($r2->toArray()['replayed']), 'retry returns replayed=true');
check((string)($r2->toArray()['id'] ?? '') === $projectId, 'retry returns same project id');
$total = (int)$pdo->query(
    'SELECT COUNT(*) FROM inquiries WHERE source_sales_inquiry_id=' . (int)$salesId
)->fetchColumn();
check($total === 1, 'only one launched project for sales inquiry');

$r3 = $inqCtl->launch($admin, [
    'id' => $salesId,
    'assignTo' => [$admin['name']],
]);
check($r3->ok && !empty($r3->toArray()['replayed']), 'InquiryController launch also replays');

// Internal Usage due rules
$noTime = $inqCtl->create($member, [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "P6 internal $marker",
    'requirement' => 'Internal task without due time',
    'assignTo' => [$member['name']],
    'dueDate' => date('d M Y'),
]);
check(!$noTime->ok, 'Internal Usage without due time rejected');

$okInternal = $inqCtl->create($member, [
    'inquiryType' => 'Internal Usage',
    'emailSubject' => "P6 internal ok $marker",
    'requirement' => 'Internal task with due time',
    'assignTo' => [$member['name']],
    'dueDate' => date('d M Y'),
    'dueTime' => '17:30',
]);
check($okInternal->ok, 'Internal Usage with due time accepted');
$internalId = (string)($okInternal->toArray()['id'] ?? '');
$internalRow = $pdo->prepare('SELECT inquiry_type, due_time, source_sales_inquiry_id FROM inquiries WHERE id=?');
$internalRow->execute([$internalId]);
$ir = $internalRow->fetch();
check(($ir['inquiry_type'] ?? '') === 'Internal Usage', 'internal type stored');
check(($ir['due_time'] ?? '') === '17:30', 'internal due_time stored');
check($ir['source_sales_inquiry_id'] === null, 'direct internal has NULL source');

// Cleanup
if ($internalId !== '') {
    $pdo->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$internalId]);
    $pdo->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$internalId]);
    $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$internalId]);
}
if ($projectId !== '') {
    $pdo->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$projectId]);
    $pdo->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$projectId]);
    $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$projectId]);
}
$pdo->prepare('DELETE FROM sales_activities WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiry_assignees WHERE sales_inquiry_id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM sales_inquiries WHERE id=?')->execute([$salesId]);
$pdo->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);

echo "\nPhase 6 service: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
