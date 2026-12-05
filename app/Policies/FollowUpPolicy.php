<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Authorization for follow-ups / reminders.
 */
final class FollowUpPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canComplete(array $user, ?array $fu): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        if (!$fu) {
            return false;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && (
            $name === ($fu['created_by'] ?? '')
            || $name === ($fu['assigned_to'] ?? '')
        );
    }

    public function canDelete(array $user, ?array $fu): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        if (!$fu) {
            return false;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && $name === ($fu['created_by'] ?? '');
    }

    public function canLoadAll(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canAdd(?array $user): bool
    {
        return is_array($user) && trim((string)($user['name'] ?? '')) !== '';
    }

    public function canLoad(?array $user): bool
    {
        return $this->canAdd($user);
    }
}
