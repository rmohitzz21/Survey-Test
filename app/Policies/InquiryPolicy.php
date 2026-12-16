<?php
declare(strict_types=1);

namespace App\Policies;

use PDO;

/**
 * Authorization rules for inquiries.
 */
final class InquiryPolicy
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isAdmin(array $user): bool
    {
        $role = $user['role'] ?? '';
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function canList(?array $user): bool
    {
        return is_array($user) && trim((string)($user['name'] ?? '')) !== '';
    }

    /** Any authenticated staff member may log a new inquiry. */
    public function canCreate(?array $user): bool
    {
        return $this->canList($user);
    }

    public function canAccess(string $inquiryId, array $user): bool
    {
        return can_access_inquiry($this->pdo, $inquiryId, $user);
    }

    /** Hard rule: only Master Admin may permanently delete an inquiry. */
    public function canDelete(array $user): bool
    {
        return ($user['role'] ?? '') === 'Master Admin';
    }

    /** Admin-managed project category catalog — members may only pick existing names. */
    public function canAddCategory(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canUpdateStage(array $user, ?string $creatorName): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        return ($user['name'] ?? '') !== '' && ($user['name'] ?? '') === $creatorName;
    }

    /** Profile edit on Launch Project — admins or the inquiry creator. */
    public function canUpdateProfile(array $user, ?string $creatorName): bool
    {
        return $this->canUpdateStage($user, $creatorName);
    }

    public function canAddStep(array $user, ?string $creatorName, bool $isAssignedOnInquiry): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && ($name === $creatorName || $isAssignedOnInquiry);
    }

    /** @param array<string,mixed> $stepRow keys: assigned_by, assigned_to, created_by */
    public function canUpdateStepStatus(array $user, array $stepRow): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && in_array($name, [
            (string)($stepRow['assigned_by'] ?? ''),
            (string)($stepRow['assigned_to'] ?? ''),
            (string)($stepRow['created_by'] ?? ''),
        ], true);
    }

    /** Rejected is restricted to assigner/creator/admin (assignee cannot self-reject). */
    public function canRejectStep(array $user, array $stepRow): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && (
            $name === ($stepRow['assigned_by'] ?? '')
            || $name === ($stepRow['created_by'] ?? '')
        );
    }

    public function canAdminRemark(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canTeamRemark(array $user, bool $onTeam): bool
    {
        return $this->isAdmin($user) || $onTeam;
    }

    public function canWriteStepRemark(array $user, ?string $assignee): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        return ($user['name'] ?? '') !== '' && ($user['name'] ?? '') === $assignee;
    }

    public function canDeleteStep(array $user, ?string $assignedBy): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        return ($user['name'] ?? '') !== '' && ($user['name'] ?? '') === $assignedBy;
    }

    public function canChangeStepDueOrAssignee(array $user, ?string $assignedBy, ?string $creator): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && ($name === $assignedBy || $name === $creator);
    }

    public function canDeleteInquiryAttachment(array $user, ?string $uploadedBy): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        return ($user['name'] ?? '') !== '' && ($user['name'] ?? '') === $uploadedBy;
    }

    /** @param array<string,mixed> $row keys: assigned_to, assigned_by, created_by */
    public function canDeleteStepAttachment(array $user, array $row): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        $name = $user['name'] ?? '';
        return $name !== '' && in_array($name, [
            (string)($row['assigned_to'] ?? ''),
            (string)($row['assigned_by'] ?? ''),
            (string)($row['created_by'] ?? ''),
        ], true);
    }

    public function canViewUserData(array $viewer, string $subjectName): bool
    {
        return can_view_user_data($this->pdo, $viewer, $subjectName);
    }
}
