<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AnnouncementRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                created_by VARCHAR(100) NOT NULL,
                body       TEXT         NOT NULL,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS announcement_reads (
                account_id   INT       PRIMARY KEY,
                last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id, created_by, body, created_at FROM announcements ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(string $createdBy, string $body): int
    {
        $this->pdo->prepare('INSERT INTO announcements (created_by, body) VALUES (?,?)')
            ->execute([$createdBy, $body]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateBody(int $id, string $body): int
    {
        $stmt = $this->pdo->prepare('UPDATE announcements SET body=? WHERE id=?');
        $stmt->execute([$body, $id]);
        return $stmt->rowCount();
    }

    public function exists(int $id): bool
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM announcements WHERE id=?');
        $check->execute([$id]);
        return (int)$check->fetchColumn() > 0;
    }

    public function delete(int $id): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM announcements WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function markSeen(int $accountId): void
    {
        $this->pdo->prepare(
            'INSERT INTO announcement_reads (account_id, last_seen_at) VALUES (?, NOW())
             ON DUPLICATE KEY UPDATE last_seen_at=NOW()'
        )->execute([$accountId]);
    }
}
