<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class WarningRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS warnings (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                account_id INT          NOT NULL,
                reason     TEXT         NOT NULL,
                issued_by  VARCHAR(100) NOT NULL,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                INDEX idx_warn_account (account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            "SELECT w.*, COALESCE(a.name, CONCAT('User #', w.account_id)) AS name
             FROM warnings w
             LEFT JOIN accounts a ON a.id=w.account_id
             ORDER BY w.created_at DESC, w.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function listForAccount(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT w.*, COALESCE(a.name, CONCAT('User #', w.account_id)) AS name
             FROM warnings w
             LEFT JOIN accounts a ON a.id=w.account_id
             WHERE w.account_id=?
             ORDER BY w.created_at DESC, w.id DESC"
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countForAccount(int $accountId): int
    {
        $mine = $this->pdo->prepare('SELECT COUNT(*) FROM warnings WHERE account_id=?');
        $mine->execute([$accountId]);
        return (int)$mine->fetchColumn();
    }

    public function findAccount(int $id): ?array
    {
        $who = $this->pdo->prepare('SELECT name,role FROM accounts WHERE id=?');
        $who->execute([$id]);
        $row = $who->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function insert(int $accountId, string $reason, string $issuedBy): void
    {
        $this->pdo->prepare('INSERT INTO warnings (account_id,reason,issued_by) VALUES (?,?,?)')
            ->execute([$accountId, $reason, $issuedBy]);
    }

    public function findWithName(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT w.account_id, a.name FROM warnings w JOIN accounts a ON a.id=w.account_id WHERE w.id=?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM warnings WHERE id=?')->execute([$id]);
    }
}
