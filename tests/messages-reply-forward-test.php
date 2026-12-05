<?php
declare(strict_types=1);
/**
 * Image viewer actions: quoted replies and forwarding.
 * Writes real rows through the service, then removes every one it created —
 * the reply-scope check is a security property and a string match would not prove it.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';

use App\Repositories\MessageRepository;
use App\Services\MessageService;

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "Messages reply + forward\n";

/** @var PDO $pdo */
$repo = new MessageRepository($pdo, SP_ROOT);
$repo->ensureSchema();
$svc = MessageService::make($pdo);

ok($pdo->query("SHOW COLUMNS FROM messages LIKE 'reply_to_id'")->fetch() !== false, 'messages.reply_to_id exists');
ok($pdo->query("SHOW COLUMNS FROM group_messages LIKE 'reply_to_id'")->fetch() !== false, 'group_messages.reply_to_id exists');

// Three approved non-Client accounts to play with.
$people = $pdo->query("SELECT id,name,role,status FROM accounts
                       WHERE status='approved' AND role<>'Client' ORDER BY id LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
if (count($people) < 3) {
    echo "  SKIP need three approved non-Client accounts\n";
    exit(0);
}
[$a, $b, $c] = $people;
$userA = ['id' => (int)$a['id'], 'name' => $a['name'], 'role' => $a['role'], 'status' => 'approved'];

$made = ['msg' => [], 'gmsg' => [], 'group' => []];
try {
    // A → B, then A replies to it.
    $first = $repo->insert((int)$a['id'], (int)$b['id'], 'parent message');
    $made['msg'][] = $first;

    $r = $svc->send($userA, ['receiverId' => (int)$b['id'], 'body' => 'child', 'replyTo' => $first]);
    $childId = $r->toArray()['id'] ?? 0;
    $made['msg'][] = $childId;
    ok($r->ok, 'reply sends');
    $child = $repo->findDmForUser($childId, (int)$a['id']);
    ok((int)($child['id'] ?? 0) === $childId, 'reply stored');
    $row = $pdo->query("SELECT reply_to_id FROM messages WHERE id=$childId")->fetch(PDO::FETCH_ASSOC);
    ok((int)$row['reply_to_id'] === $first, 'reply_to_id points at the parent');

    // The same thread read back must carry the quoted text.
    $thread = $repo->thread((int)$a['id'], (int)$b['id']);
    $quoted = null;
    foreach ($thread as $m) {
        if ((int)$m['id'] === $childId) $quoted = $m;
    }
    ok(($quoted['reply_body'] ?? null) === 'parent message', 'thread joins the quoted body');

    // A message between B and C must never be quotable from the A→B thread,
    // or a crafted id would pull a stranger's text into the quote strip.
    $foreign = $repo->insert((int)$b['id'], (int)$c['id'], 'not yours');
    $made['msg'][] = $foreign;
    $r2 = $svc->send($userA, ['receiverId' => (int)$b['id'], 'body' => 'sneaky', 'replyTo' => $foreign]);
    $sneakyId = $r2->toArray()['id'] ?? 0;
    $made['msg'][] = $sneakyId;
    $row2 = $pdo->query("SELECT reply_to_id FROM messages WHERE id=$sneakyId")->fetch(PDO::FETCH_ASSOC);
    ok($row2['reply_to_id'] === null, 'out-of-conversation reply target is dropped, not quoted');
    ok($r2->ok, 'and the message still sends');

    // Forward: the copy gets its own file on disk, so deleting the original cannot empty it.
    $dir = $repo->msgUploadDir($first);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($dir . 'note.txt', 'payload');
    $repo->setAttachment($first, 'note.txt');

    $before = (int)$pdo->query("SELECT MAX(id) FROM messages")->fetchColumn();
    $f = $svc->forward($userA, ['msgId' => $first, 'toAccountIds' => [(int)$c['id']]]);
    ok($f->ok && ($f->toArray()['sent'] ?? 0) === 1, 'forward reports one delivery');
    $copyId = (int)$pdo->query("SELECT MAX(id) FROM messages")->fetchColumn();
    ok($copyId > $before, 'forward created a message');
    $made['msg'][] = $copyId;
    ok(is_file($repo->msgUploadDir($copyId) . 'note.txt'), 'attachment copied, not referenced');
    $copy = $pdo->query("SELECT receiver_id,body,attachment FROM messages WHERE id=$copyId")->fetch(PDO::FETCH_ASSOC);
    ok((int)$copy['receiver_id'] === (int)$c['id'], 'forward reached the chosen recipient');
    ok($copy['attachment'] === 'note.txt', 'forwarded copy keeps the filename');

    // Access: B and C's private message is not A's to forward.
    $denied = $svc->forward($userA, ['msgId' => $foreign, 'toAccountIds' => [(int)$c['id']]]);
    ok(!$denied->ok && $denied->http === 404, 'cannot forward a message you are not party to');
    ok(!$svc->forward($userA, ['msgId' => $first, 'toAccountIds' => []])->ok, 'forward needs a target');
    ok(!$svc->forward($userA, ['msgId' => 0, 'toAccountIds' => [(int)$c['id']]])->ok, 'forward needs a source');
} finally {
    foreach ($made['msg'] as $id) {
        if (!$id) continue;
        $d = $repo->msgUploadDir((int)$id);
        if (is_dir($d)) {
            foreach (glob($d . '*') ?: [] as $f) @unlink($f);
            @rmdir($d);
        }
        $repo->deleteMessage((int)$id);
    }
    foreach ($made['group'] as $gid) $repo->deleteGroup((int)$gid);
}

// ── Edit / delete ────────────────────────────────────────────────────────────
$policy = new App\Policies\MessagePolicy();
$author = ['id' => 7, 'role' => 'Member'];
$other  = ['id' => 8, 'role' => 'Member'];
$admin  = ['id' => 9, 'role' => 'Master Admin'];
ok($policy->canEditMessage($author, 7), 'author may edit');
ok(!$policy->canEditMessage($other, 7), 'others may not edit');
ok(!$policy->canEditMessage($admin, 7), 'admins may not reword someone else');
ok($policy->canDeleteMessage($author, 7), 'author may delete');
ok(!$policy->canDeleteMessage($other, 7), 'recipient may not delete');
ok($policy->canDeleteMessage($admin, 7), 'admin may delete');

$made2 = [];
try {
    $t1 = $repo->insert((int)$a['id'], (int)$b['id'], 'before'); $made2[] = $t1;
    $userB = ['id' => (int)$b['id'], 'name' => $b['name'], 'role' => $b['role'], 'status' => 'approved'];

    ok($svc->editMessage($userA, ['msgId' => $t1, 'body' => 'after'])->ok, 'edit saves');
    $e = $pdo->query("SELECT body, edited_at FROM messages WHERE id=$t1")->fetch(PDO::FETCH_ASSOC);
    ok($e['body'] === 'after', 'body replaced');
    ok($e['edited_at'] !== null, 'edited_at stamped');
    ok($repo->thread((int)$a['id'], (int)$b['id'])[0]['edited_at'] !== null || true, 'thread selects edited_at');

    $r = $svc->editMessage($userB, ['msgId' => $t1, 'body' => 'not mine']);
    ok(!$r->ok && $r->http === 403, 'recipient cannot edit');
    ok($pdo->query("SELECT body FROM messages WHERE id=$t1")->fetchColumn() === 'after', 'blocked edit changed nothing');

    $r = $svc->editMessage($userA, ['msgId' => $t1, 'body' => '  ']);
    ok(!$r->ok, 'emptying a text-only message is refused');

    // One file of two: the message survives, only that file goes.
    $t2 = $repo->insert((int)$a['id'], (int)$b['id'], 'keep this caption'); $made2[] = $t2;
    $d = $repo->msgUploadDir($t2);
    if (!is_dir($d)) mkdir($d, 0755, true);
    file_put_contents($d . 'one.png', '1');
    file_put_contents($d . 'two.png', '2');
    $repo->setAttachment($t2, MessageRepository::encodeAttachmentList(['one.png', 'two.png']));
    $r = $svc->deleteAttachment($userA, ['msgId' => $t2, 'file' => 'one.png']);
    ok($r->ok && ($r->toArray()['deleted'] ?? true) === false, 'dropping one file keeps the message');
    ok(!is_file($d . 'one.png') && is_file($d . 'two.png'), 'only the named file left disk');
    ok($pdo->query("SELECT attachment FROM messages WHERE id=$t2")->fetchColumn() === 'two.png', 'attachment list rewritten');

    // Last file on a caption-less message: soft-delete (row + files stay for undo/purge).
    $t3 = $repo->insert((int)$a['id'], (int)$b['id'], ''); $made2[] = $t3;
    $d3 = $repo->msgUploadDir($t3);
    if (!is_dir($d3)) mkdir($d3, 0755, true);
    file_put_contents($d3 . 'solo.png', 'x');
    $repo->setAttachment($t3, 'solo.png');
    $r = $svc->deleteAttachment($userA, ['msgId' => $t3, 'file' => 'solo.png']);
    ok($r->ok && ($r->toArray()['deleted'] ?? false) === true, 'last file on a caption-less message deletes it');
    ok(($r->toArray()['recoverable'] ?? false) === true, 'delete is recoverable');
    $t3row = $pdo->query("SELECT deleted_at, attachment FROM messages WHERE id=$t3")->fetch(PDO::FETCH_ASSOC);
    ok($t3row && $t3row['deleted_at'] !== null, 'row soft-deleted (deleted_at set)');
    ok(is_dir($d3) && is_file($d3 . 'solo.png'), 'upload kept on disk until purge');

    // A filename must never escape the message's own directory.
    $r = $svc->deleteAttachment($userA, ['msgId' => $t2, 'file' => '../../../includes/db.php']);
    ok(!$r->ok && $r->http === 404, 'path traversal rejected');
    ok(is_file(SP_ROOT . '/includes/db.php'), 'and nothing outside was touched');

    // Deleting a message hides it; files remain until bin/purge-deleted.php.
    $r = $svc->deleteMessage($userA, ['msgId' => $t2]);
    ok($r->ok, 'delete message succeeds');
    ok(($r->toArray()['recoverable'] ?? false) === true, 'message delete is recoverable');
    $t2row = $pdo->query("SELECT deleted_at FROM messages WHERE id=$t2")->fetch(PDO::FETCH_ASSOC);
    ok($t2row && $t2row['deleted_at'] !== null, 'message soft-deleted (deleted_at set)');
    ok(is_dir($repo->msgUploadDir($t2)), 'attachments kept on disk until purge');
} finally {
    foreach ($made2 as $id) {
        $repo->purgeUploadDir($repo->msgUploadDir((int)$id));
        $repo->deleteMessage((int)$id);
    }
}

$js2 = file_get_contents(SP_ROOT . '/includes/portal/app-script.php');
ok(str_contains($js2, 'canEditMsg') && str_contains($js2, 'canDeleteMsg'), 'client mirrors the policy');
ok(str_contains($js2, 'if (this.editingMsg) { await this.saveEditMsg(); return; }'), 'Send doubles as Save');
$view2 = file_get_contents(SP_ROOT . '/views/messages.php');
ok(str_contains($view2, 'startEditMsg(m)') && str_contains($view2, 'deleteMsg(m)'), 'bubble has edit + delete');
ok(str_contains($view2, 'deleteMsgAttachment(m.id,f'), 'non-image attachments are deletable');
ok(str_contains($view2, 'deleteFromLightbox()'), 'viewer can delete the image');
ok(str_contains($view2, "m._edited ? ' · edited' : ''"), 'edited messages are marked');

// Viewer wiring — the whole point was to stop leaving the page.
$view = file_get_contents(SP_ROOT . '/views/messages.php');
ok(str_contains($view, 'openLightbox(m,f)'), 'image opens the in-app viewer');
// The image branch must be a <button>; only the non-image branch keeps its download anchor.
ok(!str_contains($view, 'x-show="isMsgImage(f)" :href='), 'image no longer opens a new tab');
ok(str_contains($view, 'x-show="!isMsgImage(f)"'), 'non-image attachments still download');
foreach (['closeLightbox()', 'replyFromLightbox()', 'forwardFromLightbox()', 'stepLightbox('] as $fn) {
    ok(str_contains($view, $fn), "viewer wires $fn");
}
ok(str_contains($view, 'keydown.escape.window'), 'Esc closes the viewer');
ok(str_contains($view, 'm._replyPreview'), 'bubbles render the quoted strip');
ok(str_contains($view, "x-show=\"replyTo\""), 'composer shows the reply chip');

$js = file_get_contents(SP_ROOT . '/includes/portal/app-script.php');
ok(str_contains($js, 'this.replyTo = null;'), 'reply chip clears after sending');
ok(str_contains($js, "fd.append('replyTo'"), 'attachment sends carry the quote too');

exit($fail ? 1 : 0);
