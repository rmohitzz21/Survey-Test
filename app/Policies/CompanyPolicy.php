<?php
declare(strict_types=1);

namespace App\Policies;

use PDO;

/**
 * Sales Team company register access:
 * - Staff only (Clients blocked at JsonApiGate::staff).
 * - All staff may list/view/download (shared register for New Inquiry picker).
 * - Edit / outreach / upload: creator, handler, or Admin only.
 */
final class CompanyPolicy
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isAdmin(array $user): bool
    {
        $role = (string)($user['role'] ?? '');
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function isStaff(?array $user): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) < 1) {
            return false;
        }
        return (($user['role'] ?? '') !== 'Client');
    }

    public function canList(?array $user): bool
    {
        return $this->isStaff($user);
    }

    public function canCreate(?array $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * Shared company register: any staff may view/list every company (for New Inquiry picker).
     * Edits stay creator / handler / Admin via canEdit().
     *
     * @param array<string,mixed> $company keys: created_by_account_id, handled_by_account_id,
     *        created_by_name?, handled_by_name?
     */
    public function canView(array $user, array $company): bool
    {
        return $this->isStaff($user);
    }

    /** Creator, current handler, or Admin may edit core profile / outreach / files. */
    public function canEdit(array $user, array $company): bool
    {
        if (!$this->isStaff($user)) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        $uid = (int)$user['id'];
        return (int)($company['created_by_account_id'] ?? 0) === $uid
            || (int)($company['handled_by_account_id'] ?? 0) === $uid;
    }

    public function canDownload(array $user, array $company): bool
    {
        return $this->canView($user, $company);
    }
}
