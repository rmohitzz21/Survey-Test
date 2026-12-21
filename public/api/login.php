<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Sign-in — AuthController (Phase 14). No CSRF (guest credential exchange).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
sp_session_start();

use App\Controllers\AuthController;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$result = AuthController::make($pdo)->login(get_json_body());
json_response($result->toArray() + ['recovery' => sp_access_paused()], $result->http);
