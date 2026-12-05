<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\ResourcePolicy;
use App\Repositories\ResourceRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;
use Throwable;

final class ResourceService
{
    private const ALLOWED = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png','gif','zip','csv','txt'];
    private const MAX_BYTES = 10 * 1024 * 1024;

    private ResourcePolicy $policy;
    private ResourceRepository $repo;

    public function __construct(PDO $pdo, string $root, ?ResourcePolicy $policy = null, ?ResourceRepository $repo = null)
    {
        $this->policy = $policy ?? new ResourcePolicy();
        $this->repo   = $repo ?? new ResourceRepository($pdo, $root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2)));
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed> $files $_FILES
     * @param array<string,mixed> $post  $_POST (multipart title/action)
     */
    public function handleAction(array $user, string $action, array $body, array $files = [], array $post = []): ServiceResult
    {
        try {
            switch ($action) {
                case 'list':
                    return $this->list($user);
                case 'upload':
                    return $this->upload($user, $files, $post);
                case 'rename':
                    return $this->rename($user, $body);
                case 'delete':
                    return $this->delete($user, (int)($body['id'] ?? 0));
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
        $this->repo->ensureSchema();
        return ServiceResult::success($this->repo->listAll());
    }

    /**
     * @param array<string,mixed> $files
     * @param array<string,mixed> $post
     */
    public function upload(array $user, array $files, array $post): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::fail('Only an Admin can add resources.', 403);
        }
        $this->repo->ensureSchema();

        $fileBag = $files['files'] ?? [];
        $count = is_array($fileBag['tmp_name'] ?? null) ? count($fileBag['tmp_name']) : 0;
        if (!$count && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return ServiceResult::fail(
                'The upload was larger than this server accepts ('
                . (ini_get('post_max_size') ?: '?') . ' per request, '
                . (ini_get('upload_max_filesize') ?: '?') . ' per file).',
                413
            );
        }
        if (!$count) {
            return ServiceResult::fail('No file selected.', 400);
        }

        $title  = trim((string)($post['title'] ?? ''));
        $saved  = [];
        $errors = [];
        $dir    = $this->repo->dir();

        for ($i = 0; $i < $count; $i++) {
            $orig = basename((string)($fileBag['name'][$i] ?? 'file'));
            $err  = (int)($fileBag['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = $orig . ' — larger than this server accepts (' . (ini_get('upload_max_filesize') ?: '?') . ')';
                continue;
            }
            $safe = sp_upload_ok($fileBag, $i, self::ALLOWED, self::MAX_BYTES);
            if ($safe === null) {
                $errors[] = $orig . ' — not an allowed file type, empty, or over 10 MB';
                continue;
            }
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                $errors[] = $orig . ' — could not create uploads/resources/ (check write permissions)';
                continue;
            }
            if (file_exists($dir . $safe)) {
                $safe = pathinfo($safe, PATHINFO_FILENAME) . '_' . time() . '.' . pathinfo($safe, PATHINFO_EXTENSION);
            }
            if (!move_uploaded_file($fileBag['tmp_name'][$i], $dir . $safe)) {
                $errors[] = $orig . ' — could not be written to uploads/resources/ (check write permissions)';
                continue;
            }
            $label = ($count === 1 && $title !== '') ? $title : pathinfo($orig, PATHINFO_FILENAME);
            try {
                $this->repo->insert(mb_substr($label, 0, 200), $safe, (string)$user['name']);
            } catch (Throwable $e) {
                @unlink($dir . $safe);
                $errors[] = $orig . ' — saved but could not be recorded, so it was removed: ' . $e->getMessage();
                continue;
            }
            $saved[] = $safe;
        }

        if (!$saved) {
            return ServiceResult::failFlat(
                $errors[0] ?? 'No valid files — allowed: PDF, Word, Excel, PowerPoint, images, ZIP, CSV, TXT (max 10 MB).',
                400,
                ['errors' => $errors]
            );
        }
        return ServiceResult::successFlat(['saved' => $saved, 'errors' => $errors]);
    }

    /** @param array<string,mixed> $body */
    public function rename(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::fail('Only an Admin can edit resources.', 403);
        }
        $id    = (int)($body['id'] ?? 0);
        $title = trim((string)($body['title'] ?? ''));
        if ($id < 1) {
            return ServiceResult::fail('Invalid resource.', 400);
        }
        if ($title === '') {
            return ServiceResult::fail('Title cannot be empty.', 400);
        }
        $this->repo->ensureSchema();
        $this->repo->rename($id, mb_substr($title, 0, 200));
        return ServiceResult::success();
    }

    public function delete(array $user, int $id): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::fail('Only an Admin can delete resources.', 403);
        }
        if ($id < 1) {
            return ServiceResult::fail('Invalid resource.', 400);
        }
        $this->repo->ensureSchema();
        $fn = $this->repo->findFilename($id);
        if ($fn === null) {
            return ServiceResult::fail('Resource not found.', 404);
        }
        $this->repo->delete($id);
        $path = $this->repo->dir() . $fn;
        if ($this->repo->countByFilename($fn) === 0 && file_exists($path)) {
            unlink($path);
        }
        return ServiceResult::success();
    }
}
