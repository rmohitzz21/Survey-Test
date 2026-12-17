<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * System Mode control — Master Admin only.
 *
 * Flip the whole portal between Live, Read-only and Maintenance from any browser,
 * reached through the Master Admin login (never a hidden URL token). Every change
 * is logged to storage/logs/system-mode.log. Nothing here deletes data; 'Live'
 * always undoes a freeze.
 */
define('SP_MODE_CONTROL', true); // exempt this page's own toggle from the write-freeze guard
require_once SP_ROOT . '/includes/auth.php';
require_system_owner('../login.php'); // owner-only (SP_SYSTEM_OWNER), not every admin
require_once SP_ROOT . '/includes/db.php';  // $pdo, to re-verify the owner's password on apply

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$user = current_user();
$by   = (string) ($user['name'] ?? 'Master Admin');
$err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $mode = (string) ($_POST['mode'] ?? '');
    $note = trim((string) ($_POST['note'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    if (!in_array($mode, SP_SYSTEM_MODES, true)) {
        $err = 'Pick a valid mode.';
    } elseif (!sp_owner_password_ok($pdo, (int) ($user['id'] ?? 0), $pass)) {
        // Re-auth: a left-open or borrowed session cannot flip the mode without the password.
        $err = 'Enter your account password to confirm this change.';
    } elseif (sp_system_mode_set($mode, $by, $note)) {
        header('Location: system-mode.php?msg=' . rawurlencode('System is now: ' . $mode));
        exit;
    } else {
        $err = 'Could not write the mode file — storage/ is not writable on this server.';
    }
}

$msg  = trim((string) ($_GET['msg'] ?? ''));
$cur  = sp_system_mode();
$mode = (string) $cur['mode'];
$csrf = csrf_token();

$labels = [
    'live'        => ['Live',        'Normal operation. Everyone can read and write.'],
    'read_only'   => ['Read-only',   'Everyone can view; all changes are blocked until you switch back.'],
    'maintenance' => ['Maintenance', 'Portal shows an offline page to everyone except you (Master Admin).'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>System Mode</title>
<style>
  body{font-family:system-ui,sans-serif;background:#F4F6F8;color:#172B3A;margin:0;padding:24px;display:flex;justify-content:center}
  .wrap{max-width:560px;width:100%}
  .card{background:#fff;border:1px solid #E4E7EC;border-radius:14px;padding:22px 24px;box-shadow:0 8px 28px rgba(7,29,43,.08);margin-bottom:16px}
  h1{font-size:18px;margin:0 0 4px}
  .sub{font-size:13px;color:#667085;margin:0 0 16px}
  .cur{display:inline-block;font-size:12px;font-weight:700;border-radius:999px;padding:4px 10px;margin-bottom:6px}
  .cur.live{background:#ECFDF3;color:#067647}.cur.read_only{background:#FFFAEB;color:#B54708}.cur.maintenance{background:#FEF3F2;color:#B42318}
  .meta{font-size:12px;color:#667085;margin:0 0 4px}
  label.opt{display:block;border:1px solid #E4E7EC;border-radius:10px;padding:12px 14px;margin:10px 0;cursor:pointer}
  label.opt:hover{border-color:#1268F3}
  label.opt strong{font-size:14px}label.opt span{display:block;font-size:12px;color:#667085;margin-top:2px}
  input[type=radio]{margin-right:8px}
  textarea{width:100%;box-sizing:border-box;border:1px solid #E4E7EC;border-radius:8px;padding:8px;font:inherit;margin-top:8px;resize:vertical}
  button{background:#1268F3;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;font-size:14px;cursor:pointer;margin-top:12px}
  .msg{background:#ECFDF3;color:#067647;border-radius:8px;padding:10px 12px;font-size:13px;margin-bottom:14px}
  .err{background:#FEF3F2;color:#B42318;border-radius:8px;padding:10px 12px;font-size:13px;margin-bottom:14px}
  a.back{color:#1268F3;font-weight:700;text-decoration:none;font-size:13px}
</style>
</head>
<body>
<div class="wrap">
  <?php if ($msg !== ''): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="err"><?= h($err) ?></div><?php endif; ?>

  <div class="card">
    <h1>System Mode</h1>
    <p class="sub">Signed in as <?= h($by) ?> · Master Admin</p>
    <span class="cur <?= h($mode) ?>">Currently: <?= h($labels[$mode][0] ?? $mode) ?></span>
    <?php if ($mode !== 'live'): ?>
      <p class="meta">Set by <?= h($cur['by'] ?? '—') ?> at <?= h($cur['at'] ?? '—') ?></p>
      <?php if (!empty($cur['note'])): ?><p class="meta">Note: <?= h($cur['note']) ?></p><?php endif; ?>
    <?php endif; ?>
  </div>

  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <h1 style="font-size:15px">Change mode</h1>
    <?php foreach ($labels as $key => [$name, $desc]): ?>
      <label class="opt">
        <input type="radio" name="mode" value="<?= h($key) ?>" <?= $key === $mode ? 'checked' : '' ?>>
        <strong><?= h($name) ?></strong>
        <span><?= h($desc) ?></span>
      </label>
    <?php endforeach; ?>
    <textarea name="note" rows="2" placeholder="Optional note shown on the maintenance page / kept in the log"><?= h($cur['note'] ?? '') ?></textarea>
    <input type="password" name="password" autocomplete="current-password" required
           placeholder="Confirm your account password"
           style="width:100%;box-sizing:border-box;border:1px solid #E4E7EC;border-radius:8px;padding:9px;font:inherit;margin-top:10px">
    <button type="submit">Apply</button>
  </form>

  <a class="back" href="../index.php">&larr; Back to portal</a>
</div>
</body>
</html>
