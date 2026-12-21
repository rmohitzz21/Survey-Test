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
require_once SP_ROOT . '/includes/maintenance-library.php';
MaintenanceLibrary::guard('resources');
$action = (string)($_POST['action'] ?? ($b['action'] ?? ($_GET['action'] ?? '')));
if (in_array($action, ['rename', 'delete'], true)) {
    $lookup = $pdo->prepare('SELECT filename FROM resources WHERE id=?');
    $lookup->execute([(int)($b['id'] ?? 0)]);
    MaintenanceLibrary::guard(MaintenanceLibrary::fileKey((string)$lookup->fetchColumn()));
}

$result = ResourceController::make($pdo)->action(
    $user,
    $action,
    $b,
    $_FILES,
    $_POST
);
$payload = $result->toArray();
if ($action === 'list' && $result->ok) {
    $payload['data'] = array_values(array_filter($payload['data'],
        static fn($row) => !MaintenanceLibrary::blocked(MaintenanceLibrary::fileKey($row['filename']))));
}
json_response($payload, $result->http);
