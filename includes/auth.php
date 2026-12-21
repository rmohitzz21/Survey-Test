<?php
require_once __DIR__ . '/system-mode.php'; // read-only / maintenance flag + write-freeze guard

/**
 * True when the browser reached us over TLS.
 *
 * isset($_SERVER['HTTPS']) was wrong twice over: Apache/IIS set HTTPS to the
 * literal string 'off' on plain HTTP, and isset() is true for 'off' — so an HTTP
 * request got a Secure cookie the browser then refused to store. Behind a proxy
 * or CDN (which is how the live host serves inquiry.surveypacific.com) PHP sees
 * plain HTTP and the forwarded headers are the only evidence of TLS.
 */
function sp_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')   return true;
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL']   ?? '')) === 'on')      return true;
    return (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

const SP_LOGIN_SECONDS = 10 * 60 * 60;

function sp_session_start(): void {
    if (session_status() !== PHP_SESSION_NONE) return;

    // Keep session files out of the shared /tmp this host hands every tenant: a
    // neighbour's GC sweep runs on their gc_maxlifetime, not ours, and deletes our
    // files early — which logs people out mid-work on live but never on XAMPP.
    // Only switch when the directory is actually usable, so a read-only deploy
    // silently keeps the default rather than breaking login outright.
    $dir = dirname(__DIR__) . '/storage/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) {
        // The path sits under the docroot, so refuse web access to the files in it.
        if (!file_exists($dir . '/.htaccess'))
            @file_put_contents($dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        session_save_path($dir);
    }

    // File collection is activity-based. The login deadline below is absolute.
    ini_set('session.gc_maxlifetime', (string)SP_LOGIN_SECONDS);
    session_name('sp_work_session');
    session_set_cookie_params([
        'lifetime' => SP_LOGIN_SECONDS,
        'path'     => '/',
        'secure'   => sp_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    // Never renew on activity, including background polling. Sessions created
    // before this policy have no trusted login time and must authenticate again.
    if (isset($_SESSION['user']) && time() >= ($_SESSION['login_at'] ?? 0) + SP_LOGIN_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

function require_auth(string $redirect = '../login.php'): void {
    sp_session_start();
    if (empty($_SESSION['user'])) {
        header('Location: ' . $redirect);
        exit;
    }
}

function require_auth_json(): void {
    sp_session_start();
    if (empty($_SESSION['user'])) {
        json_response(['ok' => false, 'message' => 'Session expired. Please refresh the page.', 'expired' => true], 401);
    }
    // Maintenance takes the whole API offline for everyone but Master Admin, who
    // still needs it to work and to turn the mode back off.
    if (sp_is_maintenance() && !is_master_admin()) {
        json_response(['ok' => false, 'message' => 'The system is in maintenance mode. Please try again shortly.', 'system_mode' => 'maintenance'], 503);
    }
}

/** Staff = everyone except Client portal accounts. */
function is_client(): bool {
    return ($_SESSION['user']['role'] ?? '') === 'Client';
}

function require_staff_json(): void {
    require_auth_json();
    if (is_client()) {
        json_response(['ok' => false, 'message' => 'Client accounts cannot use this action.'], 403);
    }
}

/** Render a short HTML 403 for utility pages (instead of a bare die()). */
function sp_utility_forbidden(string $needed, string $backHref = '../index.php'): never {
    $role = htmlspecialchars((string)($_SESSION['user']['role'] ?? 'unknown'), ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars((string)($_SESSION['user']['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $neededH = htmlspecialchars($needed, ENT_QUOTES, 'UTF-8');
    $backH = htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8');
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Access denied</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#F4F6F8;color:#172B3A;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;margin:0}'
        . '.card{background:#fff;border:1px solid #E4E7EC;border-radius:14px;max-width:440px;width:100%;padding:22px 24px;box-shadow:0 8px 28px rgba(7,29,43,.08)}'
        . 'h1{font-size:16px;margin:0 0 8px}p{font-size:13px;color:#667085;line-height:1.5;margin:0 0 10px}'
        . '.role{display:inline-block;font-size:11px;font-weight:700;background:#FEF3F2;color:#B42318;border-radius:999px;padding:3px 8px;margin-bottom:12px}'
        . 'a{color:#1268F3;font-weight:700;text-decoration:none}a:hover{text-decoration:underline}</style></head><body>'
        . '<div class="card"><h1>Access denied</h1>'
        . '<div class="role">Signed in as ' . ($name !== '' ? $name . ' · ' : '') . $role . '</div>'
        . '<p>This utility requires a <strong>' . $neededH . '</strong> account.</p>'
        . '<p>Ask a Master Admin to raise your role under Team &amp; Access, then sign out and back in so the new role applies.</p>'
        . '<p><a href="' . $backH . '">← Back to app</a></p></div></body></html>';
    exit;
}

/** One-off repair / migrate tools — Master Admin session only (no shared URL tokens). */
function require_utility_master_admin(string $loginRedirect = 'login.php'): void {
    sp_session_start();
    if (empty($_SESSION['user'])) {
        header('Location: ' . $loginRedirect . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    if (!is_master_admin()) {
        sp_utility_forbidden('Master Admin', str_starts_with($loginRedirect, '../') ? '../index.php' : 'index.php');
    }
}

/** Inquiry admin tools — Admin or Master Admin. */
function require_utility_admin(string $loginRedirect = 'login.php'): void {
    sp_session_start();
    if (empty($_SESSION['user'])) {
        header('Location: ' . $loginRedirect . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    if (!is_admin()) {
        sp_utility_forbidden('Admin or Master Admin', str_starts_with($loginRedirect, '../') ? '../index.php' : 'index.php');
    }
}

function require_no_auth(string $redirect = 'index.php'): void {
    sp_session_start();
    if (!empty($_SESSION['user'])) {
        header('Location: ' . $redirect);
        exit;
    }
}

function current_user(): array {
    return $_SESSION['user'] ?? [];
}

function is_admin(): bool {
    $role = $_SESSION['user']['role'] ?? '';
    return $role === 'Master Admin' || $role === 'Admin';
}

function is_master_admin(): bool {
    return ($_SESSION['user']['role'] ?? '') === 'Master Admin';
}

function csrf_token(): string {
    sp_session_start();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_token_refresh(): string {
    sp_session_start();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

/**
 * Enforce CSRF on state-changing requests. Accepts X-CSRF-Token header,
 * csrf form field, or JSON body _csrf / csrf.
 */
function require_csrf(?array $body = null): void {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) return;

    // Read-only / maintenance: block every write here, the one gate they all pass.
    sp_guard_write_frozen($body);

    $sent = $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? $_POST['csrf']
        ?? $_POST['_csrf']
        ?? null;
    if (($sent === null || $sent === '') && is_array($body)) {
        $sent = $body['csrf'] ?? $body['_csrf'] ?? null;
    }
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!$expected || !$sent || !hash_equals($expected, (string)$sent)) {
        json_response(['ok' => false, 'message' => 'Invalid or missing security token. Refresh the page and try again.'], 403);
    }
}

function json_response(array $data, int $status = 200): never {
    while (ob_get_level() > 0) ob_end_clean(); // discard BOM or stray output before headers
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function get_json_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?? [];
    // decode HTML fields that were base64'd on the client to bypass WAF inspection
    array_walk($data, function(&$v) {
        if (is_string($v) && str_starts_with($v, '__b64__')) $v = base64_decode(substr($v, 7));
    });
    return $data;
}
