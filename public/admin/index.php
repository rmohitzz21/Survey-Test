<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * Admin / Master Admin — /admin
 * Lookup an inquiry by ID (full or short): view, edit, update due, clear overdue.
 * Permanent delete stays Master Admin only.
 */
require_once SP_ROOT . '/includes/auth.php';
require_utility_admin('../login.php');
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

function h($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** App stores dates as '01 Sep 2026'; forms use Y-m-d. */
function admin_to_stored(string $v): string {
    $v = trim($v);
    if ($v === '') return 'TBD';
    $ts = strtotime($v);
    return $ts ? date('d M Y', $ts) : $v;
}
function admin_to_input(?string $v): string {
    if (!$v || strcasecmp(trim($v), 'TBD') === 0) return '';
    $ts = strtotime($v);
    return $ts ? date('Y-m-d', $ts) : '';
}

$root = SP_ROOT;
$rawId = trim($_GET['id'] ?? $_POST['id'] ?? '');
$msg   = trim($_GET['msg'] ?? '');
$err   = '';
$inq   = null;
$steps = [];
$history = [];
$id    = '';
$user  = $_SESSION['user'] ?? [];
$byUser = (string)($user['name'] ?? 'Master Admin');
$grantViewer = trim($_GET['viewer'] ?? $_POST['viewer'] ?? '');

// ── Manage Role view-grants (who can view whose data) ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_view_grants') {
    require_csrf();
    $viewer = trim($_POST['viewer'] ?? '');
    $subjects = $_POST['subjects'] ?? [];
    if (!is_array($subjects)) $subjects = [];
    if ($viewer === '') {
        $err = 'Select a viewer user for Manage Role.';
    } else {
        try {
            $approved = $pdo->query(
                "SELECT name FROM accounts WHERE status='approved' AND role<>'Client' ORDER BY name"
            )->fetchAll(PDO::FETCH_COLUMN);
            $ok = array_fill_keys($approved, true);
            if (!isset($ok[$viewer])) {
                $err = 'Viewer must be an approved staff account.';
            } else {
                $clean = [];
                foreach ($subjects as $s) {
                    $s = trim((string)$s);
                    if ($s !== '' && isset($ok[$s]) && strcasecmp($s, $viewer) !== 0) $clean[] = $s;
                }
                save_view_grants($pdo, $viewer, $clean, $byUser);
                header('Location: ?panel=role&viewer=' . urlencode($viewer) . '&msg=' . urlencode(
                    $viewer . ' can now view ' . count($clean) . ' user(s).'
                ));
                exit;
            }
        } catch (Throwable $e) {
            $err = 'Could not save view access: ' . $e->getMessage();
        }
    }
    $grantViewer = $viewer;
}

// Resolve typed id (full SP-…, short 0041, etc.) before any action
if ($rawId !== '') {
    $resolved = resolve_inquiry_id($pdo, $rawId);
    if ($resolved === 'ambiguous') {
        $err = 'Multiple inquiries match "' . $rawId . '". Use the full ID (e.g. SP-2026-041).';
        $rawId = '';
    } elseif ($resolved === null) {
        $err = 'Inquiry "' . $rawId . '" was not found.';
        $rawId = '';
    } else {
        $id = $resolved;
    }
}

// ── POST actions (PRG) ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'save_view_grants') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $postRaw = trim($_POST['id'] ?? '');
    $resolved = $postRaw !== '' ? resolve_inquiry_id($pdo, $postRaw) : null;

    if ($postRaw === '') {
        $err = 'Enter an Inquiry ID.';
    } elseif ($resolved === 'ambiguous') {
        $err = 'Multiple inquiries match "' . $postRaw . '". Use the full ID.';
    } elseif ($resolved === null) {
        $err = 'Inquiry "' . $postRaw . '" was not found.';
    } else {
        $id = $resolved;
        $done = '';

        try {
            if ($action === 'save') {
                $dueDate = admin_to_stored(trim($_POST['due_date'] ?? ''));
                $dueTime = trim($_POST['due_time'] ?? '');
                if ($dueTime !== '' && !preg_match('/^\d{2}:\d{2}$/', $dueTime)) {
                    $err = 'Due time must be HH:MM (24-hour).';
                } else {
                    $pdo->prepare(
                        "UPDATE inquiries SET
                            date=?, inquiry_type=?, client=?, company=?, designation=?,
                            country=?, client_type=?, requirement=?,
                            created_by=?, current_owner=?,
                            due_date=?, due_time=?,
                            stage=?, outcome=?,
                            proposal_value=?, email=?, phone=?, website=?, email_subject=?
                         WHERE id=?"
                    )->execute([
                        admin_to_stored(trim($_POST['date'] ?? '')),
                        in_array($_POST['inquiry_type'] ?? '', ['Client Project', 'Internal Usage'], true)
                            ? $_POST['inquiry_type'] : 'Client Project',
                        trim($_POST['client'] ?? ''),
                        trim($_POST['company'] ?? ''),
                        trim($_POST['designation'] ?? '') ?: null,
                        trim($_POST['country'] ?? '') ?: 'India',
                        trim($_POST['client_type'] ?? '') ?: 'New',
                        trim($_POST['requirement'] ?? ''),
                        trim($_POST['created_by'] ?? ''),
                        trim($_POST['current_owner'] ?? ''),
                        $dueDate,
                        $dueTime !== '' ? $dueTime : null,
                        trim($_POST['stage'] ?? ''),
                        trim($_POST['outcome'] ?? ''),
                        trim($_POST['proposal_value'] ?? '') ?: null,
                        trim($_POST['email'] ?? '') ?: null,
                        trim($_POST['phone'] ?? '') ?: null,
                        trim($_POST['website'] ?? '') ?: null,
                        trim($_POST['email_subject'] ?? '') ?: null,
                        $id,
                    ]);

                    // Keep closed_at in sync when stage/outcome move into/out of closed
                    $stage   = trim($_POST['stage'] ?? '');
                    $outcome = trim($_POST['outcome'] ?? '');
                    if (is_closed_inquiry($stage, $outcome)) {
                        $pdo->prepare('UPDATE inquiries SET closed_at=COALESCE(closed_at, ?) WHERE id=?')
                            ->execute([date('Y-m-d H:i:s'), $id]);
                    } else {
                        $pdo->prepare('UPDATE inquiries SET closed_at=NULL WHERE id=?')->execute([$id]);
                    }

                    try {
                        $pdo->prepare(
                            "INSERT INTO stage_history (inquiry_id,stage,outcome,by_user,date,remark)
                             VALUES (?,?,?,?,?,?)"
                        )->execute([
                            $id, $stage, $outcome, $byUser,
                            date('d M Y · H:i'), 'Edited via admin tools',
                        ]);
                    } catch (Throwable $e) { /* optional */ }

                    $done = 'Inquiry ' . $id . ' saved.';
                }
            }

            if ($action === 'update_due' && $err === '') {
                $dueDate = admin_to_stored(trim($_POST['due_date'] ?? ''));
                $dueTime = trim($_POST['due_time'] ?? '');
                if ($dueTime !== '' && !preg_match('/^\d{2}:\d{2}$/', $dueTime)) {
                    $err = 'Due time must be HH:MM (24-hour).';
                } else {
                    $pdo->prepare('UPDATE inquiries SET due_date=?, due_time=? WHERE id=?')->execute([
                        $dueDate,
                        $dueTime !== '' ? $dueTime : null,
                        $id,
                    ]);
                    try {
                        $cur = $pdo->prepare('SELECT stage, outcome FROM inquiries WHERE id=?');
                        $cur->execute([$id]);
                        $row = $cur->fetch() ?: ['stage' => '', 'outcome' => ''];
                        $pdo->prepare(
                            "INSERT INTO stage_history (inquiry_id,stage,outcome,by_user,date,remark)
                             VALUES (?,?,?,?,?,?)"
                        )->execute([
                            $id, $row['stage'] ?? '', $row['outcome'] ?? '', $byUser,
                            date('d M Y · H:i'),
                            'Due updated to ' . $dueDate . ($dueTime !== '' ? ' · ' . $dueTime : ''),
                        ]);
                    } catch (Throwable $e) { /* optional */ }

                    $done = 'Due date for ' . $id . ' updated to ' . $dueDate
                        . ($dueTime !== '' ? ' · ' . $dueTime : '') . '.';
                }
            }

            if ($action === 'clear_overdue' && $err === '') {
                clear_inquiry_overdue($pdo, $id, $byUser);
                $done = 'Inquiry ' . $id . ' marked closed — no longer overdue.';
            }

            if ($action === 'delete' && $err === '') {
                if (!is_master_admin()) {
                    $err = 'Only Master Admin can permanently delete an inquiry.';
                } elseif (($_POST['confirm_delete'] ?? '') !== 'DELETE') {
                    $err = 'Type DELETE to confirm permanent removal.';
                } else {
                    delete_inquiry_cascade($pdo, $id, $root);
                    header('Location: ?msg=' . urlencode('Inquiry ' . $id . ' permanently deleted.'));
                    exit;
                }
            }
        } catch (Throwable $e) {
            $err = 'Action failed: ' . $e->getMessage();
        }

        if ($done !== '' && $err === '') {
            header('Location: ?panel=tools&id=' . urlencode($id) . '&msg=' . urlencode($done));
            exit;
        }
    }
}

