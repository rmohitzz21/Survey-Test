<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Registration request — AuthController (Phase 14).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';
sp_session_start();

use App\Controllers\AuthController;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

sp_guard_write_frozen();
$result = AuthController::make($pdo)->signup(get_json_body());
json_response($result->toArray(), $result->http);
