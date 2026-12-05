<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Private call notes — JsonApiGate + Controller (Phase 11).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\NoteController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::auth();
$action = (string)($b['action'] ?? ($_GET['action'] ?? ''));

$result = NoteController::make($pdo)->action($user, $action, $b);
json_response($result->toArray(), $result->http);
