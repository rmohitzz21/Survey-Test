<?php
declare(strict_types=1);
/**
 * Phase 2 schema acceptance — disposable staging only.
 *
 * Creates two temporary databases:
 *   sp_work_phase2_clean_*     — base schema via sp_run_schema_update, then migrate
 *   sp_work_phase2_restored_*  — clone of Phase 1 staging, then migrate
 *
 * Never writes to the portal's sp_work. Drops scratch DBs unless SP_PHASE2_KEEP=1.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/env.php';
sp_load_env();
require_once SP_ROOT . '/includes/schema-update.php';

use App\Support\VersionedMigrator;

$fail = 0;
$pass = 0;

function check(bool $cond, string $msg): void
{
    global $fail, $pass;
    if ($cond) {
        echo "  PASS  $msg\n";
        $pass++;
    } else {
        echo "  FAIL  $msg\n";
        $fail++;
    }
}

function adminPdo(): PDO
{
    return new PDO(
        'mysql:host=localhost;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

function schemaPdo(string $db): PDO
{
    return new PDO(
        "mysql:host=localhost;dbname={$db};charset=utf8mb4",
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
        ]
    );
}

function tableCount(PDO $pdo): int
{
    return (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
    )->fetchColumn();
}

function rowCount(PDO $pdo, string $table): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`')->fetchColumn();
}

function hasColumn(PDO $pdo, string $table, string $col): bool
{
    $st = $pdo->prepare(
        "SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
    );
    $st->execute([$table, $col]);
    return (bool) $st->fetchColumn();
}

function hasTable(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        "SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
    );
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

function expectFail(callable $fn): bool
{
    try {
        $fn();
        return false;
    } catch (Throwable $e) {
        return true;
    }
}

$suffix = bin2hex(random_bytes(4));
$cleanDb = 'sp_work_phase2_clean_' . $suffix;
$restoredDb = 'sp_work_phase2_restored_' . $suffix;
$sourceStaging = 'sp_work_phase1_c4efe869e4';
$migrationsDir = SP_ROOT . '/database/migrations';
$keep = getenv('SP_PHASE2_KEEP') === '1';
$created = [];

echo "Phase 2 schema test\n";
echo "clean=$cleanDb\nrestored=$restoredDb\n";

$admin = adminPdo();

try {
    // Portal isolation checks
    $portal = schemaPdo('sp_work');
    check($portal->query('SELECT DATABASE()')->fetchColumn() === 'sp_work', 'portal connection selects sp_work');
    $portalInqBefore = rowCount($portal, 'inquiries');
    $portalTablesBefore = tableCount($portal);
    $portalStepsBefore = rowCount($portal, 'inquiry_steps');
    $legacyBefore = (int)$portal->query("SELECT COUNT(*) FROM inquiries WHERE inquiry_type='Internal'")->fetchColumn();
    // After Phase 3 local enablement, portal may already include Phase 2 tables (32) or baseline (24).
    check($portalTablesBefore === 24 || $portalTablesBefore >= 31, "portal table count baseline or Phase-2-enabled (got $portalTablesBefore)");
    $portalHasSource = hasColumn($portal, 'inquiries', 'source_sales_inquiry_id');
    check(true, 'portal source_sales_inquiry_id present=' . ($portalHasSource ? 'yes' : 'no') . ' (recorded)');

    $st = $admin->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $st->execute([$sourceStaging]);
    check((int) $st->fetchColumn() === 1, "Phase 1 staging $sourceStaging exists");

    $admin->exec("CREATE DATABASE `$cleanDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created[] = $cleanDb;
    $admin->exec("CREATE DATABASE `$restoredDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created[] = $restoredDb;

    $dump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
    $mysql = 'C:\\xampp\\mysql\\bin\\mysql.exe';
    check(is_file($dump) && is_file($mysql), 'XAMPP mysqldump/mysql binaries present');
    $cmd = '"' . $dump . '" --user=root --single-transaction --routines --triggers '
        . escapeshellarg($sourceStaging)
        . ' | "' . $mysql . '" --user=root ' . escapeshellarg($restoredDb);
    passthru($cmd, $cloneCode);
    check($cloneCode === 0, 'cloned Phase 1 staging into restored disposable DB');

    // ── Clean path ───────────────────────────────────────────────────────────
    echo "\n-- Clean schema path --\n";
    $clean = schemaPdo($cleanDb);
    check($clean->query('SELECT DATABASE()')->fetchColumn() === $cleanDb, 'clean PDO selects target');
    // Disposable bootstrap only — never a real credential; removed from env after use.
    putenv('SP_BOOTSTRAP_ADMIN_EMAIL=phase2-bootstrap@example.invalid');
    putenv('SP_BOOTSTRAP_ADMIN_PASSWORD=Phase2BootstrapOnly!99');
    putenv('SP_BOOTSTRAP_ADMIN_NAME=Phase2 Bootstrap');
    $baseResults = sp_run_schema_update($clean);
    putenv('SP_BOOTSTRAP_ADMIN_EMAIL');
    putenv('SP_BOOTSTRAP_ADMIN_PASSWORD');
    putenv('SP_BOOTSTRAP_ADMIN_NAME');
    $baseErr = array_values(array_filter($baseResults, static fn ($r) => ($r[0] ?? '') === 'err'));
    check($baseErr === [], 'base schema update has no errors');

    $acctId = (int) $clean->query('SELECT id FROM accounts ORDER BY id LIMIT 1')->fetchColumn();
    check($acctId > 0, "clean schema has account id=$acctId");

    $migrator = new VersionedMigrator($clean, $migrationsDir);
    $pendingBefore = count($migrator->pending());
    $applied = $migrator->migrate();
    check(count($applied) === $pendingBefore && $pendingBefore >= 1, 'clean: all pending migrations applied');
    check(($applied[0]['version'] ?? '') === '20261205_001_sales_register_foundation', 'clean: foundation migration first');

    foreach (['companies','company_emails','company_services','sales_inquiries','sales_inquiry_assignees','sales_activities','sales_attachments','schema_migrations'] as $t) {
        check(hasTable($clean, $t), "clean has table $t");
    }
    check(hasColumn($clean, 'inquiries', 'source_sales_inquiry_id'), 'clean inquiries.source_sales_inquiry_id present');

    // Repeat deploy
    $pending = $migrator->pending();
    check($pending === [], 'clean: repeat migrate has nothing pending');
    $again = $migrator->migrate();
    check($again === [], 'clean: second migrate is no-op');

    // Valid company + email + service + inquiry + assignees + activity
    $clean->prepare(
        "INSERT INTO companies (contact_role,company_name,country,created_by_account_id,handled_by_account_id)
         VALUES ('Client','Phase2 Co','India',?,?)"
    )->execute([$acctId, $acctId]);
    $companyId = (int) $clean->lastInsertId();
    check($companyId > 0, 'insert company');

    $clean->prepare(
        'INSERT INTO company_emails (company_id,email,sort_order) VALUES (?,?,0)'
    )->execute([$companyId, 'primary@example.invalid']);
    check(true, 'insert primary email');

    check(expectFail(static function () use ($clean, $companyId) {
        $clean->prepare(
            'INSERT INTO company_emails (company_id,email,sort_order) VALUES (?,?,1)'
        )->execute([$companyId, 'primary@example.invalid']);
    }), 'duplicate company email rejected');

    check(expectFail(static function () use ($clean, $companyId) {
        $clean->prepare(
            'INSERT INTO company_emails (company_id,email,sort_order) VALUES (?,?,0)'
        )->execute([$companyId, 'other@example.invalid']);
    }), 'duplicate email sort_order rejected');

    $clean->prepare(
        'INSERT INTO company_services (company_id,service_name) VALUES (?,?)'
    )->execute([$companyId, 'Market Research']);
    check(expectFail(static function () use ($clean, $companyId) {
        $clean->prepare(
            'INSERT INTO company_services (company_id,service_name) VALUES (?,?)'
        )->execute([$companyId, 'Market Research']);
    }), 'duplicate company service rejected');

    $clean->prepare(
        "INSERT INTO sales_inquiries (company_id,created_by_account_id,handled_by_account_id,subject,requirement,received_on)
         VALUES (?,?,?,?,'Req body',CURDATE())"
    )->execute([$companyId, $acctId, $acctId, 'Phase2 subject']);
    $inqId = (int) $clean->lastInsertId();
    check($inqId > 0, 'insert sales inquiry');

    $clean->prepare(
        'INSERT INTO sales_inquiry_assignees (sales_inquiry_id,account_id,is_original) VALUES (?,?,1)'
    )->execute([$inqId, $acctId]);
    check(expectFail(static function () use ($clean, $inqId, $acctId) {
        $clean->prepare(
            'INSERT INTO sales_inquiry_assignees (sales_inquiry_id,account_id,is_original) VALUES (?,?,0)'
        )->execute([$inqId, $acctId]);
    }), 'duplicate active assignee rejected');

    // End assignment then re-assign (period history)
    $clean->prepare(
        'UPDATE sales_inquiry_assignees SET ended_at = NOW() WHERE sales_inquiry_id = ? AND account_id = ? AND ended_at IS NULL'
    )->execute([$inqId, $acctId]);
    $clean->prepare(
        'INSERT INTO sales_inquiry_assignees (sales_inquiry_id,account_id,is_original) VALUES (?,?,0)'
    )->execute([$inqId, $acctId]);
    check(true, 'reassignment after end allowed');

    check(expectFail(static function () use ($clean, $acctId) {
        $clean->prepare(
            "INSERT INTO sales_activities (activity_type,author_account_id,body) VALUES ('company_update',?,'no parent')"
        )->execute([$acctId]);
    }), 'activity without parent rejected');

    check(expectFail(static function () use ($clean, $companyId, $inqId, $acctId) {
        $clean->prepare(
            "INSERT INTO sales_activities (activity_type,company_id,sales_inquiry_id,author_account_id,body)
             VALUES ('company_update',?,?,?,'both parents')"
        )->execute([$companyId, $inqId, $acctId]);
    }), 'activity with two parents rejected');

    $clean->prepare(
        "INSERT INTO sales_activities (activity_type,company_id,author_account_id,body)
         VALUES ('company_update',?,?,'Company note')"
    )->execute([$companyId, $acctId]);
    check(true, 'company activity accepted');

    check(expectFail(static function () use ($clean, $acctId) {
        $clean->prepare(
            "INSERT INTO sales_attachments (uploaded_by_account_id,original_name,stored_name,storage_path)
             VALUES (?,'a.pdf','a.pdf','/tmp/a.pdf')"
        )->execute([$acctId]);
    }), 'attachment without owner rejected');

    $clean->prepare(
        "INSERT INTO sales_attachments (sales_inquiry_id,uploaded_by_account_id,original_name,stored_name,storage_path)
         VALUES (?,?,?,?,?)"
    )->execute([$inqId, $acctId, 'brief.pdf', 'brief.pdf', 'sales/brief.pdf']);
    check(true, 'inquiry attachment accepted');

    // Invalid FK reference
    check(expectFail(static function () use ($clean, $acctId) {
        $clean->prepare(
            "INSERT INTO sales_inquiries (company_id,created_by_account_id,subject,requirement,received_on)
             VALUES (999999,?, 'x','y',CURDATE())"
        )->execute([$acctId]);
    }), 'sales inquiry with missing company rejected');

    // One-launch uniqueness on project link
    $projId = 'P2T' . substr($suffix, 0, 5);
    $clean->prepare(
        "INSERT INTO inquiries (id,date,inquiry_type,client,company,country,requirement,created_by,current_owner,due_date,stage,outcome,project_status,source_sales_inquiry_id)
         VALUES (?,CURDATE(),'Client Project','C','Co','India','R','Admin','Admin','TBD','Inquiry Received','In Progress','Active',?)"
    )->execute([$projId, $inqId]);
    check(true, 'project linked to sales inquiry');

    check(expectFail(static function () use ($clean, $inqId, $suffix) {
        $clean->prepare(
            "INSERT INTO inquiries (id,date,inquiry_type,client,company,country,requirement,created_by,current_owner,due_date,stage,outcome,project_status,source_sales_inquiry_id)
             VALUES (?,CURDATE(),'Client Project','C','Co','India','R','Admin','Admin','TBD','Inquiry Received','In Progress','Active',?)"
        )->execute(['P2U' . substr($suffix, 0, 5), $inqId]);
    }), 'second launch of same sales inquiry rejected');

    // Direct project still allowed (NULL source)
    $clean->prepare(
        "INSERT INTO inquiries (id,date,inquiry_type,client,company,country,requirement,created_by,current_owner,due_date,stage,outcome,project_status,source_sales_inquiry_id)
         VALUES (?,CURDATE(),'Client Project','C','Co','India','R','Admin','Admin','TBD','Inquiry Received','In Progress','Active',NULL)"
    )->execute(['P2D' . substr($suffix, 0, 5)]);
    check(true, 'direct project with NULL source allowed');

    // ── Restored staging path ────────────────────────────────────────────────
    echo "\n-- Restored staging path --\n";
    $restored = schemaPdo($restoredDb);
    check($restored->query('SELECT DATABASE()')->fetchColumn() === $restoredDb, 'restored PDO selects target');
    $inqBefore = rowCount($restored, 'inquiries');
    $stepsBefore = rowCount($restored, 'inquiry_steps');
    $internalBefore = (int) $restored->query(
        "SELECT COUNT(*) FROM inquiries WHERE inquiry_type = 'Internal'"
    )->fetchColumn();
    check($inqBefore === 75, "restored inquiries=75 before migrate (got $inqBefore)");
    check($stepsBefore === 116, "restored steps=116 before migrate (got $stepsBefore)");
    check($internalBefore === 6, "restored Internal=6 before migrate (got $internalBefore)");

    $idsBefore = $restored->query('SELECT id FROM inquiries ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

    $rm = new VersionedMigrator($restored, $migrationsDir);
    $rPending = count($rm->pending());
    $rApplied = $rm->migrate();
    check(count($rApplied) === $rPending && $rPending >= 1, 'restored: all pending migrations applied');
    $rm->migrate();
    check($rm->pending() === [], 'restored: idempotent re-run');

    check(rowCount($restored, 'inquiries') === 75, 'restored inquiries count preserved');
    check(rowCount($restored, 'inquiry_steps') === 116, 'restored steps count preserved');
    check((int) $restored->query(
        "SELECT COUNT(*) FROM inquiries WHERE inquiry_type = 'Internal'"
    )->fetchColumn() === 6, 'restored Internal rows preserved');
    $idsAfter = $restored->query('SELECT id FROM inquiries ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    check($idsBefore === $idsAfter, 'restored inquiry IDs unchanged');
    check(hasColumn($restored, 'inquiries', 'source_sales_inquiry_id'), 'restored has source_sales_inquiry_id');
    check(hasTable($restored, 'companies'), 'restored has companies');

    // Portal inquiry baseline must survive staging disposable work
    $portal2 = schemaPdo('sp_work');
    check(rowCount($portal2, 'inquiries') === $portalInqBefore, 'portal inquiries unchanged after staging migrate');
    check(rowCount($portal2, 'inquiry_steps') === $portalStepsBefore, 'portal steps unchanged after staging migrate');
    check((int)$portal2->query("SELECT COUNT(*) FROM inquiries WHERE inquiry_type='Internal'")->fetchColumn() === $legacyBefore, 'portal Internal unchanged');

} catch (Throwable $e) {
    echo "\nSETUP/RUN ERROR: " . $e->getMessage() . "\n";
    $fail++;
}

if (!$keep) {
    foreach ($created as $db) {
        try {
            $admin->exec("DROP DATABASE IF EXISTS `$db`");
            echo "dropped $db\n";
        } catch (Throwable $e) {
            echo "cleanup warning: {$e->getMessage()}\n";
        }
    }
} else {
    echo "SP_PHASE2_KEEP=1 — left databases in place\n";
}

echo "\nPhase 2 schema: $pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
