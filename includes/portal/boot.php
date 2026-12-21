<?php
/**
 * Shared portal bootstrap: auth, DB, and page-scoped data seeds (Phase 2).
 * Expects to be loaded from document root via includes/portal/render.php.
 */
ob_start();
require_once __DIR__ . '/../../app/Bootstrap/autoload.php'; // App\* in views (limits, enums)
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/pages.php';

sp_session_start();
require_auth('login.php');

// Maintenance mode: show the offline page to everyone but Master Admin, who
// keeps access to operate and to switch the mode back to live.
if (sp_is_maintenance() && !is_master_admin()) {
    sp_render_maintenance_page();
}

if (!isset($spPage) || !is_string($spPage) || $spPage === '') {
    http_response_code(500);
    exit('Portal page not configured.');
}

$spPages = sp_portal_pages();
if (!isset($spPages[$spPage])) {
    http_response_code(404);
    exit('Unknown portal page.');
}

$spPageMeta = $spPages[$spPage];
$user = current_user();
$role = (string)($user['role'] ?? '');

if (!empty($spPageMeta['staff_only']) && $role === 'Client') {
    header('Location: index.php');
    exit;
}
if (!empty($spPageMeta['admin_only']) && !is_admin()) {
    header('Location: index.php');
    exit;
}

// Deep-link compatibility: old index.php?inq=… bookmarks → inquiries page
if ($spPage === 'dashboard' && isset($_GET['inq']) && (string)$_GET['inq'] !== '') {
    $q = 'inq=' . rawurlencode((string)$_GET['inq']);
    header('Location: inquiries.php?' . $q);
    exit;
}

// Only include views and modal packs this signed-in user can open.
$spAllowedPages = array_filter($spPages, static function (array $page) use ($role): bool {
    return (empty($page['staff_only']) || $role !== 'Client')
        && (empty($page['admin_only']) || is_admin());
});
$spModalPacks = [];
$spBoot = [];
foreach ($spAllowedPages as $page) {
    $spModalPacks = array_unique(array_merge($spModalPacks, $page['modals']));
    $spBoot += array_filter($page['boot']);
}
$spNeedInquiries = !empty($spBoot['inquiries']);
$spNeedFollowupsAll = !empty($spBoot['followups_all']);
$spNeedClientNames = !empty($spBoot['client_names']);
$spNeedJourneyStats = !empty($spBoot['journey_stats']);

$accounts = load_accounts($pdo);
$viewGrantSubjects = is_admin() ? [] : view_grant_subjects($pdo, (string)($user['name'] ?? ''));
$canFilterEmployees = is_admin() || count($viewGrantSubjects) > 0;

// Lightweight seeds used by Alpine even when page skips heavy graphs
$inquiries = [];
$nextId = '';
$_allClientNames = [];
$allFollowUps = [];

if ($spNeedInquiries) {
    $inquiries = load_inquiries($pdo, $user);
    $nextId = next_inquiry_id($pdo);
}

