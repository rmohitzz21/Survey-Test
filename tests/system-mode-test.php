<?php
/**
 * System mode self-check (no HTTP, no DB).
 * Usage: C:\xampp\php\php.exe tests/system-mode-test.php
 *
 * Exercise only a temporary flag and audit log, never the portal's live flag.
 */
if (PHP_SAPI !== 'cli') exit;
define('SP_TEST_MODE_PATH', sys_get_temp_dir() . '/sp-mode-' . bin2hex(random_bytes(10)) . '/mode.json');
require_once dirname(__DIR__) . '/includes/system-mode.php';

$fail = 0;
function ok($m){ echo "  OK  $m\n"; }
function bad($m){ global $fail; $fail++; echo "  FAIL $m\n"; }

echo "system-mode\n";

$path = sp_system_mode_path();

try {
    // default / live
    sp_system_mode_set('live', 'test');
    if (sp_mode() === 'live') ok('live is default'); else bad('expected live, got ' . sp_mode());
    if (!sp_writes_frozen()) ok('live does not freeze writes'); else bad('live froze writes');
    if (!is_file($path)) ok('live removes the flag file'); else bad('live left a flag file');

    // invalid mode rejected, state unchanged
    if (sp_system_mode_set('boom', 'test') === false) ok('invalid mode rejected'); else bad('invalid mode accepted');
    if (sp_mode() === 'live') ok('invalid left mode unchanged'); else bad('invalid changed mode');

    // read-only freezes writes but is still readable
    sp_system_mode_set('read_only', 'test', 'checking');
    if (sp_is_read_only()) ok('read_only set'); else bad('read_only not set');
    if (sp_writes_frozen()) ok('read_only freezes writes'); else bad('read_only did not freeze');
    if ((sp_system_mode()['note'] ?? '') === 'checking') ok('note stored'); else bad('note not stored');

    // maintenance freezes writes too
    sp_system_mode_set('maintenance', 'test');
    if (sp_is_maintenance()) ok('maintenance set'); else bad('maintenance not set');
    if (sp_writes_frozen()) ok('maintenance freezes writes'); else bad('maintenance did not freeze');

    foreach ([
        ['companies.php', 'POST', 'list', true],
        ['sales-inquiries.php', 'POST', 'detail', true],
        ['drive.php', 'POST', 'list', true],
        ['followup.php', 'POST', 'load', true],
        ['inquiry.php', 'POST', 'load_history', true],
        ['messages.php', 'GET', 'thread', true],
        ['messages.php', 'GET', 'send', false],
        ['notes.php', 'POST', 'update', false],
        ['accounts.php', 'POST', 'role_change', false],
        ['signup.php', 'POST', '', false],
        ['upload.php', 'POST', 'list', false],
        ['drive.php', 'DELETE', 'list', false],
    ] as [$route, $verb, $action, $expected]) {
        if (sp_api_read_allowed($route, $verb, ['action'=>$action]) !== $expected) bad("$verb $route $action");
    }
    $_GET['action'] = 'delete';
    if (sp_api_read_allowed('notes.php', 'POST', ['action'=>'list'])) bad('conflicting actions');
    unset($_GET['action']);

    file_put_contents($path, '{not json');
    if (sp_is_read_only()) ok('corrupt flag preserves lock'); else bad('corrupt flag enabled writes');

    // back to live clears everything
    sp_system_mode_set('live', 'test');
    if (!sp_writes_frozen()) ok('live clears the freeze'); else bad('live did not clear freeze');
} finally {
    if (is_file($path)) unlink($path);
    $dir = dirname($path);
    if (is_file("$dir/logs/system-mode.log")) unlink("$dir/logs/system-mode.log");
    if (is_dir("$dir/logs")) rmdir("$dir/logs");
    if (is_dir($dir)) rmdir($dir);
}

echo $fail ? "\nFAILED ($fail)\n" : "\nPASSED\n";
exit($fail ? 1 : 0);
