<?php
/**
 * Every sm:/md:/lg:/xl: class in the markup must resolve to a real rule in one
 * of the stylesheets the page loads. assets/app.css is a purged Tailwind build
 * from 2026-08-04 that can no longer be regenerated (no package.json), so new
 * responsive classes are dead on arrival unless they are added by hand to
 * assets/css/responsive.css. This test is what catches that.
 *
 * Usage: C:\xampp\php\php.exe tests/responsive-test.php
 */
$root = dirname(__DIR__);

$fail = 0;
function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

echo "responsive-test\n";

/* Markup that emits utility classes, and the stylesheets that can satisfy them. */
$markup = [
    'public/login.php',
    'public/reminder.php',
    'includes/portal/nav.php',
    'includes/portal/modals.php',
    'includes/portal/_part_topbar.php',
    'includes/portal/_part_toasts_due.php',
    'views/inquiries.php',
    'views/tasks.php',
    'views/approvals.php',
    'views/reminders.php',
    'views/messages.php',
    'views/calendar.php',
    'views/announcements.php',
    'views/resources.php',
    'views/notes.php',
    'views/leave.php',
    'views/warnings.php',
    'views/reports.php',
    'views/teams.php',
];
$sheets = ['public/assets/app.css', 'public/assets/css/responsive.css'];

$css = '';
foreach ($sheets as $s) {
    $p = $root . '/' . $s;
    if (!is_file($p)) { bad("missing stylesheet $s"); continue; }
    $css .= file_get_contents($p);
}
/* Compare unescaped: Tailwind writes `.sm\:flex`, the markup writes `sm:flex`. */
$cssFlat = str_replace('\\', '', $css);

$used = [];
foreach ($markup as $f) {
    $p = $root . '/' . $f;
    if (!is_file($p)) { bad("missing markup file $f"); continue; }
    preg_match_all('/(?:sm|md|lg|xl|2xl):[A-Za-z0-9_\[\]#%.\/-]+/', file_get_contents($p), $m);
    foreach ($m[0] as $c) $used[$c][$f] = true;
}

if (!$used) { bad('found no responsive classes at all — regex or paths broken'); }

$dead = [];
foreach ($used as $class => $files) {
    /* A class is live if its selector appears in the concatenated CSS. */
    if (strpos($cssFlat, '.' . $class) === false) {
        $dead[$class] = implode(', ', array_keys($files));
    }
}

if ($dead) {
    foreach ($dead as $class => $where) {
        bad(sprintf('%-18s used in %s but no rule exists — add it to assets/css/responsive.css', $class, $where));
    }
} else {
    ok(sprintf('all %d responsive classes resolve to a rule', count($used)));
}

/* The four pages carrying form controls need the iOS 16px guard, or focusing a
   sub-16px input zooms the whole page on iPhone. */
foreach (['portal' => 'public/assets/css/portal.css', 'public/login.php' => 'public/login.php'] as $page => $guard) {
    $g = file_get_contents($root . '/' . $guard);
    if (preg_match('/font-size: *16px/', $g)) ok("$page has an iOS input-zoom guard");
    else bad("$page has no iOS input-zoom guard (via $guard)");
}
$resp = file_get_contents($root . '/public/assets/css/responsive.css');
if (preg_match('/font-size: *16px/', $resp)) ok('reminder.php / manage-user.php inherit the guard from responsive.css');
else bad('responsive.css lost its iOS input-zoom guard');

/* The tap-target floor, and that .sp-cta is not still shrinking below it. */
if (preg_match('/min-height: *44px/', $resp)) ok('44px tap floor present');
else bad('44px tap floor missing from responsive.css');

$mp = file_get_contents($root . '/public/assets/mobile-polish.css');
if (preg_match('/\.sp-cta\s*\{[^}]*min-height: *([0-9]+)px/', $mp, $m)) {
    (int)$m[1] >= 44
        ? ok(".sp-cta is {$m[1]}px on mobile")
        : bad(".sp-cta is {$m[1]}px on mobile — below the 44px floor");
} else {
    bad('could not find .sp-cta min-height in mobile-polish.css');
}

/* The drawer must be released when we cross back to desktop width, or
   body.sp-drawer-open keeps touch-action:none and freezes scrolling. */
$app = file_get_contents($root . '/includes/portal/app-script.php');
if (preg_match('/addEventListener\(\s*[\'"]resize[\'"]/', $app)) ok('resize listener releases the mobile drawer');
else bad('no resize listener — rotating with the drawer open will freeze scrolling');

/* Every page that loads responsive.css should actually reference it. */
$head = file_get_contents($root . '/includes/portal/head.php');
strpos($head, 'assets/css/responsive.css') !== false
    ? ok('portal head.php links responsive.css')
    : bad('portal head.php does not link responsive.css');
foreach (['public/login.php', 'public/reminder.php', 'public/maintain/manage-user.php'] as $page) {
    $src = file_get_contents($root . '/' . $page);
    strpos($src, 'assets/css/responsive.css') !== false
        ? ok("$page links responsive.css")
        : bad("$page does not link responsive.css");
}

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit($fail ? 1 : 0);
