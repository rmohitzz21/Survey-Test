<?php
declare(strict_types=1);

namespace App\Policies;

final class MessagePolicy
{
    public function canUse(?array $user): bool
    {
        return is_array($user) && (int)($user['id'] ?? 0) > 0;
    }

    /** Clients may only message non-Client team members. */
    public function canMessage(array $sender, array $receiver): bool
    {
        if (($sender['role'] ?? '') === 'Client' && ($receiver['role'] ?? '') === 'Client') {
            return false;
        }
        return true;
    }

    public function canCreateGroup(array $user): bool
    {
        return $this->canUse($user) && ($user['status'] ?? 'approved') === 'approved';
    }

    public function canUseGroup(array $user, bool $isMember): bool
    {
        return $this->canUse($user) && $isMember;
    }

    /** Any member may rename / add members. */
    public function canManageGroup(array $user, bool $isMember): bool
    {
        return $this->canUseGroup($user, $isMember);
    }

    /** Only the author rewrites their own words — an admin must not put text in someone's mouth. */
    public function canEditMessage(array $user, int $senderId): bool
    {
        return $this->canUse($user) && (int)($user['id'] ?? 0) === $senderId;
    }

    /** The author, or an admin clearing something that should not be there. */
    public function canDeleteMessage(array $user, int $senderId): bool
    {
        if (!$this->canUse($user)) {
            return false;
        }
        if ((int)($user['id'] ?? 0) === $senderId) {
            return true;
        }
        $role = (string)($user['role'] ?? '');
        return $role === 'Admin' || $role === 'Master Admin';
    }

    /** Only Admin / Master Admin may delete a group. */
    public function canDeleteGroup(array $user): bool
    {
        if (!$this->canUse($user)) {
            return false;
        }
        $role = (string)($user['role'] ?? '');
        return $role === 'Admin' || $role === 'Master Admin';
    }
}
