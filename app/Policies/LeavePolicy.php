<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Authorization for leave requests.
 */
final class LeavePolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canRequest(array $user): bool
    {
        if (($user['role'] ?? '') === 'Client') {
            return false;
        }
        // Admins review leave; they do not submit via this API.
        return !$this->isAdmin($user) && trim((string)($user['name'] ?? '')) !== '';
    }

    public function clientBlockedMessage(array $user): ?string
    {
        if (($user['role'] ?? '') === 'Client') {
            return 'Clients cannot request leave.';
        }
        if ($this->isAdmin($user)) {
            return 'Admins review leave requests and do not submit them.';
        }
        return null;
    }

    public function canDecide(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canCancel(array $user, ?array $row): bool
    {
        if (!$row) {
            return false;
        }
        return (int)($row['account_id'] ?? 0) === (int)($user['id'] ?? 0);
    }

    public function canListAll(array $user): bool
    {
        return $this->isAdmin($user);
    }
}
