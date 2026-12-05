<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Sign-out — AuthController then redirect (Phase 14).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
sp_session_start();

use App\Controllers\AuthController;

AuthController::make($pdo)->logout();
header('Location: ../login.php');
exit;
