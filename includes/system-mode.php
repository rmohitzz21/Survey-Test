<?php
/**
 * System operating mode — a single file flag in storage/ that either freezes
 * writes (read_only) or takes the portal offline for non-admins (maintenance).
 * A missing file means the system is live.
 *
 * File-based, not a DB row, on purpose: it must still work when the database is
 * down, survive a half-broken deploy, and be clearable by deleting one file.
 * This is the Laravel `down` pattern. It is reached only through the Master
 * Admin login (see public/admin/system-mode.php) — there is no hidden URL token,
 * and nothing here deletes data or drops tables. 'live' is always reversible.
 */

const SP_SYSTEM_MODES = ['live', 'read_only', 'maintenance'];

function sp_system_mode_path(): string {
    return dirname(__DIR__) . '/storage/system-mode.json';
}

/** Current mode record. Missing, unreadable or corrupt all fail safe to live. */
function sp_system_mode(): array {
    $path = sp_system_mode_path();
    if (!is_file($path)) return ['mode' => 'live'];
    $data = json_decode((string) @file_get_contents($path), true);
    if (!is_array($data) || !in_array($data['mode'] ?? '', SP_SYSTEM_MODES, true)) {
        return ['mode' => 'live']; // corrupt flag must not strand the system frozen
    }
    return $data;
}

function sp_mode(): string { return (string) sp_system_mode()['mode']; }
function sp_is_read_only(): bool { return sp_mode() === 'read_only'; }
function sp_is_maintenance(): bool { return sp_mode() === 'maintenance'; }

/** Writes are frozen in both read_only and maintenance. */
function sp_writes_frozen(): bool { return sp_mode() !== 'live'; }

/**
 * Set the mode. 'live' removes the flag file. Returns false when storage/ is not
 * writable, so the caller reports it rather than claiming success. Every change
 * is appended to storage/logs/system-mode.log.
 */
function sp_system_mode_set(string $mode, string $by, string $note = ''): bool {
    if (!in_array($mode, SP_SYSTEM_MODES, true)) return false;
    $path = sp_system_mode_path();
    $dir  = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (!is_dir($dir) || !is_writable($dir)) return false;

    if ($mode === 'live') {
        if (is_file($path) && !@unlink($path)) return false;
    } else {
        $json = json_encode(
            ['mode' => $mode, 'by' => $by, 'at' => date('Y-m-d H:i:s'), 'note' => $note],
            JSON_PRETTY_PRINT
        );
        if (@file_put_contents($path, $json, LOCK_EX) === false) return false;
    }
    sp_system_mode_audit($mode, $by, $note);
    return true;
}

/** Append one audit line. Who changed the mode, when, and why. */
function sp_system_mode_audit(string $mode, string $by, string $note): void {
    $line = sprintf(
        "[%s] mode=%s by=%s note=%s%s",
        date('Y-m-d H:i:s'), $mode, $by, str_replace(["\r", "\n"], ' ', $note), PHP_EOL
    );
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . '/system-mode.log', $line, FILE_APPEND | LOCK_EX);
    } else {
        error_log('system-mode: ' . rtrim($line));
    }
}

/**
 * Who may operate system mode. Set SP_SYSTEM_OWNER in .env to one email (or a
 * comma-separated list) to lock the control to specific accounts, so other
 * admins cannot use it. Left unset, it falls back to any Master Admin, so the
 * feature still works before you lock it down. .env is gitignored, so the owner
 * email never enters version control.
 *
 * @return string[] lowercased owner emails; empty means "not configured".
 */
function sp_system_owners(): array {
    require_once __DIR__ . '/env.php';
    sp_load_env();
    $raw = (string) (sp_env('SP_SYSTEM_OWNER') ?? '');
    $out = [];
    foreach (explode(',', $raw) as $e) {
        $e = strtolower(trim($e));
        if ($e !== '') $out[] = $e;
    }
    return $out;
}

/** True when the signed-in user may operate system mode. */
function sp_is_owner(): bool {
    if (empty($_SESSION['user'])) return false;
    $owners = sp_system_owners();
    if ($owners === []) {
        return function_exists('is_master_admin') && is_master_admin(); // not locked down yet
    }
    $email = strtolower(trim((string) ($_SESSION['user']['email'] ?? '')));
    return $email !== '' && in_array($email, $owners, true);
}

/**
 * Verify a password against one account's stored hash, for re-auth on apply.
 * Empty password, unknown account or any DB error all return false (fail closed).
 */
function sp_owner_password_ok(PDO $pdo, int $accountId, string $password): bool {
    if ($password === '' || $accountId <= 0) return false;
    try {
        $stmt = $pdo->prepare('SELECT password_hash FROM accounts WHERE id = ?');
        $stmt->execute([$accountId]);
        $hash = (string) ($stmt->fetchColumn() ?: '');
    } catch (Throwable $e) {
        return false;
    }
    return $hash !== '' && password_verify($password, $hash);
}

/** Gate the control page to the system owner. 403 page for anyone else. */
function require_system_owner(string $loginRedirect = 'login.php'): void {
    sp_session_start();
    if (empty($_SESSION['user'])) {
        header('Location: ' . $loginRedirect . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    if (!sp_is_owner()) {
        sp_utility_forbidden('System owner', str_starts_with($loginRedirect, '../') ? '../index.php' : 'index.php');
    }
}

/**
 * Block a mutating JSON request when writes are frozen. Called from
 * require_csrf(), so every API write, portal form POST and utility script routes
 * through it. The control page defines SP_MODE_CONTROL to exempt its own toggle
 * (the one write that must still work, to turn the freeze back off).
 *
 * ponytail: freezes writes app-wide via the shared CSRF gate. Any future write
 * path that skips require_csrf would also skip this — add the gate, not a second
 * guard, if one ever appears.
 */
function sp_guard_write_frozen(): void {
    if (defined('SP_MODE_CONTROL')) return;
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) return;
    if (!sp_writes_frozen()) return;

    $m = sp_system_mode();
    $msg = $m['mode'] === 'maintenance'
        ? 'The system is in maintenance mode. Changes are temporarily disabled.'
        : 'The system is in read-only mode. Changes are temporarily disabled.';
    json_response(['ok' => false, 'message' => $msg, 'system_mode' => $m['mode']], 423);
}

/** Full-page "down for maintenance" screen for non-admin browsers, then exit. */
function sp_render_maintenance_page(): never {
    while (ob_get_level() > 0) ob_end_clean();
    $m = sp_system_mode();
    $note = htmlspecialchars((string) ($m['note'] ?? ''), ENT_QUOTES, 'UTF-8');
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 600');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Down for maintenance</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#F4F6F8;color:#172B3A;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;margin:0}'
        . '.card{background:#fff;border:1px solid #E4E7EC;border-radius:14px;max-width:460px;width:100%;padding:26px 28px;box-shadow:0 8px 28px rgba(7,29,43,.08);text-align:center}'
        . 'h1{font-size:18px;margin:0 0 10px}p{font-size:14px;color:#667085;line-height:1.55;margin:0 0 8px}</style></head><body>'
        . '<div class="card"><h1>We&rsquo;ll be right back</h1>'
        . '<p>The portal is temporarily down for maintenance. Please check back shortly.</p>'
        . ($note !== '' ? '<p>' . $note . '</p>' : '')
        . '</div></body></html>';
    exit;
}
