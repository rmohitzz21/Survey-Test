<?php
require_once dirname(__DIR__, 2) . '/app/Bootstrap/paths.php';
/**
 * Live DB migrate — Project Category only.
 *
 * After uploading code to live:
 *   1. Unlock Maintain
 *   2. Open:  https://your-domain.com/maintain/migrate-project-category.php
 *   3. Type UPDATE → Run
 *
 * Adds:
 *   - inquiries.project_category column
 *   - project_categories table (seeds Online, Offline)
 *
 * Safe to re-run. Does not delete inquiry data.
 * Full schema: update-live-db.php · SQL-only: live-db-project-category.sql
 */
require_once SP_ROOT . '/includes/maintain.php';
maintenance_session_start();
require_master_unlock();
require_once SP_ROOT . '/includes/db.php';

$csrf = csrf_token();
$ran  = false;
$results = [];
$error = '';

function sp_pc_migrate(PDO $pdo): array {
    $results = [];

    // Column on inquiries
    try {
        $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='project_category'");
        $check->execute();
        if ((int)$check->fetchColumn() > 0) {
            $results[] = ['skip', 'inquiries.project_category — already exists, skipped'];
        } else {
            $pdo->exec("ALTER TABLE inquiries ADD COLUMN project_category VARCHAR(100) NULL AFTER inquiry_type");
            $results[] = ['ok', 'inquiries.project_category — added ✓'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'inquiries.project_category — ERROR: '.$e->getMessage()];
    }

    // Catalog table
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            is_default TINYINT(1)   NOT NULL DEFAULT 0,
            created_by VARCHAR(100) NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_category_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $results[] = ['ok', 'project_categories — table ready ✓'];
    } catch (Exception $e) {
        $results[] = ['err', 'project_categories — ERROR: '.$e->getMessage()];
    }

    // Seed Online / Offline
    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM project_categories")->fetchColumn();
        if ($n === 0) {
            $pdo->exec("INSERT INTO project_categories (name, is_default, created_by) VALUES
                ('Online', 1, 'system'), ('Offline', 1, 'system')");
            $results[] = ['ok', 'project_categories — seeded Online, Offline ✓'];
        } else {
            foreach (['Online', 'Offline'] as $def) {
                $chk = $pdo->prepare("SELECT id FROM project_categories WHERE LOWER(TRIM(name))=LOWER(?)");
                $chk->execute([$def]);
                if (!$chk->fetch()) {
                    $pdo->prepare("INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)")
                        ->execute([$def, 1, 'system']);
                    $results[] = ['ok', "project_categories — added missing default “{$def}” ✓"];
                }
            }
            $results[] = ['skip', 'project_categories — already has rows, defaults ensured'];
        }
    } catch (Exception $e) {
        $results[] = ['err', 'project_categories seed — ERROR: '.$e->getMessage()];
    }

    return $results;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['confirm'] ?? '') !== 'UPDATE') {
        $error = 'Type UPDATE in the confirm box to run the migration.';
    } else {
        $results = sp_pc_migrate($pdo);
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
<?php $controlPrefix = '../'; require SP_ROOT . '/includes/readonly-controls.php'; ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Migrate Project Category — Survey Pacific</title>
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
      <h1>Migrate — Project Category</h1>
      <p>Maintain · safe to re-run</p>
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
          Project Category migrate finished<?= $errN ? ' with errors — check the list below.' : '.' ?>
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
          <a href="./">Maintain</a> · <a href="../index.php">← Open app</a>
          <a href="update-live-db.php">Full schema update</a>
          <a href="migrate-project-category.php">Run again</a>
        </div>
      <?php else: ?>
        <div class="warn">
          This adds <strong>inquiries.project_category</strong> and the <strong>project_categories</strong> table
          (seeds <strong>Online</strong> / <strong>Offline</strong>). It does not wipe existing inquiries.
          SQL-only option: <code>live-db-project-category.sql</code> in phpMyAdmin.
          <?= (DB_NAME === 'sp_work' || DB_NAME === 'survevap_uat')
              ? 'You are currently on a non-production DB name — double-check before continuing.'
              : '' ?>
        </div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <label>Type UPDATE to confirm</label>
          <input type="text" name="confirm" placeholder="UPDATE" autocomplete="off" required>
          <button class="btn btn-go" type="submit">Migrate Project Category</button>
        </form>
        <div class="nav">
          <a href="./">Maintain</a> · <a href="../index.php">← Cancel / app</a>
          <a href="update-live-db.php">Full schema update</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>
