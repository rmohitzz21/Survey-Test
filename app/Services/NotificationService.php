<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\NotificationPolicy;
use App\Repositories\NotificationRepository;
use App\Support\ServiceResult;
use PDO;

/**
 * In-app notifications (Phase 10).
 */
final class NotificationService
{
    private NotificationPolicy $policy;
    private NotificationRepository $repo;

    public function __construct(PDO $pdo, ?NotificationPolicy $policy = null, ?NotificationRepository $repo = null)
    {
        $this->policy = $policy ?? new NotificationPolicy();
        $this->repo   = $repo ?? new NotificationRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canUse($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        return ServiceResult::success($this->repo->listForAccount((int)$user['id']));
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        if (!$this->policy->canUse($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $accountId = (int)$user['id'];

        switch ($action) {
            case 'mark_read':
                $this->repo->markAllRead($accountId);
                return ServiceResult::success();
            case 'dismiss':
                $this->repo->dismiss((int)($body['id'] ?? 0), $accountId);
                return ServiceResult::success();
            case 'clear_all':
                $this->repo->clearAll($accountId);
                return ServiceResult::success();
            default:
                return ServiceResult::fail('Method not allowed', 405);
        }
    }
}
