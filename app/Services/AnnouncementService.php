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
    private AnnouncementFiles $files;
    private AnnouncementPolicy $policy;
    private AnnouncementRepository $repo;

    public function __construct(PDO $pdo, ?AnnouncementPolicy $policy = null, ?AnnouncementRepository $repo = null)
    {
        $this->files = new AnnouncementFiles($pdo);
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
        } catch (\InvalidArgumentException $e) {
            return ServiceResult::fail($e->getMessage(), 400);
        } catch (Exception $e) {
            error_log($e->getMessage());
            return ServiceResult::fail('Announcement action failed. Check attachment storage and database migrations.', 500);
        }
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canUse($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $this->repo->ensureSchema();
        return ServiceResult::success($this->files->populate($this->repo->listAll()));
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
        $id = $this->files->save(0, $_FILES['files'] ?? [], [],
            fn() => $this->repo->insert((string)$user['name'], mb_substr($text, 0, 5000)));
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
        $saved = $this->files->save($id, $_FILES['files'] ?? [], (array)($body['remove'] ?? []),
            function () use ($id, $text) {
                $this->repo->updateBody($id, mb_substr($text, 0, 5000));
                return $id;
            });
        if (!$saved) {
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
        if (!$this->files->save($id, [], [], fn() => $this->repo->delete($id), true)) {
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