// ── Load inquiry ─────────────────────────────────────────────────────────────
if ($id !== '' && $err === '') {
    $s = $pdo->prepare('SELECT * FROM inquiries WHERE id=?');
    $s->execute([$id]);
    $inq = $s->fetch();
    if (!$inq) {
        $err = 'Inquiry "' . $id . '" was not found.';
        $id = '';
    } else {
        $st = $pdo->prepare(
            'SELECT id, assigned_to, assigned_by, instruction, due, status, created_at
             FROM inquiry_steps WHERE inquiry_id=? ORDER BY id ASC'
        );
        $st->execute([$inq['id']]);
        $steps = $st->fetchAll();

        try {
            $hi = $pdo->prepare(
                'SELECT stage, outcome, by_user, date, remark
                 FROM stage_history WHERE inquiry_id=? ORDER BY id DESC LIMIT 20'
            );
            $hi->execute([$inq['id']]);
            $history = $hi->fetchAll();
        } catch (Throwable $e) {
            $history = [];
        }
    }
}

$owners = $pdo->query(
    "SELECT name FROM accounts WHERE status='approved' AND role <> 'Client' ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);
$stages = $pdo->query("SELECT DISTINCT stage FROM inquiries WHERE stage IS NOT NULL AND stage<>'' ORDER BY stage")
    ->fetchAll(PDO::FETCH_COLUMN);
$outcomes = $pdo->query("SELECT DISTINCT outcome FROM inquiries WHERE outcome IS NOT NULL AND outcome<>'' ORDER BY outcome")
    ->fetchAll(PDO::FETCH_COLUMN);

// Dashboard lists (open / overdue) for quick pick
$openCount = 0;
$overdueCount = 0;
$closedCount = 0;
$overdueList = [];
$recentList = [];
try {
    $all = $pdo->query(
        "SELECT id, client, company, due_date, due_time, stage, outcome, current_owner, email_subject, created_at
         FROM inquiries ORDER BY created_at DESC"
    )->fetchAll();
    $recentList = array_slice($all, 0, 10);
    foreach ($all as $r) {
        if (is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? '')) { $closedCount++; continue; }
        $openCount++;
        $dueTs = due_ts($r['due_date'] ?? null, $r['due_time'] ?? null);
        if ($dueTs !== null && $dueTs < time()) {
            $overdueCount++;
            $overdueList[] = $r + ['_due_ts' => $dueTs];
        }
    }
    usort($overdueList, fn($a, $b) => ($a['_due_ts'] ?? 0) <=> ($b['_due_ts'] ?? 0));
    $overdueList = array_slice($overdueList, 0, 12);
} catch (Throwable $e) {
    /* empty dashboard lists if query fails */
}

$csrf = csrf_token();
$isOverdue = false;
if ($inq) {
    $closed = is_closed_inquiry($inq['stage'] ?? '', $inq['outcome'] ?? '');
    $dueTs  = $closed ? null : due_ts($inq['due_date'] ?? null, $inq['due_time'] ?? null);
    $isOverdue = $dueTs !== null && $dueTs < time();
}
$searchValue = $inq['id'] ?? $rawId;

$staffAccounts = $pdo->query(
    "SELECT name, role FROM accounts WHERE status='approved' AND role<>'Client' ORDER BY name"
)->fetchAll();
$viewGrantsMap = load_view_grants_map($pdo);
if ($grantViewer === '' && $staffAccounts) {
    $grantViewer = (string)$staffAccounts[0]['name'];
}
$grantSelected = $viewGrantsMap[$grantViewer] ?? [];

$panelParam = strtolower(trim($_GET['panel'] ?? ''));
if (!in_array($panelParam, ['live', 'role', 'tools'], true)) {
    if ($inq) $panelParam = 'tools';
    elseif ($grantViewer !== '' && isset($_GET['viewer'])) $panelParam = 'role';
    else $panelParam = 'live';
}

$bootOverdue = array_map(static function ($r) {
    return [
        'id' => $r['id'],
        'short' => short_inquiry_id($r['id']),
        'client' => $r['client'] ?? '',
        'company' => $r['company'] ?? '',
        'due_date' => $r['due_date'] ?? '',
        'due_time' => $r['due_time'] ?? '',
        'current_owner' => $r['current_owner'] ?? '',
        'email_subject' => $r['email_subject'] ?? '',
    ];
}, $overdueList);
$bootRecent = array_map(static function ($r) {
    return [
        'id' => $r['id'],
        'short' => short_inquiry_id($r['id']),
        'client' => $r['client'] ?? '',
        'stage' => $r['stage'] ?? '',
        'outcome' => $r['outcome'] ?? '',
        'email_subject' => $r['email_subject'] ?? '',
        'created_at' => $r['created_at'] ?? '',
        'closed' => is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? ''),
    ];
}, $recentList);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $controlPrefix = '../'; require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · Real-time Dashboard · Survey Pacific</title>
<script>
  try {
    document.documentElement.classList.toggle('dark-mode', localStorage.getItem('sp_theme') === 'dark');
  } catch {} // Keep the light default if browser storage is disabled.
