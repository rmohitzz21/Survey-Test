<?php
declare(strict_types=1);

namespace App\Policies;

final class AdminDashboardPolicy
{
    public function canView(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }
}
