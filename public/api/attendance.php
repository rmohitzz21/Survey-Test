<?php
declare(strict_types=1);

use App\Services\AttendanceService;

require __DIR__ . '/_bootstrap.php';
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
sp_session_start();
require_staff_json();
$user = current_user();
$admin = is_admin();
session_write_close();
header('Cache-Control: private, no-store');
$month = $_GET['month'] ?? date('Y-m');
if (!is_string($month) || !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month)) {
    json_response(['ok'=>false,'message'=>'Choose a valid month.'],400);
}
$id = (int)($_GET['account'] ?? $user['id']);
if (!$admin && $id !== (int)$user['id']) {
    json_response(['ok'=>false,'message'=>'Access denied.'],403);
}
try {
    $people = $admin ? $pdo->query("SELECT id,name FROM accounts WHERE role <> 'Client' ORDER BY name,id")->fetchAll(PDO::FETCH_ASSOC) : [];
    $sheet = (new AttendanceService($pdo))->sheet($id,$month);
    json_response(['ok'=>true,'people'=>$people,'account'=>$id,'month'=>$month,'sheet'=>$sheet]);
} catch (Throwable $e) {
    error_log('Attendance sheet: '.$e->getMessage());
    json_response(['ok'=>false,'message'=>'Attendance unavailable. Ask a Master Admin to check the attendance migration.'],503);
}
