<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Direct messages + groups — JsonApiGate + Controller (Phase 12).
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\MessageController;
use App\Middleware\JsonApiGate;

[$user, $b] = JsonApiGate::auth();
$action = (string)($b['action'] ?? ($_GET['action'] ?? $_POST['action'] ?? ''));

// Multipart send: merge POST fields + pass $_FILES
if ($action === 'sendFile' || $action === 'sendGroupFile') {
    // Over post_max_size PHP throws the whole body away — $_POST and $_FILES arrive
    // empty with no UPLOAD_ERR_* to read, so say so here instead of "File is required."
    if ($_POST === [] && $_FILES === [] && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        json_response([
            'ok' => false,
            'message' => 'Those files are too large to send together (limit ' . (ini_get('post_max_size') ?: '?') . ' per message).',
        ], 413);
    }
    $b = array_merge($b, $_POST);
}
if ($action === 'thread') {
    if (empty($b['withId']) && isset($_GET['withId'])) {
        $b['withId'] = $_GET['withId'];
    }
    if (empty($b['afterId']) && isset($_GET['afterId'])) {
        $b['afterId'] = $_GET['afterId'];
    }
}
if ($action === 'groupThread') {
    if (empty($b['groupId']) && isset($_GET['groupId'])) {
        $b['groupId'] = $_GET['groupId'];
    }
    if (empty($b['afterId']) && isset($_GET['afterId'])) {
        $b['afterId'] = $_GET['afterId'];
    }
}

$passFiles = ($action === 'sendFile' || $action === 'sendGroupFile') ? $_FILES : null;
$result = MessageController::make($pdo)->action($user, $action, $b, $passFiles);
json_response($result->toArray(), $result->http);
