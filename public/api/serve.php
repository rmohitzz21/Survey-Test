<?php
require_once __DIR__ . '/_bootstrap.php';

require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
sp_session_start();
require_auth_json();

// ── Shared resource (any signed-in user; filename comes from the DB) ──────────
$resourceId = (int)($_GET['resource_id'] ?? 0);
if ($resourceId) {
    require_once SP_ROOT . '/includes/maintenance-library.php';
    MaintenanceLibrary::guard('resources');
    $stmt = $pdo->prepare("SELECT filename FROM resources WHERE id=?");
    $stmt->execute([$resourceId]);
    $fn = $stmt->fetchColumn();
    if ($fn === false) { http_response_code(404); exit('Not found'); }
    MaintenanceLibrary::guard(MaintenanceLibrary::fileKey($fn));
    $path = SP_ROOT.'/uploads/resources/'.basename($fn);
    if (!file_exists($path)) { http_response_code(404); exit('File missing'); }
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    // Preview in-browser only for formats a browser renders without script.
    $viewable = ['application/pdf','image/jpeg','image/png','image/gif','text/plain'];
    $inline   = !empty($_GET['inline']) && in_array($mime, $viewable, true);
    header('Content-Type: '.$mime);
    header('X-Content-Type-Options: nosniff');
    header(($inline ? 'Content-Disposition: inline; filename="' : 'Content-Disposition: attachment; filename="').rawurlencode($fn).'"');
    header('Content-Length: '.filesize($path));
    readfile($path);
    exit;
}

// ── Sales company / inquiry attachment (Phase 3+) ─────────────────────────────
$salesAttId = (int)($_GET['sales_attachment_id'] ?? 0);
if ($salesAttId) {
    require_once SP_ROOT . '/includes/functions.php';
    $user = current_user();
    if (($user['role'] ?? '') === 'Client') {
        http_response_code(403);
        exit('Forbidden');
    }
    $stmt = $pdo->prepare('SELECT * FROM sales_attachments WHERE id=?');
    $stmt->execute([$salesAttId]);
    $att = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$att) {
        http_response_code(404);
        exit('Not found');
    }
    $policy = new \App\Policies\CompanyPolicy($pdo);
    if (!empty($att['company_id'])) {
        $coStmt = $pdo->prepare(
            "SELECT c.*, ca.name AS created_by_name, ha.name AS handled_by_name
             FROM companies c
             LEFT JOIN accounts ca ON ca.id = c.created_by_account_id
             LEFT JOIN accounts ha ON ha.id = c.handled_by_account_id
             WHERE c.id = ?"
        );
        $coStmt->execute([(int)$att['company_id']]);
        $company = $coStmt->fetch(PDO::FETCH_ASSOC);
        if (!$company || !$policy->canDownload($user, $company)) {
            http_response_code(403);
            exit('Forbidden');
        }
    } elseif (!empty($att['sales_inquiry_id'])) {
        $inqPolicy = new \App\Policies\SalesInquiryPolicy($pdo);
        $inqRepo = new \App\Repositories\SalesInquiryRepository($pdo);
        $inq = $inqRepo->findById((int)$att['sales_inquiry_id']);
        if (!$inq) {
            http_response_code(404);
            exit('Not found');
        }
        $inq['active_assignee_ids'] = $inqRepo->activeAssigneeIds((int)$inq['id']);
        $inq['active_assignee_names'] = $inqRepo->activeAssigneeNames((int)$inq['id']);
        if (!$inqPolicy->canDownload($user, $inq)) {
            http_response_code(403);
            exit('Forbidden');
        }
    } elseif (!is_admin()) {
        http_response_code(403);
        exit('Forbidden');
    }
    $rel = ltrim(str_replace('\\', '/', (string)$att['storage_path']), '/');
    $path = SP_ROOT . '/' . $rel;
    if (!is_file($path)) {
        http_response_code(404);
        exit('File missing');
    }
    $fn = basename((string)$att['original_name']);
    $mime = $att['mime_type'] ?: (mime_content_type($path) ?: 'application/octet-stream');
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . rawurlencode($fn) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

$filename = basename($_GET['file'] ?? '');
if (!$filename) { http_response_code(400); exit('Bad request'); }

