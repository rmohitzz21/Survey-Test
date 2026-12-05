<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Follow-ups / reminders — JsonApiGate + Controller (Phase 9).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\FollowUpController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::auth();

$result = FollowUpController::make($pdo)->action(
    $user,
    (string)($b['action'] ?? ''),
    $b
);
json_response($result->toArray(), $result->http);
