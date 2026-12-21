<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Calendar holidays — JsonApiGate + Controller (Phase 11).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\HolidayController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();
require_once SP_ROOT . '/includes/maintenance-library.php';
MaintenanceLibrary::guard('calendar_holidays');
$action = (string)($b['action'] ?? ($_GET['action'] ?? ''));
$yearGet = isset($_GET['year']) ? (int)$_GET['year'] : null;

$result = HolidayController::make($pdo)->action($user, $action, $b, $yearGet);
json_response($result->toArray(), $result->http);
