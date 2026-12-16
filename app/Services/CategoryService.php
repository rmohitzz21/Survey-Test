<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\CategoryPolicy;
use App\Repositories\CategoryRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;

/**
 * Project category catalog (Phase 10).
 */
final class CategoryService
{
    private CategoryPolicy $policy;
    private CategoryRepository $repo;

    public function __construct(PDO $pdo, ?CategoryPolicy $policy = null, ?CategoryRepository $repo = null)
    {
        $this->policy = $policy ?? new CategoryPolicy();
        $this->repo   = $repo ?? new CategoryRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            if (!$this->policy->canList($user) && $action === 'list') {
                return ServiceResult::fail('Unauthorised.', 401);
            }

            switch ($action) {
                case 'list':
                    return $this->list($user);
                case 'add':
                    return $this->add($user, $body);
                case 'remove':
                case 'delete':
                    return $this->remove($user, $body);
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Exception $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canList($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $this->repo->ensureSchemaAndSeed();
        return ServiceResult::success($this->repo->listAll());
    }

    /** @param array<string,mixed> $body */
    public function add(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canAdd($user)) {
            return ServiceResult::fail('Only Admin can add project categories.', 403);
        }
        $name = trim((string)($body['name'] ?? ''));
        $parentId = isset($body['parent_id']) && (int)$body['parent_id'] > 0 ? (int)$body['parent_id'] : null;
        if ($name === '') {
            return ServiceResult::fail($parentId ? 'Subcategory name is required.' : 'Category name is required.', 400);
        }
        if (mb_strlen($name) > 100) {
            return ServiceResult::fail('Name must be 100 characters or less.', 400);
        }

        $this->repo->ensureSchemaAndSeed();

        if ($parentId !== null) {
            $parent = $this->repo->findById($parentId);
            if (!$parent || !empty($parent['parent_id'])) {
                return ServiceResult::fail('Parent category not found.', 400);
            }
        }

        $existing = $this->repo->findByName($name, $parentId);
        if ($existing) {
            return ServiceResult::successFlat(['data' => $existing, 'existed' => true]);
        }

        $id = $this->repo->insert($name, (string)$user['name'], $parentId);
        if ($id === 0) {
            $existing = $this->repo->findByName($name, $parentId);
            return ServiceResult::successFlat(['data' => $existing, 'existed' => true]);
        }
        $row = $this->repo->findByIdFull($id);
        return ServiceResult::successFlat(['data' => $row, 'existed' => false]);
    }

    /** @param array<string,mixed> $body */
    public function remove(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canRemove($user)) {
            return ServiceResult::fail('Only Admin can remove project categories.', 403);
        }

        $id = (int)($body['id'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));

        $this->repo->ensureSchemaAndSeed();

        $row = null;
        if ($id > 0) {
            $row = $this->repo->findById($id);
        } elseif ($name !== '') {
            $row = $this->repo->findByNameLite($name);
        } else {
            return ServiceResult::fail('Select a category to remove.', 400);
        }

        if (!$row) {
            return ServiceResult::fail('Category not found.', 404);
        }
        if ((int)($row['is_default'] ?? 0) === 1) {
            return ServiceResult::fail('Built-in categories (Online / Offline) cannot be removed.', 400);
        }

        $this->repo->deleteCustom((int)$row['id']);
        return ServiceResult::successFlat([
            'message' => 'Removed “' . $row['name'] . '”.',
            'removed' => ['id' => (int)$row['id'], 'name' => $row['name']],
            'data'    => $this->repo->listAll(),
        ]);
    }
}
