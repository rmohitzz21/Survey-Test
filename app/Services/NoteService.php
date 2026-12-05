<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\NotePolicy;
use App\Repositories\NoteRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;

final class NoteService
{
    private NotePolicy $policy;
    private NoteRepository $repo;

    public function __construct(PDO $pdo, ?NotePolicy $policy = null, ?NoteRepository $repo = null)
    {
        $this->policy = $policy ?? new NotePolicy();
        $this->repo   = $repo ?? new NoteRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            if (!$this->policy->canUse($user)) {
                return ServiceResult::fail('Unauthorised.', 401);
            }
            $uid = (int)$user['id'];

            switch ($action) {
                case 'list':
                    $this->repo->ensureSchema();
                    return ServiceResult::success($this->repo->listForAccount($uid));
                case 'create':
                    return $this->create($uid, $body);
                case 'update':
                    return $this->update($uid, $body);
                case 'delete':
                    return $this->delete($uid, (int)($body['id'] ?? 0));
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Exception $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    /** @param array<string,mixed> $body */
    private function create(int $uid, array $body): ServiceResult
    {
        $title = trim((string)($body['title'] ?? ''));
        $text  = trim((string)($body['body'] ?? ''));
        if ($title === '') {
            return ServiceResult::fail('Please add a title.', 400);
        }
        if ($text === '') {
            return ServiceResult::fail('Please write the note.', 400);
        }
        $this->repo->ensureSchema();
        $id = $this->repo->insert($uid, mb_substr($title, 0, 200), mb_substr($text, 0, 10000));
        return ServiceResult::successFlat(['id' => $id]);
    }

    /** @param array<string,mixed> $body */
    private function update(int $uid, array $body): ServiceResult
    {
        $id    = (int)($body['id'] ?? 0);
        $title = trim((string)($body['title'] ?? ''));
        $text  = trim((string)($body['body'] ?? ''));
        if ($id < 1) {
            return ServiceResult::fail('Invalid note.', 400);
        }
        if ($title === '') {
            return ServiceResult::fail('Please add a title.', 400);
        }
        if ($text === '') {
            return ServiceResult::fail('Please write the note.', 400);
        }
        $this->repo->ensureSchema();
        $count = $this->repo->update($id, $uid, mb_substr($title, 0, 200), mb_substr($text, 0, 10000));
        if ($count === 0 && !$this->repo->ownedExists($id, $uid)) {
            return ServiceResult::fail('Note not found.', 404);
        }
        return ServiceResult::success();
    }

    private function delete(int $uid, int $id): ServiceResult
    {
        if ($id < 1) {
            return ServiceResult::fail('Invalid note.', 400);
        }
        $this->repo->ensureSchema();
        if ($this->repo->delete($id, $uid) === 0) {
            return ServiceResult::fail('Note not found.', 404);
        }
        return ServiceResult::success();
    }
}