</script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="preconnect" href="https://cdn.jsdelivr.net">
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
<style>
  :root{
    color-scheme:light;
    --ink:#172B3A; --muted:#667085; --line:#E4E7EC; --soft:#F4F6F8;
    --blue:#105FD7; --blue-dim:#EAF2FF; --ok:#067647; --warn:#924B0A; --danger:#B42318;
    --panel:#fff; --input:#fff; --hover:#F6F8FB; --secondary:#344054; --brand:#1D3461;
    --success-bg:#ECFDF3; --warning-bg:#FFFAEB; --danger-bg:#FEF3F2; --purple:#6941C6;
    --shadow:0 2px 5px rgba(16,24,40,.04);
  }
  :root.dark-mode{
    color-scheme:dark;
    --ink:#E6EAF0; --muted:#A0ACBE; --line:#2A323D; --soft:#0D1117;
    --blue:#7EB6FF; --blue-dim:#162C4A; --ok:#4ADE80; --warn:#FBBF24; --danger:#F87171;
    --panel:#151B23; --input:#0D1117; --hover:#1B222B; --secondary:#C6CDD8; --brand:#E6EAF0;
    --success-bg:#0F2B20; --warning-bg:#332913; --danger-bg:#34191A; --purple:#B59BFF;
    --shadow:0 2px 6px rgba(0,0,0,.12);
  }
  *{box-sizing:border-box;margin:0;padding:0}
  [x-cloak]{display:none!important}
  body{font-family:Inter,system-ui,-apple-system,sans-serif;background:var(--soft);color:var(--ink);min-height:100vh}
  a{color:var(--blue);text-decoration:none;font-weight:600}
  a:hover{text-decoration:underline}
  .shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:100vh;align-items:stretch}
  .rail{background:var(--panel);position:sticky;top:0;height:100dvh;overflow:auto;color:var(--ink);padding:20px 14px;display:flex;flex-direction:column;gap:18px;border-right:1px solid var(--line);}
  .brand{padding:2px 8px 14px;border-bottom:1px solid var(--line);position:relative}
  .brand-logo{display:flex;align-items:center;gap:7px;color:var(--brand);font-size:15px;font-weight:750;margin-bottom:22px}
  .theme-toggle{position:absolute;right:0;top:-4px;display:grid;place-items:center;width:34px;height:34px;border:1px solid var(--line);border-radius:9px;background:var(--panel);color:var(--secondary);cursor:pointer}
  .theme-toggle:hover{background:var(--hover);color:var(--blue)}
  .theme-toggle svg{width:18px;height:18px}
  :focus-visible{outline:2px solid var(--blue);outline-offset:2px}
  .brand h1{font-size:16px;font-weight:800;margin-top:4px;letter-spacing:-.02em;color:var(--ink);line-height:1.2}
  .brand p{font-size:11px;color:var(--muted);margin-top:4px;line-height:1.3}
  .live-chip{display:inline-flex;align-items:center;gap:7px;margin-top:12px;background:var(--blue-dim);border:1px solid rgba(126,182,255,.35);color:var(--blue);font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:6px 10px;border-radius:999px;line-height:1}
  .pulse{width:7px;height:7px;flex:0 0 7px;border-radius:50%;background:#22C55E;box-shadow:0 0 0 0 rgba(34,197,94,.7);animation:pulse 1.6s infinite}
  @keyframes pulse{0%{box-shadow:0 0 0 0 rgba(34,197,94,.55)}70%{box-shadow:0 0 0 8px rgba(34,197,94,0)}100%{box-shadow:0 0 0 0 rgba(34,197,94,0)}}
  .nav{display:flex;flex-direction:column;gap:6px}
  .nav button{display:flex;align-items:center;gap:10px;width:100%;text-align:left;border:0;background:transparent;color:var(--secondary);font:inherit;font-size:12px;font-weight:700;padding:11px 12px;border-radius:10px;cursor:pointer;line-height:1.2;min-height:42px}
  .nav button:hover{background:var(--hover);color:var(--ink)}
  .nav button.active{background:var(--blue-dim);color:var(--blue)}
  .nav .ico{width:18px;height:18px;flex:0 0 18px;opacity:.9;display:block}
  .rail-foot{margin-top:auto;display:flex;flex-direction:column;gap:10px;padding:8px}
  .rail-foot a{color:var(--secondary);font-size:12px;font-weight:700;line-height:1.2}
  .main{padding:20px 22px 40px;display:flex;flex-direction:column;gap:14px;min-width:0}
  .topbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
  .topbar > div:first-child{min-width:0;flex:1}
  .topbar{margin-bottom:16px}
  .topbar h2{font-size:20px;font-weight:800;letter-spacing:-.02em;color:var(--ink);line-height:1.2}
  .topbar .sub{font-size:12px;color:var(--muted);margin-top:4px;line-height:1.4}
  .clock{font-variant-numeric:tabular-nums;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:10px 14px;min-width:168px;box-shadow:inset 0 1px 0 rgba(255,255,255,.03)}
  .clock .lbl{font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);line-height:1}
  .clock .val{font-size:18px;font-weight:800;margin-top:4px;color:var(--ink);line-height:1.1}
  .clock .ago{font-size:11px;color:var(--muted);margin-top:4px;line-height:1.2}
  .kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
  @media(max-width:1100px){.kpis{grid-template-columns:repeat(3,1fr)}}
  @media(max-width:640px){.kpis{grid-template-columns:1fr 1fr}}
  .kpi{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:16px;min-height:92px;display:flex;flex-direction:column;justify-content:center;position:relative;overflow:hidden;box-shadow:var(--shadow)}
  .kpi::after{content:'';position:absolute;inset:auto -20% -40% auto;width:90px;height:90px;border-radius:50%;opacity:.08;background:currentColor;pointer-events:none}
  .kpi .l{font-size:10px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--muted);line-height:1;position:relative;z-index:1}
  .kpi .n{font-size:28px;font-weight:800;margin-top:8px;line-height:1;font-variant-numeric:tabular-nums;position:relative;z-index:1}
  .kpi.open{color:var(--blue)}.kpi.od{color:var(--danger)}.kpi.cl{color:var(--ok)}.kpi.staff{color:var(--purple)}.kpi.grants{color:var(--warn)}
  .flash{animation:flash .45s ease}
  @keyframes flash{0%{transform:scale(1)}40%{transform:scale(1.04)}100%{transform:scale(1)}}
  .grid-2{display:grid;grid-template-columns:1.25fr .75fr;gap:12px;align-items:stretch}
  @media(max-width:980px){.grid-2{grid-template-columns:1fr}}
  .grid-2 > .card{min-height:100%;display:flex;flex-direction:column}
  .grid-2 > .card > .card-b{flex:1;min-height:0}
  .card{background:var(--panel);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);overflow:hidden}
  .card-h{padding:14px 16px;border-bottom:1px solid var(--line);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;background:rgba(255,255,255,.015);min-height:52px}
  .card-h h3,.card-h h2{font-size:13px;font-weight:800;color:var(--ink);line-height:1.2;margin:0}
  .card-h .note{font-size:11px;color:var(--muted);line-height:1.2}
  .card-b{padding:14px 16px}
  label.field, .field > label, .card-b > label, .danger-zone > label, .search label, .row label{display:block;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:5px;line-height:1.2}
  input,select,textarea{width:100%;border:1px solid var(--line);border-radius:8px;padding:0 12px;height:40px;font-size:13px;line-height:1.2;color:var(--ink);font-family:inherit;background:var(--input)}
  input[type="checkbox"]{width:16px;height:16px;padding:0;border-radius:4px}
  input::placeholder,textarea::placeholder{color:var(--muted)}
  input:focus,select:focus,textarea:focus{outline:none;border-color:#3B82F6;box-shadow:0 0 0 3px rgba(59,130,246,.2)}
  textarea{height:auto;min-height:90px;padding:10px 12px;resize:vertical}
  option{background:var(--panel);color:var(--ink)}
  .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;align-items:end}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid transparent;border-radius:8px;padding:0 14px;height:40px;font-size:12px;font-weight:700;line-height:1;cursor:pointer;font-family:inherit;white-space:nowrap;box-sizing:border-box}
  .btn-primary{background:#1268F3;color:#fff;border-color:#1268F3}.btn-primary:hover{background:#0f55d6;border-color:#0f55d6}
  .btn-muted{background:var(--soft);color:var(--secondary);border-color:var(--line)}
  .btn-muted:hover{background:var(--line)}
  .btn-warn{background:var(--warning-bg);color:var(--warn);border-color:var(--line)}
  .btn-danger{background:#B42318;color:#fff;border-color:#B42318}.btn-danger:hover{background:#912018;border-color:#912018}
  .btn:disabled{opacity:.55;cursor:not-allowed}
  .btn-sm{height:32px;padding:0 10px;font-size:11px}
  .ok{background:var(--success-bg);border:1px solid var(--line);color:var(--ok);border-radius:10px;padding:12px 14px;font-size:13px;font-weight:600}
  .bad{background:var(--danger-bg);border:1px solid var(--line);color:var(--danger);border-radius:10px;padding:12px 14px;font-size:13px;font-weight:600}
  .badge{display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;padding:3px 8px;border-radius:999px;line-height:1;min-height:20px}
  .badge-od{background:var(--danger-bg);color:var(--danger)}.badge-ok{background:var(--success-bg);color:var(--ok)}
  .meta{font-size:12px;color:var(--muted);line-height:1.5}
  .kv{display:grid;grid-template-columns:140px minmax(0,1fr);gap:8px 12px;font-size:12px;align-items:start}
  .kv b{color:var(--muted);font-weight:700;padding-top:1px}.kv span{color:var(--ink);font-weight:600;word-break:break-word}
  table{width:100%;border-collapse:collapse;font-size:12px;table-layout:fixed}
  th{text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);padding:10px 10px;border-bottom:2px solid var(--line);white-space:nowrap}
  td{padding:10px 10px;border-bottom:1px solid var(--line);vertical-align:middle;color:var(--secondary);overflow:hidden;text-overflow:ellipsis}
  td.num, th.num{text-align:right;font-variant-numeric:tabular-nums}
  tr.clickable{cursor:pointer}tr.clickable:hover td{background:var(--hover)}
  .actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:14px}
  .danger-zone{border:1px solid var(--line);background:var(--danger-bg);border-radius:10px;padding:14px}
  .hint{font-size:11px;color:var(--muted);margin-top:10px;line-height:1.45}
  .search{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}
  .search > div{flex:1;min-width:200px}
  .search .btn{flex:0 0 auto}
  .id-chip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:800;color:var(--blue)}
  .quiet{color:var(--muted);font-size:11px;font-weight:600}
  .pill{display:inline-flex;align-items:center;justify-content:center;gap:4px;font-size:10px;font-weight:800;background:var(--blue-dim);color:var(--blue);border-radius:999px;padding:0 10px;border:1px solid var(--line);height:28px;line-height:1;white-space:nowrap}
  .role-layout{display:grid;grid-template-columns:minmax(245px,29%) minmax(0,1fr);gap:12px;align-items:stretch}
  @media(max-width:860px){.role-layout{grid-template-columns:1fr}}
  .role-layout > .card{display:flex;flex-direction:column;min-height:400px;max-height:max(460px,calc(100dvh - 130px))}
  .role-layout > .card > .card-b{flex:1;display:flex;flex-direction:column;min-height:0}
  .viewer-list{flex:1;min-height:0;overflow:auto;display:flex;flex-direction:column;gap:8px;padding-right:2px}
  .viewer-btn{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;text-align:left;border:1px solid var(--line);background:var(--input);border-radius:10px;padding:12px;cursor:pointer;font:inherit;color:var(--ink);min-height:56px}
  .viewer-btn:hover{border-color:#3B82F6;background:var(--hover)}
  .viewer-btn.active{border-color:#3B82F6;background:var(--blue-dim);box-shadow:inset 3px 0 0 var(--blue)}
  .viewer-btn .name{font-size:13px;font-weight:700;color:var(--ink);line-height:1.2}
  .viewer-btn .role{font-size:10px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;margin-top:3px;line-height:1.2}
  .viewer-btn .count{font-size:10px;font-weight:800;background:var(--panel);border:1px solid var(--line);border-radius:999px;padding:0 8px;height:22px;display:inline-flex;align-items:center;justify-content:center;color:var(--blue);flex:0 0 auto;line-height:1}
  .checks{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:8px;flex:1;align-content:start;max-height:none;overflow:auto;padding:2px 0}
  .check{display:flex;align-items:center;gap:10px;font-size:12px;font-weight:600;color:var(--secondary);background:var(--input);border:1px solid var(--line);border-radius:10px;padding:12px;cursor:pointer;margin:0;text-transform:none;letter-spacing:normal;min-height:48px;line-height:1.25;box-sizing:border-box}
  .check:hover{border-color:#3B82F6}.check.on{background:var(--blue-dim);border-color:#3B82F6;color:var(--ink)}
  .check input{width:16px;height:16px;margin:0;flex:0 0 16px;accent-color:var(--blue)}
  .check > span{display:flex;flex-direction:column;gap:2px;min-width:0}
  .check .quiet{display:inline;text-transform:uppercase;letter-spacing:.04em;font-size:10px}
  .toolbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
  .toolbar input{width:240px;max-width:100%;flex:0 1 240px}
  .toolbar .btn{flex:0 0 auto}
  .empty{padding:28px 12px;text-align:center;color:var(--muted);font-size:13px}
  .refreshing{opacity:.7}
  ::-webkit-scrollbar{width:8px;height:8px}
  ::-webkit-scrollbar-track{background:transparent}
  ::-webkit-scrollbar-thumb{background:var(--line);border-radius:8px}
  ::-webkit-scrollbar-thumb:hover{background:var(--muted)}
  .viewer-btn .name,.check strong{overflow-wrap:anywhere}
  .viewer-btn{flex-shrink:0}
  .rail-foot{border-top:1px solid var(--line);padding-top:16px}
  @media(max-width:900px){
    .shell{grid-template-columns:minmax(0,1fr)}
    .rail{position:static;height:auto;gap:12px;padding:14px;border:0;border-bottom:1px solid var(--line)}
    .brand{padding:0;border:0}
    .brand-logo{margin:0}
    .brand h1,.brand p,.live-chip{display:none}
    .nav{flex-direction:row;margin-top:4px}
    .nav button{justify-content:center;text-align:center;padding:8px 4px;gap:5px;font-size:12px}
    .rail-foot{flex-direction:row;justify-content:space-between;padding:0 4px;border:0}
    .main{padding:16px 12px 32px}
    .role-layout{grid-template-columns:minmax(0,1fr)}
    .role-layout > .card{min-height:0;max-height:none}
    .viewer-list{max-height:240px}
    .checks{max-height:55vh}
    .toolbar input{flex:1 0 100%}
    .search > div{min-width:min(100%,200px)}
  }
  @media(max-width:520px){
    .nav .ico{display:none}
    .topbar h2{font-size:17px}
    .card-b,.card-h{padding:12px}
    .kv{grid-template-columns:100px minmax(0,1fr)}
    .toolbar .btn{flex:1 0 auto}
  }
</style>
</head>
<body>
<div class="shell" x-data="adminDash()" x-cloak>
  <aside class="rail">
    <div class="brand">
      <div class="brand-logo">
        <svg width="26" height="26" viewBox="0 0 52 52" fill="none" aria-hidden="true"><circle cx="26" cy="26" r="22" stroke="currentColor" stroke-width="3.2"/><circle cx="26" cy="26" r="9" fill="currentColor"/></svg>
        Survey Pacific
      </div>
      <button class="theme-toggle" type="button" @click="toggleDarkMode()"
              :aria-label="darkMode ? 'Switch to light mode' : 'Switch to dark mode'"
              :title="darkMode ? 'Switch to light mode' : 'Switch to dark mode'">
        <svg x-show="!darkMode" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
        </svg>
        <svg x-show="darkMode" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      </button>
      <h1>Admin Control</h1>
      <p><?= h(($user['role'] ?? 'Admin')) ?> · <?= h($byUser) ?></p>
      <div class="live-chip"><span class="pulse"></span> Live · <span x-text="clock"></span></div>
    </div>
    <nav class="nav">
      <button type="button" :class="panel==='live' && 'active'" @click="setPanel('live')">
        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/></svg>
        Live Dashboard
      </button>
      <button type="button" :class="panel==='role' && 'active'" @click="setPanel('role')">
        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Manage Role
      </button>
      <button type="button" :class="panel==='tools' && 'active'" @click="setPanel('tools')">
        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        Inquiry Tools
      </button>
    </nav>
    <div class="rail-foot">
      <a href="../index.php">← Back to App</a>
      <a href="../api/logout.php">Sign out</a>
    </div>
  </aside>

  <main class="main">
    <?php if ($msg): ?><div class="ok"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="bad"><?= h($err) ?></div><?php endif; ?>
    <template x-if="flashOk"><div class="ok" x-text="flashOk"></div></template>
    <template x-if="flashErr"><div class="bad" x-text="flashErr"></div></template>

    <!-- ═══ LIVE DASHBOARD ═══ -->
    <section x-show="panel==='live'" x-cloak>
      <div class="topbar">
        <div>
          <h2>Real-time Dashboard</h2>
          <div class="sub">Auto-refreshes every 20s · overdue &amp; open load live from the database</div>
        </div>
        <div class="clock">
          <div class="lbl">Server snapshot</div>
          <div class="val" x-text="clock"></div>
          <div class="ago" x-text="lastRefreshLabel"></div>
        </div>
      </div>

      <div class="kpis" :class="refreshing && 'refreshing'">
        <div class="kpi open" :class="tickFlash && 'flash'"><div class="l">Open</div><div class="n" x-text="stats.open"></div></div>
        <div class="kpi od" :class="tickFlash && 'flash'"><div class="l">Overdue</div><div class="n" x-text="stats.overdue"></div></div>
        <div class="kpi cl"><div class="l">Closed</div><div class="n" x-text="stats.closed"></div></div>
        <div class="kpi staff"><div class="l">Staff</div><div class="n" x-text="stats.staff"></div></div>
        <div class="kpi grants"><div class="l">Role viewers</div><div class="n" x-text="stats.grant_viewers"></div></div>
      </div>

      <div class="grid-2" style="margin-top:12px">
        <div class="card">
          <div class="card-h">
            <h3>Overdue now</h3>
            <button type="button" class="btn btn-muted btn-sm" @click="refresh(true)" :disabled="refreshing">Refresh</button>
          </div>
          <div class="card-b" style="overflow-x:auto;padding-top:4px">
            <template x-if="!stats.overdue_list.length"><div class="empty">No overdue inquiries 🎉</div></template>
            <table x-show="stats.overdue_list.length">
              <thead><tr><th>ID</th><th>Client</th><th>Due</th><th>Owner</th><th>Subject</th></tr></thead>
              <tbody>
                <template x-for="r in stats.overdue_list" :key="r.id">
                  <tr class="clickable" @click="openInquiry(r.id)">
                    <td><span class="id-chip" x-text="r.short" :title="r.id"></span></td>
                    <td>
                      <div x-text="r.client" style="font-weight:700;color:var(--ink)"></div>
                      <div class="quiet" x-show="r.company" x-text="r.company"></div>
                    </td>
                    <td><span x-text="r.due_date"></span> <span x-show="r.due_time" x-text="'· '+r.due_time"></span></td>
                    <td x-text="r.current_owner"></td>
                    <td x-text="r.email_subject"></td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-h"><h3>Load by owner</h3><span class="note">Open / overdue</span></div>
          <div class="card-b" style="overflow-x:auto;padding-top:4px">
            <template x-if="!stats.by_owner.length"><div class="empty">No owner data yet</div></template>
            <table x-show="stats.by_owner.length">
              <thead><tr><th>Owner</th><th class="num">Open</th><th class="num">Overdue</th></tr></thead>
              <tbody>
                <template x-for="o in stats.by_owner" :key="o.name">
                  <tr>
                    <td x-text="o.name"></td>
                    <td class="num" x-text="o.open"></td>
                    <td class="num"><span :class="o.overdue>0 ? 'badge badge-od' : 'quiet'" x-text="o.overdue"></span></td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card" style="margin-top:12px">
        <div class="card-h"><h3>Recent activity</h3><span class="note">Latest inquiries</span></div>
        <div class="card-b" style="overflow-x:auto;padding-top:4px">
          <table>
            <thead><tr><th>ID</th><th>Client</th><th>Stage</th><th>Subject</th><th>Created</th></tr></thead>
            <tbody>
              <template x-for="r in stats.recent" :key="r.id">
                <tr class="clickable" @click="openInquiry(r.id)">
                  <td><span class="id-chip" x-text="r.short"></span></td>
                  <td x-text="r.client"></td>
                  <td><span x-text="r.stage"></span> · <span x-text="r.outcome"></span></td>
                  <td x-text="r.email_subject"></td>
                  <td x-text="r.created_at"></td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ═══ MANAGE ROLE ═══ -->
    <section x-show="panel==='role'" x-cloak id="manage-role">
      <div class="topbar">
        <div>
          <h2>Manage Role · View access</h2>
          <div class="sub">Choose a viewer, select whose records they can see, then save view access.</div>
        </div>
        <span class="pill" x-text="selectedCount + ' selected'"></span>
      </div>

      <div class="role-layout">
        <div class="card">
          <div class="card-h"><h3>1 · Viewer</h3><span class="note">Who gets access</span></div>
          <div class="card-b">
            <input type="search" placeholder="Search staff…" x-model="viewerQuery" style="margin-bottom:10px;flex:0 0 auto">
            <div class="viewer-list">
              <template x-for="a in filteredViewers" :key="a.name">
                <button type="button" class="viewer-btn" :class="viewer===a.name && 'active'" @click="selectViewer(a.name)">
                  <span>
                    <div class="name" x-text="a.name"></div>
                    <div class="role" x-text="a.role"></div>
                  </span>
                  <span class="count" x-text="(grantsMap[a.name]||[]).length"></span>
                </button>
              </template>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-h">
            <h3>2 · Users <span x-text="viewer"></span> can view</h3>
            <span class="note">Read-only when viewing others</span>
          </div>
          <div class="card-b">
            <div class="toolbar">
              <input type="search" placeholder="Filter people…" x-model="subjectQuery">
              <button type="button" class="btn btn-muted" @click="selectAllVisible">Select visible</button>
              <button type="button" class="btn btn-muted" @click="clearSelected">Clear</button>
              <button type="button" class="btn btn-primary" @click="saveGrants()" :disabled="saving || !viewer">
                <span x-text="saving ? 'Saving…' : 'Save view access'"></span>
              </button>
            </div>
            <div class="checks">
              <template x-for="a in filteredSubjects" :key="a.name">
                <label class="check" :class="selected.includes(a.name) && 'on'">
                  <input type="checkbox" :value="a.name" :checked="selected.includes(a.name)" @change="toggleSubject(a.name)">
                  <span>
                    <strong style="font-weight:700;color:var(--ink)" x-text="a.name"></strong>
                    <span class="quiet" x-text="a.role"></span>
                  </span>
                </label>
              </template>
            </div>
            <p class="hint">Example: Viewer = HR → tick team members. They get an employee filter in the app. Admins already see everyone.</p>

            <div style="margin-top:16px;border-top:1px solid var(--line);padding-top:14px" x-show="activeGrants.length">
              <div style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:8px">Active grants</div>
              <table>
                <thead><tr><th>Viewer</th><th>Can view</th></tr></thead>
                <tbody>
                  <template x-for="g in activeGrants" :key="g.viewer">
                    <tr class="clickable" @click="selectViewer(g.viewer)">
                      <td><strong x-text="g.viewer"></strong></td>
                      <td x-text="g.subjects.join(', ')"></td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ═══ INQUIRY TOOLS ═══ -->
    <section x-show="panel==='tools'" x-cloak>
      <div class="topbar">
        <div>
          <h2>Inquiry Tools</h2>
          <div class="sub">Lookup by full ID (SP-2026-041) or last 4 digits · edit / due / clear overdue<?= is_master_admin() ? ' / delete' : '' ?></div>
        </div>
      </div>

      <div class="card">
        <div class="card-h"><h3>Find inquiry</h3><span class="note">Opens edit tools below</span></div>
        <div class="card-b">
          <form method="get" class="search">
            <input type="hidden" name="panel" value="tools">
            <div>
              <label>Inquiry ID</label>
              <input type="text" name="id" placeholder="e.g. SP-2026-013 or 0013" value="<?= h($searchValue) ?>" <?= $inq ? '' : 'autofocus' ?> required>
            </div>
            <button class="btn btn-primary" type="submit">View details</button>
          </form>
        </div>
      </div>

  <?php if ($inq): ?>

  <div class="card">
    <div class="card-h">
      <div>
        <h2 title="<?= h($inq['id']) ?>"><?= h(short_inquiry_id($inq['id'])) ?> <span class="quiet"><?= h($inq['id']) ?></span></h2>
        <span><?= h($inq['client'] ?? '') ?><?= !empty($inq['company']) ? ' · ' . h($inq['company']) : '' ?></span>
      </div>
      <div>
        <?php if ($isOverdue): ?>
          <span class="badge badge-od">Overdue</span>
        <?php else: ?>
          <span class="badge badge-ok"><?= is_closed_inquiry($inq['stage'] ?? '', $inq['outcome'] ?? '') ? 'Closed' : 'Not overdue' ?></span>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-b">
      <div class="kv">
        <b>Type</b><span><?= h($inq['inquiry_type'] ?? '') ?></span>
        <b>Stage / Outcome</b><span><?= h($inq['stage'] ?? '') ?> · <?= h($inq['outcome'] ?? '') ?></span>
        <b>Owner</b><span><?= h($inq['current_owner'] ?? '') ?> <span class="meta">(created by <?= h($inq['created_by'] ?? '') ?>)</span></span>
        <b>Due</b><span><?= h($inq['due_date'] ?? 'TBD') ?><?= !empty($inq['due_time']) ? ' · ' . h($inq['due_time']) : '' ?></span>
        <b>Email subject</b><span><?= h($inq['email_subject'] ?? '—') ?></span>
        <b>Created</b><span><?= h($inq['created_at'] ?? $inq['date'] ?? '') ?></span>
        <b>Closed at</b><span><?= h($inq['closed_at'] ?? '—') ?></span>
        <b>Requirement</b><span><?= nl2br(h($inq['requirement'] ?? '')) ?></span>
      </div>
      <div class="actions">
        <a class="btn btn-muted" href="?panel=tools">← Clear selection</a>
        <a class="btn btn-muted" href="../index.php?inq=<?= urlencode($inq['id']) ?>">Open in app</a>
      </div>
    </div>
  </div>

  <!-- Clear overdue / update due -->
  <div class="card">
    <div class="card-h">
      <h3>Due date / overdue</h3>
      <span class="note">Extend the due date, or mark closed so it leaves overdue lists</span>
    </div>
    <div class="card-b">
      <form method="post" class="row" style="align-items:end">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="<?= h($inq['id']) ?>">
        <input type="hidden" name="action" value="update_due">
        <div>
          <label>New due date</label>
          <input type="date" name="due_date" required value="<?= h(admin_to_input($inq['due_date'] ?? '')) ?>">
        </div>
        <div>
          <label>Due time (optional)</label>
          <input type="time" name="due_time" value="<?= h($inq['due_time'] ?? '') ?>">
        </div>
        <div>
          <button class="btn btn-primary" type="submit">Update due</button>
        </div>
      </form>
      <form method="post" class="actions" onsubmit="return confirm('Mark this inquiry as Closed (Inquiry Closed)? It will no longer show as overdue.');">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="<?= h($inq['id']) ?>">
        <input type="hidden" name="action" value="clear_overdue">
        <button class="btn btn-warn" type="submit" <?= !$isOverdue && is_closed_inquiry($inq['stage'] ?? '', $inq['outcome'] ?? '') ? 'disabled title="Already closed"' : '' ?>>Clear overdue → mark closed</button>
      </form>
      <p class="hint">“Update due” keeps the inquiry open with a new deadline. “Mark closed” finishes it (same as Closure in the app) and writes stage history.</p>
    </div>
  </div>

  <!-- Modify -->
  <div class="card">
    <div class="card-h">
      <h3>Modify inquiry</h3>
      <span class="note">Edit core fields, then Save</span>
    </div>
    <div class="card-b">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="<?= h($inq['id']) ?>">
        <input type="hidden" name="action" value="save">

        <div class="row" style="margin-bottom:12px">
          <div>
            <label>Inquiry date</label>
            <input type="date" name="date" value="<?= h(admin_to_input($inq['date'] ?? '')) ?>">
          </div>
          <div>
            <label>Type</label>
            <select name="inquiry_type">
              <option value="Client Project" <?= ($inq['inquiry_type'] ?? '') === 'Client Project' ? 'selected' : '' ?>>Client Project</option>
              <option value="Internal Usage" <?= ($inq['inquiry_type'] ?? '') === 'Internal Usage' ? 'selected' : '' ?>>Internal Usage</option>
            </select>
          </div>
          <div>
            <label>Due date</label>
            <input type="date" name="due_date" value="<?= h(admin_to_input($inq['due_date'] ?? '')) ?>">
          </div>
          <div>
            <label>Due time</label>
            <input type="time" name="due_time" value="<?= h($inq['due_time'] ?? '') ?>">
          </div>
        </div>

        <div class="row" style="margin-bottom:12px">
          <div>
            <label>Client</label>
            <input type="text" name="client" required value="<?= h($inq['client'] ?? '') ?>">
          </div>
          <div>
            <label>Company</label>
            <input type="text" name="company" required value="<?= h($inq['company'] ?? '') ?>">
          </div>
          <div>
            <label>Designation</label>
            <input type="text" name="designation" value="<?= h($inq['designation'] ?? '') ?>">
          </div>
          <div>
            <label>Country</label>
            <input type="text" name="country" value="<?= h($inq['country'] ?? 'India') ?>">
          </div>
        </div>

        <div class="row" style="margin-bottom:12px">
          <div>
            <label>Client type</label>
            <input type="text" name="client_type" value="<?= h($inq['client_type'] ?? 'New') ?>">
          </div>
          <div>
            <label>Created by</label>
            <select name="created_by">
              <?php
              $createdBy = $inq['created_by'] ?? '';
              if ($createdBy !== '' && !in_array($createdBy, $owners, true)) {
                  echo '<option value="' . h($createdBy) . '" selected>' . h($createdBy) . ' (current)</option>';
              }
              foreach ($owners as $o): ?>
                <option value="<?= h($o) ?>" <?= $createdBy === $o ? 'selected' : '' ?>><?= h($o) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Current owner</label>
            <select name="current_owner">
              <?php
              $curOwner = $inq['current_owner'] ?? '';
              if ($curOwner !== '' && !in_array($curOwner, $owners, true)) {
                  echo '<option value="' . h($curOwner) . '" selected>' . h($curOwner) . ' (current)</option>';
              }
              foreach ($owners as $o): ?>
                <option value="<?= h($o) ?>" <?= $curOwner === $o ? 'selected' : '' ?>><?= h($o) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Proposal value</label>
            <input type="text" name="proposal_value" value="<?= h($inq['proposal_value'] ?? '') ?>">
          </div>
        </div>

        <div class="row" style="margin-bottom:12px">
          <div>
            <label>Stage</label>
            <input list="stage-list" name="stage" value="<?= h($inq['stage'] ?? '') ?>">
            <datalist id="stage-list">
              <?php foreach ($stages as $s): ?><option value="<?= h($s) ?>"><?php endforeach; ?>
            </datalist>
          </div>
          <div>
            <label>Outcome</label>
            <input list="outcome-list" name="outcome" value="<?= h($inq['outcome'] ?? '') ?>">
            <datalist id="outcome-list">
              <?php foreach ($outcomes as $o): ?><option value="<?= h($o) ?>"><?php endforeach; ?>
            </datalist>
          </div>
          <div>
            <label>Email</label>
            <input type="email" name="email" value="<?= h($inq['email'] ?? '') ?>">
          </div>
          <div>
            <label>Phone</label>
            <input type="text" name="phone" value="<?= h($inq['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="row" style="margin-bottom:12px">
          <div>
            <label>Website</label>
            <input type="text" name="website" value="<?= h($inq['website'] ?? '') ?>">
          </div>
          <div>
            <label>Email subject</label>
            <input type="text" name="email_subject" value="<?= h($inq['email_subject'] ?? '') ?>">
          </div>
        </div>

        <div style="margin-bottom:12px">
          <label>Requirement</label>
          <textarea name="requirement"><?= h($inq['requirement'] ?? '') ?></textarea>
        </div>

        <button class="btn btn-primary" type="submit">Save changes</button>
      </form>
    </div>
  </div>

  <?php if ($steps): ?>
  <div class="card">
    <div class="card-h"><h3>Tasks / steps</h3><span class="note"><?= count($steps) ?> step(s)</span></div>
    <div class="card-b" style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>By → To</th><th>Due</th><th>Status</th><th>Instruction</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($steps as $st): ?>
          <tr>
            <td><?= (int) $st['id'] ?></td>
            <td><?= h($st['assigned_by'] ?? '') ?> → <?= h($st['assigned_to'] ?? '') ?></td>
            <td><?= h($st['due'] ?? '') ?></td>
            <td><?= h($st['status'] ?? '') ?></td>
            <td><?= h(strlen((string)($st['instruction'] ?? '')) > 80 ? substr((string)$st['instruction'], 0, 77) . '…' : (string)($st['instruction'] ?? '')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($history): ?>
  <div class="card">
    <div class="card-h"><h3>Stage history</h3><span class="note">Latest 20</span></div>
    <div class="card-b" style="overflow-x:auto">
      <table>
        <thead><tr><th>When</th><th>By</th><th>Stage</th><th>Outcome</th><th>Remark</th></tr></thead>
        <tbody>
          <?php foreach ($history as $hi): ?>
          <tr>
            <td><?= h($hi['date'] ?? '') ?></td>
            <td><?= h($hi['by_user'] ?? '') ?></td>
            <td><?= h($hi['stage'] ?? '') ?></td>
            <td><?= h($hi['outcome'] ?? '') ?></td>
            <td><?= h(strlen((string)($hi['remark'] ?? '')) > 60 ? substr((string)$hi['remark'], 0, 57) . '…' : (string)($hi['remark'] ?? '')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Delete (Master Admin only) -->
  <?php if (is_master_admin()): ?>
  <div class="card">
    <div class="card-h"><h3>Delete inquiry</h3><span class="note">Permanent — cannot be undone</span></div>
    <div class="card-b">
      <div class="danger-zone">
        <form method="post" onsubmit="return confirm('Permanently delete <?= h($inq['id']) ?>? This cannot be undone.');">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <input type="hidden" name="id" value="<?= h($inq['id']) ?>">
          <input type="hidden" name="action" value="delete">
          <label>Type DELETE to confirm</label>
          <div class="search" style="margin-top:4px">
            <div><input type="text" name="confirm_delete" placeholder="DELETE" autocomplete="off" required></div>
            <button class="btn btn-danger" type="submit">Delete forever</button>
          </div>
        </form>
        <p class="hint">Removes the inquiry, all steps, attachments, follow-ups, notifications, and history.</p>
      </div>
    </div>
  </div>
  <?php else: ?>
  <div class="card">
    <div class="card-h"><h3>Delete inquiry</h3><span class="note">Master Admin only</span></div>
    <div class="card-b">
      <p class="hint" style="margin:0">Permanent delete is limited to Master Admin. You can still edit, update due, and clear overdue.</p>
    </div>
  </div>
  <?php endif; ?>

  <?php else: ?>
      <div class="card" style="margin-top:12px">
        <div class="card-b"><div class="empty">Search an inquiry ID above to edit, update due, clear overdue<?= is_master_admin() ? ', or delete' : '' ?>.</div></div>
      </div>
  <?php endif; ?>
    </section>
  </main>
</div>

<script>
function adminDash() {
  const staff = <?= json_encode($staffAccounts, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
  const initialGrants = <?= json_encode($viewGrantsMap, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
  const csrf = <?= json_encode($csrf, JSON_HEX_TAG) ?>;
  const bootStats = {
    open: <?= (int)$openCount ?>,
    overdue: <?= (int)$overdueCount ?>,
    closed: <?= (int)$closedCount ?>,
    total: <?= (int)($openCount + $closedCount) ?>,
    staff: <?= (int)count($staffAccounts) ?>,
    grant_viewers: <?= (int)count(array_filter($viewGrantsMap, fn($s) => !empty($s))) ?>,
    overdue_list: <?= json_encode($bootOverdue, JSON_HEX_TAG | JSON_HEX_APOS) ?>,
    recent: <?= json_encode($bootRecent, JSON_HEX_TAG | JSON_HEX_APOS) ?>,
    by_owner: [],
    server_time: null,
  };
  return {
    panel: <?= json_encode($panelParam) ?>,
    darkMode: document.documentElement.classList.contains('dark-mode'),
    toggleDarkMode() {
      this.darkMode = document.documentElement.classList.toggle('dark-mode');
      try { localStorage.setItem('sp_theme', this.darkMode ? 'dark' : 'light'); } catch {}
    },
    clock: '',
    lastRefreshAt: Date.now(),
    refreshing: false,
    tickFlash: false,
    stats: bootStats,
    staff,
    grantsMap: initialGrants,
    viewer: <?= json_encode($grantViewer, JSON_HEX_TAG | JSON_HEX_APOS) ?>,
    selected: <?= json_encode(array_values($grantSelected), JSON_HEX_TAG | JSON_HEX_APOS) ?>,
    viewerQuery: '',
    subjectQuery: '',
    saving: false,
    flashOk: '',
    flashErr: '',
    _timer: null,
    _clock: null,

    get lastRefreshLabel() {
      const sec = Math.max(0, Math.round((Date.now() - this.lastRefreshAt) / 1000));
      return sec < 5 ? 'Updated just now' : 'Updated ' + sec + 's ago';
    },
    get filteredViewers() {
      const q = this.viewerQuery.trim().toLowerCase();
      if (!q) return this.staff;
      return this.staff.filter(a => (a.name + ' ' + a.role).toLowerCase().includes(q));
    },
    get filteredSubjects() {
      const q = this.subjectQuery.trim().toLowerCase();
      return this.staff.filter(a => {
        if (a.name === this.viewer) return false;
        if (!q) return true;
        return (a.name + ' ' + a.role).toLowerCase().includes(q);
      });
    },
    get selectedCount() {
      return this.selected.length;
    },
    get activeGrants() {
      return Object.keys(this.grantsMap)
        .filter(v => (this.grantsMap[v] || []).length)
        .map(v => ({ viewer: v, subjects: this.grantsMap[v] }))
        .sort((a, b) => a.viewer.localeCompare(b.viewer));
    },

    init() {
      this.tickClock();
      this._clock = setInterval(() => this.tickClock(), 1000);
      this.refresh(false);
      this._timer = setInterval(() => this.refresh(false), 20000);
      if (location.hash === '#manage-role') this.setPanel('role');
    },
    tickClock() {
      const d = new Date();
      this.clock = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    },
    setPanel(p) {
      this.panel = p;
      const url = new URL(location.href);
      url.searchParams.set('panel', p);
      history.replaceState({}, '', url);
    },
    openInquiry(id) {
      location.href = '?panel=tools&id=' + encodeURIComponent(id);
    },
    async refresh(manual) {
      if (this.refreshing) return;
      this.refreshing = true;
      try {
        const res = await fetch('../api/admin-dashboard.php', { credentials: 'same-origin' });
        const j = await res.json();
        if (!j.ok) throw new Error(j.message || 'Refresh failed');
        const prevOd = this.stats.overdue;
        this.stats = Object.assign({}, this.stats, j.data);
        this.lastRefreshAt = Date.now();
        if (manual || prevOd !== this.stats.overdue) {
          this.tickFlash = true;
          setTimeout(() => { this.tickFlash = false; }, 500);
        }
      } catch (e) {
        if (manual) {
          this.flashErr = e.message || 'Could not refresh dashboard';
          setTimeout(() => { this.flashErr = ''; }, 4000);
        }
      } finally {
        this.refreshing = false;
      }
    },
    selectViewer(name) {
      this.viewer = name;
      this.selected = [...(this.grantsMap[name] || [])];
      this.subjectQuery = '';
    },
    toggleSubject(name) {
      const i = this.selected.indexOf(name);
      if (i >= 0) this.selected.splice(i, 1);
      else this.selected.push(name);
    },
    selectAllVisible() {
      const names = this.filteredSubjects.map(a => a.name);
      const set = new Set(this.selected);
      names.forEach(n => set.add(n));
      this.selected = [...set];
    },
    clearSelected() {
      this.selected = [];
    },
    async saveGrants() {
      if (!this.viewer || this.saving) return;
      this.saving = true;
      this.flashOk = '';
      this.flashErr = '';
      try {
        const res = await fetch('../api/accounts.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrf,
          },
          body: JSON.stringify({
            action: 'save_view_grants',
            viewer: this.viewer,
            subjects: this.selected,
            csrf,
          }),
        });
        const j = await res.json();
        if (!j.ok) throw new Error(j.message || 'Save failed');
        this.grantsMap = j.data || this.grantsMap;
        this.grantsMap[this.viewer] = [...this.selected];
        this.stats.grant_viewers = Object.keys(this.grantsMap).filter(v => (this.grantsMap[v] || []).length).length;
        this.flashOk = j.message || 'View access saved.';
        setTimeout(() => { this.flashOk = ''; }, 4000);
      } catch (e) {
        this.flashErr = e.message || 'Could not save view access';
        setTimeout(() => { this.flashErr = ''; }, 5000);
      } finally {
        this.saving = false;
      }
    },
  };
}
</script>
</body>
</html>
