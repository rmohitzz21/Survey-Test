<?php
/**
 * Phase 4–14 smoke: domain Controllers + JsonApiGate + Auth.
 * Run: php tests/inquiry-layer-test.php
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$fail = 0;
function assert_true(bool $cond, string $msg): void {
    global $fail;
    if ($cond) {
        echo "  OK  $msg\n";
    } else {
        echo " FAIL $msg\n";
        $fail++;
    }
}

echo "Domain layer (Phase 4–14)\n";

assert_true(class_exists(\App\Support\ServiceResult::class), 'ServiceResult autoloads');
assert_true(class_exists(\App\Policies\InquiryPolicy::class), 'InquiryPolicy autoloads');
assert_true(class_exists(\App\Repositories\InquiryRepository::class), 'InquiryRepository autoloads');
assert_true(class_exists(\App\Services\InquiryService::class), 'InquiryService autoloads');

$ok = \App\Support\ServiceResult::success(['a' => 1], 'done');
assert_true($ok->ok === true && $ok->http === 200, 'ServiceResult::success');
assert_true(($ok->toArray()['data']['a'] ?? null) === 1, 'ServiceResult::toArray data');

$flat = \App\Support\ServiceResult::successFlat(['id' => 'SP-1', 'followUpId' => null]);
$flatArr = $flat->toArray();
assert_true(($flatArr['ok'] ?? false) === true && ($flatArr['id'] ?? '') === 'SP-1', 'ServiceResult::successFlat top-level id');
assert_true(!array_key_exists('data', $flatArr), 'successFlat has no nested data key');

$ff = \App\Support\ServiceResult::failFlat('blocked', 409, ['openSteps' => 2]);
$ffArr = $ff->toArray();
assert_true(($ffArr['ok'] ?? true) === false && ($ffArr['openSteps'] ?? 0) === 2 && $ff->http === 409, 'failFlat openSteps');

$bad = \App\Support\ServiceResult::fail('Nope', 403);
assert_true($bad->ok === false && $bad->http === 403 && ($bad->toArray()['message'] ?? '') === 'Nope', 'ServiceResult::fail');

$pdo = new class extends PDO {
    public function __construct() {}
};
$policy = new \App\Policies\InquiryPolicy($pdo);

assert_true($policy->canDelete(['role' => 'Master Admin', 'name' => 'A']) === true, 'Master Admin can delete');
assert_true($policy->canDelete(['role' => 'Admin', 'name' => 'A']) === false, 'Admin cannot delete');
assert_true($policy->canDelete(['role' => 'Member', 'name' => 'A']) === false, 'Member cannot delete');
assert_true($policy->canList(['name' => 'Ada']) === true, 'Named user can list');
assert_true($policy->canList(['name' => '']) === false, 'Empty name cannot list');
assert_true($policy->canList(null) === false, 'Null user cannot list');
assert_true($policy->canCreate(['name' => 'Ada', 'role' => 'Member']) === true, 'Staff can create');
assert_true($policy->canCreate(['name' => '']) === false, 'Empty name cannot create');
assert_true($policy->canAddCategory(['role' => 'Admin']) === true, 'Admin can add category');
assert_true($policy->canAddCategory(['role' => 'Member']) === false, 'Member cannot add category');

assert_true($policy->canUpdateStage(['role' => 'Member', 'name' => 'Ada'], 'Ada') === true, 'Creator can update stage');
assert_true($policy->canUpdateStage(['role' => 'Member', 'name' => 'Bob'], 'Ada') === false, 'Non-creator cannot update stage');
assert_true($policy->canUpdateStage(['role' => 'Admin', 'name' => 'Bob'], 'Ada') === true, 'Admin can update stage');
assert_true($policy->canRejectStep(['role' => 'Member', 'name' => 'Assigner'], ['assigned_by' => 'Assigner', 'created_by' => 'C', 'assigned_to' => 'X']) === true, 'Assigner can reject');
assert_true($policy->canRejectStep(['role' => 'Member', 'name' => 'X'], ['assigned_by' => 'Assigner', 'created_by' => 'C', 'assigned_to' => 'X']) === false, 'Assignee cannot reject');

$svc = new \App\Services\InquiryService($pdo, dirname(__DIR__), $policy, new \App\Repositories\InquiryRepository($pdo, dirname(__DIR__)));
$denied = $svc->delete(['role' => 'Admin', 'name' => 'Bob'], 'SP-2026-001');
assert_true($denied->ok === false && $denied->http === 403, 'Service delete rejects non-master');

$empty = $svc->delete(['role' => 'Master Admin', 'name' => 'Root'], '');
assert_true($empty->ok === false && $empty->http === 400, 'Service delete requires id');

$unauthCreate = $svc->create(['name' => '', 'role' => 'Member'], ['emailSubject' => 'x']);
assert_true($unauthCreate->ok === false && $unauthCreate->http === 401, 'Service create rejects empty user');

$missingSubject = $svc->create(['name' => 'Ada', 'role' => 'Member'], ['client' => 'Acme']);
assert_true($missingSubject->ok === false && $missingSubject->http === 400, 'Service create requires email subject');
assert_true(str_contains($missingSubject->message, 'Email subject'), 'Email subject message');

$badFu = $svc->create(['name' => 'Ada', 'role' => 'Member'], [
    'emailSubject' => 'Hello',
    'scheduleFollowUp' => true,
    'followUpNote' => '',
    'followUpDate' => 'not-a-date',
]);
assert_true($badFu->ok === false && $badFu->http === 400, 'Service create validates follow-up');

$unknown = $svc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'nope', []);
assert_true($unknown->ok === false && $unknown->http === 400, 'handleAction unknown action');

$locked = $svc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'step_instruction', []);
assert_true($locked->ok === false && $locked->http === 403, 'step_instruction locked');

$adminOnly = $svc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'admin_remark', ['inquiryId' => 'x']);
assert_true($adminOnly->ok === false && $adminOnly->http === 403, 'admin_remark member denied');

assert_true(class_exists(\App\Controllers\InquiryController::class), 'InquiryController autoloads');
assert_true(class_exists(\App\Controllers\FollowUpController::class), 'FollowUpController autoloads');
assert_true(class_exists(\App\Services\FollowUpService::class), 'FollowUpService autoloads');
assert_true(class_exists(\App\Policies\FollowUpPolicy::class), 'FollowUpPolicy autoloads');

$fuPolicy = new \App\Policies\FollowUpPolicy();
assert_true($fuPolicy->canComplete(['role' => 'Member', 'name' => 'Ada'], ['created_by' => 'Ada', 'assigned_to' => 'Bob']) === true, 'Creator can complete FU');
assert_true($fuPolicy->canComplete(['role' => 'Member', 'name' => 'X'], ['created_by' => 'Ada', 'assigned_to' => 'Bob']) === false, 'Outsider cannot complete FU');
assert_true($fuPolicy->canDelete(['role' => 'Member', 'name' => 'Bob'], ['created_by' => 'Ada']) === false, 'Assignee cannot delete FU');
assert_true($fuPolicy->canDelete(['role' => 'Admin', 'name' => 'A'], ['created_by' => 'Ada']) === true, 'Admin can delete FU');
assert_true($fuPolicy->canLoadAll(['role' => 'Member']) === false, 'Member cannot loadAll FU');
assert_true($fuPolicy->canLoadAll(['role' => 'Admin']) === true, 'Admin can loadAll FU');

$fuSvc = new \App\Services\FollowUpService($pdo, $fuPolicy, new \App\Repositories\FollowUpRepository($pdo));
$fuBad = $fuSvc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'add', ['note' => 'x']);
assert_true($fuBad->ok === false && $fuBad->http === 400, 'FU add validates required fields');
$fuUnknown = $fuSvc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'nope', []);
assert_true($fuUnknown->ok === false && $fuUnknown->http === 400, 'FU unknown action');
$fuLoadAll = $fuSvc->handleAction(['name' => 'Ada', 'role' => 'Member'], 'loadAll', []);
assert_true($fuLoadAll->ok === false && $fuLoadAll->http === 403, 'FU loadAll member denied');

$srcInquiries = file_get_contents(dirname(__DIR__) . '/public/api/inquiries.php');
assert_true(str_contains($srcInquiries, 'InquiryController'), 'inquiries.php uses InquiryController');
assert_true(str_contains($srcInquiries, '->create('), 'API POST uses Controller::create');
assert_true(!str_contains($srcInquiries, 'next_inquiry_id'), 'API no longer calls next_inquiry_id inline');

$srcInquiry = file_get_contents(dirname(__DIR__) . '/public/api/inquiry.php');
assert_true(str_contains($srcInquiry, 'InquiryController'), 'inquiry.php uses InquiryController');
assert_true(str_contains($srcInquiry, '->action('), 'inquiry.php uses Controller::action');
assert_true(!str_contains($srcInquiry, 'stage_update'), 'inquiry.php has no inline stage_update branch');
assert_true(substr_count($srcInquiry, "\n") < 40, 'inquiry.php stays thin');

$srcFu = file_get_contents(dirname(__DIR__) . '/public/api/followup.php');
assert_true(str_contains($srcFu, 'FollowUpController'), 'followup.php uses FollowUpController');
assert_true(!str_contains($srcFu, 'INSERT INTO follow_ups'), 'followup.php has no inline INSERT');

assert_true(class_exists(\App\Controllers\AccountController::class), 'AccountController autoloads');
assert_true(class_exists(\App\Services\AccountService::class), 'AccountService autoloads');
assert_true(class_exists(\App\Policies\AccountPolicy::class), 'AccountPolicy autoloads');
assert_true(class_exists(\App\Repositories\AccountRepository::class), 'AccountRepository autoloads');

$accPolicy = new \App\Policies\AccountPolicy();
assert_true($accPolicy->canManage(['role' => 'Admin']) === true, 'Admin can manage accounts');
assert_true($accPolicy->canManage(['role' => 'Member']) === false, 'Member cannot manage accounts');
assert_true($accPolicy->canChangeRole(['role' => 'Admin']) === false, 'Admin cannot change roles');
assert_true($accPolicy->canChangeRole(['role' => 'Master Admin']) === true, 'Master Admin can change roles');
assert_true($accPolicy->isDeletingSelf(['id' => 5], 5) === true, 'Detect self-delete');
assert_true($accPolicy->isDeletingSelf(['id' => 5], 9) === false, 'Other account not self');

$accSvc = new \App\Services\AccountService($pdo, $accPolicy, new \App\Repositories\AccountRepository($pdo));
$accDenied = $accSvc->list(['role' => 'Member', 'name' => 'X']);
assert_true($accDenied->ok === false && $accDenied->http === 403, 'Account list denies member');
$accRole = $accSvc->handleAction(['role' => 'Admin', 'name' => 'A'], 'role_change', ['id' => 1, 'role' => 'Member']);
assert_true($accRole->ok === false && $accRole->http === 403, 'role_change denies Admin');
$accSelf = $accSvc->handleAction(['role' => 'Master Admin', 'name' => 'Root', 'id' => 3], 'delete', ['id' => 3]);
assert_true($accSelf->ok === false && $accSelf->http === 400, 'cannot delete own account');

$srcAcc = file_get_contents(dirname(__DIR__) . '/public/api/accounts.php');
assert_true(str_contains($srcAcc, 'AccountController'), 'accounts.php uses AccountController');
assert_true(str_contains($srcAcc, 'JsonApiGate'), 'accounts.php uses JsonApiGate');
assert_true(!str_contains($srcAcc, 'UPDATE accounts SET'), 'accounts.php has no inline UPDATE');

assert_true(class_exists(\App\Middleware\JsonApiGate::class), 'JsonApiGate autoloads');
assert_true(class_exists(\App\Controllers\LeaveController::class), 'LeaveController autoloads');
assert_true(class_exists(\App\Services\LeaveService::class), 'LeaveService autoloads');
assert_true(class_exists(\App\Policies\LeavePolicy::class), 'LeavePolicy autoloads');
assert_true(class_exists(\App\Repositories\LeaveRepository::class), 'LeaveRepository autoloads');

$leavePolicy = new \App\Policies\LeavePolicy();
assert_true($leavePolicy->canRequest(['role' => 'Member', 'name' => 'Ada']) === true, 'Member can request leave');
assert_true($leavePolicy->canRequest(['role' => 'Admin', 'name' => 'A']) === false, 'Admin cannot request leave');
assert_true($leavePolicy->canRequest(['role' => 'Client', 'name' => 'C']) === false, 'Client cannot request leave');
assert_true($leavePolicy->canDecide(['role' => 'Admin']) === true, 'Admin can decide leave');
assert_true($leavePolicy->canDecide(['role' => 'Member']) === false, 'Member cannot decide leave');
assert_true($leavePolicy->canCancel(['id' => 7], ['account_id' => 7]) === true, 'Owner can cancel leave');
assert_true($leavePolicy->canCancel(['id' => 7], ['account_id' => 8]) === false, 'Other cannot cancel leave');

$leaveSvc = new \App\Services\LeaveService($pdo, $leavePolicy, new \App\Repositories\LeaveRepository($pdo));
$leaveClient = $leaveSvc->handleAction(['role' => 'Client', 'name' => 'C', 'id' => 1], 'request', []);
assert_true($leaveClient->ok === false && $leaveClient->http === 403, 'Leave request blocks Client');
$leaveAdminReq = $leaveSvc->handleAction(['role' => 'Admin', 'name' => 'A', 'id' => 1], 'request', []);
assert_true($leaveAdminReq->ok === false && $leaveAdminReq->http === 403, 'Leave request blocks Admin');
$leaveDates = $leaveSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 2], 'request', ['reason' => 'x']);
assert_true($leaveDates->ok === false && $leaveDates->http === 400, 'Leave request needs dates');
$leaveDecide = $leaveSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 2], 'decide', ['id' => 1, 'status' => 'approved']);
assert_true($leaveDecide->ok === false && $leaveDecide->http === 403, 'Leave decide denies member');
$leaveUnknown = $leaveSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 2], 'nope', []);
assert_true($leaveUnknown->ok === false && $leaveUnknown->http === 400, 'Leave unknown action');

$srcLeave = file_get_contents(dirname(__DIR__) . '/public/api/leave.php');
assert_true(str_contains($srcLeave, 'LeaveController'), 'leave.php uses LeaveController');
assert_true(str_contains($srcLeave, 'JsonApiGate'), 'leave.php uses JsonApiGate');
assert_true(!str_contains($srcLeave, 'CREATE TABLE IF NOT EXISTS leave_requests'), 'leave.php has no inline schema');

$srcInqGate = file_get_contents(dirname(__DIR__) . '/public/api/inquiry.php');
assert_true(str_contains($srcInqGate, 'JsonApiGate'), 'inquiry.php uses JsonApiGate');

assert_true(class_exists(\App\Controllers\NotificationController::class), 'NotificationController autoloads');
assert_true(class_exists(\App\Services\NotificationService::class), 'NotificationService autoloads');
assert_true(class_exists(\App\Policies\NotificationPolicy::class), 'NotificationPolicy autoloads');
assert_true(class_exists(\App\Repositories\NotificationRepository::class), 'NotificationRepository autoloads');
assert_true(class_exists(\App\Controllers\CategoryController::class), 'CategoryController autoloads');
assert_true(class_exists(\App\Services\CategoryService::class), 'CategoryService autoloads');
assert_true(class_exists(\App\Policies\CategoryPolicy::class), 'CategoryPolicy autoloads');
assert_true(class_exists(\App\Repositories\CategoryRepository::class), 'CategoryRepository autoloads');

$nPolicy = new \App\Policies\NotificationPolicy();
assert_true($nPolicy->canUse(['id' => 1]) === true, 'Notification user with id');
assert_true($nPolicy->canUse(['id' => 0]) === false, 'Notification rejects id 0');
assert_true($nPolicy->canUse(null) === false, 'Notification rejects null');

$nSvc = new \App\Services\NotificationService($pdo, $nPolicy, new \App\Repositories\NotificationRepository($pdo));
$nDenied = $nSvc->list(['id' => 0]);
assert_true($nDenied->ok === false && $nDenied->http === 401, 'Notification list denies bad user');
$nBadAct = $nSvc->handleAction(['id' => 3], 'nope', []);
assert_true($nBadAct->ok === false && $nBadAct->http === 405, 'Notification unknown action');

$cPolicy = new \App\Policies\CategoryPolicy();
assert_true($cPolicy->canAdd(['role' => 'Admin']) === true, 'Admin can add category');
assert_true($cPolicy->canAdd(['role' => 'Member']) === false, 'Member cannot add category');
assert_true($cPolicy->canRemove(['role' => 'Member']) === false, 'Member cannot remove category');

$cSvc = new \App\Services\CategoryService($pdo, $cPolicy, new \App\Repositories\CategoryRepository($pdo));
$cAddDenied = $cSvc->handleAction(['role' => 'Member', 'name' => 'Ada'], 'add', ['name' => 'X']);
assert_true($cAddDenied->ok === false && $cAddDenied->http === 403, 'Category add denies member');
$cAddEmpty = $cSvc->handleAction(['role' => 'Admin', 'name' => 'A'], 'add', ['name' => '']);
assert_true($cAddEmpty->ok === false && $cAddEmpty->http === 400, 'Category add requires name');
$cRmDenied = $cSvc->handleAction(['role' => 'Member', 'name' => 'Ada'], 'remove', ['id' => 1]);
assert_true($cRmDenied->ok === false && $cRmDenied->http === 403, 'Category remove denies member');
$cUnknown = $cSvc->handleAction(['role' => 'Admin', 'name' => 'A'], 'nope', []);
assert_true($cUnknown->ok === false && $cUnknown->http === 400, 'Category unknown action');

$srcNotif = file_get_contents(dirname(__DIR__) . '/public/api/notifications.php');
assert_true(str_contains($srcNotif, 'NotificationController'), 'notifications.php uses NotificationController');
assert_true(str_contains($srcNotif, 'session_write_close'), 'notifications.php keeps session_write_close');
assert_true(!str_contains($srcNotif, 'UPDATE notifications SET'), 'notifications.php has no inline UPDATE');

$srcCat = file_get_contents(dirname(__DIR__) . '/public/api/categories.php');
assert_true(str_contains($srcCat, 'CategoryController'), 'categories.php uses CategoryController');
assert_true(str_contains($srcCat, 'JsonApiGate'), 'categories.php uses JsonApiGate');
assert_true(!str_contains($srcCat, 'CREATE TABLE IF NOT EXISTS project_categories'), 'categories.php has no inline schema');

assert_true(class_exists(\App\Controllers\HolidayController::class), 'HolidayController autoloads');
assert_true(class_exists(\App\Services\HolidayService::class), 'HolidayService autoloads');
assert_true(class_exists(\App\Controllers\AnnouncementController::class), 'AnnouncementController autoloads');
assert_true(class_exists(\App\Services\AnnouncementService::class), 'AnnouncementService autoloads');
assert_true(class_exists(\App\Controllers\NoteController::class), 'NoteController autoloads');
assert_true(class_exists(\App\Services\NoteService::class), 'NoteService autoloads');

$err = \App\Support\ServiceResult::failError('Admin only', 403);
$errArr = $err->toArray();
assert_true(($errArr['ok'] ?? true) === false && ($errArr['error'] ?? '') === 'Admin only' && !isset($errArr['message']), 'failError uses error key');

$hPolicy = new \App\Policies\HolidayPolicy();
assert_true($hPolicy->canManage(['role' => 'Admin']) === true, 'Admin can manage holidays');
assert_true($hPolicy->canManage(['role' => 'Member']) === false, 'Member cannot manage holidays');
$hSvc = new \App\Services\HolidayService($pdo, $hPolicy, new \App\Repositories\HolidayRepository($pdo));
$hDenied = $hSvc->handleAction(['role' => 'Member', 'name' => 'Ada'], 'save', []);
assert_true($hDenied->ok === false && $hDenied->http === 403 && (($hDenied->toArray()['error'] ?? '') === 'Admin only'), 'Holiday save denies member');
$hBadDate = $hSvc->handleAction(['role' => 'Admin', 'name' => 'A'], 'save', ['holiday_date' => 'bad', 'title' => 'X']);
assert_true($hBadDate->ok === false && $hBadDate->http === 400, 'Holiday save validates date');

$aPolicy = new \App\Policies\AnnouncementPolicy();
assert_true($aPolicy->canPost(['role' => 'Member']) === false, 'Member cannot post announcement');
$aSvc = new \App\Services\AnnouncementService($pdo, $aPolicy, new \App\Repositories\AnnouncementRepository($pdo));
$aDenied = $aSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 1], 'post', ['body' => 'Hi']);
assert_true($aDenied->ok === false && $aDenied->http === 403, 'Announcement post denies member');
$aEmpty = $aSvc->handleAction(['role' => 'Admin', 'name' => 'A', 'id' => 1], 'post', ['body' => '']);
assert_true($aEmpty->ok === false && $aEmpty->http === 400, 'Announcement post requires body');

$nNotePolicy = new \App\Policies\NotePolicy();
assert_true($nNotePolicy->canUse(['id' => 2]) === true, 'Note user ok');
$noteSvc = new \App\Services\NoteService($pdo, $nNotePolicy, new \App\Repositories\NoteRepository($pdo));
$noteBad = $noteSvc->handleAction(['id' => 0], 'list', []);
assert_true($noteBad->ok === false && $noteBad->http === 401, 'Note list denies bad user');
$noteCreate = $noteSvc->handleAction(['id' => 2], 'create', ['title' => '', 'body' => 'x']);
assert_true($noteCreate->ok === false && $noteCreate->http === 400, 'Note create requires title');

foreach ([
    'holidays.php' => ['HolidayController', 'JsonApiGate', 'CREATE TABLE IF NOT EXISTS calendar_holidays'],
    'announcements.php' => ['AnnouncementController', 'JsonApiGate', 'CREATE TABLE IF NOT EXISTS announcements'],
    'notes.php' => ['NoteController', 'JsonApiGate', 'CREATE TABLE IF NOT EXISTS call_notes'],
] as $file => [$ctrl, $gate, $schema]) {
    $src = file_get_contents(dirname(__DIR__) . '/public/api/' . $file);
    assert_true(str_contains($src, $ctrl), "$file uses $ctrl");
    assert_true(str_contains($src, $gate), "$file uses $gate");
    assert_true(!str_contains($src, $schema), "$file has no inline schema");
}

assert_true(class_exists(\App\Controllers\WarningController::class), 'WarningController autoloads');
assert_true(class_exists(\App\Services\WarningService::class), 'WarningService autoloads');
assert_true(class_exists(\App\Controllers\MessageController::class), 'MessageController autoloads');
assert_true(class_exists(\App\Services\MessageService::class), 'MessageService autoloads');
assert_true(class_exists(\App\Controllers\ResourceController::class), 'ResourceController autoloads');
assert_true(class_exists(\App\Services\ResourceService::class), 'ResourceService autoloads');

assert_true(\App\Services\WarningService::deduction(0) === 0, 'Warning deduction 0');
assert_true(\App\Services\WarningService::deduction(3) === 500, 'Warning deduction 3→500');
assert_true(\App\Services\WarningService::deduction(6) === 1000, 'Warning deduction 6→1000');

$wPolicy = new \App\Policies\WarningPolicy();
assert_true($wPolicy->canIssue(['role' => 'Member']) === false, 'Member cannot issue warning');
$wSvc = new \App\Services\WarningService($pdo, $wPolicy, new \App\Repositories\WarningRepository($pdo));
$wDenied = $wSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 1], 'issue', ['reason' => 'x', 'accountId' => 2]);
assert_true($wDenied->ok === false && $wDenied->http === 403, 'Warning issue denies member');
$wSelf = $wSvc->handleAction(['role' => 'Admin', 'name' => 'A', 'id' => 5], 'issue', ['reason' => '', 'accountId' => 5]);
assert_true($wSelf->ok === false && $wSelf->http === 400, 'Warning issue requires reason');

$mPolicy = new \App\Policies\MessagePolicy();
assert_true($mPolicy->canMessage(['role' => 'Client'], ['role' => 'Client']) === false, 'Client cannot message Client');
assert_true($mPolicy->canMessage(['role' => 'Client'], ['role' => 'Member']) === true, 'Client can message Member');
$mSvc = new \App\Services\MessageService($pdo, dirname(__DIR__), $mPolicy, new \App\Repositories\MessageRepository($pdo, dirname(__DIR__)));
$mSend = $mSvc->handleAction(['id' => 1, 'role' => 'Member'], 'send', ['receiverId' => 0, 'body' => '']);
assert_true($mSend->ok === false && $mSend->http === 400, 'Message send validates');
$mSelf = $mSvc->handleAction(['id' => 1, 'role' => 'Member'], 'send', ['receiverId' => 1, 'body' => 'hi']);
assert_true($mSelf->ok === false && $mSelf->http === 400, 'Message cannot self');

$rPolicy = new \App\Policies\ResourcePolicy();
assert_true($rPolicy->canManage(['role' => 'Admin']) === true, 'Admin can manage resources');
$rSvc = new \App\Services\ResourceService($pdo, dirname(__DIR__), $rPolicy, new \App\Repositories\ResourceRepository($pdo, dirname(__DIR__)));
$rUp = $rSvc->handleAction(['role' => 'Member', 'name' => 'Ada', 'id' => 1], 'upload', [], [], []);
assert_true($rUp->ok === false && $rUp->http === 403, 'Resource upload denies member');
$rRename = $rSvc->handleAction(['role' => 'Admin', 'name' => 'A', 'id' => 1], 'rename', ['id' => 0, 'title' => 'x']);
assert_true($rRename->ok === false && $rRename->http === 400, 'Resource rename validates id');

foreach ([
    'warnings.php' => ['WarningController', 'CREATE TABLE IF NOT EXISTS warnings'],
    'messages.php' => ['MessageController', 'CREATE TABLE IF NOT EXISTS messages'],
    'resources.php' => ['ResourceController', 'CREATE TABLE IF NOT EXISTS resources'],
] as $file => [$ctrl, $schema]) {
    $src = file_get_contents(dirname(__DIR__) . '/public/api/' . $file);
    assert_true(str_contains($src, $ctrl), "$file uses $ctrl");
    assert_true(str_contains($src, 'JsonApiGate'), "$file uses JsonApiGate");
    assert_true(!str_contains($src, $schema), "$file has no inline schema");
}

assert_true(class_exists(\App\Controllers\TeamController::class), 'TeamController autoloads');
assert_true(class_exists(\App\Services\TeamService::class), 'TeamService autoloads');
assert_true(class_exists(\App\Controllers\UploadController::class), 'UploadController autoloads');
assert_true(class_exists(\App\Services\UploadService::class), 'UploadService autoloads');
assert_true(class_exists(\App\Controllers\AdminDashboardController::class), 'AdminDashboardController autoloads');
assert_true(class_exists(\App\Services\AdminDashboardService::class), 'AdminDashboardService autoloads');

$tPolicy = new \App\Policies\TeamPolicy();
assert_true($tPolicy->canUse(['role' => 'Client', 'id' => 1]) === false, 'Client cannot use teams');
assert_true($tPolicy->canUse(['role' => 'Member', 'id' => 1]) === true, 'Member can use teams');
assert_true($tPolicy->canManage(['lead_id' => 2], ['role' => 'Member', 'id' => 2]) === true, 'Lead can manage team');
assert_true($tPolicy->canManage(['lead_id' => 2], ['role' => 'Member', 'id' => 3]) === false, 'Non-lead cannot manage');
$tSvc = new \App\Services\TeamService($pdo, $tPolicy, new \App\Repositories\TeamRepository($pdo));
$tClient = $tSvc->handleAction(['role' => 'Client', 'id' => 1, 'name' => 'C'], 'list', []);
assert_true($tClient->ok === false && $tClient->http === 403, 'Team list blocks Client');
$tSave = $tSvc->handleAction(['role' => 'Member', 'id' => 1, 'name' => 'Ada'], 'save_team', ['name' => '']);
assert_true($tSave->ok === false && $tSave->http === 400, 'Team save requires name');

$uPolicy = new \App\Policies\UploadPolicy();
assert_true($uPolicy->canUploadToInquiry(['role' => 'Admin', 'name' => 'A'], ['created_by' => 'X'], false) === true, 'Admin upload inquiry');
assert_true($uPolicy->canUploadToInquiry(['role' => 'Member', 'name' => 'Ada'], ['created_by' => 'Bob'], false) === false, 'Member off-party denied');
assert_true($uPolicy->canUploadToStep(['role' => 'Member', 'name' => 'Ada'], ['assigned_to' => 'Ada', 'assigned_by' => 'B', 'created_by' => 'C']) === true, 'Assignee upload step');
$uSvc = new \App\Services\UploadService($pdo, dirname(__DIR__), $uPolicy, new \App\Repositories\UploadRepository($pdo, dirname(__DIR__)));
$uMiss = $uSvc->handle(['role' => 'Member', 'name' => 'Ada'], [], []);
assert_true($uMiss->ok === false && str_contains($uMiss->message, 'step_id or inquiry_id'), 'Upload requires id');

$adPolicy = new \App\Policies\AdminDashboardPolicy();
assert_true($adPolicy->canView(['role' => 'Admin']) === true, 'Admin can view dashboard');
assert_true($adPolicy->canView(['role' => 'Member']) === false, 'Member cannot view dashboard');
$adSvc = new \App\Services\AdminDashboardService($pdo, $adPolicy, new \App\Repositories\AdminDashboardRepository($pdo));
$adDenied = $adSvc->snapshot(['role' => 'Member', 'name' => 'Ada']);
assert_true($adDenied->ok === false && $adDenied->http === 403, 'Dashboard denies member');

foreach ([
    'teams.php' => ['TeamController', 'CREATE TABLE IF NOT EXISTS teams'],
    'upload.php' => ['UploadController', 'INSERT INTO inquiry_attachments'],
    'admin-dashboard.php' => ['AdminDashboardController', 'SELECT id, client, company'],
] as $file => [$ctrl, $needle]) {
    $src = file_get_contents(dirname(__DIR__) . '/public/api/' . $file);
    assert_true(str_contains($src, $ctrl), "$file uses $ctrl");
    assert_true(str_contains($src, 'JsonApiGate'), "$file uses JsonApiGate");
    assert_true(!str_contains($src, $needle), "$file has no inline domain SQL/schema");
}

assert_true(class_exists(\App\Controllers\AuthController::class), 'AuthController autoloads');
assert_true(class_exists(\App\Services\AuthService::class), 'AuthService autoloads');
assert_true(class_exists(\App\Policies\AuthPolicy::class), 'AuthPolicy autoloads');
assert_true(class_exists(\App\Repositories\AuthRepository::class), 'AuthRepository autoloads');

$authPolicy = new \App\Policies\AuthPolicy();
assert_true($authPolicy->accountMaySignIn(null) === 'No account found with this email.', 'Auth null account message');
assert_true($authPolicy->accountMaySignIn(['status' => 'pending']) !== null, 'Auth pending blocked');
assert_true($authPolicy->accountMaySignIn(['status' => 'blocked']) !== null, 'Auth blocked blocked');
assert_true($authPolicy->accountMaySignIn(['status' => 'approved']) === null, 'Auth approved ok');

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
$authSvc = new \App\Services\AuthService($pdo, $authPolicy, new \App\Repositories\AuthRepository($pdo));
$loginEmpty = $authSvc->login([]);
assert_true($loginEmpty->ok === false && str_contains($loginEmpty->message, 'Email and password'), 'Login requires credentials');
$signupName = $authSvc->signup(['name' => '', 'email' => 'a@b.com', 'password' => '123456']);
assert_true($signupName->ok === false && str_contains($signupName->message, 'Full name'), 'Signup requires name');
$signupEmail = $authSvc->signup(['name' => 'Ada', 'email' => 'not-an-email', 'password' => '123456']);
assert_true($signupEmail->ok === false && str_contains($signupEmail->message, 'valid email'), 'Signup validates email');
$signupPass = $authSvc->signup(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => '123']);
assert_true($signupPass->ok === false && str_contains($signupPass->message, '6 characters'), 'Signup password length');

$srcLogin = file_get_contents(dirname(__DIR__) . '/public/api/login.php');
assert_true(str_contains($srcLogin, 'AuthController'), 'login.php uses AuthController');
assert_true(!str_contains($srcLogin, 'password_verify'), 'login.php has no inline password_verify');
$srcSignup = file_get_contents(dirname(__DIR__) . '/public/api/signup.php');
assert_true(str_contains($srcSignup, 'AuthController'), 'signup.php uses AuthController');
assert_true(!str_contains($srcSignup, 'INSERT INTO accounts'), 'signup.php has no inline INSERT');
$srcLogout = file_get_contents(dirname(__DIR__) . '/public/api/logout.php');
assert_true(str_contains($srcLogout, 'AuthController'), 'logout.php uses AuthController');
assert_true(str_contains($srcLogout, 'Location: ../login.php'), 'logout.php still redirects');

echo $fail === 0 ? "\nAll passed.\n" : "\n$fail failed.\n";
exit($fail === 0 ? 0 : 1);
