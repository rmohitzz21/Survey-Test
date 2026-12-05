<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\FollowUpPolicy;
use App\Repositories\FollowUpRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;

/**
 * Follow-up / reminder application service (Phase 7).
 */
final class FollowUpService
{
    private FollowUpPolicy $policy;
    private FollowUpRepository $repo;

    public function __construct(PDO $pdo, ?FollowUpPolicy $policy = null, ?FollowUpRepository $repo = null)
    {
        $this->policy = $policy ?? new FollowUpPolicy();
        $this->repo   = $repo ?? new FollowUpRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            switch ($action) {
                case 'add':
                    return $this->add($user, $body);
                case 'complete':
                    return $this->complete($user, (int)($body['id'] ?? 0));
                case 'delete':
                    return $this->delete($user, (int)($body['id'] ?? 0));
                case 'load':
                    return $this->load($user, (string)($body['inquiryId'] ?? ''));
                case 'loadAll':
                    return $this->loadAll($user);
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Exception $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    /** @param array<string,mixed> $body */
    public function add(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canAdd($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        $inquiryId  = (string)($body['inquiryId'] ?? '');
        $note       = trim((string)($body['note'] ?? ''));
        $date       = (string)($body['date'] ?? '');
        $time       = !empty($body['time']) ? (string)$body['time'] : null;
        $assignedTo = (string)($body['assignedTo'] ?? $user['name']);

        if ($inquiryId === '' || $note === '' || $date === '') {
            return ServiceResult::fail('Inquiry, note and date are required.', 400);
        }

        $newId = $this->repo->insert($inquiryId, $note, $date, $time, $assignedTo, (string)$user['name']);

        if ($assignedTo !== $user['name']) {
            notify_user(
                $this->repo->pdo(),
                $assignedTo,
                'Follow-up scheduled — ' . $inquiryId,
                $user['name'] . ' scheduled a follow-up on ' . date('d M Y', strtotime($date)) . ': ' . $note,
                $inquiryId
            );
        }

        return ServiceResult::successFlat(['id' => $newId]);
    }

    public function complete(array $user, int $id): ServiceResult
    {
        $fu = $this->repo->find($id);
        if (!$this->policy->canComplete($user, $fu)) {
            return ServiceResult::fail('Only the creator, assignee, or an admin can complete this.', 403);
        }
        $this->repo->markComplete($id, (string)$user['name']);
        return ServiceResult::success();
    }

    public function delete(array $user, int $id): ServiceResult
    {
        $fu = $this->repo->findCreator($id);
        if (!$this->policy->canDelete($user, $fu)) {
            return ServiceResult::fail('Only the creator or an admin can delete this.', 403);
        }
        $this->repo->delete($id);
        return ServiceResult::success();
    }

    public function load(array $user, string $inquiryId): ServiceResult
    {
        if (!$this->policy->canLoad($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        return ServiceResult::success($this->repo->listForInquiry($inquiryId));
    }

    public function loadAll(array $user): ServiceResult
    {
        if (!$this->policy->canLoadAll($user)) {
            return ServiceResult::fail('Unauthorized', 403);
        }
        return ServiceResult::success($this->repo->listAllWithInquiry());
    }
}
