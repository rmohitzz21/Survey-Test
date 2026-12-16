<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence for notifications (list wraps legacy load_notifications).
 */
final class NotificationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return list<array<string,mixed>> */
    public function listForAccount(int $accountId): array
    {
        return load_notifications($this->pdo, $accountId);
    }

    // Called inside the sales transaction so failed or retried saves cannot leave alerts.
    public function salesEvent(array $ids, string $title, string $body, bool $includeAdmins = false): void
    {
        $ids = array_unique(array_map('intval', $ids));
        if (!$ids) return;
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $admins = $includeAdmins ? " OR role IN ('Admin','Master Admin')" : '';
        $this->pdo->prepare("INSERT INTO notifications (account_id,title,body)
            SELECT id,?,? FROM accounts WHERE status='approved' AND role <> 'Client'
            AND (id IN ($marks)$admins)")->execute([$title, $body, ...array_values($ids)]);
    }

    public function markAllRead(int $accountId): void
    {
        $this->pdo->prepare('UPDATE notifications SET is_read=1 WHERE account_id=?')
            ->execute([$accountId]);
    }

    public function dismiss(int $id, int $accountId): void
    {
        $this->pdo->prepare('DELETE FROM notifications WHERE id=? AND account_id=?')
            ->execute([$id, $accountId]);
    }

    public function clearAll(int $accountId): void
    {
        $this->pdo->prepare('DELETE FROM notifications WHERE account_id=?')
            ->execute([$accountId]);
    }
}
