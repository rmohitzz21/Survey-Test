<?php
/**
 * Deploy smoke: DB grants table + schema + file presence.
 * Usage: C:\xampp\php\php.exe tests/_smoke-deploy-check.php
 */
$root = dirname(__DIR__);
require $root . '/includes/db.php';
require $root . '/includes/functions.php';
require $root . '/includes/schema-update.php';

$fail = 0;
function ok(string $m): void { echo "  OK  $m\n"; }
function bad(string $m): void { global $fail; $fail++; echo "  FAIL $m\n"; }

echo "deploy-smoke\n";
echo 'DB=' . DB_NAME . ' @ ' . DB_HOST . "\n";

$required = [
    'public/admin/index.php',
    'public/api/admin-dashboard.php',
    'public/api/accounts.php',
    'public/api/inquiry.php',
    'public/api/inquiries.php',
    'includes/functions.php',
    'includes/auth.php',
    'includes/schema-update.php',
    'includes/portal/render.php',
    'includes/portal/boot.php',
    'includes/portal/app-script.php',
    'includes/portal/modals.php',
    'public/assets/js/sp-core.js',
    'app/Bootstrap/paths.php',
    'app/Bootstrap/autoload.php',
    'app/Policies/InquiryPolicy.php',
    'app/Repositories/InquiryRepository.php',
    'app/Services/InquiryService.php',
    'app/Controllers/InquiryController.php',
    'app/Controllers/FollowUpController.php',
    'app/Controllers/AccountController.php',
    'app/Controllers/LeaveController.php',
    'app/Middleware/JsonApiGate.php',
    'app/Services/FollowUpService.php',
    'app/Services/AccountService.php',
    'app/Services/LeaveService.php',
    'app/Policies/FollowUpPolicy.php',
    'app/Policies/AccountPolicy.php',
    'app/Policies/LeavePolicy.php',
    'app/Repositories/FollowUpRepository.php',
    'app/Repositories/AccountRepository.php',
    'app/Repositories/LeaveRepository.php',
    'public/api/followup.php',
    'public/api/leave.php',
    'public/api/notifications.php',
    'public/api/categories.php',
    'app/Controllers/NotificationController.php',
    'app/Controllers/CategoryController.php',
    'app/Services/NotificationService.php',
    'app/Services/CategoryService.php',
    'app/Policies/NotificationPolicy.php',
    'app/Policies/CategoryPolicy.php',
    'app/Repositories/NotificationRepository.php',
    'app/Repositories/CategoryRepository.php',
    'app/Controllers/HolidayController.php',
    'app/Controllers/AnnouncementController.php',
    'app/Controllers/NoteController.php',
    'app/Services/HolidayService.php',
    'app/Services/AnnouncementService.php',
    'app/Services/NoteService.php',
    'public/api/holidays.php',
    'public/api/announcements.php',
    'public/api/notes.php',
    'app/Controllers/WarningController.php',
    'app/Controllers/MessageController.php',
    'app/Controllers/ResourceController.php',
    'app/Services/WarningService.php',
    'app/Services/MessageService.php',
    'app/Services/ResourceService.php',
    'public/api/warnings.php',
    'public/api/messages.php',
    'public/api/resources.php',
    'app/Controllers/TeamController.php',
    'app/Controllers/UploadController.php',
    'app/Controllers/AdminDashboardController.php',
    'app/Services/TeamService.php',
    'app/Services/UploadService.php',
    'app/Services/AdminDashboardService.php',
    'public/api/teams.php',
    'public/api/upload.php',
    'app/Controllers/AuthController.php',
    'app/Services/AuthService.php',
    'app/Policies/AuthPolicy.php',
    'app/Repositories/AuthRepository.php',
    'public/api/login.php',
    'public/api/signup.php',
    'public/api/logout.php',
    'composer.json',
    'views/inquiries.php',
    'views/approvals.php',
    'public/index.php',
    'public/manage-user.php',
    'public/migrate.php',
];
foreach ($required as $rel) {
    $p = $root . '/' . $rel;
    if (is_file($p)) ok("file $rel");
    else bad("missing $rel");
}

