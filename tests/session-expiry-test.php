<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../includes/auth.php';

function verifySession(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

sp_session_start();
try {
    verifySession(session_get_cookie_params()['lifetime'] === 36000, 'Cookie must last ten hours');
    verifySession((int)ini_get('session.gc_maxlifetime') >= 36000, 'Session storage lifetime too short');
    foreach ([35990 => true, 36000 => false, 36001 => false, -1 => false] as $age => $valid) {
        $_SESSION = ['user'=>['id'=>1], 'csrf'=>'dummy', 'attendance_seen'=>time()];
        if ($age >= 0) $_SESSION['login_at'] = time() - $age;
        $original = $_SESSION;
        session_write_close();
        sp_session_start();
        verifySession($_SESSION === ($valid ? $original : []), "Failed at age $age");
    }
} finally {
    session_destroy();
}
echo "Fixed ten-hour session checks passed.\n";
