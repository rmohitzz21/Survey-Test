<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Notifications are always scoped to the signed-in account.
 */
final class NotificationPolicy
{
    public function canUse(?array $user): bool
    {
        return is_array($user) && (int)($user['id'] ?? 0) > 0;
    }
}
