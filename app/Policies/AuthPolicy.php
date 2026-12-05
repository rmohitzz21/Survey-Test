<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Guest auth rules (login / signup). Logout is always allowed.
 */
final class AuthPolicy
{
    public function canAttemptLogin(): bool
    {
        return true;
    }

    public function canSignup(): bool
    {
        return true;
    }

    public function accountMaySignIn(?array $account): ?string
    {
        if (!$account) {
            return 'No account found with this email.';
        }
        $status = $account['status'] ?? '';
        if ($status === 'pending') {
            return 'Your account is pending admin approval.';
        }
        if ($status === 'rejected') {
            return 'Your account request was rejected. Contact your admin.';
        }
        if ($status === 'blocked') {
            return 'Your account has been blocked. Contact your admin.';
        }
        return null;
    }
}
