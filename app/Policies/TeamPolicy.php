<?php
declare(strict_types=1);

namespace App\Policies;

final class TeamPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function isClient(array $user): bool
    {
        return ($user['role'] ?? '') === 'Client';
    }

    public function canUse(array $user): bool
    {
        return !$this->isClient($user) && (int)($user['id'] ?? 0) > 0;
    }

    public function canManage(?array $team, array $user): bool
    {
        if ($team === null) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        return (int)($team['lead_id'] ?? 0) === (int)($user['id'] ?? 0);
    }

    public function canUpdateTask(?array $team, array $task, array $user): bool
    {
        if ($this->canManage($team, $user)) {
            return true;
        }
        return (int)($task['assigned_to'] ?? 0) === (int)($user['id'] ?? 0);
    }
}
