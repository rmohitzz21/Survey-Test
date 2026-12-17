<?php
/**
 * System mode self-check (no HTTP, no DB).
 * Usage: C:\xampp\php\php.exe tests/system-mode-test.php
 *
 * Snapshots the live flag, exercises the helpers, then restores it exactly.
 */
require_once dirname(__DIR__) . '/includes/system-mode.php';

$fail = 0;
function ok($m){ echo "  OK  $m\n"; }
function bad($m){ global $fail; $fail++; echo "  FAIL $m\n"; }

echo "system-mode\n";

// ── snapshot so the test never changes the real state ────────────────────────
$path = sp_system_mode_path();
$backup = is_file($path) ? file_get_contents($path) : null;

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

    // corrupt file fails safe to live
    file_put_contents($path, '{not json');
    if (sp_mode() === 'live') ok('corrupt flag fails safe to live'); else bad('corrupt flag did not fail safe');

    // back to live clears everything
    sp_system_mode_set('live', 'test');
    if (!sp_writes_frozen()) ok('live clears the freeze'); else bad('live did not clear freeze');
} finally {
    // restore exact prior state
    if ($backup === null) { if (is_file($path)) @unlink($path); }
    else { file_put_contents($path, $backup); }
}

echo $fail ? "\nFAILED ($fail)\n" : "\nPASSED\n";
exit($fail ? 1 : 0);
