<?php
require_once __DIR__ . '/auth.php';
if (PHP_SAPI !== 'cli' || !defined('SP_MAINTAIN_HASH')) {
    if (!is_readable(__DIR__ . '/maintain-password.php')) {
        http_response_code(503);
        exit('Maintenance access is not configured.');
    }
    require_once __DIR__ . '/maintain-password.php';
}

// A separate cookie AND storage directory prevent maintenance identities from
// being accepted by the portal's normal PHP session handler.
function maintenance_session_start(): void {
    // Only an explicitly configured owner restriction needs the portal identity.
    if (sp_system_owners() && isset($_COOKIE['sp_work_session'])) {
        sp_session_start();
        if (is_master_admin() && sp_is_owner()) define('SP_MAINTAIN_OWNER_ID', (int)current_user()['id']);
        session_write_close();
        $cookie = $_COOKIE['sp_maintain_session'] ?? '';
        session_id(is_string($cookie) && preg_match('/^[a-zA-Z0-9,-]{16,256}$/D', $cookie) ? $cookie : '');
    }
    $dir = dirname(__DIR__) . '/storage/maintain-sessions';
    if ((!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir))
        || !is_writable($dir)
        || (!is_file($dir . '/.htaccess') && !@file_put_contents($dir . '/.htaccess', "Require all denied\n"))) {
        http_response_code(503);
        exit('Maintenance session storage unavailable.');
    }
    session_save_path($dir);
    session_name('sp_maintain_session');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>sp_is_https(),
        'httponly'=>true, 'samesite'=>'Strict']);
    if (!session_start()) {
        http_response_code(503);
        exit('Maintenance session unavailable.');
    }
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    if (($_SESSION['master_unlock']['until'] ?? 0) <= time()) {
        unset($_SESSION['user'], $_SESSION['master_unlock']);
    }
}

function maintenance_can_control(PDO $pdo): bool {
    if (!sp_system_owners()) return true;
    if (!defined('SP_MAINTAIN_OWNER_ID')) return false;
    $stmt = $pdo->prepare("SELECT email FROM accounts WHERE id=? AND status='approved' AND role='Master Admin'");
    $stmt->execute([SP_MAINTAIN_OWNER_ID]);
    return in_array(strtolower(trim((string)$stmt->fetchColumn())), sp_system_owners(), true);
}

function maintenance_check_password(string $password): string {
    // Count attempts across browser sessions, including clients that clear cookies.
    $path = session_save_path() . '/attempts-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local');
    $file = @fopen($path, 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        http_response_code(503);
        return 'Sign-in temporarily unavailable.';
    }
    $attempts = json_decode(stream_get_contents($file), true);
    if (($attempts['until'] ?? 0) <= time()) $attempts = ['until'=>time()+300, 'count'=>0];
    if ($attempts['count'] >= 5) {
        fclose($file);
        http_response_code(429);
        return 'Too many attempts. Try again in five minutes.';
    }
    $success = $password !== '' && password_verify($password, SP_MAINTAIN_HASH);
    $attempts['count'] = $success ? 0 : $attempts['count'] + 1;
    rewind($file);
    ftruncate($file, 0);
    fwrite($file, json_encode($attempts));
    fclose($file);
    return $success ? '' : 'Incorrect maintenance password.';
}

function maintenance_sign_in(string $password): string {
    $error = maintenance_check_password($password);
    if ($error !== '') return $error;
    if (!session_regenerate_id(true)) return 'Could not start a secure session.';
    $_SESSION = ['master_unlock' => [
        'until' => time() + 900,
        'fingerprint' => hash('sha256', SP_MAINTAIN_HASH),
    ]];
    return '';
}

function maintenance_unlocked(): bool {
    $grant = $_SESSION['master_unlock'] ?? [];
    return ($grant['until'] ?? 0) > time()
        && hash_equals(hash('sha256', SP_MAINTAIN_HASH), $grant['fingerprint'] ?? '');
}

function require_master_unlock(): void {
    if (!maintenance_unlocked()) {
        header('Location: ./', true, 303);
        exit;
    }
}
