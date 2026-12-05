<?php
declare(strict_types=1);
/**
 * Every page must fetch its own data when it is opened directly by URL.
 *
 * The loaders used to live only inside $watch('view', ...). That worked when the
 * portal was one page and clicking the nav changed `view`. After the split into
 * separate PHP entry points, `view` is set once at boot and never changes, so
 * the watcher never fired and Notes, Leave, Warnings, Teams, Announcements and
 * Company Document all rendered empty while their rows sat in the database.
 *
 * Static checks only — no database, no HTTP.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "View boot data loading\n";

$js = file_get_contents(SP_ROOT . '/includes/portal/app-script.php');

// There must be one dispatcher, used by both the watcher and boot.
ok(str_contains($js, 'loadViewData()'), 'a single loadViewData() dispatcher exists');
ok(substr_count($js, 'this.loadViewData();') >= 2,
   'it is called from the view watcher AND once at boot');

// The boot call must sit in init(), outside the watcher callback.
$watchStart = strpos($js, "this.\$watch('view'");
$bootCall   = strrpos($js, 'this.loadViewData();');
ok($watchStart !== false && $bootCall !== false && $bootCall > $watchStart,
   'the boot call is outside the watcher, not nested inside it');

// Every screen that fetches on open must be routed by the dispatcher.
preg_match('/loadViewData\(\)\s*\{.*?\n    \},/s', $js, $m);
$dispatcher = $m[0] ?? '';
ok($dispatcher !== '', 'dispatcher body found');

$screens = [
    'resources'     => 'loadResources',
    'announcements' => 'loadAnnouncements',
    'leave'         => 'loadLeaves',
    'warnings'      => 'loadWarnings',
    'teams'         => 'loadTeams',
    'calendar'      => 'loadHolidays',
    'notes'         => 'loadNotes',
    'messages'      => 'refreshContacts',
];
foreach ($screens as $view => $loader) {
    ok(str_contains($dispatcher, "'$view'") && str_contains($dispatcher, $loader . '()'),
       "$view loads via $loader()");
}

// Each of those views must be a real registered page, or the case is dead code.
require_once SP_ROOT . '/includes/portal/pages.php';
$pages = sp_portal_pages();
foreach (array_keys($screens) as $view) {
    ok(isset($pages[$view]), "'$view' is a registered portal page");
}

// Guard against the old inline form creeping back into the watcher.
ok(!preg_match("/\\\$watch\('view'.*?if \(this\.view==='leave'\) this\.loadLeaves\(\)/s", $js),
   'loaders are no longer inlined in the watcher');

// Calendar had a one-off boot call before the dispatcher existed; it must not
// double-fetch now that loadViewData() covers it.
ok(substr_count($js, "if (this.view==='calendar') this.loadHolidays();") <= 1,
   'calendar is not fetched twice at boot');

exit($fail ? 1 : 0);
