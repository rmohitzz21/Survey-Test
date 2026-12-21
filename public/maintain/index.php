<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
// Recovery controls update file markers only, including during a write freeze.
define('SP_MODE_CONTROL', true);
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_once SP_ROOT . '/includes/db.php';
$open = maintenance_unlocked();
if (!$open) unset($_SESSION['master_unlock'], $_SESSION['user']);
$controls = [
    'code' => ['Disable Codebase', 'Restore Codebase', 'Pause portal pages and APIs. Files stay in place.'],
    'database' => ['Lock Database', 'Restore Database Access', 'Block normal portal database connections. Recovery uses read-only account checks.'],
];
$canControl = $open && maintenance_can_control($pdo);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($action === 'lock') {
        $_SESSION = [];
        session_regenerate_id(true);
    } elseif ($action === 'unlock') {
        $error = maintenance_sign_in($password);
    } elseif (in_array($action, ['pause', 'restore'], true)) {
        require_master_unlock();
        if (!$canControl) sp_utility_forbidden('System owner');
        $key = $_POST['target'] ?? '';
        if (!is_string($key) || !isset($controls[$key])) {
            http_response_code(400);
            exit('Invalid selection.');
        }
        $error = maintenance_check_password($password);
        if ($error === '' && !sp_change_access($key, $action === 'pause', defined('SP_MAINTAIN_OWNER_ID') ? SP_MAINTAIN_OWNER_ID : null)) {
            $error = 'Could not change access. Check storage permissions and try again.';
        }
    } else {
        http_response_code(400);
        exit('Invalid action.');
    }
    if ($error === '') {
        header('Location: ./', true, 303);
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Maintain · Survey Pacific</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:radial-gradient(ellipse at top,#152944,#0b1017 70%);color:#eef4ff;font:15px/1.5 system-ui,sans-serif;color-scheme:dark}
main{width:min(100%,490px);padding:clamp(20px,5vw,36px);background:#141c27;border:1px solid #303e52;border-radius:18px;box-shadow:0 24px 64px #0004}
small{color:#88bcff;font-weight:700;text-transform:uppercase;letter-spacing:.14em}
h1{font-size:28px;margin:6px 0 12px}
p{color:#b4c3d6;margin:0 0 20px}
a{color:#94c4ff;text-decoration:none}
a:hover{text-decoration:underline}
nav{display:grid;gap:8px}
nav a,input,button{border:1px solid #35455c;border-radius:9px;padding:12px 14px;background:#0d1520;color:inherit;font:inherit;width:100%}
nav a:after{content:'→';float:right;color:#94c4ff}
input{margin:6px 0 14px}
button{background:#86bbff;color:#08182e;font-weight:700;cursor:pointer}
button:hover{background:#acd2ff}
footer{display:flex;flex-wrap:wrap;gap:16px;margin-top:24px;font-size:14px}
[role=alert]{color:#ffa9a9}
.control{border:1px solid #35455c;border-radius:12px;padding:14px;margin:14px 0}
.control p{font-size:14px;margin:4px 0 10px}
.control summary{cursor:pointer;color:#ffbc98;font-weight:700}
.control.paused summary{color:#86e9ba}
.control label{display:block;margin-top:12px}
</style>
</head>
<body>
<main>
<small>Survey Pacific</small>
<h1>Maintain</h1>
<?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if ($open): ?>
<?php if (sp_access_paused()): ?>
<p>Portal access is paused. Restore every active lock to return to the existing system mode.</p>
<?php else: ?>
<nav aria-label="Maintain tools">
    <a href="manage-user.php">Manage users</a>
    <a href="migrate.php">Migrate / schema</a>
    <a href="update-live-db.php">Full database update</a>
    <a href="migrate-versioned.php">Versioned migrations</a>
  <?php if ($canControl): ?>
    <a href="backup.php">Project backup &amp; restore</a>
    <a href="library.php">Backups &amp; quarantine</a>
    <a href="system-mode.php">System mode (read-only / maintenance)</a>
  <?php endif; ?>
</nav>
<?php endif; ?>
<?php if ($canControl): ?>
<h2>Access controls</h2>
<?php foreach ($controls as $key => [$pause, $restore, $description]):
    $paused = sp_access_locked($key);
    $label = $paused ? $restore : $pause; ?>
<section class="control <?= $paused ? 'paused' : '' ?>">
  <strong><?= $key === 'code' ? 'Codebase' : 'Database access' ?> · <?= $paused ? ($key === 'code' ? 'Disabled' : 'Locked') : 'Enabled' ?></strong>
  <p><?= $description ?></p>
  <details>
    <summary><?= $label ?></summary>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="target" value="<?= $key ?>">
      <label>Maintenance password<input type="password" name="password" autocomplete="current-password" required></label>
      <button name="action" value="<?= $paused ? 'restore' : 'pause' ?>">Confirm <?= $label ?></button>
    </form>
  </details>
</section>
<?php endforeach; ?>
<?php else: ?>
<p>Only a configured system owner with Master Admin access can change portal locks.</p>
<?php endif; ?>
<?php else: ?>
<p>Enter the maintenance password to unlock tools for 15 minutes.</p>
<?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <?php if ($open): ?>
    <p>Access expires at <?= date('H:i T', $_SESSION['master_unlock']['until']) ?>.</p>
    <button name="action" value="lock">Lock tools</button>
  <?php else: ?>
    <label for="password">Maintenance password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required autofocus>
    <button name="action" value="unlock">Unlock tools</button>
  <?php endif; ?>
</form>
<footer>
  <?php if (!sp_access_paused()): ?>
  <a href="../index.php">← Back to App</a>
  <?php endif; ?>
</footer>
</main>
</body>
</html>
