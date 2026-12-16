<?php
declare(strict_types=1);

namespace App\Policies;

use PDO;

/**
 * New Inquiry register access (Phase 4):
 * - Staff only.
 * - Admin: all records.
 * - Member: creator, handler, current or former assignee, or view-grant on those people.
 * - Admin remarks: Admin+.
 * - Team replies / work updates: creator, handler, active assignee, or Admin.
 * - Read grants alone do not authorize edits.
 */
final class SalesInquiryPolicy
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isAdmin(array $user): bool
    {
        $role = (string)($user['role'] ?? '');
        return $role === 'Master Admin' || $role === 'Admin';
    }

    public function isStaff(?array $user): bool
    {
        return is_array($user)
            && (int)($user['id'] ?? 0) > 0
            && (($user['role'] ?? '') !== 'Client');
    }

    public function canList(?array $user): bool
    {
        return $this->isStaff($user);
    }

    public function canCreate(?array $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * @param array<string,mixed> $inquiry includes created_by_*, handled_by_*, active_assignee_ids?
     */
    public function canView(array $user, array $inquiry): bool
    {
        if (!$this->isStaff($user)) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        $uid = (int)$user['id'];
        if ((int)($inquiry['created_by_account_id'] ?? 0) === $uid
            || (int)($inquiry['handled_by_account_id'] ?? 0) === $uid) {
            return true;
        }
        $active = $inquiry['active_assignee_ids'] ?? null;
        if (is_array($active) && in_array($uid, array_map('intval', $active), true)) {
            return true;
        }
        // A handoff ends work permissions, but staff can still follow the inquiry.
        if (!empty($inquiry['id'])) {
            $history = $this->pdo->prepare(
                'SELECT 1 FROM sales_inquiry_assignees
                 WHERE sales_inquiry_id = ? AND account_id = ? AND ended_at IS NOT NULL LIMIT 1'
            );
            $history->execute([(int)$inquiry['id'], $uid]);
            if ($history->fetchColumn()) {
                return true;
            }
        }
        foreach (['created_by_name', 'handled_by_name'] as $key) {
            $name = trim((string)($inquiry[$key] ?? ''));
            if ($name !== '' && can_view_user_data($this->pdo, $user, $name)) {
                return true;
            }
        }
        $assigneeNames = $inquiry['active_assignee_names'] ?? [];
        if (is_array($assigneeNames)) {
            foreach ($assigneeNames as $name) {
                $name = trim((string)$name);
                if ($name !== '' && can_view_user_data($this->pdo, $user, $name)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function canEdit(array $user, array $inquiry): bool
    {
        if (!$this->isStaff($user)) {
            return false;
        }
        if ($this->isAdmin($user)) {
            return true;
        }
        $uid = (int)$user['id'];
        return (int)($inquiry['created_by_account_id'] ?? 0) === $uid
            || (int)($inquiry['handled_by_account_id'] ?? 0) === $uid;
    }

    /** Work updates and team replies: editors + active assignees. */
    public function canUpdateWork(array $user, array $inquiry): bool
    {
        if ($this->canEdit($user, $inquiry)) {
            return true;
        }
        $uid = (int)$user['id'];
        $active = $inquiry['active_assignee_ids'] ?? [];
        return is_array($active) && in_array($uid, array_map('intval', $active), true);
    }

    public function canAdminRemark(array $user): bool
    {
        return $this->isAdmin($user);
    }

    public function canDownload(array $user, array $inquiry): bool
    {
        return $this->canView($user, $inquiry);
    }

    /**
     * Launch Project from a sales inquiry: Admin, or sales creator/handler.
     * Active assignees alone cannot launch (read grants also do not).
     */
    public function canLaunch(array $user, array $inquiry): bool
    {
        return $this->canEdit($user, $inquiry);
    }
}
