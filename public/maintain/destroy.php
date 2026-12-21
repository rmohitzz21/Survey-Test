<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
// This page only reviews the target. It has no hosting credentials or deletion operations.
define('SP_MODE_CONTROL', true);
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$target = $_GET['target'] ?? '';
if (!in_array($target, ['code', 'database'], true)) {
    http_response_code(400);
    exit('Choose a target from Maintain.');
}
$database = $target === 'database';
$label = $database ? 'database' : 'codebase';
$location = $database ? DB_HOST . ' / ' . DB_NAME : SP_ROOT;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$reviewed = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['target'] ?? '') !== $target || ($_POST['backup'] ?? '') !== 'verified') {
        $error = 'Check the selected target and confirm your backup.';
    } else {
        $error = maintenance_check_password(is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        $reviewed = $error === '';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Review <?= $label ?> removal · Survey Pacific</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:6vh 16px;background:#0b1017;color:#eef4ff;font:15px/1.55 system-ui,sans-serif;color-scheme:dark}
main{max-width:560px;margin:auto;background:#141c27;padding:clamp(18px,5vw,32px);border:1px solid #303e52;border-radius:16px}
h1{font-size:23px}p{color:#c0cde0}a{color:#94c4ff}code{display:block;overflow-wrap:anywhere;background:#0b1017;padding:12px}
label{display:block;margin:16px 0}input[type=password],button,.panel{display:block;width:100%;padding:12px;border-radius:8px;border:1px solid #52657d;font:inherit}
button,.panel{background:#94c4ff;color:#08182e;cursor:pointer;text-align:center;font-weight:700;text-decoration:none}
[role=alert],strong{color:#ffb2a7}
</style>
</head>
<body><main>
<a href="./">← Maintain</a>
<h1>Review <?= $label ?> removal</h1>
<strong>Deleting either target will stop the portal, including Maintain.</strong>
<?php if ($database): ?>
<p>Removing the database affects all accounts and records in it. The application files remain. Check whether other sites share this database.</p>
<?php else: ?>
<p>The project folder can contain uploads, configuration and backups alongside code. Keep a copy outside the folder and check for shared files. The database remains separate.</p>
<?php endif; ?>
<p>This page only reviews the target. Final removal requires separate Hostinger access.</p>
<?php if ($reviewed): ?>
  <h2>Survey Pacific <?= $label ?></h2>
  <code><?= $escape($location) ?></code>
  <p>Nothing has been deleted. Verify the exact target in Hostinger’s <?= $database ? 'Databases' : 'File Manager' ?> before taking any action.</p>
  <?php if (strtolower(trim((string) sp_env('SP_APP_ENV'))) === 'production'): ?>
    <a class="panel" href="https://hpanel.hostinger.com/" target="_blank" rel="noopener noreferrer">Open Hostinger hPanel ↗</a>
  <?php else: ?>
    <strong>This is not the production environment.</strong>
  <?php endif; ?>
<?php else: ?>
  <?php if ($error !== ''): ?><p role="alert"><?= $escape($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= $escape(csrf_token()) ?>">
    <input type="hidden" name="target" value="<?= $target ?>">
    <label><input type="checkbox" name="backup" value="verified" required> I verified a restorable <?= $label ?> backup stored separately.</label>
    <label>Maintenance password<input type="password" name="password" autocomplete="current-password" required></label>
    <button type="submit">Show <?= $label ?> details</button>
  </form>
<?php endif; ?>
</main></body></html>
