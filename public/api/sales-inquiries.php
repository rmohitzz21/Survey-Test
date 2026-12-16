<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * New Inquiry register API (Phase 4).
 * Staff only. Actions: list, detail, create, assign/reassign, add_update,
 * admin_remark, team_reply, history, upload, delete_attachment, launch.
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\SalesInquiryController;
use App\Middleware\JsonApiGate;
use App\Support\SalesSchema;

try {
    [$user, $b] = JsonApiGate::staff();
    $action = (string)($_POST['action'] ?? ($b['action'] ?? ($_GET['action'] ?? '')));

    $need = array_merge(SalesSchema::COMPANY_TABLES, SalesSchema::INQUIRY_TABLES);
    $missing = SalesSchema::missingTables($pdo, $need);
    if ($missing !== []) {
        json_response(['ok' => false, 'message' => SalesSchema::migrateHint($missing)], 503);
    }

    if (!class_exists(SalesInquiryController::class)) {
        json_response([
            'ok' => false,
            'message' => 'Sales inquiry API classes are missing on the server. Upload app/Controllers/SalesInquiryController.php, app/Services/SalesInquiryService.php, app/Repositories/SalesInquiryRepository.php, and app/Policies/SalesInquiryPolicy.php.',
        ], 500);
    }

    $result = SalesInquiryController::make($pdo)->action(
        $user,
        $action,
        $b,
        $_FILES,
        $_POST
    );
    json_response($result->toArray(), $result->http);
} catch (Throwable $e) {
    error_log('sales-inquiries.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $message = 'The sales register could not be loaded. Check the PHP error log for sales-inquiries.php.';
    if (is_master_admin()) {
        $message .= ' ' . $e->getMessage();
    }
    json_response(['ok' => false, 'message' => $message], 500);
}
