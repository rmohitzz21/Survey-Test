<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Announcements — JsonApiGate + Controller (Phase 11).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\AnnouncementController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::auth();
if ($_POST) $b = $_POST;
$action = (string)($b['action'] ?? ($_GET['action'] ?? ''));

if ($action === 'download' && (new App\Policies\AnnouncementPolicy())->canUse($user)) {
    (new App\Services\AnnouncementFiles($pdo))->download((int)($_GET['id'] ?? 0));
}
if ($action !== 'list' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok'=>false, 'message'=>'POST required.'], 405);
}
$result = AnnouncementController::make($pdo)->action($user, $action, $b);
json_response($result->toArray(), $result->http);
