<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class MessageRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, string $root)
    {
        $this->pdo  = $pdo;
        $this->root = $root;
    }

    public function ensureSchema(): void
    {
        // Stale schema-*.lock files (e.g. copied from another host) can claim the
        // schema is current while messages still lack reply_to_id / deleted_at.
        // One cheap SHOW COLUMNS per process unlocks so DDL can heal the live DB.
        static $checkedLock = false;
        if (!$checkedLock) {
            $checkedLock = true;
            if (\App\Support\SchemaGuard::isLocked()) {
                try {
                    $ok = $this->pdo->query("SHOW COLUMNS FROM messages LIKE 'deleted_at'")->fetch();
                    if (!$ok) {
                        \App\Support\SchemaGuard::unlock();
                    }
                } catch (\Throwable $e) {
                    \App\Support\SchemaGuard::unlock();
                }
            }
        }

        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS messages (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                sender_id   INT       NOT NULL,
                receiver_id INT       NOT NULL,
                body        TEXT      NOT NULL,
                attachment  TEXT NULL,
                is_read     TINYINT(1) NOT NULL DEFAULT 0,
                created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_conversation (sender_id, receiver_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (!$this->pdo->query("SHOW COLUMNS FROM messages LIKE 'attachment'")->fetch()) {
                $this->pdo->exec("ALTER TABLE messages ADD COLUMN attachment TEXT NULL AFTER body");
            } else {
                $col = $this->pdo->query("SHOW COLUMNS FROM messages LIKE 'attachment'")->fetch(PDO::FETCH_ASSOC);
                $type = strtolower((string)($col['Type'] ?? ''));
                if (str_starts_with($type, 'varchar')) {
                    $this->pdo->exec('ALTER TABLE messages MODIFY COLUMN attachment TEXT NULL');
                }
            }

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS chat_groups (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                name       VARCHAR(120) NOT NULL,
                created_by INT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS chat_group_members (
                group_id              INT NOT NULL,
                account_id            INT NOT NULL,
                joined_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_read_message_id  INT NOT NULL DEFAULT 0,
                PRIMARY KEY (group_id, account_id),
                INDEX idx_member_account (account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS group_messages (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                group_id   INT NOT NULL,
                sender_id  INT NOT NULL,
                body       TEXT NOT NULL,
                attachment TEXT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_group_thread (group_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Quoted replies. Additive so existing rows stay valid; no FK, because a
            // deleted parent should blank the quote, not cascade the reply away.
            // edited_at stays NULL until someone rewrites the message.
            foreach (['messages', 'group_messages'] as $table) {
                if (!$this->pdo->query("SHOW COLUMNS FROM $table LIKE 'reply_to_id'")->fetch()) {
                    $this->pdo->exec("ALTER TABLE $table ADD COLUMN reply_to_id INT NULL AFTER attachment");
                }
                if (!$this->pdo->query("SHOW COLUMNS FROM $table LIKE 'edited_at'")->fetch()) {
                    $this->pdo->exec("ALTER TABLE $table ADD COLUMN edited_at TIMESTAMP NULL DEFAULT NULL");
                }
                // Deleting a message hides it rather than destroying it, so a
                // misfired delete can be undone. bin/purge-deleted.php removes
                // the row and its files for good once the window has passed.
                if (!$this->pdo->query("SHOW COLUMNS FROM $table LIKE 'deleted_at'")->fetch()) {
                    $this->pdo->exec("ALTER TABLE $table ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL");
                }
            }
        });
    }

    /** Delete every file in an upload dir, then the dir. Safe on a missing dir. */
    public function purgeUploadDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dir);
    }

    public function updateBody(int $msgId, string $body): void
    {
        $this->pdo->prepare('UPDATE messages SET body=?, edited_at=NOW() WHERE id=?')->execute([$body, $msgId]);
    }

    public function updateGroupBody(int $msgId, string $body): void
    {
        $this->pdo->prepare('UPDATE group_messages SET body=?, edited_at=NOW() WHERE id=?')->execute([$body, $msgId]);
    }

    /** Hide a message. The row and its files survive until purge. */
    public function softDelete(int $msgId, bool $isGroup): void
    {
        $table = $isGroup ? 'group_messages' : 'messages';
        $this->pdo->prepare("UPDATE $table SET deleted_at=NOW() WHERE id=? AND deleted_at IS NULL")->execute([$msgId]);
    }

    /** Put a soft-deleted message back. */
    public function restore(int $msgId, bool $isGroup): void
    {
        $table = $isGroup ? 'group_messages' : 'messages';
        $this->pdo->prepare("UPDATE $table SET deleted_at=NULL WHERE id=?")->execute([$msgId]);
    }

    /**
     * Rows soft-deleted longer ago than $days — the purge job's work list.
     *
     * @return list<array{id:int,attachment:?string}>
     */
    public function deletedBefore(bool $isGroup, int $days): array
    {
        $table = $isGroup ? 'group_messages' : 'messages';
        $stmt = $this->pdo->prepare(
            "SELECT id, attachment FROM $table WHERE deleted_at IS NOT NULL AND deleted_at < (NOW() - INTERVAL ? DAY)"
        );
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<string> */
    public static function parseAttachmentList(?string $raw): array
    {
        $raw = trim((string)$raw);
        if ($raw === '') {
            return [];
        }
        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(static fn($v) => trim((string)$v), $decoded)));
            }
        }
        return [$raw];
    }

    /** @param list<string> $names */
    public static function encodeAttachmentList(array $names): string
    {
        $names = array_values(array_filter(array_map(static fn($v) => trim((string)$v), $names)));
        if ($names === []) {
            return '';
        }
        if (count($names) === 1) {
            return $names[0];
        }
        return json_encode($names, JSON_UNESCAPED_UNICODE);
    }

    /** @return list<array<string,mixed>> */
    public function recentForUser(int $uid): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id,sender_id,receiver_id,body,attachment,created_at,is_read,deleted_at
             FROM messages WHERE sender_id=? OR receiver_id=? ORDER BY id DESC'
        );
        $stmt->execute([$uid, $uid]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function thread(int $uid, int $withId, int $afterId = 0): array
    {
        // LEFT JOIN the quoted parent so a reply bubble can render it without an
        // extra round trip per message.
        $cols = 'm.id,m.sender_id,m.receiver_id,m.body,m.attachment,m.created_at,m.reply_to_id,m.edited_at,m.deleted_at,
                 p.body AS reply_body, p.attachment AS reply_attachment, p.sender_id AS reply_sender_id,
                 pa.name AS reply_sender_name';
        $join = ' FROM messages m
                  LEFT JOIN messages p ON p.id = m.reply_to_id
                  LEFT JOIN accounts pa ON pa.id = p.sender_id';
        $where = ' WHERE ((m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?))';
        $args = [$uid, $withId, $withId, $uid];
        if ($afterId > 0) {
            $where .= ' AND m.id > ?';
            $args[] = $afterId;
        }
        $stmt = $this->pdo->prepare('SELECT ' . $cols . $join . $where . ' ORDER BY m.id ASC');
        $stmt->execute($args);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $fromId, int $toId): void
    {
        if (defined('SP_DB_FROZEN')) return;
        $this->pdo->prepare(
            'UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0'
        )->execute([$fromId, $toId]);
    }

    public function findApprovedAccount(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id,name,role,status FROM accounts WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function insert(int $senderId, int $receiverId, string $body, ?int $replyToId = null): int
    {
        $this->pdo->prepare('INSERT INTO messages (sender_id,receiver_id,body,reply_to_id) VALUES (?,?,?,?)')
            ->execute([$senderId, $receiverId, $body, $replyToId ?: null]);
        return (int)$this->pdo->lastInsertId();
    }

    /** The message a reply quotes, if it belongs to the same two people. */
    public function findDmInConversation(int $msgId, int $uid, int $otherId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id,sender_id,receiver_id,body,attachment FROM messages
             WHERE id=? AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?))'
        );
        $stmt->execute([$msgId, $uid, $otherId, $otherId, $uid]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Any DM the user is party to — the source side of a forward. */
    public function findDmForUser(int $msgId, int $uid): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id,sender_id,receiver_id,body,attachment FROM messages
             WHERE id=? AND (sender_id=? OR receiver_id=?)'
        );
        $stmt->execute([$msgId, $uid, $uid]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }


    public function setAttachment(int $msgId, string $safe): void
    {
        $this->pdo->prepare('UPDATE messages SET attachment=? WHERE id=?')->execute([$safe, $msgId]);
    }

    public function deleteMessage(int $msgId): void
    {
        $this->pdo->prepare('DELETE FROM messages WHERE id=?')->execute([$msgId]);
    }

    public function msgUploadDir(int $msgId): string
    {
        return $this->root . '/uploads/msg/' . $msgId . '/';
    }

    public function groupMsgUploadDir(int $msgId): string
    {
        return $this->root . '/uploads/gmsg/' . $msgId . '/';
    }

    public function maxDmIdForUser(int $uid): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(MAX(id),0) FROM messages WHERE sender_id=? OR receiver_id=?'
        );
        $stmt->execute([$uid, $uid]);
        return (int)$stmt->fetchColumn();
    }

    public function unreadDmCount(int $uid): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0');
        $stmt->execute([$uid]);
        return (int)$stmt->fetchColumn();
    }

    public function createGroup(string $name, int $createdBy): int
    {
        $this->pdo->prepare('INSERT INTO chat_groups (name, created_by) VALUES (?,?)')
            ->execute([$name, $createdBy]);
        return (int)$this->pdo->lastInsertId();
    }

    public function addGroupMember(int $groupId, int $accountId): void
    {
        $this->pdo->prepare(
            'INSERT IGNORE INTO chat_group_members (group_id, account_id) VALUES (?,?)'
        )->execute([$groupId, $accountId]);
    }

    public function isGroupMember(int $groupId, int $accountId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM chat_group_members WHERE group_id=? AND account_id=? LIMIT 1'
        );
        $stmt->execute([$groupId, $accountId]);
        return (bool)$stmt->fetchColumn();
    }

    public function findGroup(int $groupId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, created_by, created_at FROM chat_groups WHERE id=?');
        $stmt->execute([$groupId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return list<array{id:int,name:string,role:string}> */
    public function groupMembers(int $groupId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.name, a.role FROM chat_group_members m
             JOIN accounts a ON a.id = m.account_id
             WHERE m.group_id=? ORDER BY a.name'
        );
        $stmt->execute([$groupId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Groups the user belongs to, with last message + unread. */
    public function groupsForUser(int $uid): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT g.id, g.name, g.created_by, g.created_at, m.last_read_message_id,
                    (SELECT COUNT(*) FROM chat_group_members cm WHERE cm.group_id=g.id) AS member_count
             FROM chat_groups g
             JOIN chat_group_members m ON m.group_id=g.id AND m.account_id=?
             ORDER BY g.id DESC'
        );
        $stmt->execute([$uid]);
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($groups as &$g) {
            $gid = (int)$g['id'];
            $last = $this->pdo->prepare(
                'SELECT id, sender_id, body, attachment, created_at FROM group_messages
                 WHERE group_id=? ORDER BY id DESC LIMIT 1'
            );
            $last->execute([$gid]);
            $row = $last->fetch(PDO::FETCH_ASSOC);
            $g['last_at'] = $row['created_at'] ?? null;
            $g['last_body'] = '';
            if ($row) {
                $preview = trim((string)$row['body']);
                if ($preview === '') {
                    $names = self::parseAttachmentList($row['attachment'] ?? null);
                    $preview = $names === [] ? '' : ('📎 ' . (count($names) > 1 ? count($names) . ' files' : $names[0]));
                }
                $g['last_body'] = $preview;
                $g['last_message_id'] = (int)$row['id'];
            } else {
                $g['last_message_id'] = 0;
            }
            $unread = $this->pdo->prepare(
                'SELECT COUNT(*) FROM group_messages
                 WHERE group_id=? AND id > ? AND sender_id <> ?'
            );
            $unread->execute([$gid, (int)$g['last_read_message_id'], $uid]);
            $g['unread'] = (int)$unread->fetchColumn();
        }
        unset($g);

        usort($groups, static function ($a, $b) {
            $ta = (string)($a['last_at'] ?? $a['created_at'] ?? '');
            $tb = (string)($b['last_at'] ?? $b['created_at'] ?? '');
            return $tb <=> $ta;
        });
        return $groups;
    }

    /** @return list<array<string,mixed>> */
    public function groupThread(int $groupId, int $afterId = 0): array
    {
        $sql = 'SELECT gm.id, gm.group_id, gm.sender_id, gm.body, gm.attachment, gm.created_at,
                       a.name AS sender_name, gm.reply_to_id, gm.edited_at, gm.deleted_at,
                       p.body AS reply_body, p.attachment AS reply_attachment,
                       p.sender_id AS reply_sender_id, pa.name AS reply_sender_name
                FROM group_messages gm
                LEFT JOIN accounts a ON a.id = gm.sender_id
                LEFT JOIN group_messages p ON p.id = gm.reply_to_id
                LEFT JOIN accounts pa ON pa.id = p.sender_id
                WHERE gm.group_id=?';
        $args = [$groupId];
        if ($afterId > 0) {
            $sql .= ' AND gm.id > ?';
            $args[] = $afterId;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY gm.id ASC');
        $stmt->execute($args);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insertGroupMessage(int $groupId, int $senderId, string $body, ?int $replyToId = null): int
    {
        $this->pdo->prepare(
            'INSERT INTO group_messages (group_id, sender_id, body, reply_to_id) VALUES (?,?,?,?)'
        )->execute([$groupId, $senderId, $body, $replyToId ?: null]);
        return (int)$this->pdo->lastInsertId();
    }

    public function setGroupAttachment(int $msgId, string $safe): void
    {
        $this->pdo->prepare('UPDATE group_messages SET attachment=? WHERE id=?')->execute([$safe, $msgId]);
    }

    public function deleteGroupMessage(int $msgId): void
    {
        $this->pdo->prepare('DELETE FROM group_messages WHERE id=?')->execute([$msgId]);
    }

    public function markGroupRead(int $groupId, int $accountId): void
    {
        if (defined('SP_DB_FROZEN')) return;
        $max = $this->pdo->prepare('SELECT COALESCE(MAX(id),0) FROM group_messages WHERE group_id=?');
        $max->execute([$groupId]);
        $lastId = (int)$max->fetchColumn();
        $this->pdo->prepare(
            'UPDATE chat_group_members SET last_read_message_id=? WHERE group_id=? AND account_id=?'
        )->execute([$lastId, $groupId, $accountId]);
    }

    public function unreadGroupCount(int $uid): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(
                (SELECT COUNT(*) FROM group_messages gm
                 WHERE gm.group_id = m.group_id AND gm.id > m.last_read_message_id AND gm.sender_id <> ?)
             ), 0)
             FROM chat_group_members m WHERE m.account_id=?'
        );
        $stmt->execute([$uid, $uid]);
        return (int)$stmt->fetchColumn();
    }

    public function maxGroupMessageIdForUser(int $uid): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(MAX(gm.id),0) FROM group_messages gm
             JOIN chat_group_members m ON m.group_id=gm.group_id AND m.account_id=?'
        );
        $stmt->execute([$uid]);
        return (int)$stmt->fetchColumn();
    }

    /** Pass $groupId to assert the message really belongs to that group. */
    public function findGroupMessage(int $msgId, int $groupId = 0): ?array
    {
        $sql = 'SELECT id, group_id, sender_id, body, attachment FROM group_messages WHERE id=?';
        $args = [$msgId];
        if ($groupId > 0) {
            $sql .= ' AND group_id=?';
            $args[] = $groupId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function renameGroup(int $groupId, string $name): void
    {
        $this->pdo->prepare('UPDATE chat_groups SET name=? WHERE id=?')->execute([$name, $groupId]);
    }

    public function deleteGroup(int $groupId): void
    {
        $ids = $this->pdo->prepare('SELECT id FROM group_messages WHERE group_id=?');
        $ids->execute([$groupId]);
        $msgIds = $ids->fetchAll(PDO::FETCH_COLUMN);
        foreach ($msgIds as $mid) {
            $this->purgeUploadDir($this->groupMsgUploadDir((int)$mid));
        }
        $this->pdo->prepare('DELETE FROM group_messages WHERE group_id=?')->execute([$groupId]);
        $this->pdo->prepare('DELETE FROM chat_group_members WHERE group_id=?')->execute([$groupId]);
        $this->pdo->prepare('DELETE FROM chat_groups WHERE id=?')->execute([$groupId]);
    }
}