$needles = [
    'public/admin/index.php' => ['Manage Role', 'adminDash', 'save_view_grants', 'dark-mode'],
    'public/api/accounts.php' => ['AccountController', 'JsonApiGate'],
    'public/api/leave.php' => ['LeaveController', 'JsonApiGate'],
    'public/api/notifications.php' => ['NotificationController', 'JsonApiGate', 'session_write_close'],
    'public/api/categories.php' => ['CategoryController', 'JsonApiGate'],
    'public/api/holidays.php' => ['HolidayController', 'JsonApiGate'],
    'public/api/announcements.php' => ['AnnouncementController', 'JsonApiGate'],
    'public/api/notes.php' => ['NoteController', 'JsonApiGate'],
    'public/api/warnings.php' => ['WarningController', 'JsonApiGate'],
    'public/api/messages.php' => ['MessageController', 'JsonApiGate'],
    'public/api/resources.php' => ['ResourceController', 'JsonApiGate'],
    'public/api/teams.php' => ['TeamController', 'JsonApiGate'],
    'public/api/upload.php' => ['UploadController', 'JsonApiGate'],
    'public/api/admin-dashboard.php' => ['AdminDashboardController', 'JsonApiGate'],
    'public/api/login.php' => ['AuthController', '->login('],
    'public/api/signup.php' => ['AuthController', '->signup('],
    'public/api/logout.php' => ['AuthController', '->logout('],
    'includes/functions.php' => ['ensure_user_view_grants_table', 'view_grant_subjects', 'save_view_grants'],
    'includes/schema-update.php' => ['user_view_grants'],
    'includes/portal/app-script.php' => ['viewGrantSubjects'],
    'views/approvals.php' => ['admin/?panel=role'],
    'public/api/inquiries.php' => ['InquiryController', 'JsonApiGate', '->create('],
    'public/api/inquiry.php' => ['InquiryController', 'JsonApiGate'],
    'public/api/followup.php' => ['FollowUpController', 'JsonApiGate'],
    'public/api/_bootstrap.php' => ['autoload.php'],
    'app/Services/InquiryService.php' => ['function create', 'function listFor', 'function delete', 'function handleAction', 'function stageUpdate'],
    'app/Services/FollowUpService.php' => ['function add', 'function complete', 'function loadAll'],
    'app/Services/AccountService.php' => ['function list', 'function handleAction', 'save_view_grants'],
    'app/Services/LeaveService.php' => ['function list', 'function request', 'function decide', 'function cancel'],
    'app/Middleware/JsonApiGate.php' => ['function staff', 'function auth', 'function staffGetOrPost'],
    'app/Services/NotificationService.php' => ['function list', 'mark_read', 'clear_all'],
    'app/Services/CategoryService.php' => ['function list', 'function add', 'function remove'],
    'app/Services/HolidayService.php' => ['function list', 'function save', 'failError'],
    'app/Services/AnnouncementService.php' => ['function post', 'function markSeen'],
    'app/Services/NoteService.php' => ['function handleAction', 'Please add a title'],
    'app/Services/WarningService.php' => ['STRIKE', 'function issue', 'function revoke'],
    'app/Services/MessageService.php' => ['function contacts', 'function sendFile'],
    'app/Services/ResourceService.php' => ['function upload', 'sp_upload_ok'],
    'app/Services/TeamService.php' => ['function list', 'function assignTask', 'function setMembers'],
    'app/Services/UploadService.php' => ['inquiry_id', 'step_id', 'sp_upload_ok'],
    'app/Services/AdminDashboardService.php' => ['function snapshot', 'overdue_list', 'grant_viewers'],
    'app/Services/AuthService.php' => ['function login', 'function signup', 'function logout'],
];
foreach ($needles as $rel => $list) {
    $txt = file_get_contents($root . '/' . $rel);
    foreach ($list as $n) {
        if (str_contains($txt, $n)) ok("$rel contains $n");
        else bad("$rel missing $n");
    }
}

try {
    $exists = (bool)$pdo->query("SHOW TABLES LIKE 'user_view_grants'")->fetchColumn();
    if (!$exists) {
        ensure_user_view_grants_table($pdo);
        $exists = (bool)$pdo->query("SHOW TABLES LIKE 'user_view_grants'")->fetchColumn();
    }
    if ($exists) ok('user_view_grants table exists');
    else bad('user_view_grants table missing after ensure');

    $cols = $pdo->query('DESCRIBE user_view_grants')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['id', 'viewer_name', 'subject_name', 'granted_by', 'created_at'] as $c) {
        if (in_array($c, $cols, true)) ok("column $c");
        else bad("column $c missing");
    }

    save_view_grants($pdo, '__smoke_viewer__', ['Admin', '__smoke_viewer__', 'Admin'], 'smoke');
    $subs = view_grant_subjects($pdo, '__smoke_viewer__');
    if ($subs === ['Admin']) ok('save_view_grants unique + drop self');
    else bad('save_view_grants unexpected: ' . json_encode($subs));

    $map = load_view_grants_map($pdo);
    if (!empty($map['__smoke_viewer__']) && in_array('Admin', $map['__smoke_viewer__'], true)) {
        ok('load_view_grants_map');
    } else {
        bad('load_view_grants_map');
    }

    save_view_grants($pdo, '__smoke_viewer__', [], 'smoke');
    if (view_grant_subjects($pdo, '__smoke_viewer__') === []) ok('clear grants');
    else bad('clear grants failed');

    $results = sp_run_schema_update($pdo);
    $hit = false;
    $errs = 0;
    foreach ($results as [$t, $m]) {
        if (stripos($m, 'user_view_grants') !== false) {
            $hit = true;
            ok("schema-update: $m");
        }
        if ($t === 'err') {
            $errs++;
            bad("schema err: $m");
        }
    }
    if (!$hit) bad('schema-update did not mention user_view_grants');
    if ($errs === 0) ok('schema-update has no errors');
} catch (Throwable $e) {
    bad('DB/runtime: ' . $e->getMessage());
}

echo $fail ? "\nFAILED ($fail)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