if ($spNeedClientNames) {
    if (is_admin()) {
        $_allClientNames = $pdo->query("SELECT DISTINCT client FROM inquiries WHERE client!='' ORDER BY client")->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $_cnNames = array_values(array_unique(array_merge([(string)$user['name']], $viewGrantSubjects)));
        $_cnPh = implode(',', array_fill(0, count($_cnNames), '?'));
        $_cn = $pdo->prepare("SELECT DISTINCT i.client FROM inquiries i
            LEFT JOIN inquiry_steps s ON s.inquiry_id=i.id
            WHERE i.client!='' AND (
                i.created_by IN ($_cnPh) OR i.current_owner IN ($_cnPh)
                OR s.assigned_to IN ($_cnPh) OR s.assigned_by IN ($_cnPh)
            )
            ORDER BY i.client");
        $_cn->execute(array_merge($_cnNames, $_cnNames, $_cnNames, $_cnNames));
        $_allClientNames = $_cn->fetchAll(PDO::FETCH_COLUMN);
    }
}

// Today's follow-ups — always (sidebar Reminders badge)
$_fuToday = date('Y-m-d');
$_fuStmt  = $pdo->prepare("SELECT f.*,i.client,i.company FROM follow_ups f JOIN inquiries i ON i.id=f.inquiry_id WHERE f.completed=0 AND f.follow_up_date<=? AND f.assigned_to=? ORDER BY f.follow_up_date ASC,f.follow_up_time ASC");
$_fuStmt->execute([$_fuToday, $user['name']]);
$todayFollowUps = $_fuStmt->fetchAll();

if ($spNeedFollowupsAll) {
    $_rmSql = "SELECT f.*,i.client,i.company FROM follow_ups f JOIN inquiries i ON i.id=f.inquiry_id";
    $_rmOrd = " ORDER BY f.completed ASC,f.follow_up_date ASC,f.follow_up_time ASC";
    if (is_admin()) {
        $allFollowUps = $pdo->query($_rmSql.$_rmOrd)->fetchAll();
    } else {
        $_rmNames = array_values(array_unique(array_merge([(string)$user['name']], $viewGrantSubjects)));
        $_rmPh = implode(',', array_fill(0, count($_rmNames), '?'));
        $_rmStmt = $pdo->prepare($_rmSql." WHERE f.assigned_to IN ($_rmPh) OR f.created_by IN ($_rmPh)".$_rmOrd);
        $_rmStmt->execute(array_merge($_rmNames, $_rmNames));
        $allFollowUps = $_rmStmt->fetchAll();
    }
    foreach ($allFollowUps as &$_rfu) { $_rfu['completed'] = (int)$_rfu['completed']; } unset($_rfu);
}

// Warning badge for sidebar
try {
    $_wStmt = $pdo->prepare("SELECT COUNT(*) FROM warnings WHERE account_id=?");
    $_wStmt->execute([$user['id']]);
    $myWarnings = (int)$_wStmt->fetchColumn();
} catch (Exception $e) { $myWarnings = 0; }

// Dashboard home — counts for all four journey surfaces
$journeyStats = [
    'companies' => 0,
    'sales_inquiries' => 0,
    'client_projects' => 0,
    'internal_tasks' => 0,
];
if ($spNeedJourneyStats) {
    // Dashboard totals follow authorship, independent of assignments and view grants.
    $overall = is_admin();
    foreach (['companies', 'sales_inquiries'] as $table) {
        try {
            $count = $pdo->prepare("SELECT COUNT(*) FROM $table"
                . ($overall ? '' : ' WHERE created_by_account_id = ?'));
            $count->execute($overall ? [] : [(int)$user['id']]);
            $journeyStats[$table] = (int)$count->fetchColumn();
        } catch (Exception $e) { /* table may be absent pre-cutover */ }
    }
    try {
        // The project board stores the creator's name rather than an account ID.
        $boardCounts = $pdo->prepare(
            "SELECT COUNT(CASE WHEN COALESCE(NULLIF(inquiry_type, ''), 'Client Project') = 'Client Project' THEN 1 END) AS client_projects,
                    COUNT(CASE WHEN inquiry_type = 'Internal Usage' THEN 1 END) AS internal_tasks
             FROM inquiries" . ($overall ? '' : ' WHERE created_by = ?')
        );
        $boardCounts->execute($overall ? [] : [$user['name']]);
        $totals = $boardCounts->fetch(PDO::FETCH_ASSOC);
        $journeyStats['client_projects'] = (int)$totals['client_projects'];
        $journeyStats['internal_tasks'] = (int)$totals['internal_tasks'];
    } catch (Exception $e) { /* keep zeros */ }
}

$allStages = ['Inquiry','Communication / Proposal','Decision','Project Execution','Closure'];
$allOutcomes = ['Inquiry Received','Inquiry Created','Initial Communication','Proposal Submitted','Follow-up Sent','Awaiting Client Response','Project Won','Project Lost','Questionnaire','Link Testing','Field Work','Project Delivered','Invoice Sent','Payment Received','Inquiry Closed'];
$stepStatuses = ['New','Pending','In Progress','Client/Team Se Reply Pending','Checking Me','On Hold','Blocked','Submitted for Review','Done','Rejected','Cancelled'];

$spPageHrefs = array_intersect_key(sp_portal_hrefs(), $spAllowedPages);
$spViewFile = dirname(__DIR__, 2) . '/views/' . $spPageMeta['view'];
if (!is_file($spViewFile)) {
    http_response_code(500);
    exit('Portal view missing.');
}
