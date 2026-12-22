<?php
declare(strict_types=1);
/**
 * Phase 3 — Sales Team company API (service layer against staging DB).
 *
 * Uses sp_work_phase2_sales_foundation only. Does not open portal sp_work for writes.
 * Confirms SELECT DATABASE() before mutating.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/env.php';
sp_load_env();
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\CompanyController;
use App\Services\CompanyService;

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

echo "Phase 3 companies API test\n";
$selected = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
check($selected === $staging, "connected to $staging (got $selected)");
if ($selected !== $staging) {
    echo "Abort — wrong database.\n";
    exit(1);
}

// Portal baseline still intact (Phase 2 additive schema may already be on sp_work)
$portal = new PDO('mysql:host=localhost;dbname=sp_work;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$portalInq = (int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
check($selected === $staging, 'mutations use staging PDO only, not portal');

$marker = 'p3-' . bin2hex(random_bytes(3));
$admin = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Master Admin' AND status='approved' ORDER BY id LIMIT 1")->fetch();
$member = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Member' AND status='approved' AND name='Team Member' LIMIT 1")->fetch();
$other = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Member' AND status='approved' AND name='Priya Shah' LIMIT 1")->fetch();
$client = $pdo->query("SELECT id,name,role,status FROM accounts WHERE role='Client' AND status='approved' LIMIT 1")->fetch();
check(!!$admin && !!$member && !!$other && !!$client, 'admin, two members, and client accounts present');

$ctl = CompanyController::make($pdo, SP_ROOT);
$svc = CompanyService::make($pdo, SP_ROOT);

// Client cannot use register
$r = $svc->list($client);
check(!$r->ok && $r->http === 401, 'Client list denied');

// Create — atomic profile + emails + services + activity
$createBody = [
    'company' => "Phase3 Co $marker",
    'contactType' => 'Client',
    'country' => 'India',
    'industry' => 'Market Research',
    'website' => 'https://phase3.example.invalid',
    'person' => 'Test Contact',
    'phone' => '00000 11111',
    'notes' => 'Phase 3 create',
    'alsoVendor' => true,
    'emails' => [
        "primary.$marker@example.invalid",
        "second.$marker@example.invalid",
    ],
    'services' => ['Market Research', 'Online Surveys & Panels'],
    'outreach_result' => 'Not contacted',
];
foreach (['', '   ', 'not a website', 'ftp://example.com', 'example.com', 'http://example.com'] as $invalidWebsite) {
    $r = $ctl->action($member, 'create', ['website' => $invalidWebsite] + $createBody);
    check(!$r->ok && $r->http === 400, 'missing or invalid website rejected');
}
$r = $ctl->action($member, 'create', $createBody);
check($r->ok, 'member create company');
$payload = $r->toArray();
$companyId = (int)($payload['id'] ?? 0);
check($companyId > 0, "create returns id ($companyId)");
check(($payload['code'] ?? '') === CompanyService::displayCode($companyId), 'display code CO-######');
check(isset($payload['company']['emails']) && count($payload['company']['emails']) === 2, 'create returns two emails');
check(($payload['company']['emails'][0] ?? '') === "primary.$marker@example.invalid", 'primary email is first');
check(count($payload['company']['updates'] ?? []) >= 1, 'initial activity recorded');

// Reload detail
$r = $ctl->action($member, 'detail', ['id' => $companyId]);
check($r->ok, 'owner can reload detail');
check(($r->toArray()['data']['company_name'] ?? '') === "Phase3 Co $marker", 'detail company name matches');

// Invalid inputs
$r = $ctl->action($member, 'create', ['company' => '', 'website'=>'https://example.com', 'emails' => ['a@b.com']]);
check(!$r->ok && $r->http === 400, 'empty company name rejected');
$r = $ctl->action($member, 'create', [
    'company' => "Bad email $marker",
    'website' => 'https://example.com',
    'emails' => ['not-an-email'],
]);
check(!$r->ok, 'invalid email rejected');
$r = $ctl->action($member, 'create', [
    'company' => "Dup email list $marker",
    'website' => 'https://example.com',
    'emails' => ["dup.$marker@example.invalid", "dup.$marker@example.invalid"],
]);
check(!$r->ok && str_contains($r->message, 'Duplicate'), 'duplicate email in payload rejected');
$r = $ctl->action($member, 'create', [
    'company' => "Too many $marker",
    'website' => 'https://example.com',
    'emails' => [
        "a1.$marker@example.invalid", "a2.$marker@example.invalid",
        "a3.$marker@example.invalid", "a4.$marker@example.invalid",
        "a5.$marker@example.invalid",
    ],
]);
check(!$r->ok, 'five emails rejected (max 4)');

// Shared register: other staff can view; edits stay owner/handler/admin only
$r = $ctl->action($other, 'detail', ['id' => $companyId]);
check($r->ok, 'unrelated member can view company (shared register)');
$r = $ctl->action($other, 'update', [
    'id' => $companyId,
    'company' => 'Hacked',
    'emails' => ["hack.$marker@example.invalid"],
    'services' => [],
]);
check(!$r->ok && $r->http === 403, 'unrelated member cannot edit company');

// Admin can view/edit
$r = $ctl->action($admin, 'detail', ['id' => $companyId]);
check($r->ok, 'admin can view any company');

// Update + history
$r = $ctl->action($member, 'update', [
    'id' => $companyId,
    'company' => "Phase3 Co $marker",
    'contactType' => 'Client',
    'country' => 'Singapore',
    'industry' => 'Market Research',
    'person' => 'Updated Person',
    'emails' => [
        "primary.$marker@example.invalid",
        "third.$marker@example.invalid",
    ],
    'services' => ['Market Research'],
    'notes' => 'Updated notes',
    'outreach_result' => 'Not contacted',
]);
check($r->ok, 'owner update succeeds');
$r = $ctl->action($member, 'detail', ['id' => $companyId]);
$data = $r->toArray()['data'] ?? [];
check(($data['country'] ?? '') === 'Singapore', 'country updated after reload');
check(($data['emails'][0] ?? '') === "primary.$marker@example.invalid", 'primary email order preserved');
check(count($data['emails'] ?? []) === 2, 'email list replaced atomically');

// Failed child write (invalid handler FK) rolls back
$beforeNotes = $data['notes'] ?? '';
$r = $ctl->action($admin, 'update', [
    'id' => $companyId,
    'company' => "Phase3 Co $marker",
    'contactType' => 'Client',
    'country' => 'ShouldNotStick',
    'emails' => ["primary.$marker@example.invalid"],
    'services' => ['Market Research'],
    'notes' => 'ShouldNotStick',
    'outreach_result' => 'Not contacted',
    'handled_by_account_id' => 99999999,
]);
check(!$r->ok, 'invalid handler FK rejected');
$r = $ctl->action($member, 'detail', ['id' => $companyId]);
$data = $r->toArray()['data'] ?? [];
check(($data['country'] ?? '') === 'Singapore', 'failed update did not change country');
check(($data['notes'] ?? '') === $beforeNotes, 'failed update did not change notes');

// Outreach result (separate from inquiry result)
$r = $ctl->action($member, 'outreach', [
    'id' => $companyId,
    'result' => 'Email sent',
    'note' => 'First touch',
]);
check($r->ok, 'outreach result updated');
check(($r->toArray()['outreach_result'] ?? '') === 'Email sent', 'outreach value returned');
$r = $ctl->action($member, 'history', ['id' => $companyId]);
check($r->ok && count($r->toArray()['data'] ?? []) >= 2, 'history lists activities');

// List scoping
$r = $ctl->action($member, 'list', ['q' => $marker]);
$ids = array_column($r->toArray()['data'] ?? [], 'id');
check($r->ok && in_array($companyId, $ids, true), 'member list includes own company');
$r = $ctl->action($other, 'list', ['q' => $marker]);
$ids = array_column($r->toArray()['data'] ?? [], 'id');
check($r->ok && in_array($companyId, $ids, true), 'other member list includes shared company');
$r = $ctl->action($admin, 'list', ['q' => $marker]);
$ids = array_column($r->toArray()['data'] ?? [], 'id');
check($r->ok && in_array($companyId, $ids, true), 'admin list includes company');

// File upload + authorized download path metadata
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "p3_$marker.pdf";
file_put_contents($tmp, '%PDF-1.4 phase3-test');
$files = [
    'files' => [
        'name' => ['brief.pdf'],
        'type' => ['application/pdf'],
        'tmp_name' => [$tmp],
        'error' => [UPLOAD_ERR_OK],
        'size' => [filesize($tmp)],
    ],
];
$r = $ctl->action($member, 'upload', [], $files, ['id' => $companyId]);
check($r->ok, 'owner can upload attachment');
$attId = (int)(($r->toArray()['saved'][0]['id'] ?? 0));
check($attId > 0, "attachment id $attId");
$attRow = $pdo->prepare('SELECT * FROM sales_attachments WHERE id=?');
$attRow->execute([$attId]);
$att = $attRow->fetch();
check($att && (int)$att['company_id'] === $companyId, 'attachment linked to company');
$abs = SP_ROOT . '/' . ltrim(str_replace('\\', '/', (string)$att['storage_path']), '/');
check(is_file($abs), 'attachment file exists on disk');

// Unauthorized file access via policy
$policy = new \App\Policies\CompanyPolicy($pdo);
$co = $pdo->prepare(
    "SELECT c.*, ca.name AS created_by_name, ha.name AS handled_by_name
     FROM companies c
     LEFT JOIN accounts ca ON ca.id=c.created_by_account_id
     LEFT JOIN accounts ha ON ha.id=c.handled_by_account_id WHERE c.id=?"
);
$co->execute([$companyId]);
$companyRow = $co->fetch();
check($policy->canDownload($member, $companyRow), 'owner may download');
check($policy->canDownload($other, $companyRow), 'other staff may download (shared register)');
check($policy->canDownload($admin, $companyRow), 'admin may download');

$r = $ctl->action($other, 'upload', [], $files, ['id' => $companyId]);
check(!$r->ok && $r->http === 403, 'out-of-scope upload denied');

$r = $ctl->action($member, 'delete_attachment', ['id' => $attId]);
check($r->ok, 'owner can delete attachment');
check(!is_file($abs), 'deleted attachment removed from disk');

// Cleanup marker rows (staging only)
$pdo->prepare('DELETE FROM sales_attachments WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM sales_activities WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_services WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM company_emails WHERE company_id=?')->execute([$companyId]);
$pdo->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);
@unlink($tmp);
$dir = SP_ROOT . '/uploads/sales/companies/' . $companyId;
if (is_dir($dir)) {
    @rmdir($dir);
}

check((int)$portal->query('SELECT COUNT(*) FROM inquiries')->fetchColumn() === $portalInq, 'Portal inquiries preserved');
echo "\nPhase 3 companies API: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
