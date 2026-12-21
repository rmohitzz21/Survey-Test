<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/system-mode.php';
require_once __DIR__ . '/access-locks.php';
sp_access_guard('database');
sp_load_env();

/**
 * Abort before any DB connection. Never pass credential values into $logMessage.
 * Web: HTTP 500 + existing JSON shape. CLI: stderr + exit 1.
 */
if (!function_exists('sp_db_fail_config')) {
    function sp_db_fail_config(string $publicMessage, string $logMessage): void {
        error_log($logMessage);
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            fwrite(STDERR, $publicMessage . PHP_EOL);
            exit(1);
        }
        http_response_code(500);
        die(json_encode(['ok' => false, 'message' => $publicMessage]));
    }
}

// ── Last-resort crash reporting ──────────────────────────────────────────────
// Live runs with display_errors off (set further down), so an uncaught throwable
// or a fatal sent zero bytes and LiteSpeed answered with its own blank spinner
// page — the message was only ever visible in the hosting panel. Log it here
// instead, keyed by a short reference the response hands back, so "it broke at
// 12:04" maps to one line in storage/logs/php-error.log.
if (!function_exists('sp_log_crash')) {

    /** Writable crash-log path, or null when storage/ is read-only on this deploy. */
    function sp_crash_log_path(): ?string {
        $dir = dirname(__DIR__) . '/storage/logs';
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        if (!is_dir($dir) || !is_writable($dir)) return null;
        // The directory sits under the docroot, so refuse web access to the log
        // itself — .htaccess already blocks ^storage/ but only via mod_rewrite.
        if (!file_exists($dir . '/.htaccess')) {
            @file_put_contents(
                $dir . '/.htaccess',
                "Require all denied
<IfModule !mod_authz_core.c>
Deny from all
</IfModule>
"
            );
        }
        return $dir . '/php-error.log';
    }

    /** Record one crash. Returns the reference shown to the caller. */
    function sp_log_crash(string $detail): string {
        try { $ref = bin2hex(random_bytes(4)); } catch (Throwable $e) { $ref = (string) mt_rand(10000000, 99999999); }
        $line = sprintf(
            "[%s] ref=%s %s %s :: %s
",
            date('Y-m-d H:i:s'),
            $ref,
            $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            $_SERVER['REQUEST_URI'] ?? ($_SERVER['argv'][0] ?? '-'),
            $detail
        );
        error_log(rtrim($line));                       // host error log, as before
        $path = sp_crash_log_path();
        if ($path !== null) @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
        return $ref;
    }

    /**
     * Log, then answer in the shape the caller expects. Never echoes $detail on
     * UAT/production: file paths and SQL in a 500 body are a disclosure, and the
     * reference is enough to find the full line in the log.
     */
    function sp_report_crash(string $detail): void {
        $ref = sp_log_crash($detail);

        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            fwrite(STDERR, $detail . PHP_EOL);
            return;
        }
        // A page that already started rendering can't be turned into a 500 — the
        // log line is all we get, and that is the whole point of this block.
        if (headers_sent()) return;

        http_response_code(500);
        header('Content-Type: application/json');
        $out = ['ok' => false, 'message' => 'Server error (ref ' . $ref . '). Please try again.', 'ref' => $ref];
        if (strtolower(trim((string) (sp_env('SP_APP_ENV') ?? ''))) === 'local') {
            $out['detail'] = $detail;                  // XAMPP keeps showing what XAMPP always showed
        }
        echo json_encode($out);
    }

    set_exception_handler(static function (Throwable $e): void {
        sp_report_crash(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    });

    register_shutdown_function(static function (): void {
        $e = error_get_last();
        if ($e === null) return;
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_CORE_WARNING, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($e['type'], $fatal, true)) return;
        sp_report_crash('Fatal: ' . $e['message'] . ' in ' . $e['file'] . ':' . $e['line']);
    });
}

// Environment comes only from trusted process/.env config (SP_APP_ENV).
// Never infer from HTTP_HOST, SERVER_NAME, or REMOTE_ADDR.
// Supported: local | uat | production — missing/unknown always fail closed.
$_app_env = strtolower(trim((string) (sp_env('SP_APP_ENV') ?? '')));

if ($_app_env === '') {
    sp_db_fail_config(
        'Server configuration error. Application environment is not set.',
        'SP_APP_ENV is not set. Set SP_APP_ENV to local, uat, or production (see .env.example).'
    );
}

if ($_app_env !== 'local' && $_app_env !== 'uat' && $_app_env !== 'production') {
    sp_db_fail_config(
        'Server configuration error. Application environment is invalid.',
        'SP_APP_ENV has an unsupported value. Use local, uat, or production.'
    );
}

$_is_local = ($_app_env === 'local');

if ($_is_local) {
    // XAMPP local DB — ignores SP_DB_* so a production .env cannot point local mode at live.
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'sp_work');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // UAT / production — every value required and non-empty (including SP_DB_PASS).
    // An explicitly empty password fails closed the same as an unset one.
    $_db_host = sp_env('SP_DB_HOST');
    $_db_name = sp_env('SP_DB_NAME');
    $_db_user = sp_env('SP_DB_USER');
    $_db_pass = sp_env('SP_DB_PASS');
    $_missing = [];
    if ($_db_host === null || $_db_host === '') $_missing[] = 'SP_DB_HOST';
    if ($_db_name === null || $_db_name === '') $_missing[] = 'SP_DB_NAME';
    if ($_db_user === null || $_db_user === '') $_missing[] = 'SP_DB_USER';
    if ($_db_pass === null || $_db_pass === '') $_missing[] = 'SP_DB_PASS';
    if ($_missing) {
        sp_db_fail_config(
            'Server configuration error. Database credentials are not set.',
            'Missing required DB config for ' . $_app_env . ': ' . implode(', ', $_missing) . '. Create a .env from .env.example.'
        );
    }
    define('DB_HOST', $_db_host);
    define('DB_NAME', $_db_name);
    define('DB_USER', $_db_user);
    define('DB_PASS', $_db_pass);
    unset($_db_host, $_db_name, $_db_user, $_db_pass, $_missing);
}

// Shared hosting: never dump PHP errors into HTML for visitors.
if (!$_is_local) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}
unset($_app_env, $_is_local);

// Everything the portal does — created_at, overdue, "today's follow-ups", the month scope — is
// business-day logic for one office in India, so pin PHP and MySQL to IST here rather than trusting
// whatever php.ini or the host happens to be set to. Every entry point loads this file, so this is
// the one place that has to be right. Offset, not 'Asia/Kolkata': named zones need MySQL's tz tables
// loaded, which shared hosts often skip, and India has no DST so +05:30 is always correct.
date_default_timezone_set('Asia/Kolkata');

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
        ]
    );
    // Even a read handler with an incidental write must not change portal data.
    if (PHP_SAPI !== 'cli' && (sp_writes_frozen() || sp_access_paused())) {
        $pdo->exec('SET SESSION TRANSACTION READ ONLY');
        define('SP_DB_FROZEN', true);
    }
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
        fwrite(STDERR, 'Database connection failed. Please try again later.' . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    die(json_encode(['ok' => false, 'message' => 'Database connection failed. Please try again later.']));
}
