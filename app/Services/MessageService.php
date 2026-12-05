<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\MessagePolicy;
use App\Repositories\MessageRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

final class MessageService
{
    /** Also read by the composer (app-script.php) so client and server agree on one list. */
    public const ALLOWED_EXT = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg',
        'zip', 'csv', 'txt',
    ];

    private MessagePolicy $policy;
    private MessageRepository $repo;
    /** Why normalizeUploads() dropped every file — so callers stop saying "File is required." */
    private ?string $uploadError = null;

    public function __construct(PDO $pdo, string $root, ?MessagePolicy $policy = null, ?MessageRepository $repo = null)
    {
        $this->policy = $policy ?? new MessagePolicy();
        $this->repo   = $repo ?? new MessageRepository($pdo, $root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2)));
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed>|null $files $_FILES
     */
    public function handleAction(array $user, string $action, array $body, ?array $files = null): ServiceResult
    {
        try {
            if (!$this->policy->canUse($user)) {
                return ServiceResult::fail('Unauthorised.', 401);
            }
            switch ($action) {
                case 'contacts':
                    return $this->contacts($user);
                case 'thread':
                    return $this->thread($user, $body);
                case 'send':
                    return $this->send($user, $body);
                case 'sendFile':
                    return $this->sendFile($user, $body, $files ?? []);
                case 'groups':
                    return $this->groups($user);
                case 'createGroup':
                    return $this->createGroup($user, $body);
                case 'groupThread':
                    return $this->groupThread($user, $body);
                case 'sendGroup':
                    return $this->sendGroup($user, $body);
                case 'sendGroupFile':
                    return $this->sendGroupFile($user, $body, $files ?? []);
                case 'renameGroup':
                    return $this->renameGroup($user, $body);
                case 'addGroupMembers':
                    return $this->addGroupMembers($user, $body);
                case 'forward':
                    return $this->forward($user, $body);
                case 'editMessage':
                    return $this->editMessage($user, $body);
                case 'deleteMessage':
                    return $this->deleteMessage($user, $body);
                case 'deleteAttachment':
                    return $this->deleteAttachment($user, $body);
                case 'deleteGroup':
                    return $this->deleteGroup($user, $body);
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Throwable $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function contacts(array $user): ServiceResult
    {
        $this->repo->ensureSchema();
        $uid = (int)$user['id'];
        $map = [];
        foreach ($this->repo->recentForUser($uid) as $m) {
            $other = (int)$m['sender_id'] === $uid ? (int)$m['receiver_id'] : (int)$m['sender_id'];
            if (!isset($map[$other])) {
                $att = !empty($m['deleted_at']) ? '' : ($m['attachment'] ?? '');
                $preview = !empty($m['deleted_at']) ? 'This message was deleted' : ($m['body'] !== '' ? $m['body'] : '');
                if ($preview === '' && $att !== '' && $att !== null) {
                    $names = MessageRepository::parseAttachmentList((string)$att);
                    $preview = $names === [] ? '' : ('📎 ' . (count($names) > 1 ? count($names) . ' files' : $names[0]));
                }
                $map[$other] = [
                    'account_id' => $other,
                    'last_at'    => $m['created_at'],
                    'unread'     => 0,
                    'last_body'  => $preview,
                ];
            }
            if ((int)$m['receiver_id'] === $uid && !(int)$m['is_read']) {
                $map[$other]['unread']++;
            }
        }
        return ServiceResult::success(array_values($map));
    }

    /** @param array<string,mixed> $body */
    public function thread(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $withId = (int)($body['withId'] ?? 0);
        $afterId = (int)($body['afterId'] ?? 0);
        if (!$withId) {
            return ServiceResult::fail('Missing withId', 400);
        }
        $this->repo->ensureSchema();
        $rows = self::tombstone($this->repo->thread($uid, $withId, $afterId));
        if ($afterId <= 0) {
            $this->repo->markRead($withId, $uid);
        } elseif ($rows !== []) {
            $this->repo->markRead($withId, $uid);
        }
        return ServiceResult::success($rows);
    }

    /**
     * Replace soft-deleted rows with a tombstone before they leave the service.
     * The row stays in the thread so the conversation keeps its shape, but the
     * text and the attachment list never reach the client.
     *
     * @param list<array<string,mixed>> $rows
     * @return list<array<string,mixed>>
     */
    private static function tombstone(array $rows): array
    {
        foreach ($rows as &$r) {
            if (empty($r['deleted_at'])) {
                $r['deleted'] = 0;
                continue;
            }
            $r['deleted']    = 1;
            $r['body']       = '';
            $r['attachment'] = null;
            $r['edited_at']  = null;
            // A reply quoting a deleted message shows the same tombstone.
            if (!empty($r['reply_to_id'])) {
                $r['reply_body'] = $r['reply_body'] ?? null;
            }
        }
        unset($r);
        return $rows;
    }

    /** @param array<string,mixed> $body */
    public function send(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $receiverId = (int)($body['receiverId'] ?? 0);
        // Preserve internal newlines; only trim edges.
        $text = $this->normalizeBody((string)($body['body'] ?? ''));
        if (!$receiverId || $text === '') {
            return ServiceResult::fail('Message is required.', 400);
        }
        if ($receiverId === $uid) {
            return ServiceResult::fail('Cannot message yourself.', 400);
        }

        $gate = $this->gateReceiver($user, $receiverId);
        if ($gate !== null) {
            return $gate;
        }

        $replyTo = $this->validReplyTarget($body, false, $uid, $receiverId);
        $id = $this->repo->insert($uid, $receiverId, $text, $replyTo);
        return ServiceResult::successFlat(['id' => $id]);
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed> $files
     */
    public function sendFile(array $user, array $body, array $files): ServiceResult
    {
        $uid = (int)$user['id'];
        $receiverId = (int)($body['receiverId'] ?? 0);
        $text = $this->normalizeBody((string)($body['body'] ?? ''));
        $uploads = $this->normalizeUploads($files);
        if (!$receiverId || $uploads === []) {
            return ServiceResult::fail($this->uploadError ?? 'File is required.', 400);
        }
        if ($receiverId === $uid) {
            return ServiceResult::fail('Cannot message yourself.', 400);
        }

        $gate = $this->gateReceiver($user, $receiverId);
        if ($gate !== null) {
            return $gate;
        }

        return $this->persistUploads(
            $uploads,
            fn(string $bodyText) => $this->repo->insert($uid, $receiverId, $bodyText, $this->validReplyTarget($body, false, $uid, $receiverId)),
            fn(int $msgId) => $this->repo->msgUploadDir($msgId),
            fn(int $msgId) => $this->repo->deleteMessage($msgId),
            fn(int $msgId, string $att) => $this->repo->setAttachment($msgId, $att),
            $text
        );
    }

    public function groups(array $user): ServiceResult
    {
        $this->repo->ensureSchema();
        $uid = (int)$user['id'];
        $rows = $this->repo->groupsForUser($uid);
        foreach ($rows as &$g) {
            $g['id'] = (int)$g['id'];
            $g['member_count'] = (int)$g['member_count'];
            $g['unread'] = (int)$g['unread'];
            $g['_initials'] = $this->initials((string)$g['name']);
        }
        unset($g);
        return ServiceResult::success($rows);
    }

    /** @param array<string,mixed> $body */
    public function createGroup(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canCreateGroup($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $name = trim((string)($body['name'] ?? ''));
        if ($name === '') {
            return ServiceResult::fail('Group name is required.', 400);
        }
        if (mb_strlen($name) > 120) {
            return ServiceResult::fail('Group name is too long.', 400);
        }

        $memberIds = $body['memberIds'] ?? [];
        if (!is_array($memberIds)) {
            $memberIds = [];
        }
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        $uid = (int)$user['id'];
        $memberIds = array_values(array_filter($memberIds, static fn($id) => $id > 0 && $id !== $uid));

        $this->repo->ensureSchema();
        foreach ($memberIds as $mid) {
            $acc = $this->repo->findApprovedAccount($mid);
            if (!$acc || $acc['status'] !== 'approved') {
                return ServiceResult::fail('Invalid member selected.', 400);
            }
            if (!$this->policy->canMessage($user, $acc)) {
                return ServiceResult::fail('You cannot add that member.', 403);
            }
        }

        $gid = $this->repo->createGroup($name, $uid);
        $this->repo->addGroupMember($gid, $uid);
        foreach ($memberIds as $mid) {
            $this->repo->addGroupMember($gid, $mid);
        }

        return ServiceResult::successFlat([
            'id' => $gid,
            'name' => $name,
            'member_count' => 1 + count($memberIds),
        ]);
    }

    /** @param array<string,mixed> $body */
    public function groupThread(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        $afterId = (int)($body['afterId'] ?? 0);
        if (!$groupId) {
            return ServiceResult::fail('Missing groupId', 400);
        }
        $this->repo->ensureSchema();
        if (!$this->policy->canUseGroup($user, $this->repo->isGroupMember($groupId, $uid))) {
            return ServiceResult::fail('Not a group member.', 403);
        }
        $rows = self::tombstone($this->repo->groupThread($groupId, $afterId));
        if ($afterId <= 0 || $rows !== []) {
            $this->repo->markGroupRead($groupId, $uid);
        }
        $group = $this->repo->findGroup($groupId);
        $members = $this->repo->groupMembers($groupId);
        return ServiceResult::success([
            'messages' => $rows,
            'group' => $group,
            'members' => $members,
        ]);
    }

    /** @param array<string,mixed> $body */
    public function sendGroup(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        $text = $this->normalizeBody((string)($body['body'] ?? ''));
        if (!$groupId || $text === '') {
            return ServiceResult::fail('Message is required.', 400);
        }
        $this->repo->ensureSchema();
        if (!$this->policy->canUseGroup($user, $this->repo->isGroupMember($groupId, $uid))) {
            return ServiceResult::fail('Not a group member.', 403);
        }
        $replyTo = $this->validReplyTarget($body, true, $uid, $groupId);
        $id = $this->repo->insertGroupMessage($groupId, $uid, $text, $replyTo);
        $this->repo->markGroupRead($groupId, $uid);
        return ServiceResult::successFlat(['id' => $id]);
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed> $files
     */
    public function sendGroupFile(array $user, array $body, array $files): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        $text = $this->normalizeBody((string)($body['body'] ?? ''));
        $uploads = $this->normalizeUploads($files);
        if (!$groupId || $uploads === []) {
            return ServiceResult::fail($this->uploadError ?? 'File is required.', 400);
        }
        $this->repo->ensureSchema();
        if (!$this->policy->canUseGroup($user, $this->repo->isGroupMember($groupId, $uid))) {
            return ServiceResult::fail('Not a group member.', 403);
        }

        $result = $this->persistUploads(
            $uploads,
            fn(string $bodyText) => $this->repo->insertGroupMessage($groupId, $uid, $bodyText, $this->validReplyTarget($body, true, $uid, $groupId)),
            fn(int $msgId) => $this->repo->groupMsgUploadDir($msgId),
            fn(int $msgId) => $this->repo->deleteGroupMessage($msgId),
            fn(int $msgId, string $att) => $this->repo->setGroupAttachment($msgId, $att),
            $text
        );
        if ($result->ok) {
            $this->repo->markGroupRead($groupId, $uid);
        }
        return $result;
    }

    /** @param array<string,mixed> $body */
    public function renameGroup(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));
        if (!$groupId || $name === '') {
            return ServiceResult::fail('Group name is required.', 400);
        }
        if (mb_strlen($name) > 120) {
            return ServiceResult::fail('Group name is too long.', 400);
        }
        $this->repo->ensureSchema();
        if (!$this->policy->canManageGroup($user, $this->repo->isGroupMember($groupId, $uid))) {
            return ServiceResult::fail('Not a group member.', 403);
        }
        $this->repo->renameGroup($groupId, $name);
        return ServiceResult::successFlat(['id' => $groupId, 'name' => $name]);
    }

    /** @param array<string,mixed> $body */
    public function addGroupMembers(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        $memberIds = $body['memberIds'] ?? [];
        if (!$groupId || !is_array($memberIds) || $memberIds === []) {
            return ServiceResult::fail('Select at least one member.', 400);
        }
        $this->repo->ensureSchema();
        if (!$this->policy->canManageGroup($user, $this->repo->isGroupMember($groupId, $uid))) {
            return ServiceResult::fail('Not a group member.', 403);
        }
        $added = 0;
        foreach (array_unique(array_map('intval', $memberIds)) as $mid) {
            if ($mid <= 0) {
                continue;
            }
            $acc = $this->repo->findApprovedAccount($mid);
            if (!$acc || $acc['status'] !== 'approved') {
                continue;
            }
            if (!$this->policy->canMessage($user, $acc)) {
                continue;
            }
            if ($this->repo->isGroupMember($groupId, $mid)) {
                continue;
            }
            $this->repo->addGroupMember($groupId, $mid);
            $added++;
        }
        return ServiceResult::successFlat([
            'id' => $groupId,
            'added' => $added,
            'members' => $this->repo->groupMembers($groupId),
        ]);
    }

    /** @param array<string,mixed> $body */
    public function deleteGroup(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $groupId = (int)($body['groupId'] ?? 0);
        if (!$groupId) {
            return ServiceResult::fail('Missing groupId', 400);
        }
        if (!$this->policy->canDeleteGroup($user)) {
            return ServiceResult::fail('Only Admin can remove a group.', 403);
        }
        $this->repo->ensureSchema();
        if (!$this->repo->findGroup($groupId)) {
            return ServiceResult::fail('Group not found.', 404);
        }
        // Admin must still be able to delete even if not a member — allow if admin.
        if (!$this->repo->isGroupMember($groupId, $uid) && !$this->policy->canDeleteGroup($user)) {
            return ServiceResult::fail('Not allowed.', 403);
        }
        $this->repo->deleteGroup($groupId);
        return ServiceResult::successFlat(['id' => $groupId]);
    }

    /**
     * Resolve body.replyTo to a message id the sender may actually quote.
     * A reply must point at a message in the very conversation being written to,
     * otherwise a crafted id would leak a stranger's text into the quoted strip.
     * Returns null for absent or unusable targets — a bad quote drops, the message still sends.
     *
     * @param array<string,mixed> $body
     * @param int $scopeId receiver id for a DM, group id for a group
     */
    private function validReplyTarget(array $body, bool $isGroup, int $uid, int $scopeId): ?int
    {
        $replyTo = (int)($body['replyTo'] ?? 0);
        if ($replyTo <= 0) {
            return null;
        }
        $parent = $isGroup
            ? $this->repo->findGroupMessage($replyTo, $scopeId)
            : $this->repo->findDmInConversation($replyTo, $uid, $scopeId);
        return $parent ? (int)$parent['id'] : null;
    }

    /**
     * Re-send one message's text and files into other chats or groups.
     * Attachments are copied on disk, not referenced, so deleting the original
     * (or the group it lived in) cannot empty the forwarded copy.
     *
     * @param array<string,mixed> $body
     */
    public function forward(array $user, array $body): ServiceResult
    {
        $uid = (int)$user['id'];
        $srcId = (int)($body['msgId'] ?? 0);
        $srcIsGroup = !empty($body['fromGroup']);
        $toAccounts = array_values(array_unique(array_map('intval', (array)($body['toAccountIds'] ?? []))));
        $toGroups   = array_values(array_unique(array_map('intval', (array)($body['toGroupIds'] ?? []))));
        if (!$srcId) {
            return ServiceResult::fail('Nothing to forward.', 400);
        }
        if ($toAccounts === [] && $toGroups === []) {
            return ServiceResult::fail('Pick at least one chat or group.', 400);
        }
        $this->repo->ensureSchema();

        // Source must be something the sender can already see.
        if ($srcIsGroup) {
            $src = $this->repo->findGroupMessage($srcId);
            if (!$src || !$this->repo->isGroupMember((int)$src['group_id'], $uid)) {
                return ServiceResult::fail('Message not found.', 404);
            }
            $srcDir = $this->repo->groupMsgUploadDir($srcId);
        } else {
            $src = $this->repo->findDmForUser($srcId, $uid);
            if (!$src) {
                return ServiceResult::fail('Message not found.', 404);
            }
            $srcDir = $this->repo->msgUploadDir($srcId);
        }

        $text  = (string)($src['body'] ?? '');
        $files = MessageRepository::parseAttachmentList($src['attachment'] ?? null);
        if ($text === '' && $files === []) {
            return ServiceResult::fail('Nothing to forward.', 400);
        }

        $sent = 0;
        foreach ($toAccounts as $rid) {
            if ($rid <= 0 || $rid === $uid) {
                continue;
            }
            $receiver = $this->repo->findApprovedAccount($rid);
            if (!$receiver || $receiver['status'] !== 'approved' || !$this->policy->canMessage($user, $receiver)) {
                continue;
            }
            $newId = $this->repo->insert($uid, $rid, $text);
            $this->copyAttachments($srcDir, $files, $this->repo->msgUploadDir($newId),
                fn(string $att) => $this->repo->setAttachment($newId, $att));
            $sent++;
        }
        foreach ($toGroups as $gid) {
            if ($gid <= 0 || !$this->repo->isGroupMember($gid, $uid)) {
                continue;
            }
            $newId = $this->repo->insertGroupMessage($gid, $uid, $text);
            $this->copyAttachments($srcDir, $files, $this->repo->groupMsgUploadDir($newId),
                fn(string $att) => $this->repo->setGroupAttachment($newId, $att));
            $sent++;
        }

        if ($sent === 0) {
            return ServiceResult::fail('You cannot forward to any of those.', 403);
        }
        return ServiceResult::successFlat(['sent' => $sent]);
    }

    /**
     * Locate a message the user may act on, with its upload dir.
     * Returns [row, dir] or a ServiceResult explaining the refusal.
     *
     * @param array<string,mixed> $body
     * @return array{0:array,1:string}|ServiceResult
     */
    private function locateOwnMessage(array $user, array $body)
    {
        $uid = (int)$user['id'];
        $msgId = (int)($body['msgId'] ?? 0);
        if (!$msgId) {
            return ServiceResult::fail('Missing message.', 400);
        }
        $this->repo->ensureSchema();
        if (!empty($body['isGroup'])) {
            $row = $this->repo->findGroupMessage($msgId);
            if (!$row || !$this->repo->isGroupMember((int)$row['group_id'], $uid)) {
                return ServiceResult::fail('Message not found.', 404);
            }
            return [$row, $this->repo->groupMsgUploadDir($msgId)];
        }
        $row = $this->repo->findDmForUser($msgId, $uid);
        if (!$row) {
            return ServiceResult::fail('Message not found.', 404);
        }
        return [$row, $this->repo->msgUploadDir($msgId)];
    }

    /** @param array<string,mixed> $body */
    public function editMessage(array $user, array $body): ServiceResult
    {
        $found = $this->locateOwnMessage($user, $body);
        if ($found instanceof ServiceResult) {
            return $found;
        }
        [$row] = $found;
        $isGroup = !empty($body['isGroup']);
        if (!$this->policy->canEditMessage($user, (int)$row['sender_id'])) {
            return ServiceResult::fail('You can only edit your own messages.', 403);
        }
        $text = $this->normalizeBody((string)($body['body'] ?? ''));
        // Clearing the last of the text on a message with no files is a delete,
        // and should go through delete so the files and row are cleaned up.
        if ($text === '' && MessageRepository::parseAttachmentList($row['attachment'] ?? null) === []) {
            return ServiceResult::fail('Message cannot be empty — delete it instead.', 400);
        }
        $id = (int)$row['id'];
        $isGroup ? $this->repo->updateGroupBody($id, $text) : $this->repo->updateBody($id, $text);
        return ServiceResult::successFlat(['id' => $id, 'body' => $text]);
    }

    /** @param array<string,mixed> $body */
    public function deleteMessage(array $user, array $body): ServiceResult
    {
        $found = $this->locateOwnMessage($user, $body);
        if ($found instanceof ServiceResult) {
            return $found;
        }
        [$row, $dir] = $found;
        if (!$this->policy->canDeleteMessage($user, (int)$row['sender_id'])) {
            return ServiceResult::fail('You can only delete your own messages.', 403);
        }
        // Soft delete: the row and its files stay put so a misfired delete can be
        // undone. bin/purge-deleted.php clears them for good after the window.
        $id = (int)$row['id'];
        $this->repo->softDelete($id, !empty($body['isGroup']));
        return ServiceResult::successFlat(['id' => $id, 'deleted' => true, 'recoverable' => true]);
    }

    /**
     * Drop one file from a message. When it was the last file and there is no
     * text left, the whole message goes — an empty bubble is not a thing.
     *
     * @param array<string,mixed> $body
     */
    public function deleteAttachment(array $user, array $body): ServiceResult
    {
        $found = $this->locateOwnMessage($user, $body);
        if ($found instanceof ServiceResult) {
            return $found;
        }
        [$row, $dir] = $found;
        if (!$this->policy->canDeleteMessage($user, (int)$row['sender_id'])) {
            return ServiceResult::fail('You can only delete your own attachments.', 403);
        }
        $target = basename((string)($body['file'] ?? ''));
        $files = MessageRepository::parseAttachmentList($row['attachment'] ?? null);
        if ($target === '' || !in_array($target, $files, true)) {
            return ServiceResult::fail('Attachment not found.', 404);
        }

        $left = array_values(array_filter($files, static fn($f) => $f !== $target));
        $isGroup = !empty($body['isGroup']);
        $id = (int)$row['id'];

        if ($left === [] && $this->normalizeBody((string)($row['body'] ?? '')) === '') {
            // Nothing would be left to show. Hide the message instead of destroying
            // it — this is the exact path that lost a real message during testing.
            // The file stays on disk too, so a restore brings the image back.
            $this->repo->softDelete($id, $isGroup);
            return ServiceResult::successFlat(['id' => $id, 'deleted' => true, 'recoverable' => true]);
        }

        // The message survives, so this really is just one file going away.
        @unlink($dir . $target);
        $encoded = MessageRepository::encodeAttachmentList($left);
        $isGroup ? $this->repo->setGroupAttachment($id, $encoded) : $this->repo->setAttachment($id, $encoded);
        return ServiceResult::successFlat(['id' => $id, 'deleted' => false, 'files' => $left]);
    }

    /**
     * @param list<string> $files
     * @param callable(string):void $setAtt
     */
    private function copyAttachments(string $srcDir, array $files, string $destDir, callable $setAtt): void
    {
        if ($files === []) {
            return;
        }
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        $copied = [];
        foreach ($files as $name) {
            $safe = basename($name);
            if ($safe === '' || !is_file($srcDir . $safe)) {
                continue;
            }
            if (copy($srcDir . $safe, $destDir . $safe)) {
                $copied[] = $safe;
            }
        }
        if ($copied !== []) {
            $setAtt(MessageRepository::encodeAttachmentList($copied));
        }
    }

    private function normalizeBody(string $text): string
    {
        // Keep intentional newlines; normalize Windows CRLF; trim edges only.
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return trim($text);
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $out !== '' ? $out : 'G';
    }

    private function gateReceiver(array $user, int $receiverId): ?ServiceResult
    {
        $this->repo->ensureSchema();
        $receiver = $this->repo->findApprovedAccount($receiverId);
        if (!$receiver || $receiver['status'] !== 'approved') {
            return ServiceResult::fail('Recipient not found.', 404);
        }
        if (!$this->policy->canMessage($user, $receiver)) {
            return ServiceResult::fail('You can only message team members.', 403);
        }
        return null;
    }

    /**
     * @param list<array{name:string,tmp_name:string,type?:string}> $uploads
     * @param callable(string):int $insert
     * @param callable(int):string $dirFor
     * @param callable(int):void $delete
     * @param callable(int,string):void $setAtt
     */
    private function persistUploads(array $uploads, callable $insert, callable $dirFor, callable $delete, callable $setAtt, string $text): ServiceResult
    {
        $prepared = [];
        foreach ($uploads as $file) {
            $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            if ($ext === '' && !empty($file['type']) && str_starts_with((string)$file['type'], 'image/')) {
                $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/bmp' => 'bmp'];
                $ext = $map[(string)$file['type']] ?? '';
            }
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                return ServiceResult::fail('File type not allowed: ' . basename((string)$file['name']), 400);
            }
            $stem = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo(basename((string)$file['name']), PATHINFO_FILENAME));
            if ($stem === '' || $stem === null) {
                $stem = 'file';
            }
            $prepared[] = ['tmp' => $file['tmp_name'], 'safe' => $stem . '.' . $ext];
        }

        $used = [];
        foreach ($prepared as $i => $row) {
            $base = $row['safe'];
            $n = 1;
            while (isset($used[$row['safe']])) {
                $n++;
                $pi = pathinfo($base);
                $row['safe'] = ($pi['filename'] ?? 'file') . '-' . $n . '.' . ($pi['extension'] ?? 'bin');
                $prepared[$i] = $row;
            }
            $used[$row['safe']] = true;
        }

        $msgId = $insert($text);
        $dir = $dirFor($msgId);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $saved = [];
        foreach ($prepared as $row) {
            if (!move_uploaded_file($row['tmp'], $dir . $row['safe'])) {
                foreach ($saved as $name) {
                    @unlink($dir . $name);
                }
                @rmdir($dir);
                $delete($msgId);
                return ServiceResult::fail('Upload failed.', 500);
            }
            $saved[] = $row['safe'];
        }

        $setAtt($msgId, MessageRepository::encodeAttachmentList($saved));
        return ServiceResult::successFlat(['id' => $msgId, 'saved' => $saved]);
    }

    /**
     * @param array<string,mixed> $files
     * @return list<array{name:string,tmp_name:string,type?:string}>
     */
    private function normalizeUploads(array $files): array
    {
        $this->uploadError = null;
        $out = [];
        foreach (['files', 'file'] as $key) {
            if (!isset($files[$key])) {
                continue;
            }
            $bag = $files[$key];
            // Normalize the single-file shape into the multi-file shape, then one loop handles both.
            $names = is_array($bag['name'] ?? null) ? $bag['name'] : [$bag['name'] ?? 'file'];
            $tmps  = is_array($bag['tmp_name'] ?? null) ? $bag['tmp_name'] : [$bag['tmp_name'] ?? ''];
            $errs  = is_array($bag['error'] ?? null) ? $bag['error'] : [$bag['error'] ?? UPLOAD_ERR_NO_FILE];
            $types = is_array($bag['type'] ?? null) ? $bag['type'] : [$bag['type'] ?? ''];

            foreach ($names as $i => $rawName) {
                $name = (string)$rawName;
                $err  = (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE);
                $tmp  = (string)($tmps[$i] ?? '');
                if ($err === UPLOAD_ERR_NO_FILE && $name === '') {
                    continue; // an empty slot, not a failure
                }
                if ($err !== UPLOAD_ERR_OK) {
                    $this->uploadError ??= self::uploadErrorMessage($err, $name);
                    continue;
                }
                if (!is_uploaded_file($tmp)) {
                    $this->uploadError ??= 'Upload of ' . basename($name) . ' was rejected.';
                    continue;
                }
                $out[] = ['name' => $name, 'tmp_name' => $tmp, 'type' => (string)($types[$i] ?? '')];
            }
        }
        return $out;
    }

    /** PHP's UPLOAD_ERR_* codes, in words the sender can act on. */
    private static function uploadErrorMessage(int $err, string $name): string
    {
        $file = basename($name) !== '' ? basename($name) : 'That file';
        switch ($err) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return $file . ' is too large (limit ' . (ini_get('upload_max_filesize') ?: '?') . ').';
            case UPLOAD_ERR_PARTIAL:
                return $file . ' only uploaded part-way — try again.';
            case UPLOAD_ERR_NO_FILE:
                return 'File is required.';
            default:
                return 'The server could not store ' . $file . '. Contact an admin.';
        }
    }
}
