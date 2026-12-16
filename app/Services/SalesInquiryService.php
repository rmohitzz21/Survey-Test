<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\CompanyPolicy;
use App\Policies\SalesInquiryPolicy;
use App\Repositories\CompanyRepository;
use App\Repositories\SalesInquiryRepository;
use App\Support\ServiceResult;
use PDO;
use PDOException;
use Throwable;

final class SalesInquiryService
{
    public const MAX_ASSIGNEES = 20;
    public const MAX_ATTACHMENTS = 10;
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const ALLOWED_EXT = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','gif','eml','msg','csv','txt','zip','ppt','pptx'];

    public const RESULTS = [
        'Open',
        'Closed',
        'Invoiced',
        'Hold',
        'Email communication',
        'Team assigned',
        'Meeting done',
        'Proposal submitted',
        'Follow-up done',
        'No client response',
        'Won',
        'Lost',
        'PM assigned',
        'Other',
    ];

    public const ASSIGN_WORKFLOWS = ['Team assigned', 'PM assigned'];

    private PDO $pdo;
    private string $root;
    private SalesInquiryPolicy $policy;
    private SalesInquiryRepository $repo;
    private CompanyPolicy $companyPolicy;
    private CompanyRepository $companies;

    public function __construct(
        PDO $pdo,
        ?SalesInquiryPolicy $policy = null,
        ?SalesInquiryRepository $repo = null,
        ?string $root = null
    ) {
        $this->pdo = $pdo;
        $this->root = $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2));
        $this->policy = $policy ?? new SalesInquiryPolicy($pdo);
        $this->repo = $repo ?? new SalesInquiryRepository($pdo, $this->root);
        $this->companyPolicy = new CompanyPolicy($pdo);
        $this->companies = new CompanyRepository($pdo, $this->root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, null, null, $root);
    }

    public static function displayCode(int $id): string
    {
        return 'INQ-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body, array $files = [], array $post = []): ServiceResult
    {
        try {
            if (!$this->policy->canList($user)) {
                return ServiceResult::fail('Unauthorised.', 401);
            }
            return match ($action) {
                'list' => $this->list($user, $body),
                'get', 'detail' => $this->detail($user, (int)($body['id'] ?? 0)),
                'create' => $this->create($user, $body),
                'assign', 'reassign' => $this->reassign($user, $body),
                'add_update', 'update_activity' => $this->addUpdate($user, $body),
                'admin_remark' => $this->adminRemark($user, $body),
                'team_reply' => $this->teamReply($user, $body),
                'history' => $this->history($user, (int)($body['id'] ?? 0)),
                'upload' => $this->upload($user, $files, $post),
                'delete_attachment' => $this->deleteAttachment($user, (int)($body['id'] ?? 0)),
                'launch' => $this->launch($user, $body),
                default => ServiceResult::fail('Unknown action', 400),
            };
        } catch (Throwable $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    /** @param array<string,mixed> $filters */
    public function list(array $user, array $filters = []): ServiceResult
    {
        $scope = $this->policy->isAdmin($user) ? null : $this->repo->scopedAccountIds($user);
        $rows = $this->repo->listFiltered($scope, $filters);
        $out = [];
        foreach ($rows as $row) {
            $enriched = $this->enrichAccessFields($row);
            if (!$this->policy->canView($user, $enriched)) {
                continue;
            }
            $out[] = $this->presentListRow($enriched);
        }
        return ServiceResult::success($out);
    }

    public function detail(array $user, int $id): ServiceResult
    {
        if ($id < 1) {
            return ServiceResult::fail('Invalid inquiry.', 400);
        }
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Inquiry not found.', 404);
        }
        $enriched = $this->enrichAccessFields($row);
        if (!$this->policy->canView($user, $enriched)) {
            return ServiceResult::fail('You do not have access to this inquiry.', 403);
        }
        return ServiceResult::success($this->presentDetail($enriched));
    }

    /** @param array<string,mixed> $body */
    public function create(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canCreate($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        $clientRequestId = trim((string)($body['client_request_id'] ?? ''));
        if ($clientRequestId !== '') {
            $existingId = $this->repo->findIdByClientRequest($clientRequestId);
            if ($existingId) {
                $row = $this->repo->findById($existingId);
                if ($row && $this->policy->canView($user, $this->enrichAccessFields($row))) {
                    return ServiceResult::successFlat([
                        'id' => $existingId,
                        'code' => self::displayCode($existingId),
                        'replayed' => true,
                        'inquiry' => $this->presentDetail($this->enrichAccessFields($row)),
                    ], 'Inquiry already created (retry).');
                }
            }
        }

        $companyId = (int)($body['company_id'] ?? 0);
        if ($companyId < 1 || !$this->repo->companyExists($companyId)) {
            return ServiceResult::fail('Select a valid company.', 400);
        }
        $company = $this->companies->findById($companyId);
        if (!$company || !$this->companyPolicy->canView($user, $company)) {
            return ServiceResult::fail('You cannot create an inquiry for that company.', 403);
        }

        $subject = trim((string)($body['subject'] ?? ''));
        $requirement = trim((string)($body['requirement'] ?? ''));
        if ($subject === '') {
            return ServiceResult::fail('Email subject is required.', 400);
        }
        if (strlen($requirement) > 65000) {
            return ServiceResult::fail('Please shorten the formatted requirement.', 400);
        }
        if ($requirement === '') {
            return ServiceResult::fail('Client email / requirement is required.', 400);
        }

        $received = trim((string)($body['received_on'] ?? $body['received'] ?? ''));
        if ($received === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $received)) {
            $received = date('Y-m-d');
        }
        $due = trim((string)($body['due_date'] ?? ''));
        if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            return ServiceResult::fail('Due date must be YYYY-MM-DD.', 400);
        }
        if ($due === '') {
            $due = null;
        }

        $assigneeIds = $this->resolveAssigneeIds($body['assign_to'] ?? $body['assignees'] ?? []);
        if ($assigneeIds instanceof ServiceResult) {
            return $assigneeIds;
        }
        if ($assigneeIds === []) {
            return ServiceResult::fail('Select at least one assignee.', 400);
        }

        $result = 'Open';
        $handlerId = $assigneeIds[0];

        $this->repo->begin();
        try {
            $id = $this->repo->insertInquiry([
                'company_id' => $companyId,
                'created_by_account_id' => (int)$user['id'],
                'handled_by_account_id' => $handlerId,
                'subject' => mb_substr($subject, 0, 255),
                'requirement' => mb_substr($requirement, 0, 65000),
                'result' => $result,
                'received_on' => $received,
                'due_date' => $due,
                'client_request_id' => $clientRequestId !== '' ? mb_substr($clientRequestId, 0, 64) : null,
            ]);
            foreach ($assigneeIds as $aid) {
                $this->repo->insertAssignee($id, $aid, true);
            }
            $names = $this->repo->originalAssigneeNames($id);
            $this->repo->insertActivity(
                'inquiry_workflow',
                $id,
                (int)$user['id'],
                'Inquiry created and assigned to ' . implode(', ', $names) . '.',
                'Open'
            );
            (new \App\Repositories\NotificationRepository($this->pdo))->salesEvent(
                [$user['id'], ...$assigneeIds], 'New inquiry ' . self::displayCode($id),
                $user['name'] . ' assigned ' . mb_substr($subject, 0, 160) . ' to ' . implode(', ', $names), true
            );
            $this->repo->commit();
        } catch (PDOException $e) {
            $this->repo->rollBack();
            if ($clientRequestId !== '' && $this->repo->isDuplicateClientRequest($e)) {
                $existingId = $this->repo->findIdByClientRequest($clientRequestId);
                if ($existingId) {
                    $row = $this->repo->findById($existingId);
                    return ServiceResult::successFlat([
                        'id' => $existingId,
                        'code' => self::displayCode($existingId),
                        'replayed' => true,
                        'inquiry' => $this->presentDetail($this->enrichAccessFields($row)),
                    ], 'Inquiry already created (retry).');
                }
            }
            if ($this->repo->isDuplicateActiveAssignee($e)) {
                return ServiceResult::fail('Duplicate assignee selection.', 400);
            }
            throw $e;
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }

        $row = $this->repo->findById($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'code' => self::displayCode($id),
            'replayed' => false,
            'inquiry' => $this->presentDetail($this->enrichAccessFields($row)),
        ], 'Inquiry created.');
    }

    /** @param array<string,mixed> $body */
    private function notifyAssignment(array $user, array $row, array $ids): void
    {
        (new \App\Repositories\NotificationRepository($this->pdo))->salesEvent(
            $ids, 'Inquiry assigned ' . self::displayCode((int)$row['id']),
            $user['name'] . ' assigned you ' . mb_substr($row['subject'], 0, 160)
        );
    }

    public function reassign(array $user, array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        $row = $this->loadForEdit($user, $id, true);
        if ($row instanceof ServiceResult) {
            return $row;
        }

        $assigneeIds = $this->resolveAssigneeIds($body['assign_to'] ?? $body['assignees'] ?? []);
        if ($assigneeIds instanceof ServiceResult) {
            return $assigneeIds;
        }
        if ($assigneeIds === []) {
            return ServiceResult::fail('Select at least one assignee.', 400);
        }

        $due = trim((string)($body['due_date'] ?? ''));
        if ($due !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            return ServiceResult::fail('Due date must be YYYY-MM-DD.', 400);
        }

        $this->repo->begin();
        try {
            // End current actives, then open a new period. Original rows keep is_original=1.
            $this->repo->endActiveAssignees($id);
            foreach ($assigneeIds as $aid) {
                $this->repo->insertAssignee($id, $aid, false);
            }
            if ($due !== '') {
                $this->repo->setDueDate($id, $due);
            }
            $this->repo->setHandler($id, $assigneeIds[0]);
            $names = $this->repo->activeAssigneeNames($id);
            $this->repo->insertActivity(
                'inquiry_workflow',
                $id,
                (int)$user['id'],
                'Reassigned to ' . implode(', ', $names) . '.',
                'Reassigned'
            );
            $this->notifyAssignment($user, $row, $assigneeIds);
            $this->repo->commit();
        } catch (PDOException $e) {
            $this->repo->rollBack();
            if ($this->repo->isDuplicateActiveAssignee($e)) {
                return ServiceResult::fail('Duplicate active assignee.', 400);
            }
            throw $e;
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }

        $fresh = $this->repo->findById($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'inquiry' => $this->presentDetail($this->enrichAccessFields($fresh)),
            'original_assign_to' => $this->repo->originalAssigneeNames($id),
            'assign_to' => $this->repo->activeAssigneeNames($id),
        ], 'Assignment updated.');
    }

    /** @param array<string,mixed> $body */
    public function addUpdate(array $user, array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        $row = $this->loadForWork($user, $id);
        if ($row instanceof ServiceResult) {
            return $row;
        }

        $workflow = trim((string)($body['workflow'] ?? $body['update_type'] ?? ''));
        $other = trim((string)($body['other'] ?? ''));
        $note = trim((string)($body['note'] ?? $body['text'] ?? ''));
        if ($workflow === '' || !in_array($workflow, self::RESULTS, true)) {
            return ServiceResult::fail('Select an update type.', 400);
        }
        if ($workflow === 'Other' && $other === '') {
            return ServiceResult::fail('Please write the update type.', 400);
        }
        if ($note === '') {
            return ServiceResult::fail('Write what you did.', 400);
        }

        $label = $workflow === 'Other' ? mb_substr($other, 0, 120) : $workflow;

        $assign = in_array($workflow, self::ASSIGN_WORKFLOWS, true)
            || array_key_exists('assign_to', $body) || array_key_exists('assignees', $body);
        if ($assign) {
            $assigneeIds = $this->resolveAssigneeIds($body['assign_to'] ?? $body['assignees'] ?? []);
            if ($assigneeIds instanceof ServiceResult) {
                return $assigneeIds;
            }
            if ($assigneeIds === []) {
                return ServiceResult::fail('Select at least one team member to assign.', 400);
            }
            $due = trim((string)($body['due_date'] ?? ''));
            if ($due === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
                return ServiceResult::fail('Due Date is required for assignment updates.', 400);
            }
        }

        // Mark formatted notes explicitly. Older plain text, including literal tags, stays plain.
        $html = trim((string)($body['note_html'] ?? ''));
        $visible = $html === '' ? $note : html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('/\S/u', $visible) || mb_strlen($visible) > 3000 || mb_strlen($note) > 3000) {
            return ServiceResult::fail('Write what you did, up to 3,000 characters.', 400);
        }
        $historyText = $html === '' ? $note : '<div data-sp-note>' . $html . '</div>';
        if (strlen($historyText) > 65000) {
            return ServiceResult::fail('Too much formatting. Paste a smaller selection.', 400);
        }
        $this->repo->begin();
        try {
            if ($assign) {
                $names = [];
                foreach ($assigneeIds as $aid) {
                    $account = $this->repo->accountById($aid);
                    $names[] = $account['name'] ?? "Account #$aid";
                }
                $assignment = "\nAssigned to: " . implode(', ', $names) . "\nDue date: " . $due;
                $historyText .= $html === '' ? $assignment : htmlspecialchars($assignment, ENT_QUOTES, 'UTF-8');
                if (strlen($historyText) > 65535) {
                    $this->repo->rollBack();
                    return ServiceResult::fail('Please shorten the formatted update.', 400);
                }
                $this->repo->endActiveAssignees($id);
                foreach ($assigneeIds as $aid) {
                    $this->repo->insertAssignee($id, $aid, false);
                }
                $this->repo->setDueDate($id, $due);
                $this->repo->setHandler($id, $assigneeIds[0]);
            }
            // Result is driven by workflow; clients display it read-only.
            $this->repo->setResult($id, $workflow === 'Other' ? 'Other' : $workflow);
            $this->repo->insertActivity(
                'inquiry_workflow',
                $id,
                (int)$user['id'],
                $historyText,
                $label
            );
            if ($assign) $this->notifyAssignment($user, $row, $assigneeIds);
            $this->repo->commit();
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }

        $fresh = $this->repo->findById($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'inquiry' => $this->presentDetail($this->enrichAccessFields($fresh)),
        ], 'Update saved.');
    }

    /** @param array<string,mixed> $body */
    public function adminRemark(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canAdminRemark($user)) {
            return ServiceResult::fail('Only an Admin can add admin remarks.', 403);
        }
        $id = (int)($body['id'] ?? 0);
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Inquiry not found.', 404);
        }
        $enriched = $this->enrichAccessFields($row);
        if (!$this->policy->canView($user, $enriched)) {
            return ServiceResult::fail('You do not have access to this inquiry.', 403);
        }
        $note = trim((string)($body['note'] ?? $body['text'] ?? ''));
        if ($note === '') {
            return ServiceResult::fail('Write a remark.', 400);
        }
        $this->repo->insertActivity(
            'admin_remark',
            $id,
            (int)$user['id'],
            mb_substr($note, 0, 3000),
            'Admin Remark'
        );
        $this->repo->touchUpdated($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'inquiry' => $this->presentDetail($this->enrichAccessFields($this->repo->findById($id))),
        ], 'Admin remark saved.');
    }

    /** @param array<string,mixed> $body */
    public function teamReply(array $user, array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        $row = $this->loadForWork($user, $id);
        if ($row instanceof ServiceResult) {
            return $row;
        }
        $note = trim((string)($body['note'] ?? $body['text'] ?? ''));
        if ($note === '') {
            return ServiceResult::fail('Write a reply.', 400);
        }
        $this->repo->insertActivity(
            'team_reply',
            $id,
            (int)$user['id'],
            mb_substr($note, 0, 3000),
            'Team Reply'
        );
        $this->repo->touchUpdated($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'inquiry' => $this->presentDetail($this->enrichAccessFields($this->repo->findById($id))),
        ], 'Team reply saved.');
    }

    public function history(array $user, int $id): ServiceResult
    {
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Inquiry not found.', 404);
        }
        $enriched = $this->enrichAccessFields($row);
        if (!$this->policy->canView($user, $enriched)) {
            return ServiceResult::fail('You do not have access to this inquiry.', 403);
        }
        return ServiceResult::success($this->presentActivities($id));
    }

    /** @param array<string,mixed> $body */
    public function launch(array $user, array $body): ServiceResult
    {
        return InquiryService::make($this->pdo, $this->root)->launchFromSales($user, $body);
    }

    /**
     * @param array<string,mixed> $files
     * @param array<string,mixed> $post
     */
    public function upload(array $user, array $files, array $post): ServiceResult
    {
        $id = (int)($post['id'] ?? $post['sales_inquiry_id'] ?? 0);
        $row = $this->loadForWork($user, $id);
        if ($row instanceof ServiceResult) {
            return $row;
        }

        $current = $this->repo->attachmentsFor($id);
        $slots = self::MAX_ATTACHMENTS - count($current);
        if ($slots < 1) {
            return ServiceResult::fail('Attachment limit reached (10 files).', 400);
        }

        $fileBag = $files['files'] ?? $files['file'] ?? [];
        $multi = is_array($fileBag['tmp_name'] ?? null);
        $count = $multi ? count($fileBag['tmp_name']) : ((isset($fileBag['tmp_name']) && $fileBag['tmp_name'] !== '') ? 1 : 0);
        if (!$count) {
            return ServiceResult::fail('No file selected.', 400);
        }
        $count = min($count, $slots);
        $dir = $this->repo->uploadDir($id);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ServiceResult::fail('Could not create upload folder.', 500);
        }

        $saved = [];
        $errors = [];
        for ($i = 0; $i < $count; $i++) {
            $orig = $multi ? basename((string)($fileBag['name'][$i] ?? 'file')) : basename((string)($fileBag['name'] ?? 'file'));
            $tmp = $multi ? (string)($fileBag['tmp_name'][$i] ?? '') : (string)($fileBag['tmp_name'] ?? '');
            $err = $multi ? (int)($fileBag['error'][$i] ?? UPLOAD_ERR_NO_FILE) : (int)($fileBag['error'] ?? UPLOAD_ERR_NO_FILE);
            $size = $multi ? (int)($fileBag['size'][$i] ?? 0) : (int)($fileBag['size'] ?? 0);
            if ($err !== UPLOAD_ERR_OK || $tmp === '' || (!is_uploaded_file($tmp) && !is_file($tmp))) {
                $errors[] = $orig . ' — upload failed';
                continue;
            }
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXT, true) || $size < 1 || $size > self::MAX_BYTES) {
                $errors[] = $orig . ' — not allowed or over 10 MB';
                continue;
            }
            $stored = bin2hex(random_bytes(8)) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $orig);
            $dest = $dir . $stored;
            $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : (@copy($tmp, $dest));
            if (!$moved) {
                $errors[] = $orig . ' — could not write file';
                continue;
            }
            $rel = 'uploads/sales/inquiries/' . $id . '/' . $stored;
            $mime = function_exists('mime_content_type') ? (mime_content_type($dest) ?: null) : null;
            try {
                $saved[] = $this->repo->insertAttachment($id, (int)$user['id'], $orig, $stored, $rel, $mime, $size);
            } catch (Throwable $e) {
                @unlink($dest);
                $errors[] = $orig . ' — could not record attachment';
            }
        }
        if (!$saved) {
            return ServiceResult::failFlat($errors[0] ?? 'No valid files uploaded.', 400, ['errors' => $errors]);
        }
        $this->repo->insertActivity(
            'inquiry_workflow',
            $id,
            (int)$user['id'],
            'Attached ' . count($saved) . ' file(s).'
        );
        $this->repo->touchUpdated($id);
        return ServiceResult::successFlat([
            'saved' => $saved,
            'errors' => $errors,
            'files' => $this->presentAttachments($id),
        ]);
    }

    public function deleteAttachment(array $user, int $attachmentId): ServiceResult
    {
        if ($attachmentId < 1) {
            return ServiceResult::fail('Invalid attachment.', 400);
        }
        $att = $this->repo->attachmentById($attachmentId);
        if (!$att || empty($att['sales_inquiry_id'])) {
            return ServiceResult::fail('Attachment not found.', 404);
        }
        $row = $this->loadForWork($user, (int)$att['sales_inquiry_id']);
        if ($row instanceof ServiceResult) {
            return $row;
        }
        $root = defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2);
        $path = $root . '/' . ltrim(str_replace('\\', '/', (string)$att['storage_path']), '/');
        $this->repo->deleteAttachmentRow($attachmentId);
        if (is_file($path)) {
            @unlink($path);
        }
        return ServiceResult::success(null, 'Attachment removed.');
    }

    /** @return array<string,mixed>|ServiceResult */
    private function loadForEdit(array $user, int $id, bool $allowWork = false): array|ServiceResult
    {
        if ($id < 1) {
            return ServiceResult::fail('Invalid inquiry.', 400);
        }
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Inquiry not found.', 404);
        }
        $enriched = $this->enrichAccessFields($row);
        $ok = $allowWork
            ? $this->policy->canUpdateWork($user, $enriched)
            : $this->policy->canEdit($user, $enriched);
        if (!$ok) {
            return ServiceResult::fail('You cannot change this inquiry.', 403);
        }
        return $enriched;
    }

    /** @return array<string,mixed>|ServiceResult */
    private function loadForWork(array $user, int $id): array|ServiceResult
    {
        return $this->loadForEdit($user, $id, true);
    }

    /**
     * @param mixed $raw
     * @return list<int>|ServiceResult
     */
    private function resolveAssigneeIds(mixed $raw): array|ServiceResult
    {
        if (!is_array($raw)) {
            $raw = $raw !== null && $raw !== '' ? [$raw] : [];
        }
        $ids = [];
        foreach ($raw as $item) {
            if (is_array($item)) {
                $id = (int)($item['id'] ?? $item['account_id'] ?? 0);
                $name = trim((string)($item['name'] ?? ''));
            } elseif (is_numeric($item)) {
                $id = (int)$item;
                $name = '';
            } else {
                $id = 0;
                $name = trim((string)$item);
            }
            $acct = null;
            if ($id > 0) {
                $acct = $this->repo->accountById($id);
            } elseif ($name !== '') {
                $acct = $this->repo->accountByName($name);
            }
            if (!$acct || (($acct['role'] ?? '') === 'Client')) {
                return ServiceResult::fail('Invalid assignee: ' . ($name !== '' ? $name : (string)$id), 400);
            }
            $ids[(int)$acct['id']] = (int)$acct['id'];
        }
        $list = array_values($ids);
        if (count($list) > self::MAX_ASSIGNEES) {
            return ServiceResult::fail('Too many assignees (max ' . self::MAX_ASSIGNEES . ').', 400);
        }
        return $list;
    }

    /** @param array<string,mixed> $row */
    private function enrichAccessFields(array $row): array
    {
        $id = (int)$row['id'];
        $row['active_assignee_ids'] = $this->repo->activeAssigneeIds($id);
        $row['active_assignee_names'] = $this->repo->activeAssigneeNames($id);
        $row['original_assignee_names'] = $this->repo->originalAssigneeNames($id);
        return $row;
    }

    /** @param array<string,mixed> $row */
    private function presentListRow(array $row): array
    {
        $id = (int)$row['id'];
        return [
            'id' => $id,
            'code' => self::displayCode($id),
            'company_id' => (int)$row['company_id'],
            'company_name' => $row['company_name'] ?? null,
            'subject' => $row['subject'],
            'result' => $row['result'],
            'received_on' => $row['received_on'],
            'due_date' => $row['due_date'],
            'last_update' => substr((string)$row['updated_at'], 0, 10),
            'assign_to' => $row['active_assignee_names'] ?? [],
            'original_assign_to' => $row['original_assignee_names'] ?? [],
            'created_by_name' => $row['created_by_name'] ?? null,
            'handled_by_name' => $row['handled_by_name'] ?? null,
            'launched_project_id' => $this->launchedProjectId($id),
            'updated_at' => $row['updated_at'],
        ];
    }

    /** @param array<string,mixed>|null $row */
    private function presentDetail(?array $row): ?array
    {
        if (!$row) {
            return null;
        }
        $id = (int)$row['id'];
        return [
            'id' => $id,
            'code' => self::displayCode($id),
            'company_id' => (int)$row['company_id'],
            'company_name' => $row['company_name'] ?? null,
            'subject' => $row['subject'],
            'requirement' => $row['requirement'],
            'result' => $row['result'],
            'received_on' => $row['received_on'],
            'due_date' => $row['due_date'],
            'last_update' => substr((string)$row['updated_at'], 0, 10),
            'created_by_account_id' => (int)$row['created_by_account_id'],
            'handled_by_account_id' => $row['handled_by_account_id'] !== null ? (int)$row['handled_by_account_id'] : null,
            'created_by_name' => $row['created_by_name'] ?? null,
            'handled_by_name' => $row['handled_by_name'] ?? null,
            'assign_to' => $row['active_assignee_names'] ?? $this->repo->activeAssigneeNames($id),
            'original_assign_to' => $row['original_assignee_names'] ?? $this->repo->originalAssigneeNames($id),
            'assignees' => $this->repo->assigneesFor($id),
            'files' => $this->presentAttachments($id),
            'updates' => $this->presentActivities($id),
            'launched_project_id' => $this->launchedProjectId($id),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    private function launchedProjectId(int $salesInquiryId): ?string
    {
        try {
            $st = $this->pdo->prepare(
                'SELECT id FROM inquiries WHERE source_sales_inquiry_id = ? LIMIT 1'
            );
            $st->execute([$salesInquiryId]);
            $id = $st->fetchColumn();
            return $id === false || $id === null || $id === '' ? null : (string)$id;
        } catch (PDOException $e) {
            return null;
        }
    }

    /** @return list<array<string,mixed>> */
    private function presentActivities(int $inquiryId): array
    {
        $out = [];
        foreach ($this->repo->activitiesFor($inquiryId) as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'type' => $r['activity_type'],
                'when' => $r['created_at'],
                'by' => $r['author_name'] ?? '',
                'text' => $r['body'],
                'workflow' => $r['workflow_label'],
            ];
        }
        return $out;
    }

    /** @return list<array<string,mixed>> */
    private function presentAttachments(int $inquiryId): array
    {
        $out = [];
        foreach ($this->repo->attachmentsFor($inquiryId) as $r) {
            $out[] = [
                'id' => (int)$r['id'],
                'name' => $r['original_name'],
                'stored_name' => $r['stored_name'],
                'mime' => $r['mime_type'],
                'size' => (int)$r['size_bytes'],
                'created_at' => $r['created_at'],
            ];
        }
        return $out;
    }
}
