<?php
// CLI only, using a disposable session and no portal database.
if (PHP_SAPI !== 'cli') exit;
$maintenancePassword = bin2hex(random_bytes(16));
define('SP_MAINTAIN_HASH', password_hash($maintenancePassword, PASSWORD_DEFAULT));
require_once dirname(__DIR__) . '/includes/maintain.php';

function check_master(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}

$dir = sys_get_temp_dir() . '/sp-maintain-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create test directory');
session_save_path($dir);
session_start();
try {
    check_master(!maintenance_unlocked(), 'Locked by default');
    check_master(maintenance_sign_in('') !== '', 'Reject empty password');
    check_master(maintenance_sign_in('wrong') !== '', 'Reject incorrect password');
    $oldId = session_id();
    check_master(maintenance_sign_in($maintenancePassword) === '' && maintenance_unlocked(), 'Unlock with maintenance password only');
    check_master(session_id() !== $oldId, 'Rotate session ID');
    check_master(!isset($_SESSION['user']), 'Do not create a portal account session');
    $grant = $_SESSION['master_unlock'];
    $_SESSION['master_unlock']['fingerprint'] = 'outdated';
    check_master(!maintenance_unlocked(), 'Reject outdated credential');
    $_SESSION['master_unlock'] = $grant;
    $_SESSION['master_unlock']['until'] = time();
    check_master(!maintenance_unlocked(), 'Expire access');
    for ($i = 0; $i < 5; $i++) maintenance_sign_in('wrong');
    check_master(maintenance_sign_in($maintenancePassword) !== '' && http_response_code() === 429, 'Throttle failures');
} finally {
    session_destroy();
    foreach (glob($dir . '/attempts-*') as $file) unlink($file);
    rmdir($dir);
}
echo "Maintenance password checks passed.\n";
