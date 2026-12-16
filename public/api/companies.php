<?php
require_once __DIR__ . '/_bootstrap.php';

/**
 * Sales Team — company register API (Phase 3).
 * Staff only. Actions: list, get/detail, create, update, outreach, history, upload, delete_attachment.
 */
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Controllers\CompanyController;
use App\Middleware\JsonApiGate;
use App\Support\SalesSchema;

try {
    [$user, $b] = JsonApiGate::staff();
    $action = (string)($_POST['action'] ?? ($b['action'] ?? ($_GET['action'] ?? '')));

    $missing = SalesSchema::missingTables($pdo, SalesSchema::COMPANY_TABLES);
    if ($missing !== []) {
        json_response(['ok' => false, 'message' => SalesSchema::migrateHint($missing)], 503);
    }

    if (!class_exists(CompanyController::class)) {
        json_response([
            'ok' => false,
            'message' => 'Company API classes are missing on the server. Upload app/Controllers/CompanyController.php, app/Services/CompanyService.php, app/Repositories/CompanyRepository.php, and app/Policies/CompanyPolicy.php.',
        ], 500);
    }

    $result = CompanyController::make($pdo)->action(
        $user,
        $action,
        $b,
        $_FILES,
        $_POST
    );
    json_response($result->toArray(), $result->http);
} catch (Throwable $e) {
    error_log('companies.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $message = 'The sales register could not be loaded. Check the PHP error log for companies.php.';
    if (is_master_admin()) {
        $message .= ' ' . $e->getMessage();
    }
    json_response(['ok' => false, 'message' => $message], 500);
}
