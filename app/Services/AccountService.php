<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\AccountPolicy;
use App\Repositories\AccountRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

/**
 * Accounts / approvals / view-grants application service (Phase 8).
 */
final class AccountService
{
    private AccountPolicy $policy;
    private AccountRepository $repo;

    public function __construct(PDO $pdo, ?AccountPolicy $policy = null, ?AccountRepository $repo = null)
    {
        $this->policy = $policy ?? new AccountPolicy();
        $this->repo   = $repo ?? new AccountRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::fail('Access denied', 403);
        }
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::fail('Access denied', 403);
        }

        switch ($action) {
            case 'approve':
                return $this->setStatusClearNotify((int)($body['id'] ?? 0), 'approved');
            case 'reject':
                return $this->setStatusClearNotify((int)($body['id'] ?? 0), 'rejected');
            case 'block':
                return $this->setStatusOnly((int)($body['id'] ?? 0), 'blocked');
            case 'unblock':
                return $this->setStatusOnly((int)($body['id'] ?? 0), 'approved');
            case 'role_change':
                return $this->roleChange($user, $body);
            case 'role_description':
                return $this->roleDescription($body);
            case 'delete':
                return $this->delete($user, (int)($body['id'] ?? 0));
            case 'direct_add':
                return $this->directAdd($user, $body);
            case 'view_grants_map':
                return ServiceResult::success($this->repo->viewGrantsMap());
            case 'save_view_grants':
                return $this->saveViewGrants($user, $body);
            default:
                return ServiceResult::fail('Method not allowed', 405);
        }
    }

    private function setStatusClearNotify(int $id, string $status): ServiceResult
    {
        $this->repo->setStatus($id, $status);
        $u = $this->repo->findNameEmail($id);
        if ($u) {
            $this->repo->clearRegistrationNotification((string)$u['name'], (string)$u['email']);
        }
        return ServiceResult::success($this->repo->listAll());
    }

    private function setStatusOnly(int $id, string $status): ServiceResult
    {
        $this->repo->setStatus($id, $status);
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    private function roleChange(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canChangeRole($user)) {
            return ServiceResult::fail('Only Master Admin can change roles', 403);
        }
        $this->repo->setRole((int)($body['id'] ?? 0), (string)($body['role'] ?? ''));
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    private function roleDescription(array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        $desc = trim((string)($body['description'] ?? ''));
        $this->repo->setRoleDescription($id, $desc !== '' ? $desc : null);
        return ServiceResult::success($this->repo->listAll());
    }

    private function delete(array $user, int $id): ServiceResult
    {
        if (!$this->policy->canDeleteAccount($user)) {
            return ServiceResult::fail('Only Master Admin can delete accounts', 403);
        }
        if ($this->policy->isDeletingSelf($user, $id)) {
            return ServiceResult::fail('You cannot delete your own account', 400);
        }
        $this->repo->deleteById($id);
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    private function directAdd(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canDirectAdd($user)) {
            return ServiceResult::fail('Only Master Admin can add users directly', 403);
        }
        $email = strtolower(trim((string)($body['email'] ?? '')));
        if ($this->repo->emailExists($email)) {
            // Legacy API returned 200 with ok:false — keep that contract.
            return ServiceResult::fail('An account with this email already exists.', 200);
        }
        $name = trim((string)($body['name'] ?? ''));
        $hash = password_hash((string)($body['password'] ?? 'changeme'), PASSWORD_DEFAULT);
        $this->repo->insertApproved($name, $email, $hash, (string)($body['role'] ?? 'Member'));
        return ServiceResult::success($this->repo->listAll(), $name . ' added successfully.');
    }

    /** @param array<string,mixed> $body */
    private function saveViewGrants(array $user, array $body): ServiceResult
    {
        $viewer = trim((string)($body['viewer'] ?? ''));
        $subjects = $body['subjects'] ?? [];
        if ($viewer === '') {
            return ServiceResult::fail('Select a viewer user.', 400);
        }
        if (!is_array($subjects)) {
            return ServiceResult::fail('Invalid subjects list.', 400);
        }

        $approved = $this->repo->approvedStaffNames();
        $approvedMap = array_fill_keys($approved, true);
        if (!isset($approvedMap[$viewer])) {
            return ServiceResult::fail('Viewer must be an approved staff account.', 400);
        }
        $clean = [];
        foreach ($subjects as $s) {
            $s = trim((string)$s);
            if ($s !== '' && isset($approvedMap[$s]) && strcasecmp($s, $viewer) !== 0) {
                $clean[] = $s;
            }
        }
        try {
            $this->repo->saveViewGrants($viewer, $clean, (string)($user['name'] ?? ''));
        } catch (Throwable $e) {
            return ServiceResult::fail('Could not save view access: ' . $e->getMessage(), 500);
        }
        return ServiceResult::success(
            $this->repo->viewGrantsMap(),
            $viewer . ' can now view ' . count($clean) . ' user(s).'
        );
    }
}
