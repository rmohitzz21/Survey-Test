<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\AnnouncementPolicy;
use App\Repositories\AnnouncementRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;

final class AnnouncementService
{
    private AnnouncementPolicy $policy;
    private AnnouncementRepository $repo;

    public function __construct(PDO $pdo, ?AnnouncementPolicy $policy = null, ?AnnouncementRepository $repo = null)
    {
        $this->policy = $policy ?? new AnnouncementPolicy();
        $this->repo   = $repo ?? new AnnouncementRepository($pdo);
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
                case 'list':
                    return $this->list($user);
                case 'post':
                    return $this->post($user, $body);
                case 'edit':
                    return $this->edit($user, $body);
                case 'delete':
                    return $this->delete($user, (int)($body['id'] ?? 0));
                case 'markSeen':
                    return $this->markSeen($user);
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Exception $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canUse($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $this->repo->ensureSchema();
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    public function post(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canPost($user)) {
            return ServiceResult::fail('Only an Admin can post announcements.', 403);
        }
        $text = trim((string)($body['body'] ?? ''));
        if ($text === '') {
            return ServiceResult::fail('Announcement cannot be empty.', 400);
        }
        $this->repo->ensureSchema();
        $id = $this->repo->insert((string)$user['name'], mb_substr($text, 0, 5000));
        return ServiceResult::successFlat(['id' => $id]);
    }

    /** @param array<string,mixed> $body */
    public function edit(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canEdit($user)) {
            return ServiceResult::fail('Only an Admin can edit announcements.', 403);
        }
        $id   = (int)($body['id'] ?? 0);
        $text = trim((string)($body['body'] ?? ''));
        if ($id < 1) {
            return ServiceResult::fail('Invalid announcement.', 400);
        }
        if ($text === '') {
            return ServiceResult::fail('Announcement cannot be empty.', 400);
        }
        $this->repo->ensureSchema();
        $count = $this->repo->updateBody($id, mb_substr($text, 0, 5000));
        if ($count === 0 && !$this->repo->exists($id)) {
            return ServiceResult::fail('Announcement not found.', 404);
        }
        return ServiceResult::success();
    }

    public function delete(array $user, int $id): ServiceResult
    {
        if (!$this->policy->canDelete($user)) {
            return ServiceResult::fail('Only an Admin can delete announcements.', 403);
        }
        if ($id < 1) {
            return ServiceResult::fail('Invalid announcement.', 400);
        }
        $this->repo->ensureSchema();
        if ($this->repo->delete($id) === 0) {
            return ServiceResult::fail('Announcement not found.', 404);
        }
        return ServiceResult::success();
    }

    public function markSeen(array $user): ServiceResult
    {
        if (!$this->policy->canUse($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $this->repo->ensureSchema();
        $this->repo->markSeen((int)$user['id']);
        return ServiceResult::success();
    }
}
