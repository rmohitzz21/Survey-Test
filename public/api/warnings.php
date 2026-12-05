<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Staff warnings — JsonApiGate + Controller (Phase 12).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\WarningController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();
$action = (string)($b['action'] ?? ($_GET['action'] ?? ''));

$result = WarningController::make($pdo)->action($user, $action, $b);
json_response($result->toArray(), $result->http);
