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
