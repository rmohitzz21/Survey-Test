<?php
require_once dirname(__DIR__) . '/app/Bootstrap/paths.php';
/**
 * Live DB update — Master Admin only.
 *
 * On the server, after uploading code + setting .env:
 *   1. Log in as Master Admin
 *   2. Open:  https://your-domain.com/update-live-db.php
 *   3. Confirm the database name, then click Update
 *
 * Back up the portal and pause writes before updating. DDL can commit partially.
 */
require_once SP_ROOT . '/includes/auth.php';
require_utility_master_admin('login.php');
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/schema-update.php';

$user = $_SESSION['user'] ?? [];
$csrf = csrf_token();
$ran  = false;
$results = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['confirm'] ?? '') !== 'UPDATE') {
        $error = 'Type UPDATE in the confirm box to run the schema update.';
    } else {
        require_once SP_ROOT . '/app/Bootstrap/autoload.php';
        $dir = SP_ROOT . '/database/migrations';
        $lock = 'sp-update-' . md5($pdo->query('SELECT DATABASE()')->fetchColumn());
        $locked = false;
        try {
            $locked = (int)$pdo->query("SELECT GET_LOCK('$lock',0)")->fetchColumn() === 1;
            if (!$locked) throw new RuntimeException('Another update is running or the database lock is unavailable.');
            require_once SP_ROOT . '/includes/verify-portal-schema.php';
            if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== DB_NAME) {
                throw new RuntimeException('Unexpected database selected.');
            }
            $pdo->exec("SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode,''), 'STRICT_ALL_TABLES')");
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
            foreach ($migrator->pending() as $item) {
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
      <h1>Update live database</h1>
      <p>Master Admin · <?= h($user['name'] ?? '') ?> · 11 migrations</p>
    </div>
    <div class="body">

      <div class="meta">
        <b>Host</b><span><?= h(DB_HOST) ?></span>
        <b>Database</b><span><?= h(DB_NAME) ?></span>
        <b>User</b><span><?= h(DB_USER) ?></span>
      </div>

      <?php if ($error): ?><div class="bad"><?= h($error) ?></div><?php endif; ?>

      <?php if ($ran): ?>
        <div class="<?= $errN ? 'bad' : 'ok' ?>">
          Schema update finished<?= $errN ? ' with errors — check the list below.' : '.' ?>
        </div>
        <div class="counts">
          <span class="t-ok"><?= (int)$okN ?> applied</span>
          <span class="t-skip"><?= (int)$skipN ?> already present</span>
          <span class="t-err"><?= (int)$errN ?> errors</span>
        </div>
        <ul>
          <?php foreach ($results as [$type, $msg]): ?>
            <li class="t-<?= h($type) ?>"><?= h($msg) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="nav">
          <a href="index.php">← Open app</a>
          <a href="admin/">Admin tools</a>
          <a href="update-live-db.php">Run again</a>
        </div>
      <?php else: ?>
        <div class="warn">
          Confirm this is your <strong>live</strong> database name above.
          Back up the database and files first. Pause writes until checks pass.
          Schema changes can commit even if a later step fails. This runs base schema updates,
          pending migrations and a final check of 39 tables and the workflow view.
          Past internal deadlines without a time and steps with incomplete AM/PM default to 11:59 PM
          unless a matching parent time is available. Originals are retained in <code>deadline_repair_log</code>.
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
          Project Category only: <a href="migrate-project-category.php">migrate-project-category.php</a>.
          Sales / New Inquiry / Launch / Internal versioned migrations:
          <a href="migrate-versioned.php">migrate-versioned.php</a>.
          SQL-only options: <code>live-db-notes.sql</code> · <code>live-db-calendar.sql</code> · <code>live-db-resources.sql</code> · <code>live-db-project-category.sql</code> · <code>live-db-messages.sql</code> in phpMyAdmin.
          <?= (DB_NAME === 'sp_work' || DB_NAME === 'survevap_uat')
              ? 'You are currently on a non-production DB name — double-check before continuing.'
              : '' ?>
        </div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <label>Type UPDATE to confirm</label>
          <input type="text" name="confirm" placeholder="UPDATE" autocomplete="off" required>
          <button class="btn btn-go" type="submit">Update database schema</button>
        </form>
        <div class="nav">
          <a href="index.php">← Cancel / app</a>
          <a href="admin/">Admin tools</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>
