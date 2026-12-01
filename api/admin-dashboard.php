<?php
/**
 * Live admin dashboard snapshot — polled by /admin for real-time KPIs.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

sp_session_start();
require_auth_json();
if (!is_admin()) {
    json_response(['ok' => false, 'message' => 'Access denied'], 403);
}

$openCount = 0;
$overdueCount = 0;
$closedCount = 0;
$overdueList = [];
$recentList = [];
$byOwner = [];

try {
    $all = $pdo->query(
        "SELECT id, client, company, due_date, due_time, stage, outcome, current_owner, email_subject, created_at
         FROM inquiries ORDER BY created_at DESC"
    )->fetchAll();
    $recentList = array_slice($all, 0, 12);
    foreach ($all as $r) {
        $owner = trim((string)($r['current_owner'] ?? '')) ?: 'Unassigned';
        if (!isset($byOwner[$owner])) {
            $byOwner[$owner] = ['open' => 0, 'overdue' => 0, 'closed' => 0];
        }
        if (is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? '')) {
            $closedCount++;
            $byOwner[$owner]['closed']++;
            continue;
        }
        $openCount++;
        $byOwner[$owner]['open']++;
        $dueTs = due_ts($r['due_date'] ?? null, $r['due_time'] ?? null);
        if ($dueTs !== null && $dueTs < time()) {
            $overdueCount++;
            $byOwner[$owner]['overdue']++;
            $overdueList[] = [
                'id' => $r['id'],
                'short' => short_inquiry_id($r['id']),
                'client' => $r['client'] ?? '',
                'company' => $r['company'] ?? '',
                'due_date' => $r['due_date'] ?? '',
                'due_time' => $r['due_time'] ?? '',
                'current_owner' => $r['current_owner'] ?? '',
                'email_subject' => $r['email_subject'] ?? '',
                'due_ts' => $dueTs,
            ];
        }
    }
    usort($overdueList, fn($a, $b) => ($a['due_ts'] ?? 0) <=> ($b['due_ts'] ?? 0));
    $overdueList = array_slice($overdueList, 0, 15);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Could not load dashboard'], 500);
}

$grantsMap = load_view_grants_map($pdo);
$grantViewers = count(array_filter($grantsMap, fn($s) => !empty($s)));
$staffCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM accounts WHERE status='approved' AND role<>'Client'"
)->fetchColumn();

$ownerRows = [];
foreach ($byOwner as $name => $c) {
    $ownerRows[] = [
        'name' => $name,
        'open' => $c['open'],
        'overdue' => $c['overdue'],
        'closed' => $c['closed'],
        'total' => $c['open'] + $c['closed'],
    ];
}
usort($ownerRows, fn($a, $b) => $b['overdue'] <=> $a['overdue'] ?: $b['open'] <=> $a['open']);

$recentOut = array_map(static function ($r) {
    return [
        'id' => $r['id'],
        'short' => short_inquiry_id($r['id']),
        'client' => $r['client'] ?? '',
        'stage' => $r['stage'] ?? '',
        'outcome' => $r['outcome'] ?? '',
        'email_subject' => $r['email_subject'] ?? '',
        'created_at' => $r['created_at'] ?? '',
        'closed' => is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? ''),
    ];
}, $recentList);

json_response([
    'ok' => true,
    'data' => [
        'open' => $openCount,
        'overdue' => $overdueCount,
        'closed' => $closedCount,
        'total' => $openCount + $closedCount,
        'staff' => $staffCount,
        'grant_viewers' => $grantViewers,
        'overdue_list' => $overdueList,
        'recent' => $recentOut,
        'by_owner' => array_slice($ownerRows, 0, 10),
        'generated_at' => date('c'),
        'server_time' => date('Y-m-d H:i:s'),
    ],
]);
