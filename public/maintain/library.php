<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
if (!maintenance_can_control($pdo)) sp_utility_forbidden('System owner');
require_once SP_ROOT . '/includes/maintenance-library.php';
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$library = new MaintenanceLibrary($pdo, SP_ROOT);
$messages = $_SESSION['library_messages'] ?? [];
unset($_SESSION['library_messages']);
$error = '';
$items = [];
$history = [];
$actions = ['backup'=>'Back up', 'quarantine'=>'Back up and quarantine', 'release'=>'Release quarantine', 'restore'=>'Restore missing data'];
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $error = maintenance_check_password(is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if ($error === '') {
            $_SESSION['library_messages'] = $library->run(
                is_string($_POST['action'] ?? null) ? $_POST['action'] : '',
                is_array($_POST['items'] ?? null) ? $_POST['items'] : [],
                is_array($_POST['version'] ?? null) ? $_POST['version'] : []
            );
            header('Location: library.php', true, 303);
            exit;
        }
    }
    $items = $library->items();
    $history = $library->history();
} catch (DomainException $e) {
    $_SESSION['library_messages'] = [$e->getMessage()];
    header('Location: library.php', true, 303);
    exit;
} catch (Throwable $e) {
    $error = 'Library unavailable. Check the document and holiday tables and storage permissions.';
}
$h = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Backups and quarantine · Survey Pacific</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:4vh 16px;color:#eff5ff;background:#0b1017;font:15px/1.5 system-ui,sans-serif;color-scheme:dark}
main{max-width:980px;margin:auto}a{color:#91c6ff}h1{font-size:26px;margin-bottom:6px}p,small{color:#b9c8dc}
small{display:block}form,aside{background:#141e2b;border:1px solid #37485c;border-radius:12px;overflow:hidden;margin:16px 0}
aside,footer{padding:16px}.row{display:grid;grid-template-columns:minmax(0,1fr) 130px minmax(210px,auto);gap:12px;align-items:center;border-bottom:1px solid #37485c;padding:12px 16px}
label{display:flex;align-items:center;gap:12px;overflow-wrap:anywhere;cursor:pointer}input[type=checkbox]{width:18px;height:18px;flex:none}
input,select,button{padding:10px;border:1px solid #465b73;border-radius:7px;font:inherit;background:#0e1722;color:inherit;max-width:100%}
footer{display:flex;gap:10px;flex-wrap:wrap}button{background:#92c9ff;color:#0b1017;font-weight:700;cursor:pointer}
.hold,[role=alert]{color:#ffbe88}.active{color:#8ddfc5}
@media(max-width:720px){.row{grid-template-columns:1fr;gap:6px}footer>*{width:100%}}
</style></head><body><main>
<a href="./">← Maintain</a>
 · <a href="backup.php">Project backup &amp; restore</a>
<h1>Backups &amp; quarantine</h1>
<p>Select up to 25 items. Quarantine blocks portal access without moving files or changing rows. Release restores access. Other locks still apply.</p>
<?php if ($error): ?><aside role="alert"><?= $h($error) ?></aside><?php endif; ?>
<?php if ($messages): ?><aside role="status"><?php foreach ($messages as $message): ?><div><?= $h($message) ?></div><?php endforeach; ?></aside><?php endif; ?>
<?php if (sp_writes_frozen()): ?><aside>Changes are paused by System Mode.</aside><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= $h(csrf_token()) ?>">
<?php foreach ($items as $key=>$item): $held = MaintenanceLibrary::blocked($key); ?>
<div class="row">
<label><input type="checkbox" name="items[]" value="<?= $h($key) ?>">
<span><b><?= $h($item['name']) ?></b><small><?= $h($item['info']) ?></small></span></label>
<span class="<?= $held ? 'hold' : 'active' ?>"><?= $held ? 'Quarantined' : 'Available' ?></span>
<?php if (isset($history[$key])): ?>
<select name="version[<?= $h($key) ?>]" aria-label="Backup for <?= $h($item['name']) ?>">
<?php foreach ($history[$key] as $digest=>$timestamp): ?>
<option value="<?= $h($digest) ?>"><?= date('d M Y, H:i:s T', $timestamp) ?> · <?= $h(substr($digest,0,6)) ?></option>
<?php endforeach; ?></select>
<?php else: ?><small>No backup yet</small><?php endif; ?>
</div>
<?php endforeach; ?>
<footer>
<select name="action" aria-label="Action" required><option value="">Select action</option>
<?php foreach ($actions as $key=>$label): ?><option value="<?= $key ?>"><?= $h($label) ?></option><?php endforeach; ?></select>
<input name="password" type="password" placeholder="Maintenance password" aria-label="Maintenance password" autocomplete="off" required>
<button <?= sp_writes_frozen() || !$items ? 'disabled' : '' ?>>Apply to selected</button>
</footer></form>
<p>Restore uses the selected backup to recover missing files or rows only. Existing data and quarantine status stay unchanged. Back up both the resources table and its documents to cover names and contents. Restore missing resource rows first.</p>
<small>Server-local copies · 10 MB per item · 10,000 rows per table · identical copies share a version. Keep a separate off-site backup.</small>
</main></body></html>
