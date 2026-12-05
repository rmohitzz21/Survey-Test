<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Leave requests — Controller → Service + JsonApiGate (Phase 9).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\LeaveController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();
$action = (string)($b['action'] ?? ($_GET['action'] ?? ''));

$result = LeaveController::make($pdo)->action($user, $action, $b);
json_response($result->toArray(), $result->http);
