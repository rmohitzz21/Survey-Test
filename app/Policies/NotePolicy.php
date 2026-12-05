<?php
declare(strict_types=1);

namespace App\Policies;

/** Private per-user call notes. */
final class NotePolicy
{
    public function canUse(?array $user): bool
    {
        return is_array($user) && (int)($user['id'] ?? 0) > 0;
    }
}
