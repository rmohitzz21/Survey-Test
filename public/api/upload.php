<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Inquiry / step attachments — JsonApiGate + Controller (Phase 13).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\UploadController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::staff();

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$result = UploadController::make($pdo)->upload($user, $_POST, $_FILES);
json_response($result->toArray(), $result->http);
