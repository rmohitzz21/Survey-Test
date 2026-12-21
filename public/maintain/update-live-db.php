<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * Live DB update — Maintenance password required.
 *
 * On the server, after uploading code + setting .env:
 *   1. Unlock Maintain
 *   2. Open:  https://your-domain.com/maintain/update-live-db.php
 *   3. Confirm the database name, then click Update
 *
 * Back up the portal and pause writes before updating. DDL can commit partially.
 */
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/schema-update.php';

$csrf = csrf_token();
$ran  = false;
$results = [];
$error = '';

require_once SP_ROOT . '/app/Bootstrap/autoload.php';
$dir = SP_ROOT . '/database/migrations';
$environment = strtolower(trim((string)sp_env('SP_APP_ENV')));
$database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
$confirmation = 'UPDATE ' . $database;
$target = hash_hmac('sha256', json_encode([$environment, DB_HOST, $database]), $csrf);
$preflightError = '';
$vendorStatus = '';
$pending = [];
$timestampOnly = false;
$targeted = false;
$schemaReady = false;
$schemaStatus = '';
$vendorVersion = '20261218_001_vendor_register';
$timestampVersion = '20261218_002_timestamp_defaults';
try {
    if ($database !== DB_NAME || $database === '') {
        throw new RuntimeException('Unexpected database selected.');
    }
    $required = [
        '20261205_001_sales_register_foundation.php',
        '20261205_002_sales_inquiry_idempotency.php',
        '20261205_003_internal_tasks.php',
        '20261214_001_unique_lead_email.php',
        '20261215_001_project_dates.php',
        '20261216_001_drive.php',
        '20261216_002_drive_shares.php',
        '20261216_003_attendance.php',
        '20261216_004_announcement_attachments.php',
        '20261216_005_legacy_deadlines.php',
        '20261216_006_portal_schema.php',
        $vendorVersion . '.php',
        $timestampVersion . '.php',
    ];
    foreach ($required as $file) {
        if (!is_readable("$dir/$file")) throw new RuntimeException("Missing database/migrations/$file");
    }
    $migrator = new \App\Support\VersionedMigrator($pdo, $dir);
    foreach ($migrator->discover() as $item) {
        if (!in_array(basename($item['file']), $required, true)) {
            throw new RuntimeException('Unexpected migration file: ' . $item['version']);
        }
    }
    // A status check must never create the migration tracking table.
    $versions = array_map(static fn($file) => basename($file, '.php'), $required);
    $tracked = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations'")->fetchColumn();
    $recorded = $tracked ? $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN) : [];
    if (array_diff($recorded, $versions)) {
        throw new RuntimeException('The database has migrations outside this release. Check the deployed version.');
    }
    $pending = array_values(array_diff($versions, $recorded));
    $timestampOnly = $pending === [$timestampVersion];
    $targeted = $pending && !array_diff($pending, [$vendorVersion, $timestampVersion]);
    require_once SP_ROOT . '/includes/verify-portal-schema.php';
    if (!$pending) {
        try {
            $schemaStatus = sp_verify_portal_schema($pdo);
            $schemaReady = true;
        } catch (RuntimeException $e) {
            $schemaStatus = $e->getMessage();
        }
    }
    // A form shown for a narrow repair must never run a broader update on submit.
    $target = hash_hmac('sha256', $target . json_encode([$pending, $schemaStatus]), $csrf);
} catch (Throwable $e) {
    $preflightError = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $preflightError === '') {
    require_csrf();
    if ($schemaReady) {
        $error = 'The schema is already current. No database changes were made.';
    } elseif (sp_writes_frozen()) {
        $error = 'Database changes are currently locked.';
    } elseif (!is_string($_POST['target'] ?? null) || !hash_equals($target, $_POST['target'])) {
        $error = 'The connection changed. Review the database details and confirm again.';
    } elseif (($_POST['confirm'] ?? '') !== $confirmation) {
        $error = 'Enter the confirmation exactly as shown, including the database name.';
    } else {
        $lock = 'sp-update-' . md5($pdo->query('SELECT DATABASE()')->fetchColumn());
        $locked = false;
        try {
            $locked = (int)$pdo->query("SELECT GET_LOCK('$lock',0)")->fetchColumn() === 1;
            if (!$locked) throw new RuntimeException('Another update is running or the database lock is unavailable.');
            if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== DB_NAME) {
                throw new RuntimeException('Unexpected database selected.');
            }
            $pdo->exec("SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode,''), 'STRICT_ALL_TABLES')");
            if ($targeted) {
                $items = $migrator->pending();
                if (array_column($items, 'version') !== $pending) {
                    throw new RuntimeException('Pending migrations changed. Review status again.');
                }
            } else {
                // Refuse values that could be rounded or truncated by legacy ALTERs.
                foreach ([
                    ['leave_requests','days','days IS NULL OR ABS(days)>999.9 OR days<>ROUND(days,1)'],
                    ['inquiry_steps','due','due IS NULL OR CHAR_LENGTH(due)>32'],
                    ['inquiries','outcome_reason','OCTET_LENGTH(outcome_reason)>65535'],
                    ['messages','attachment','OCTET_LENGTH(attachment)>65535'],
                ] as [$table, $column, $unsafe]) {
                    $exists = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$column'")->fetchColumn();
                    if ($exists && $pdo->query("SELECT 1 FROM $table WHERE $unsafe LIMIT 1")->fetchColumn()) {
                        throw new RuntimeException("Review $table.$column before updating. Conversion could lose data.");
                    }
                }
                if ($pdo->query("SHOW TABLES LIKE 'company_emails'")->fetchColumn()) {
                    $duplicates = $pdo->query("SELECT GROUP_CONCAT(company_id ORDER BY company_id)
                        FROM company_emails GROUP BY email HAVING COUNT(*) > 1 LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
                    if ($duplicates) throw new RuntimeException('Resolve duplicate email links for company IDs '
                        . implode(' / ', $duplicates) . ' before updating. No email links were removed.');
                }
                \App\Support\SchemaGuard::unlock();
                $results = sp_run_schema_update($pdo, false);
                if (in_array('err', array_column($results, 0), true)) {
                    throw new RuntimeException('Base schema errors. Versioned migrations paused.');
                }
                $items = $migrator->pending();
            }
            foreach ($items as $item) {
                $done = $migrator->applyOne($item['version'], $item['file']);
                $results[] = ['ok', $done['version'] . ' — ' . implode(' ', $done['steps'])];
            }
            if ($migrator->pending()) throw new RuntimeException('Pending migrations remain.');
            $results[] = ['ok', sp_verify_portal_schema($pdo)];
            \App\Support\SchemaGuard::lock();
            $results[] = ['ok', 'All discovered migrations recorded. No pending versions.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $results[] = ['err', $e->getMessage()];
        } finally {
            if ($locked) $pdo->query("SELECT RELEASE_LOCK('$lock')");
        }
        $ran = true;
    }
}

// Inspect even when the full update failed on an unrelated table. No writes on GET.
if ($preflightError === '') {
    try {
        $vendorStatus = sp_verify_portal_schema($pdo, true);
    } catch (Throwable $e) {
        $vendorStatus = 'Vendor schema needs review. ' . $e->getMessage();
    }
}

$okN = $skipN = $errN = 0;
foreach ($results as [$t]) {
    if ($t === 'ok') $okN++;
    elseif ($t === 'skip') $skipN++;
    else $errN++;
}

function h($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $controlPrefix = '../'; require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Update live DB — Survey Pacific</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:Inter,system-ui,sans-serif;background:#F4F6F8;color:#172B3A;min-height:100vh;padding:24px 16px}
  .wrap{max-width:720px;margin:0 auto}
  .card{background:#fff;border:1px solid #E4E7EC;border-radius:12px;box-shadow:0 1px 4px rgba(7,29,43,.06);overflow:hidden}
  .head{background:#071D2B;color:#fff;padding:16px 20px}
  .head h1{font-size:16px;font-weight:800}
  .head p{font-size:11px;opacity:.55;margin-top:4px}
  .body{padding:18px 20px}
  .meta{display:grid;grid-template-columns:120px 1fr;gap:6px 10px;font-size:13px;margin-bottom:16px;background:#F8FAFC;border:1px solid #E4E7EC;border-radius:10px;padding:12px 14px}
  .meta b{color:#667085;font-weight:700}
  .meta span{font-weight:700;color:#172B3A;word-break:break-all}
  label{display:block;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#667085;margin-bottom:5px}
  input{width:100%;border:1px solid #E4E7EC;border-radius:8px;padding:10px 12px;font-size:13px}
  .btn{border:none;border-radius:8px;padding:11px 16px;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit}
  .btn-go{background:#1268F3;color:#fff;width:100%;margin-top:12px}
  .btn-go:hover{background:#0f55d6}
  .warn{font-size:12px;color:#B54708;background:#FFFAEB;border:1px solid #FEDF89;border-radius:10px;padding:12px;margin-bottom:14px;line-height:1.45}
  .ok{background:#ECFDF3;border:1px solid #A9EFC5;color:#16803C;border-radius:10px;padding:12px;font-size:13px;font-weight:600;margin-bottom:14px}
  .bad{background:#FEF3F2;border:1px solid #FECDCA;color:#B42318;border-radius:10px;padding:12px;font-size:13px;font-weight:600;margin-bottom:14px}
  ul{list-style:none;max-height:420px;overflow:auto;border:1px solid #E4E7EC;border-radius:10px}
  li{padding:8px 12px;border-bottom:1px solid #F2F4F7;font-size:12px;font-family:ui-monospace,Consolas,monospace}
  li:last-child{border-bottom:0}
  .t-ok{color:#16803C}.t-skip{color:#667085}.t-err{color:#B42318;font-weight:700}
  .nav{margin-top:14px;display:flex;gap:14px;flex-wrap:wrap;font-size:12px}
  .nav a{color:#1268F3;font-weight:700;text-decoration:none}
  .counts{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;font-size:12px;font-weight:700}
  .counts span{background:#F2F4F7;border-radius:999px;padding:4px 10px}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="head">
      <h1>Update <?= h($environment) ?> database</h1>
      <p>Maintain</p>
    </div>
    <div class="body">

      <div class="meta">
        <b>Environment</b><span><?= h(strtoupper($environment)) ?></span>
        <b>Host</b><span><?= h(DB_HOST) ?></span>
        <b>Database</b><span><?= h($database) ?></span>
        <?php if ($vendorStatus !== ''): ?>
          <b>Vendor register</b><span><?= h($vendorStatus) ?></span>
          <b>Verification</b><span>Uses existing sales activity records. Register filters need no new columns.</span>
        <?php endif; ?>
        <?php if (!$ran && $preflightError === ''): ?>
          <b>Migrations</b><span><?= count($pending) ?> pending out of <?= count($versions) ?></span>
          <?php foreach ($pending as $version): ?>
            <b>Pending</b><span><?= h($version) ?></span>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if ($error): ?><div class="bad"><?= h($error) ?></div><?php endif; ?>

      <?php if ($preflightError !== ''): ?>
        <div class="bad"><?= h($preflightError) ?></div>
        <a href="./">Back to Maintain</a>
      <?php elseif ($schemaReady): ?>
        <div class="ok">Database up to date. No update required. <?= h($schemaStatus) ?></div>
        <div class="nav"><a href="./">Maintain</a> · <a href="../index.php">Open app</a></div>
      <?php elseif ($ran): ?>
        <div class="<?= $errN ? 'bad' : 'ok' ?>">
          <?= $errN ? 'Update incomplete. Some changes may already have committed.' : 'Schema verified. No pending migrations remain.' ?>
        </div>
        <div class="counts">
          <span class="t-ok"><?= (int)$okN ?> successful steps</span>
          <span class="t-skip"><?= (int)$skipN ?> already present</span>
          <span class="t-err"><?= (int)$errN ?> errors</span>
        </div>
        <ul>
          <?php foreach ($results as [$type, $msg]): ?>
            <li class="t-<?= h($type) ?>"><?= h($msg) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="nav">
          <a href="./">Maintain</a> · <a href="../index.php">← Open app</a>
          <a href="../admin/">Admin tools</a>
          <a href="update-live-db.php">Review status</a>
        </div>
      <?php else: ?>
        <?php if ($schemaStatus !== ''): ?><div class="bad">Schema review required. <?= h($schemaStatus) ?></div><?php endif; ?>
        <div class="warn">
          <?php if ($environment === 'production'): ?>
            <strong>This will change the production database.</strong>
          <?php else: ?>
            <strong>This page targets <?= h($environment) ?> only. It does not deploy changes to production.</strong>
          <?php endif; ?>
          Back up the database and files first. Schedule a quiet window with other traffic paused.
          Schema changes can commit even if a later step fails.
          <?php if ($timestampOnly): ?>
          <strong>Timestamp repair only.</strong> Check <code>deadline_repair_log.repaired_at</code>
          and <code>drive_items.created_at</code>, require non-null timestamps where safe, then
          verify the full schema. No base updates or deadline backfills will run.
          <?php elseif ($targeted): ?>
          <strong>Only the listed migrations will run.</strong>
          Check vendor fields, unique email addresses and supporting tables.
          <?php if (in_array($timestampVersion, $pending, true)): ?>Check timestamp defaults and repair them where safe.<?php endif; ?>
          The updater then verifies the full schema without running legacy updates.
          <?php else: ?>
          This runs base schema updates,
          pending migrations and a final check of 39 tables and the workflow view.
          Past internal deadlines without a time and steps with incomplete AM/PM default to 11:59 PM
          unless a matching parent time is available. Originals are retained in <code>deadline_repair_log</code>.
          Add Vendor and Add Lead share contact records and unique email addresses.
          Vendor attachments need writable <code>uploads/sales/companies/</code>.
          Shared email conflicts must be resolved manually.
          The update removes the old category name uniqueness rule and the legacy account deletion
          cascades for notes and leave requests. Attachments follow their parent inquiry or step on deletion.
          Includes <strong>call_notes</strong>, <strong>calendar_holidays</strong>,
          <strong>resources</strong> (needs writable <code>uploads/resources/</code>),
          <strong>project_categories</strong>,
          and <strong>messages</strong> upgrades: group chat tables, multi-file attachments,
          reply / edit, and soft-delete (<code>deleted_at</code> — also needs writable
          <code>uploads/msg/</code> and <code>uploads/group-msg/</code>).
          Also backfills <strong>project_status=Closed</strong> for finished inquiries that
          were left Active when the column was added (stops false overdue).
          After a successful run it marks the schema lock so APIs stop re-running DDL on every poll.
          <?php endif; ?>
        </div>
        <?php if (sp_writes_frozen()): ?>
        <div class="warn">Database changes are currently locked.</div>
        <?php else: ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="target" value="<?= h($target) ?>">
          <label for="confirm" style="text-transform:none">Type <code><?= h($confirmation) ?></code> to confirm</label>
          <input id="confirm" type="text" name="confirm" autocomplete="off" spellcheck="false" required>
          <button class="btn btn-go" type="submit"><?= $timestampOnly ? 'Repair timestamps and verify schema' : ($targeted ? 'Apply listed migrations and verify schema' : 'Update ' . h($environment) . ' database schema') ?></button>
        </form>
        <?php endif; ?>
        <div class="nav">
          <a href="./">Maintain</a> · <a href="../index.php">← Cancel / app</a>
          <a href="../admin/">Admin tools</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>
