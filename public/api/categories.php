<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Project categories — JsonApiGate + Controller (Phase 10).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\CategoryController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();
$action = (string)($b['action'] ?? ($_GET['action'] ?? 'list'));

$result = CategoryController::make($pdo)->action($user, $action, $b);
json_response($result->toArray(), $result->http);
