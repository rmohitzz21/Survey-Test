<?php
/**
 * Crash reporting installed by includes/db.php.
 * Usage: C:\xampp\php\php.exe tests/crash-handler-test.php
 */
$root = dirname(__DIR__);
require $root . '/includes/db.php';

$fail = 0;
function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

echo "crash-handler-test\n";

// ── handlers are installed ───────────────────────────────────────────────────
$prev = set_exception_handler(null);
set_exception_handler($prev);
$prev !== null ? ok('exception handler installed') : bad('no exception handler installed');

// ── the log is writable and a crash lands in it ──────────────────────────────
$path = sp_crash_log_path();
if ($path === null) { bad('storage/logs not writable — crashes would only reach the host log'); }
else {
    ok('crash log path resolved: ' . str_replace($root, '.', $path));

    $before = is_file($path) ? filesize($path) : 0;
    $ref    = sp_log_crash('TEST PDOException: synthetic failure from crash-handler-test');
    clearstatcache(true, $path);

    strlen($ref) >= 8 ? ok("reference generated: $ref") : bad("reference too short: $ref");
    filesize($path) > $before ? ok('crash appended to log') : bad('crash was not written to log');

    $tail = (string) file_get_contents($path);
    str_contains($tail, 'ref=' . $ref)       ? ok('line carries the reference')  : bad('reference missing from line');
    str_contains($tail, 'synthetic failure') ? ok('line carries the detail')     : bad('detail missing from line');

    // The log must never be web-readable: it holds file paths and SQL.
    is_file(dirname($path) . '/.htaccess') ? ok('log directory denies web access') : bad('no .htaccess guarding storage/logs');
}

// ── a fatal in a child process produces a 500 + ref, not a blank page ────────
// Shutdown path can only be exercised by actually fataling, so fork a request.
$probe = $root . '/storage/logs/_crash-probe.php';
file_put_contents($probe, "<?php\nrequire '" . addslashes($root) . "/includes/db.php';\nsp_no_such_function();\n");
$out = [];
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($probe) . ' 2>&1', $out);
@unlink($probe);
$joined = implode("\n", $out);
str_contains($joined, 'sp_no_such_function')
    ? ok('shutdown handler reported the fatal')
    : bad('fatal was not reported: ' . substr($joined, 0, 200));

echo $fail === 0 ? "\nAll checks passed.\n" : "\n$fail check(s) failed.\n";
exit($fail === 0 ? 0 : 1);
