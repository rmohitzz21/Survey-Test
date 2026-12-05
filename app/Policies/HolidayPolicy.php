<?php
declare(strict_types=1);

namespace App\Policies;

final class HolidayPolicy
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

    public function canManage(array $user): bool
    {
        return $this->isAdmin($user);
    }
}
