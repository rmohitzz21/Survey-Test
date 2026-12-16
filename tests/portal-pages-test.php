<?php
declare(strict_types=1);
/**
 * Portal page registry — every registered page must be reachable end to end:
 * entry script, view file, nav link, href map, and an Alpine title.
 * Catches the half-wired page (registry entry with no view, nav link with no
 * entry script) that only shows up as a 500 or a dead sidebar item in the browser.
 */
$root = dirname(__DIR__);
require_once $root . '/app/Bootstrap/paths.php';
require_once $root . '/includes/portal/pages.php';

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "Portal pages\n";

$pages = sp_portal_pages();
$nav   = file_get_contents($root . '/includes/portal/nav.php');
$js    = file_get_contents($root . '/includes/portal/app-script.php');
$hrefs = sp_portal_hrefs();

foreach ($pages as $key => $meta) {
    ok(is_file($root . '/views/' . $meta['view']), "$key: view exists ({$meta['view']})");
    ok(is_file($root . '/public/' . $meta['href']), "$key: entry exists ({$meta['href']})");
    ok(($hrefs[$key] ?? null) === $meta['href'], "$key: in the href map");
    $view = file_get_contents($root . '/views/' . $meta['view']);
    ok(str_contains($view, "view==='$key'"), "$key: view guards on its own key");
}

// Every sidebar button must name a registered page, or it renders href="#".
preg_match_all('/\$navBtn\(\'([a-z]+)\'/', $nav, $m);
foreach (array_unique($m[1]) as $id) {
    ok(isset($pages[$id]), "nav button '$id' is registered");
}

// Topbar heading comes from the Alpine map, not the PHP registry — easy to miss.
preg_match('/get viewTitle\(\)\s*\{.*?\n    \},/s', $js, $vt);
$titleMap = $vt[0] ?? '';
foreach (array_keys($pages) as $key) {
    if ($key === 'inquiries') continue; // handled by the dashboard branch above the map
    ok(str_contains($titleMap, $key . ':'), "viewTitle covers '$key'");
}

// The Data placeholder specifically.
ok(array_key_last($pages) === 'data', 'Data sits last, after Announcements');
$dataView = file_get_contents($root . '/views/data.php');
ok(str_contains($dataView, 'portalDrive()') && str_contains($dataView, 'Upload files'), 'Data view includes file storage');
ok(str_contains($nav, "\$navBtn('data', 'Data', 'database')"), 'Data nav button wired');
ok(str_contains(file_get_contents($root . '/includes/portal/icons.php'), 'id="icon-database"'),
   'database icon sprite exists');

exit($fail ? 1 : 0);
