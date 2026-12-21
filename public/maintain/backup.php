<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';
if (!maintenance_can_control($pdo)) sp_utility_forbidden('System owner');
require_once SP_ROOT . '/includes/project-backup.php';
$nonce = base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Referrer-Policy: no-referrer');
$version = is_string($_GET['version'] ?? null) ? $_GET['version'] : '';
$message = $_SESSION['backup_notice'] ?? '';
unset($_SESSION['backup_notice']);
$error = '';
$entries = $versions = [];
$h = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
try {
    $backup = new ProjectBackup($pdo, SP_ROOT, $_SERVER['DOCUMENT_ROOT'] ?? '');
    $versions = $backup->versions();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $error = maintenance_check_password(is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if (!$error) {
            if (($_POST['version'] ?? null) !== $version) throw new DomainException('Backup selection changed.');
            $selected = json_decode((string)($_POST['selection'] ?? ''), true);
            if (!is_array($selected)) throw new DomainException('Select items first.');
            $_SESSION['backup_notice'] = $backup->run($version, (string)($_POST['revision'] ?? ''), $selected);
            sp_system_mode_audit($version ? 'project-recovery' : 'project-backup', 'Maintain', $_SESSION['backup_notice']);
            header('Location: backup.php', true, 303);
            exit;
        }
    }
    $entries = $version === '' ? $backup->inventory() : $backup->manifest($version)['entries'];
} catch (DomainException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    error_log('Project backup: ' . $e->getMessage());
    $error = 'Operation incomplete. Check private storage permissions, free space and server logs. Only verified backups appear here.';
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Project backup and restore · Survey Pacific</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:32px 16px;color:#eff5ff;background:#0b1017;font:15px/1.5 system-ui,sans-serif;color-scheme:dark}
main{max-width:1050px;margin:auto}a{color:#91c6ff}h1{font-size:26px;margin:16px 0 6px}p,small{color:#b9c8dc}
.panel,aside{background:#141e2b;border:1px solid #37485c;border-radius:12px;padding:15px;margin:14px 0}
section{display:grid;grid-template-columns:3fr 2fr;gap:14px}.tree{max-height:390px;overflow:auto;padding:6px 0}
section>div{min-width:0}summary{cursor:pointer}details details,.tree details>div{margin-left:16px}
label,summary{padding:4px 2px;overflow-wrap:anywhere;cursor:pointer}.tree label{display:block}.tree summary label{display:inline}
label:hover,summary:hover{background:#20344b}input[type=checkbox]{width:16px;height:16px;vertical-align:middle;accent-color:#76b8ff;margin-right:8px}
input,select,button{padding:10px;border:1px solid #465b73;border-radius:7px;font:inherit;background:#0e1722;color:inherit;max-width:100%}
.bar{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.bar b{margin-right:auto}
button{background:#92c9ff;color:#0b1017;font-weight:700;cursor:pointer}button:disabled{opacity:.5}code{overflow-wrap:anywhere}
[role=alert]{color:#ffbe88}[role=status]{color:#8ddfc5}
@media(max-width:700px){section{grid-template-columns:1fr;gap:0}.tree{max-height:265px}.bar>*{width:100%}}
</style></head><body><main>
<a href="./">← Maintain</a>
<h1>Project backup &amp; restore</h1>
<?php if ($message): ?><aside role="status"><?= $h($message) ?></aside><?php endif; ?>
<?php if ($error): ?><aside role="alert"><?= $h($error) ?> <a href="backup.php">Reload</a></aside><?php endif; ?>
<form method="get" class="bar panel">
<label for="source">Source</label>
<select name="version" id="source">
<option value="">Current project</option>
<?php foreach ($versions as $id): ?>
<option value="<?= $h($id) ?>" <?= $version === $id ? 'selected' : '' ?>>Backup · <?= $h($id) ?></option>
<?php endforeach; ?>
</select><button>Load selection</button></form>
<?php if ($entries): ?>
<p><?= $version !== '' ? 'Restore creates a separate recovery folder containing files and MySQL scripts. It never replaces live files or imports into live tables.' : 'Select a folder to include its contents. Each table includes its structure and rows. Choose a saved backup above to restore.' ?></p>
<form method="post" id="operation">
<input type="hidden" name="version" value="<?= $h($version) ?>">
<input type="hidden" name="csrf" value="<?= $h(csrf_token()) ?>">
<input type="hidden" name="revision" value="<?= ProjectBackup::revision($entries) ?>">
<input type="hidden" name="selection" id="selection">
<div class="bar"><b><label><input id="all" type="checkbox">Select All</label></b><output id="count"></output></div>
<section>
<div class="panel"><b><label><input id="allFiles" type="checkbox">Files &amp; folders</label></b><div class="tree" id="files"></div></div>
<div class="panel"><b><label><input id="allTables" type="checkbox">Database tables</label></b><div class="tree" id="tables"></div></div>
</section>
<div class="bar panel">
<b><?= $version ? 'Recovery copy' : 'New backup' ?></b>
<input type="password" name="password" placeholder="Maintenance password" aria-label="Maintenance password" autocomplete="off" required>
<button id="run" disabled><?= $version ? 'Restore selected to recovery folder' : 'Back up selected' ?></button>
</div>
<?php if (sp_writes_frozen()): ?><p>Changes are paused in System Mode.</p><?php endif; ?>
<small>Private server folder · <code><?= $h($backup->location()) ?></code><br>
Excludes Git history, session stores, lock markers, previous backups and symbolic links. Views, triggers and stored routines are outside the table export. Keep a separate off-site copy.</small>
</form>
<script nonce="<?= $nonce ?>">
const entries = <?= json_encode($entries, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const byId = id => document.getElementById(id);
const groups = new Map([['files/',byId('files')],['tables/',byId('tables')]]);
const boxes = [], folders = [];
entries.forEach((entry,i)=>{
  const folder = entry.endsWith('/'), table = entry.startsWith('tables/');
  const path = folder ? entry.slice(0,-1) : entry;
  const slash = path.lastIndexOf('/')+1;
  const parent = groups.get(path.slice(0,slash));
  const label = document.createElement('label'), box = document.createElement('input');
  box.type = 'checkbox'; boxes.push(box);
  const name = path.slice(slash);
  label.append(box,table ? decodeURIComponent(name.slice(0,-4)) : name);
  if (!folder) {parent.append(label);return;}
  const wrap = document.createElement('details'), heading = document.createElement('summary'), children = document.createElement('div');
  heading.append(label);wrap.append(heading,children);parent.append(wrap);
  groups.set(entry,children);folders.push([box,children]);
  box.addEventListener('change',()=>children.querySelectorAll('input').forEach(child=>child.checked=box.checked));
});
const sets = [['all',boxes],['allFiles',[...byId('files').querySelectorAll('input')]],['allTables',[...byId('tables').querySelectorAll('input')]]];
function update(box,items){
  if(!items.length)return;
  const n=items.filter(b=>b.checked).length;
  box.checked=n===items.length;box.indeterminate=n>0 && n<items.length;
}
function refresh(){
  for(let i=folders.length-1;i>=0;i--){
    const [box,children]=folders[i];update(box,[...children.querySelectorAll('input')]);
  }
  sets.forEach(([id,items])=>update(byId(id),items));
  const chosen=boxes.flatMap((box,i)=>box.checked?[i]:[]);
  byId('count').value=chosen.length+' of '+entries.length+' selected';
  byId('selection').value=JSON.stringify(chosen);
  byId('run').disabled=!chosen.length || <?= sp_writes_frozen() ? 'true' : 'false' ?>;
}
sets.forEach(([id,items])=>byId(id).addEventListener('change',e=>items.forEach(b=>b.checked=e.target.checked)));
byId('operation').addEventListener('change',refresh);
byId('operation').addEventListener('submit',()=>{byId('run').disabled=true;byId('run').textContent='Verifying copy…';});
refresh();
</script>
<?php endif; ?>
</main></body></html>
