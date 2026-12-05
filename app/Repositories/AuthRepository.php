<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AuthRepository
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

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM accounts WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function emailExists(string $email): bool
    {
        $exists = $this->pdo->prepare('SELECT id FROM accounts WHERE email = ?');
        $exists->execute([$email]);
        return (bool)$exists->fetch();
    }

    public function insertPendingMember(string $name, string $email, string $passwordHash): void
    {
        $this->pdo->prepare(
            "INSERT INTO accounts (name,email,password_hash,role,status,requested_at) VALUES (?,?,?,'Member','pending',CURDATE())"
        )->execute([$name, $email, $passwordHash]);
    }

    /** @return list<string> */
    public function approvedMasterAdminNames(): array
    {
        return $this->pdo->query(
            "SELECT name FROM accounts WHERE role='Master Admin' AND status='approved'"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function touchLastSeen(int $accountId): void
    {
        try {
            $this->pdo->prepare('UPDATE accounts SET last_seen_at=NOW() WHERE id=?')->execute([$accountId]);
        } catch (\Exception $e) {
            /* last_seen_at not migrated yet */
        }
    }

    public function clearLastSeen(int $accountId): void
    {
        try {
            $this->pdo->prepare('UPDATE accounts SET last_seen_at=NULL WHERE id=?')->execute([$accountId]);
        } catch (\Exception $e) {
            /* ignore */
        }
    }
}
