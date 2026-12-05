<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Shared project category catalog (Add Inquiry dropdown).
 */
final class CategoryPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canList(?array $user): bool
    {
        return is_array($user) && trim((string)($user['name'] ?? '')) !== '';
    }

    public function canAdd(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canRemove(array $user): bool
    {
        return $this->isAdmin($user);
    }
}
