<?php
declare(strict_types=1);

namespace App\Policies;

final class WarningPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canList(?array $user): bool
    {
        return is_array($user) && (int)($user['id'] ?? 0) > 0;
    }

    public function canIssue(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canRevoke(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canListAll(array $user): bool
    {
        return $this->isAdmin($user);
    }
}
