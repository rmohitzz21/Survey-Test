<?php
/**
 * Project categories add/remove (Admin catalog).
 * Usage: C:\xampp\php\php.exe tests/categories-test.php
 */
$root = dirname(__DIR__);
require $root . '/includes/db.php';
require $root . '/includes/functions.php';

$fail = 0;
function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

echo "categories-test\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    is_default TINYINT(1)   NOT NULL DEFAULT 0,
    created_by VARCHAR(100) NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_category_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

foreach (['Online', 'Offline'] as $def) {
    $chk = $pdo->prepare("SELECT id FROM project_categories WHERE LOWER(TRIM(name))=LOWER(?)");
    $chk->execute([$def]);
    if (!$chk->fetch()) {
        $pdo->prepare("INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)")
            ->execute([$def, 1, 'system']);
    }
}

$tag = 'SmokeCat_' . substr(bin2hex(random_bytes(3)), 0, 6);
$pdo->prepare("DELETE FROM project_categories WHERE name=? OR name LIKE 'SmokeCat_%'")->execute([$tag]);

$pdo->prepare("INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)")
    ->execute([$tag, 0, 'test']);
$id = (int)$pdo->lastInsertId();
if ($id > 0) ok("inserted custom category $tag");
else bad('insert custom failed');

$def = $pdo->query("SELECT id FROM project_categories WHERE is_default=1 LIMIT 1")->fetchColumn();
if ($def) ok('default category present');
else bad('default missing');

// Simulate remove protection: defaults must remain
$before = (int)$pdo->query("SELECT COUNT(*) FROM project_categories WHERE is_default=1")->fetchColumn();
$pdo->prepare("DELETE FROM project_categories WHERE id=? AND is_default=0")->execute([(int)$def]);
$after = (int)$pdo->query("SELECT COUNT(*) FROM project_categories WHERE is_default=1")->fetchColumn();
if ($before === $after) ok('default protected by is_default=0 delete guard');
else bad('default was deleted');

$pdo->prepare("DELETE FROM project_categories WHERE id=? AND is_default=0")->execute([$id]);
$gone = $pdo->prepare("SELECT id FROM project_categories WHERE id=?");
$gone->execute([$id]);
if (!$gone->fetch()) ok('custom category removed');
else bad('custom still present');

$api = file_get_contents($root . '/public/api/categories.php')
    . file_get_contents($root . '/app/Services/CategoryService.php');
$ui  = file_get_contents($root . '/includes/portal/modals.php')
    . file_get_contents($root . '/includes/portal/modals/inquiry-complete-add.php')
    . file_get_contents($root . '/includes/portal/app-script.php');
foreach (['remove', 'Only Admin can remove', 'is_default'] as $n) {
    if (str_contains($api, $n)) ok("api has $n");
    else bad("api missing $n");
}
foreach (['removeProjectCategory', 'Add category', '_catDropOpen', 'aria-label="Remove category"'] as $n) {
    if (str_contains($ui, $n)) ok("ui has $n");
    else bad("ui missing $n");
}
if (!str_contains($ui, 'Remove selected')) ok('ui dropped Remove selected footer');
else bad('ui still has Remove selected footer');

echo $fail ? "\nFAILED ($fail)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