// ── Inquiry attachment ────────────────────────────────────────────────────────
$inquiryId = trim($_GET['inquiry_id'] ?? '');
if ($inquiryId) {
    $stmt = $pdo->prepare("SELECT id FROM inquiry_attachments WHERE inquiry_id=? AND filename=?");
    $stmt->execute([$inquiryId, $filename]);
    if (!$stmt->fetch()) { http_response_code(404); exit('Not found'); }
    // Access: admin, or user connected to this inquiry (creator, step assignee/assigner)
    $user = current_user();
    if (!is_admin()) {
        $acc = $pdo->prepare("SELECT created_by FROM inquiries WHERE id=?");
        $acc->execute([$inquiryId]);
        $creator = $acc->fetchColumn();
        if ($creator !== $user['name']) {
            $sc = $pdo->prepare("SELECT COUNT(*) FROM inquiry_steps WHERE inquiry_id=? AND (assigned_to=? OR assigned_by=?)");
            $sc->execute([$inquiryId, $user['name'], $user['name']]);
            if ((int)$sc->fetchColumn() === 0) { http_response_code(403); exit('Forbidden'); }
        }
    }
    $path = SP_ROOT.'/uploads/inq/'.$inquiryId.'/'.$filename;
    if (!file_exists($path)) { http_response_code(404); exit('File missing'); }
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    header('Content-Type: '.$mime);
    header('Content-Disposition: attachment; filename="'.rawurlencode($filename).'"');
    header('Content-Length: '.filesize($path));
    readfile($path);
    exit;
}

// ── Message attachment ────────────────────────────────────────────────────────
$msgId = (int)($_GET['msg_id'] ?? 0);
if ($msgId) {
    $user = current_user();
    $stmt = $pdo->prepare("SELECT sender_id,receiver_id,attachment,deleted_at FROM messages WHERE id=?");
    $stmt->execute([$msgId]);
    $row = $stmt->fetch();
    $allowed = \App\Repositories\MessageRepository::parseAttachmentList($row['attachment'] ?? null);
    if (!$row || !empty($row['deleted_at']) || !in_array($filename, $allowed, true)) { http_response_code(404); exit('Not found'); }
    if ((int)$row['sender_id'] !== (int)$user['id'] && (int)$row['receiver_id'] !== (int)$user['id']) {
        http_response_code(403); exit('Forbidden');
    }
    $path = SP_ROOT.'/uploads/msg/'.$msgId.'/'.$filename;
    if (!file_exists($path)) { http_response_code(404); exit('File missing'); }
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    $inline = !empty($_GET['inline']) || str_starts_with($mime, 'image/');
    header('Content-Type: '.$mime);
    header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($filename).'"');
    header('Content-Length: '.filesize($path));
    readfile($path);
    exit;
}

$gmsgId = (int)($_GET['gmsg_id'] ?? 0);
if ($gmsgId) {
    $user = current_user();
    $stmt = $pdo->prepare("SELECT gm.group_id, gm.attachment, gm.deleted_at FROM group_messages gm WHERE gm.id=?");
    $stmt->execute([$gmsgId]);
    $row = $stmt->fetch();
    $allowed = \App\Repositories\MessageRepository::parseAttachmentList($row['attachment'] ?? null);
    if (!$row || !empty($row['deleted_at']) || !in_array($filename, $allowed, true)) { http_response_code(404); exit('Not found'); }
    $mem = $pdo->prepare('SELECT 1 FROM chat_group_members WHERE group_id=? AND account_id=?');
    $mem->execute([(int)$row['group_id'], (int)$user['id']]);
    if (!$mem->fetchColumn()) { http_response_code(403); exit('Forbidden'); }
    $path = SP_ROOT.'/uploads/gmsg/'.$gmsgId.'/'.$filename;
    if (!file_exists($path)) { http_response_code(404); exit('File missing'); }
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    $inline = !empty($_GET['inline']) || str_starts_with($mime, 'image/');
    header('Content-Type: '.$mime);
    header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.rawurlencode($filename).'"');
    header('Content-Length: '.filesize($path));
    readfile($path);
    exit;
}

// ── Step attachment ───────────────────────────────────────────────────────────
$stepId = (int)($_GET['step_id'] ?? 0);
if (!$stepId) { http_response_code(400); exit('Bad request'); }

$stmt = $pdo->prepare("SELECT id FROM step_attachments WHERE step_id=? AND filename=?");
$stmt->execute([$stepId, $filename]);
if (!$stmt->fetch()) { http_response_code(404); exit('Not found'); }

// Access: admin, or user connected to this step (assignee, assigner, or inquiry creator)
if (!is_admin()) {
    $user = $user ?? current_user();
    $sc = $pdo->prepare("SELECT s.assigned_to, s.assigned_by, i.created_by FROM inquiry_steps s JOIN inquiries i ON i.id=s.inquiry_id WHERE s.id=?");
    $sc->execute([$stepId]);
    $sr = $sc->fetch();
    if (!$sr || ($sr['assigned_to'] !== $user['name'] && $sr['assigned_by'] !== $user['name'] && $sr['created_by'] !== $user['name'])) {
        http_response_code(403); exit('Forbidden');
    }
}

$path = SP_ROOT.'/uploads/'.$stepId.'/'.$filename;
if (!file_exists($path)) { http_response_code(404); exit('File missing'); }

$mime = mime_content_type($path) ?: 'application/octet-stream';
header('Content-Type: '.$mime);
header('Content-Disposition: attachment; filename="'.rawurlencode($filename).'"');
header('Content-Length: '.filesize($path));
readfile($path);
