<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Single-inquiry operations — JsonApiGate + Controller (Phase 9).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\InquiryController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();

$result = InquiryController::make($pdo)->action(
    $user,
    (string)($b['action'] ?? ''),
    $b
);
json_response($result->toArray(), $result->http);
