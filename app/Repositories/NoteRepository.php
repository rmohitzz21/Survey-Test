<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NoteRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS call_notes (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                account_id INT          NOT NULL,
                title      VARCHAR(200) NOT NULL,
                body       TEXT         NOT NULL,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                INDEX idx_notes_account (account_id, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    /** @return list<array<string,mixed>> */
    public function listForAccount(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, body, created_at, updated_at
             FROM call_notes WHERE account_id=?
             ORDER BY COALESCE(updated_at, created_at) DESC, id DESC'
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(int $accountId, string $title, string $body): int
    {
        $this->pdo->prepare('INSERT INTO call_notes (account_id, title, body) VALUES (?,?,?)')
            ->execute([$accountId, $title, $body]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $accountId, string $title, string $body): int
    {
        $stmt = $this->pdo->prepare('UPDATE call_notes SET title=?, body=? WHERE id=? AND account_id=?');
        $stmt->execute([$title, $body, $id, $accountId]);
        return $stmt->rowCount();
    }

    public function ownedExists(int $id, int $accountId): bool
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM call_notes WHERE id=? AND account_id=?');
        $check->execute([$id, $accountId]);
        return (int)$check->fetchColumn() > 0;
    }

    public function delete(int $id, int $accountId): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM call_notes WHERE id=? AND account_id=?');
        $stmt->execute([$id, $accountId]);
        return $stmt->rowCount();
    }
}
