<?php
/**
 * Deploy smoke: DB grants table + schema + file presence.
 * Usage: C:\xampp\php\php.exe tests/_smoke-deploy-check.php
 */
$root = dirname(__DIR__);
require $root . '/includes/db.php';
require $root . '/includes/functions.php';
require $root . '/includes/schema-update.php';

$fail = 0;
function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

echo "deploy-smoke\n";
echo 'DB=' . DB_NAME . ' @ ' . DB_HOST . "\n";

$required = [
    'admin/index.php',
    'api/admin-dashboard.php',
    'api/accounts.php',
    'api/inquiry.php',
    'api/inquiries.php',
    'includes/functions.php',
    'includes/auth.php',
    'includes/schema-update.php',
    'index.php',
    'manage-user.php',
    'migrate.php',
];
foreach ($required as $rel) {
    $p = $root . '/' . $rel;
    if (is_file($p)) ok("file $rel");
    else bad("missing $rel");
}

$needles = [
    'admin/index.php' => ['Manage Role', 'adminDash', 'save_view_grants', 'dark-mode'],
    'api/accounts.php' => ['save_view_grants', 'view_grants_map'],
    'api/admin-dashboard.php' => ['Live admin dashboard', 'overdue_list', 'grant_viewers'],
    'includes/functions.php' => ['ensure_user_view_grants_table', 'view_grant_subjects', 'save_view_grants'],
    'includes/schema-update.php' => ['user_view_grants'],
    'index.php' => ['viewGrantSubjects', 'admin/?panel=role'],
];
foreach ($needles as $rel => $list) {
    $txt = file_get_contents($root . '/' . $rel);
    foreach ($list as $n) {
        if (str_contains($txt, $n)) ok("$rel contains $n");
        else bad("$rel missing $n");
    }
}

try {
    $exists = (bool)$pdo->query("SHOW TABLES LIKE 'user_view_grants'")->fetchColumn();
    if (!$exists) {
        ensure_user_view_grants_table($pdo);
        $exists = (bool)$pdo->query("SHOW TABLES LIKE 'user_view_grants'")->fetchColumn();
    }
    if ($exists) ok('user_view_grants table exists');
    else bad('user_view_grants table missing after ensure');

    $cols = $pdo->query('DESCRIBE user_view_grants')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['id', 'viewer_name', 'subject_name', 'granted_by', 'created_at'] as $c) {
        if (in_array($c, $cols, true)) ok("column $c");
        else bad("column $c missing");
    }

    save_view_grants($pdo, '__smoke_viewer__', ['Admin', '__smoke_viewer__', 'Admin'], 'smoke');
    $subs = view_grant_subjects($pdo, '__smoke_viewer__');
    if ($subs === ['Admin']) ok('save_view_grants unique + drop self');
    else bad('save_view_grants unexpected: ' . json_encode($subs));

    $map = load_view_grants_map($pdo);
    if (!empty($map['__smoke_viewer__']) && in_array('Admin', $map['__smoke_viewer__'], true)) {
        ok('load_view_grants_map');
    } else {
        bad('load_view_grants_map');
    }

    save_view_grants($pdo, '__smoke_viewer__', [], 'smoke');
    if (view_grant_subjects($pdo, '__smoke_viewer__') === []) ok('clear grants');
    else bad('clear grants failed');

    $results = sp_run_schema_update($pdo);
    $hit = false;
    $errs = 0;
    foreach ($results as [$t, $m]) {
        if (stripos($m, 'user_view_grants') !== false) {
            $hit = true;
            ok("schema-update: $m");
        }
        if ($t === 'err') {
            $errs++;
            bad("schema err: $m");
        }
    }
    if (!$hit) bad('schema-update did not mention user_view_grants');
    if ($errs === 0) ok('schema-update has no errors');
} catch (Throwable $e) {
    bad('DB/runtime: ' . $e->getMessage());
}

echo $fail ? "\nFAILED ($fail)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
