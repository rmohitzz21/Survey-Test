<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Shared document library — JsonApiGate + Controller (Phase 12).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\ResourceController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::auth();
$action = (string)($_POST['action'] ?? ($b['action'] ?? ($_GET['action'] ?? '')));

$result = ResourceController::make($pdo)->action(
    $user,
    $action,
    $b,
    $_FILES,
    $_POST
);
json_response($result->toArray(), $result->http);
