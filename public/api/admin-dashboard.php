<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Live admin dashboard snapshot — JsonApiGate + Controller (Phase 13).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\AdminDashboardController;
use App\Middleware\JsonApiGate;

[$user] = JsonApiGate::auth();

$result = AdminDashboardController::make($pdo)->snapshot($user);
json_response($result->toArray(), $result->http);
