<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * In-app notifications — JsonApiGate + Controller (Phase 10).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\NotificationController;
use App\Middleware\JsonApiGate;

[$user, $b, $method] = JsonApiGate::authGetOrPost();
$ctrl = NotificationController::make($pdo);

if ($method === 'GET') {
    session_write_close(); // read-only: release session lock before querying
    $result = $ctrl->list($user);
    json_response($result->toArray(), $result->http);
}

if ($method === 'POST') {
    $result = $ctrl->action($user, (string)($b['action'] ?? ''), $b);
    json_response($result->toArray(), $result->http);
}

json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
