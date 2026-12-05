<?php
declare(strict_types=1);

namespace App\Policies;

final class AnnouncementPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canUse(?array $user): bool
    {
        return is_array($user) && (int)($user['id'] ?? 0) > 0;
    }

    public function canPost(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canEdit(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canDelete(array $user): bool
    {
        return $this->isAdmin($user);
    }
}
