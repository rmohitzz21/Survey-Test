<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence for accounts + view grants.
 * List columns stay in sync with load_accounts() in includes/functions.php.
 */
final class AccountRepository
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

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id,name,email,role,role_description,status,requested_at FROM accounts ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findNameEmail(int $id): ?array
    {
        $urow = $this->pdo->prepare('SELECT name,email FROM accounts WHERE id=?');
        $urow->execute([$id]);
        $u = $urow->fetch(PDO::FETCH_ASSOC);
        return $u ?: null;
    }

    public function setStatus(int $id, string $status): void
    {
        $this->pdo->prepare('UPDATE accounts SET status=? WHERE id=?')->execute([$status, $id]);
    }

    public function clearRegistrationNotification(string $name, string $email): void
    {
        $this->pdo->prepare("DELETE FROM notifications WHERE title='New registration request' AND body LIKE ?")
            ->execute([$name . ' (' . $email . ')%']);
    }

    public function setRole(int $id, string $role): void
    {
        $this->pdo->prepare('UPDATE accounts SET role=? WHERE id=?')->execute([$role, $id]);
    }

    public function setRoleDescription(int $id, ?string $desc): void
    {
        $this->pdo->prepare('UPDATE accounts SET role_description=? WHERE id=?')->execute([$desc, $id]);
    }

    public function deleteById(int $id): void
    {
        $this->pdo->prepare('DELETE FROM accounts WHERE id=?')->execute([$id]);
    }

    public function emailExists(string $email): bool
    {
        $ex = $this->pdo->prepare('SELECT id FROM accounts WHERE email=?');
        $ex->execute([$email]);
        return (bool)$ex->fetch();
    }

    public function insertApproved(string $name, string $email, string $passwordHash, string $role): void
    {
        $this->pdo->prepare("INSERT INTO accounts (name,email,password_hash,role,status,requested_at) VALUES (?,?,?,?,'approved',CURDATE())")
            ->execute([$name, $email, $passwordHash, $role]);
    }

    /** @return list<string> */
    public function approvedStaffNames(): array
    {
        return $this->pdo->query(
            "SELECT name FROM accounts WHERE status='approved' AND role<>'Client' ORDER BY name"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<string,mixed> */
    public function viewGrantsMap(): array
    {
        return load_view_grants_map($this->pdo);
    }

    /**
     * @param list<string> $subjects
     */
    public function saveViewGrants(string $viewer, array $subjects, string $grantedBy): void
    {
        save_view_grants($this->pdo, $viewer, $subjects, $grantedBy);
    }
}
