<?php
declare(strict_types=1);
/**
 * Groups + WhatsApp chat UX needles.
 * Run: php tests/messages-groups-test.php
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';

use App\Policies\MessagePolicy;
use App\Repositories\MessageRepository;
use App\Services\MessageService;

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) {
        $fail++;
    }
}

echo "Messages groups + chat UX\n";

$policy = new MessagePolicy();
ok($policy->canCreateGroup(['id' => 1, 'status' => 'approved']), 'approved can create group');
ok(!$policy->canCreateGroup(['id' => 0]), 'empty user cannot create group');
ok($policy->canUseGroup(['id' => 1], true), 'member can use group');
ok(!$policy->canUseGroup(['id' => 1], false), 'non-member blocked');

$repoSrc = file_get_contents(dirname(__DIR__) . '/app/Repositories/MessageRepository.php');
ok(str_contains($repoSrc, 'chat_groups'), 'schema chat_groups');
ok(str_contains($repoSrc, 'group_messages'), 'schema group_messages');
ok(str_contains($repoSrc, 'last_read_message_id'), 'group unread cursor');
ok(str_contains($repoSrc, 'afterId'), 'incremental thread afterId');

$svcSrc = file_get_contents(dirname(__DIR__) . '/app/Services/MessageService.php');
ok(str_contains($svcSrc, "case 'createGroup'"), 'createGroup action');
ok(str_contains($svcSrc, "case 'sendGroup'"), 'sendGroup action');
ok(str_contains($svcSrc, "case 'sendGroupFile'"), 'sendGroupFile action');
ok(str_contains($svcSrc, "case 'renameGroup'"), 'renameGroup action');
ok(str_contains($svcSrc, "case 'addGroupMembers'"), 'addGroupMembers action');
ok(str_contains($svcSrc, "case 'deleteGroup'"), 'deleteGroup action');
ok(str_contains($svcSrc, 'normalizeBody'), 'preserve newlines helper');
$pol = file_get_contents(dirname(__DIR__) . '/app/Policies/MessagePolicy.php');
ok(str_contains($pol, 'canDeleteGroup'), 'admin-only delete policy');

$view = file_get_contents(dirname(__DIR__) . '/views/messages.php');
ok(str_contains($view, "setMsgTab('chat')"), 'Chat tab');
ok(str_contains($view, "setMsgTab('group')"), 'Group tab');
ok(str_contains($view, 'Create Group'), 'Create Group CTA');
ok(str_contains($view, 'Edit group'), 'Edit group menu');
ok(str_contains($view, 'Add members'), 'Add members menu');
ok(str_contains($view, 'Remove group'), 'Remove group menu');
ok(str_contains($view, 'for="msg-chat-file"'), 'attach via label');
ok(!str_contains($view, "msgListFilter='unread'"), 'Unread filter removed');
ok(!str_contains($view, "msgListFilter='online'"), 'Online filter removed');
ok(str_contains($view, 'onMsgComposerKeydown'), 'Ctrl+Enter send');
ok(str_contains($view, 'msg-body'), 'multi-line body class');
ok(str_contains($view, 'msg-create-modal'), 'compact create group modal');
ok(str_contains($view, ':title="m._fullTime"'), 'hover full datetime');
$css = file_get_contents(dirname(__DIR__) . '/public/assets/css/portal.css');
ok(str_contains($css, '.msg-body') && str_contains($css, 'pre-wrap'), 'CSS preserves chat newlines');
ok(str_contains($css, 'msg-create-modal'), 'modal max-height CSS');

$js = file_get_contents(dirname(__DIR__) . '/includes/portal/app-script.php');
ok(str_contains($js, 'pollOpenThread'), 'incremental poll');
ok(str_contains($js, 'createGroupSubmit'), 'create group submit');
ok(str_contains($js, 'latestMessageId'), 'ping latestMessageId wired');
ok(str_contains($js, 'onMsgComposerKeydown'), 'composer keydown helper');
// ── Conversation list ranks by last message, not by who happens to be online ──
ok(str_contains($js, '_byRecency'), 'shared recency comparator');
ok(!preg_match('/sort\(\(x,y\)\s*=>\s*\(y\.online/', $js), 'online no longer outranks recency');
foreach (['filteredContacts', 'filteredGroups'] as $getter) {
    ok((bool)preg_match('/get ' . $getter . '\(\)\s*\{.*?_byRecency/s', $js), "$getter sorts by recency");
}
// Sorting the reactive source in place would re-trigger the getter — both must copy.
ok(substr_count($js, '[...this.messagingContacts]') === 1, 'contacts copied before sort');
ok(substr_count($js, '[...(this.msgGroups || [])]') === 1, 'groups copied before sort');

// The comparator itself, ported 1:1 from app-script.php.
$byRecency = static function (array $a, array $b): int {
    $x = $a['last_at'] ?? ''; $y = $b['last_at'] ?? '';
    if ($x !== '' && $y !== '') return $x < $y ? 1 : ($x > $y ? -1 : 0);
    return $x !== '' ? -1 : ($y !== '' ? 1 : 0);
};
$rows = [
    ['name' => 'Zoe',  'last_at' => ''],
    ['name' => 'Adam', 'last_at' => '2026-12-02 09:00:00'],
    ['name' => 'Bea',  'last_at' => ''],
    ['name' => 'Cal',  'last_at' => '2026-12-02 18:30:00'],
];
usort($rows, $byRecency);
ok(array_column($rows, 'name') === ['Cal', 'Adam', 'Zoe', 'Bea'],
   'newest first, no-history keeps roster order');
ok($byRecency($rows[0], $rows[0]) === 0, 'comparator returns 0 for equals (was always -1)');
// ── List stamps carry a date once the row is not from today ──────────────────
ok(str_contains($js, '_fmtMsgListTime'), 'conversation-list date formatter');
ok((bool)preg_match('/_lastTime:\s*this\._fmtMsgListTime\(/', $js), 'contacts use it');
ok(substr_count($js, '_fmtMsgListTime(') >= 3, 'both lists + helper body wired');
ok((bool)preg_match('/_time:\s*this\._fmtTime\(m\.created_at\)/', $js),
   'thread bubbles keep the bare clock (day separators carry the date)');
$view = file_get_contents(dirname(__DIR__) . '/views/messages.php');
ok(substr_count($view, '_lastFull') === 2, 'both list stamps get a full-datetime tooltip');
ok(!str_contains($view, 'x-text="_fmtTime(f.at)"'), 'shared-files panel dated too');

// Bucket boundaries, ported from _fmtMsgListTime.
$bucket = static function (int $daysAgo): string {
    $now = new DateTimeImmutable('today');
    $d   = $now->modify("-$daysAgo days");
    $age = (int)$now->diff($d)->days;
    if ($daysAgo === 0) return 'time';
    if ($daysAgo === 1) return 'Yesterday';
    if ($age > 0 && $age < 7) return 'weekday';
    return $d->format('Y') === $now->format('Y') ? 'day-month' : 'day-month-year';
};
ok($bucket(0) === 'time', 'today shows the clock');
ok($bucket(1) === 'Yesterday', 'yesterday is named');
ok($bucket(6) === 'weekday', 'six days ago is a weekday');
ok($bucket(7) === 'day-month', 'seven days ago switches to a date');
ok($bucket(400) === 'day-month-year', 'last year carries the year');



$ping = file_get_contents(dirname(__DIR__) . '/public/api/ping.php');
ok(str_contains($ping, 'latestMessageId'), 'ping returns latestMessageId');

$api = file_get_contents(dirname(__DIR__) . '/public/api/messages.php');
ok(str_contains($api, 'sendGroupFile'), 'API accepts sendGroupFile');

$serve = file_get_contents(dirname(__DIR__) . '/public/api/serve.php');
ok(str_contains($serve, 'gmsg_id'), 'serve group attachments');

ok(class_exists(MessageService::class), 'MessageService loads');
ok(class_exists(MessageRepository::class), 'MessageRepository loads');

$enc = MessageRepository::encodeAttachmentList(['a.png', "note\nline"]);
ok(str_starts_with($enc, '['), 'multi attach encode still works');

exit($fail ? 1 : 0);
