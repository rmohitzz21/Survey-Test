<?php
require_once __DIR__ . '/_bootstrap.php';

// Lightweight poll — returns only 3 values, no heavy data
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
sp_session_start();
require_auth_json();

$user = current_user();
(new \App\Services\AttendanceService($pdo))->record('ping');

// ponytail: drop the session file lock before any DB work. PHP holds an exclusive lock on the
// session file for the whole request, so this poll (15 queries + a presence UPDATE, every few
// seconds) serialises every other request from the same browser behind it — on shared hosting
// the queue burns through the per-site process cap and the host answers 500 for everything.
$csrf = csrf_token();   // must be generated while the session is still open
session_write_close();

$latestInquiry  = $pdo->query("SELECT MAX(created_at) FROM inquiries")->fetchColumn() ?: '';
try { $latestStep        = $pdo->query("SELECT MAX(id) FROM inquiry_steps")->fetchColumn() ?: 0; }        catch(Exception $e) { $latestStep = 0; }
try { $latestStepUpd     = $pdo->query("SELECT MAX(updated_at) FROM inquiry_steps")->fetchColumn() ?: ''; } catch(Exception $e) { $latestStepUpd = ''; }
try { $latestAtt         = $pdo->query("SELECT MAX(id) FROM step_attachments")->fetchColumn() ?: 0; }      catch(Exception $e) { $latestAtt = 0; }
try { $latestInqAtt      = $pdo->query("SELECT MAX(id) FROM inquiry_attachments")->fetchColumn() ?: 0; }   catch(Exception $e) { $latestInqAtt = 0; }
try { $latestHistory     = $pdo->query("SELECT MAX(id) FROM stage_history")->fetchColumn() ?: 0; }         catch(Exception $e) { $latestHistory = 0; }
try { $latestFollowUp    = $pdo->query("SELECT MAX(id) FROM follow_ups")->fetchColumn() ?: 0; }            catch(Exception $e) { $latestFollowUp = 0; }
try { $latestFuCompleted = $pdo->query("SELECT MAX(completed_at) FROM follow_ups")->fetchColumn() ?: ''; } catch(Exception $e) { $latestFuCompleted = ''; }

$pendingApprovals = is_admin()
    ? (int)$pdo->query("SELECT COUNT(*) FROM accounts WHERE status='pending'")->fetchColumn()
    : 0;

$q = $pdo->prepare("SELECT COUNT(*), COALESCE(MAX(id),0) FROM notifications WHERE account_id=? AND is_read=0");
$q->execute([$user['id']]);
[$unreadNotifications, $latestUnreadId] = array_map('intval', $q->fetch(PDO::FETCH_NUM));

$unreadMessages = 0;
$latestMessageId = 0;
try {
    $uid = (int)$user['id'];
    $q = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
    $q->execute([$uid]);
    $unreadMessages = (int)$q->fetchColumn();
    try {
        $gq = $pdo->prepare(
            "SELECT COALESCE(SUM(
                (SELECT COUNT(*) FROM group_messages gm
                 WHERE gm.group_id = m.group_id AND gm.id > m.last_read_message_id AND gm.sender_id <> ?)
             ), 0)
             FROM chat_group_members m WHERE m.account_id=?"
        );
        $gq->execute([$uid, $uid]);
        $unreadMessages += (int)$gq->fetchColumn();
    } catch (Exception $e) { /* groups not migrated yet */ }

    $dmMax = $pdo->prepare('SELECT COALESCE(MAX(id),0) FROM messages WHERE sender_id=? OR receiver_id=?');
    $dmMax->execute([$uid, $uid]);
    $latestMessageId = (int)$dmMax->fetchColumn();
    try {
        $gmMax = $pdo->prepare(
            'SELECT COALESCE(MAX(gm.id),0) FROM group_messages gm
             JOIN chat_group_members m ON m.group_id=gm.group_id AND m.account_id=?'
        );
        $gmMax->execute([$uid]);
        // Encode both streams into one monotonic-ish signal: prefer sum of max ids.
        $latestMessageId = $latestMessageId + (int)$gmMax->fetchColumn();
    } catch (Exception $e) { /* groups not migrated yet */ }
} catch (Exception $e) { $unreadMessages = 0; $latestMessageId = 0; }

try {
    $q = $pdo->prepare("SELECT COUNT(*) FROM announcements a
        LEFT JOIN announcement_reads r ON r.account_id=?
        WHERE a.created_at > COALESCE(r.last_seen_at, '1970-01-01')");
    $q->execute([$user['id']]);
    $unreadAnnouncements = (int)$q->fetchColumn();
} catch (Exception $e) { $unreadAnnouncements = 0; } // announcements table not yet migrated

$pendingLeaves = 0;
if (is_admin()) {
    try {
        $pendingLeaves = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
    } catch (Exception $e) { $pendingLeaves = 0; }
}

// ── Presence: stamp this user as active, return everyone seen in the last 2 min ──
$onlineIds = [];
$lastSeen  = new stdClass();
$stampPresence = static function (PDO $pdo, int $uid) use (&$onlineIds, &$lastSeen): void {
    if (!defined('SP_DB_FROZEN')) $pdo->prepare("UPDATE accounts SET last_seen_at=NOW() WHERE id=?")->execute([$uid]);
    $onlineIds = array_map('intval', $pdo->query(
        "SELECT id FROM accounts WHERE last_seen_at > (NOW() - INTERVAL 2 MINUTE)"
    )->fetchAll(PDO::FETCH_COLUMN));
    foreach ($pdo->query("SELECT id, last_seen_at FROM accounts WHERE last_seen_at IS NOT NULL") as $row) {
        $lastSeen->{(string)(int)$row['id']} = $row['last_seen_at'];
    }
};
try {
    $stampPresence($pdo, (int)$user['id']);
} catch (Exception $e) {
    try {
        if (!defined('SP_DB_FROZEN')) $pdo->exec("ALTER TABLE accounts ADD COLUMN last_seen_at TIMESTAMP NULL AFTER requested_at");
        $stampPresence($pdo, (int)$user['id']);
    } catch (Exception $e2) { /* presence unavailable */ }
}

json_response(['ok'=>true,'frozen'=>defined('SP_DB_FROZEN'),'onlineIds'=>$onlineIds,'lastSeen'=>$lastSeen,
    'latestInquiry'=>$latestInquiry,'latestStep'=>$latestStep,'latestStepUpd'=>$latestStepUpd,
    'latestAtt'=>$latestAtt,'latestInqAtt'=>$latestInqAtt,
    'latestHistory'=>$latestHistory,'latestFollowUp'=>$latestFollowUp,'latestFuCompleted'=>$latestFuCompleted,
    'pendingApprovals'=>$pendingApprovals,'unreadNotifications'=>$unreadNotifications,'latestUnreadId'=>$latestUnreadId,
    'unreadMessages'=>$unreadMessages,'latestMessageId'=>$latestMessageId,
    'unreadAnnouncements'=>$unreadAnnouncements,
    'pendingLeaves'=>$pendingLeaves,
    'csrf'=>$csrf
]);
