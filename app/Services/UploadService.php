<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\UploadPolicy;
use App\Repositories\UploadRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

/** Inquiry-level and step-level file uploads (public/api/upload.php). */
final class UploadService
{
    private const ALLOWED = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png','gif','zip','csv','txt'];
    private const MAX_BYTES = 10 * 1024 * 1024;

    private UploadPolicy $policy;
    private UploadRepository $repo;

    public function __construct(PDO $pdo, string $root, ?UploadPolicy $policy = null, ?UploadRepository $repo = null)
    {
        $this->policy = $policy ?? new UploadPolicy();
        $this->repo   = $repo ?? new UploadRepository($pdo, $root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2)));
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,mixed> $files
     */
    public function handle(array $user, array $post, array $files): ServiceResult
    {
        $fileBag = $files['files'] ?? [];
        $count = is_array($fileBag['tmp_name'] ?? null) ? count($fileBag['tmp_name']) : 0;

        if (!$count && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return ServiceResult::fail(
                'The upload was larger than this server accepts ('
                . (ini_get('post_max_size') ?: '?') . ' per request, '
                . (ini_get('upload_max_filesize') ?: '?') . ' per file). Send fewer or smaller files.',
                413
            );
        }

        $saved  = [];
        $errors = [];

        $inquiryId = trim((string)($post['inquiry_id'] ?? ''));
        if ($inquiryId !== '') {
            $inqRow = $this->repo->findInquiryCreator($inquiryId);
            if (!$inqRow) {
                return ServiceResult::fail('Inquiry not found', 404);
            }
            $onStep = $this->repo->userOnInquirySteps($inquiryId, (string)$user['name']);
            if (!$this->policy->canUploadToInquiry($user, $inqRow, $onStep)) {
                return ServiceResult::fail('Not authorised to upload to this inquiry.', 403);
            }
            $dir = $this->repo->inquiryDir($inquiryId);
            for ($i = 0; $i < $count; $i++) {
                $this->storeOne($fileBag, $i, $dir, $saved, $errors, function (string $f) use ($inquiryId, $user) {
                    $this->repo->insertInquiryAttachment($inquiryId, $f, (string)$user['name']);
                });
            }
            return ServiceResult::successFlat([
                'saved'  => $saved,
                'errors' => $errors,
                'data'   => $this->repo->loadInquiries($user),
            ]);
        }

        $stepId = (int)($post['step_id'] ?? 0);
        if (!$stepId) {
            return ServiceResult::fail('step_id or inquiry_id required', 200);
        }
        $prow = $this->repo->findStepParties($stepId);
        if (!$prow) {
            return ServiceResult::fail('Step not found', 404);
        }
        if (!$this->policy->canUploadToStep($user, $prow)) {
            return ServiceResult::fail('Not authorised to upload to this step.', 403);
        }
        $dir = $this->repo->stepDir($stepId);
        for ($i = 0; $i < $count; $i++) {
            $this->storeOne($fileBag, $i, $dir, $saved, $errors, function (string $f) use ($stepId) {
                $this->repo->insertStepAttachment($stepId, $f);
            });
        }
        return ServiceResult::successFlat(['saved' => $saved, 'errors' => $errors]);
    }

    /**
     * @param array<string,mixed> $files
     * @param list<string> $saved
     * @param list<string> $errors
     */
    private function storeOne(array $files, int $i, string $dir, array &$saved, array &$errors, callable $record): void
    {
        $orig = basename((string)($files['name'][$i] ?? 'file'));
        $err  = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = $orig . ' — larger than this server accepts (' . (ini_get('upload_max_filesize') ?: '?') . ')';
            return;
        }
        if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) {
            $errors[] = $orig . ' — the server has no writable temp folder for uploads';
            return;
        }
        $safe = sp_upload_ok($files, $i, self::ALLOWED, self::MAX_BYTES);
        if ($safe === null) {
            $errors[] = $orig . ' — not an allowed file type, empty, or over 10 MB';
            return;
        }
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            $errors[] = $orig . ' — could not create the upload folder (check write permissions on uploads/)';
            return;
        }
        if (file_exists($dir . $safe)) {
            $safe = pathinfo($safe, PATHINFO_FILENAME) . '_' . time() . '.' . pathinfo($safe, PATHINFO_EXTENSION);
        }
        if (!move_uploaded_file($files['tmp_name'][$i], $dir . $safe)) {
            $errors[] = $orig . ' — could not be written to uploads/ (check write permissions)';
            return;
        }
        try {
            $record($safe);
        } catch (Throwable $e) {
            @unlink($dir . $safe);
            $errors[] = $orig . ' — saved but could not be recorded, so it was removed: ' . $e->getMessage();
            return;
        }
        $saved[] = $safe;
    }
}
