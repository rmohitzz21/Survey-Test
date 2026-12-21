<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * Versioned migrations (Sales Team / New Inquiry / Launch / Internal).
 * Maintenance password required — runs VersionedMigrator against the connected live DB.
 *
 * Live URL (after unlocking Maintain):
 *   https://your-domain.com/maintain/migrate-versioned.php
 */
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/app/Bootstrap/autoload.php';

use App\Support\SalesSchema;
use App\Support\VersionedMigrator;

$csrf = csrf_token();
$ran = false;
$error = '';
$appliedNow = [];
$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
$schemaMissing = [];
$attachmentVersion = '20261216_004_announcement_attachments';
$attendanceVersion = '20261216_003_attendance';
$driveVersions = ['20261216_001_drive', '20261216_002_drive_shares'];

try {
    $applied = $migrator->applied();
    $pending = $migrator->pending();
    $dbName = $migrator->databaseName();
    $schemaMissing = SalesSchema::missingTables(
        $pdo,
        array_merge(SalesSchema::COMPANY_TABLES, SalesSchema::INQUIRY_TABLES)
    );
} catch (Throwable $e) {
    $applied = [];
    $pending = [];
    $dbName = defined('DB_NAME') ? (string)DB_NAME : '(unknown)';
    $error = 'Could not read migration status: ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    require_csrf();
    if (($_POST['confirm'] ?? '') !== 'MIGRATE') {
        $error = 'Type MIGRATE in the confirm box to run pending migrations.';
    } else {
        try {
            if ($pending === []) {
                $ran = true;
            } else {
                $scope = $_POST['scope'] ?? 'all';
                if (in_array($scope, ['drive', 'attendance', 'attachments'], true)) {
                    $versions = match ($scope) { 'attachments' => [$attachmentVersion], 'attendance' => [$attendanceVersion], default => $driveVersions };
                    foreach ($pending as $item) {
                        if (in_array($item['version'], $versions, true)) {
                            $appliedNow[] = $migrator->applyOne($item['version'], $item['file']);
                        }
                    }
                } else {
                    $appliedNow = $migrator->migrate();
                }
                $ran = true;
                $applied = $migrator->applied();
                $pending = $migrator->pending();
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            try {
                $applied = $migrator->applied();
                $pending = $migrator->pending();
            } catch (Throwable $ignored) {
            }
        }
    }
}

function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $controlPrefix = '../'; require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Versioned migrations — Survey Pacific</title>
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
  .btn-go:disabled{opacity:.55;cursor:not-allowed}
  .warn{font-size:12px;color:#B54708;background:#FFFAEB;border:1px solid #FEDF89;border-radius:10px;padding:12px;margin-bottom:14px;line-height:1.45}
  .ok{background:#ECFDF3;border:1px solid #A9EFC5;color:#16803C;border-radius:10px;padding:12px;font-size:13px;font-weight:600;margin-bottom:14px}
  .bad{background:#FEF3F2;border:1px solid #FECDCA;color:#B42318;border-radius:10px;padding:12px;font-size:13px;font-weight:600;margin-bottom:14px}
  .sec{margin:14px 0}
  .sec h2{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#667085;margin-bottom:8px}
  ul{list-style:none;border:1px solid #E4E7EC;border-radius:10px;overflow:hidden}
  li{padding:8px 12px;border-bottom:1px solid #F2F4F7;font-size:12px;font-family:ui-monospace,Consolas,monospace}
  li:last-child{border-bottom:0}
  .empty{padding:10px 12px;font-size:12px;color:#667085;border:1px dashed #E4E7EC;border-radius:10px}
  .nav{margin-top:14px;display:flex;gap:14px;flex-wrap:wrap;font-size:12px}
  .nav a{color:#1268F3;font-weight:700;text-decoration:none}
  .steps{margin:4px 0 0 12px;color:#667085}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="head">
      <h1>Versioned migrations</h1>
      <p>Maintain · Sales / New Inquiry / Launch / Internal</p>
    </div>
    <div class="body">
      <div class="meta">
        <b>Host</b><span><?= h(defined('DB_HOST') ? DB_HOST : '') ?></span>
        <b>Database</b><span><?= h($dbName) ?></span>
        <b>Folder</b><span>database/migrations/</span>
      </div>

      <?php if ($error): ?><div class="bad"><?= h($error) ?></div><?php endif; ?>

      <?php if ($ran && !$error): ?>
        <div class="ok">
          <?= $appliedNow === [] ? 'No pending migrations — database is up to date.' : 'Migrations applied successfully.' ?>
        </div>
        <?php if ($appliedNow): ?>
          <div class="sec">
            <h2>Just applied</h2>
            <ul>
              <?php foreach ($appliedNow as $item): ?>
                <li>
                  <?= h($item['version']) ?>
                  <?php if (!empty($item['steps'])): ?>
                    <div class="steps"><?= h(implode(' · ', $item['steps'])) ?></div>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($schemaMissing !== []): ?>
        <div class="bad">
          Live Sales / New Inquiry tables still missing:
          <strong><?= h(implode(', ', $schemaMissing)) ?></strong>.
          Run pending migrations below (or upload migration files if Pending is empty but tables are missing).
        </div>
      <?php endif; ?>

      <div class="sec">
        <h2>Pending (<?= count($pending) ?>)</h2>
        <?php if ($pending === []): ?>
          <div class="empty">None — all discovered migrations are recorded.</div>
        <?php else: ?>
          <ul>
            <?php foreach ($pending as $item): ?>
              <li><?= h($item['version']) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="sec">
        <h2>Already applied (<?= count($applied) ?>)</h2>
        <?php if ($applied === []): ?>
          <div class="empty">None yet.</div>
        <?php else: ?>
          <ul>
            <?php foreach ($applied as $ver): ?>
              <li><?= h($ver) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <?php if ($pending !== []): ?>
        <div class="warn">
          Runs pending files under <code>database/migrations/</code> on the database above.
          Safe to re-open this page — already applied versions are skipped.
          Does not wipe inquiries or companies. Type <strong>MIGRATE</strong> to confirm.
        </div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <label>Type MIGRATE to confirm</label>
          <input type="text" name="confirm" placeholder="MIGRATE" autocomplete="off" required>
          <?php if (in_array($attachmentVersion, array_column($pending, 'version'), true)): ?>
            <button class="btn btn-go" type="submit" name="scope" value="attachments">Run announcement attachments migration only</button>
          <?php endif; ?>
          <?php if (in_array($attendanceVersion, array_column($pending, 'version'), true)): ?>
            <button class="btn btn-go" type="submit" name="scope" value="attendance">Run attendance migration only</button>
          <?php endif; ?>
          <?php if (array_intersect($driveVersions, array_column($pending, 'version'))): ?>
            <button class="btn btn-go" type="submit" name="scope" value="drive">Run Drive migrations only</button>
          <?php endif; ?>
          <button class="btn btn-go" type="submit" name="scope" value="all">Run all pending migrations</button>
        </form>
      <?php else: ?>
        <div class="warn" style="color:#16803C;background:#ECFDF3;border-color:#A9EFC5">
          Nothing to run. Upload newer migration files under <code>database/migrations/</code> if you need more schema changes.
        </div>
      <?php endif; ?>

      <div class="nav">
        <a href="./">Maintain</a> · <a href="../index.php">← Open app</a>
        <a href="../data.php">Data page</a>
        <a href="update-live-db.php">Full database update</a>
        <a href="migrate-versioned.php">Refresh status</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
