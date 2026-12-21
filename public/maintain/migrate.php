<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * DB migration — Maintenance password required. Prefer update-live-db.php on production
 * (confirm step + clearer UI). This page no longer auto-runs on GET.
 *
 * Access: unlock Maintain → open /maintain/migrate.php → type UPDATE → Run
 */
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/schema-update.php';

$csrf = csrf_token();
$ran = false;
$results = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['confirm'] ?? '') !== 'UPDATE') {
        $error = 'Type UPDATE in the confirm box to run the schema update.';
    } else {
        $results = sp_run_schema_update($pdo);
        $ran = true;
    }
}

$okN = $skipN = $errN = 0;
foreach ($results as [$t]) {
    if ($t === 'ok') $okN++;
    elseif ($t === 'skip') $skipN++;
    else $errN++;
}
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en"><head>
<?php $controlPrefix = '../'; require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Migration — Survey Pacific</title>
<style>
  body{font-family:Inter,system-ui,sans-serif;background:#F4F6F8;color:#172B3A;padding:24px 16px}
  .card{max-width:720px;margin:0 auto;background:#fff;border:1px solid #E4E7EC;border-radius:12px;padding:20px}
  .warn{background:#FFFAEB;border:1px solid #FEDF89;color:#B54708;padding:12px;border-radius:10px;font-size:13px;margin:12px 0}
  .bad{background:#FEF3F2;border:1px solid #FECDCA;color:#B42318;padding:12px;border-radius:10px;margin:12px 0}
  .ok{background:#ECFDF3;border:1px solid #A9EFC5;color:#16803C;padding:12px;border-radius:10px;margin:12px 0}
  input{width:100%;border:1px solid #E4E7EC;border-radius:8px;padding:10px 12px;margin:6px 0 12px}
  button{width:100%;border:0;border-radius:8px;padding:11px;background:#1268F3;color:#fff;font-weight:800;cursor:pointer}
  .ok-li{color:#16803C}.skip-li{color:#667085}.err-li{color:#B42318}
  a{color:#1268F3;font-weight:700;text-decoration:none;font-size:13px}
</style>
</head><body>
<div class="card">
  <h1 style="font-size:16px;margin:0 0 4px">DB Migration</h1>
  <p style="font-size:12px;color:#667085;margin:0 0 12px">Maintain · <?= h(DB_NAME) ?> @ <?= h(DB_HOST) ?></p>
  <?php if ($error): ?><div class="bad"><?= h($error) ?></div><?php endif; ?>
  <?php if ($ran): ?>
    <div class="<?= $errN ? 'bad' : 'ok' ?>">Schema update finished<?= $errN ? ' with errors.' : '.' ?></div>
    <ul style="font-family:ui-monospace,Consolas,monospace;font-size:12px">
      <?php foreach ($results as [$type,$msg]): ?>
        <li class="<?= h($type) ?>-li"><?= h($msg) ?></li>
      <?php endforeach; ?>
    </ul>
    <p><a href="update-live-db.php">Prefer update-live-db.php</a> · <a href="./">Maintain</a> · <a href="../index.php">← App</a></p>
  <?php else: ?>
    <div class="warn">Does not wipe inquiries. Prefer <a href="update-live-db.php">update-live-db.php</a> on live.</div>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <label style="font-size:10px;font-weight:800;text-transform:uppercase;color:#667085">Type UPDATE to confirm</label>
      <input type="text" name="confirm" placeholder="UPDATE" autocomplete="off" required>
      <button type="submit">Run schema update</button>
    </form>
    <p style="margin-top:12px"><a href="./">Maintain</a> · <a href="../index.php">← Cancel</a></p>
  <?php endif; ?>
</div>
</body></html>
