<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Authorization for accounts / approvals / view grants.
 */
final class AccountPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function isMasterAdmin(array $user): bool
    {
        return ($user['role'] ?? '') === 'Master Admin';
    }

    /** All accounts API mutations require Admin+. */
    public function canManage(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canChangeRole(array $user): bool
    {
        return $this->isMasterAdmin($user);
    }

    public function canDeleteAccount(array $user): bool
    {
        return $this->isMasterAdmin($user);
    }

    public function canDirectAdd(array $user): bool
    {
        return $this->isMasterAdmin($user);
    }

    /** True when the actor is trying to delete their own row. */
    public function isDeletingSelf(array $user, int $targetId): bool
    {
        return (int)($user['id'] ?? 0) === $targetId;
    }
}
