<?php
declare(strict_types=1);

namespace App\Policies;

/** Inquiry / step attachment uploads. */
final class UploadPolicy
{
    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canUploadToInquiry(array $user, ?array $inqRow, bool $onStepParty): bool
    {
        if (!$inqRow) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        if (($inqRow['created_by'] ?? '') === ($user['name'] ?? '')) {
            return true;
        }
        return $onStepParty;
    }

    public function canUploadToStep(array $user, ?array $prow): bool
    {
        if (!$prow) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && (
            $name === ($prow['assigned_to'] ?? '')
            || $name === ($prow['assigned_by'] ?? '')
            || $name === ($prow['created_by'] ?? '')
        );
    }
}
