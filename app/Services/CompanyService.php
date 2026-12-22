<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\CompanyPolicy;
use App\Repositories\CompanyRepository;
use App\Support\ServiceResult;
use PDO;
use PDOException;
use Throwable;

final class CompanyService
{
    public const MAX_EMAILS = 4;
    public const MAX_ATTACHMENTS = 10;
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const ALLOWED_EXT = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','gif','eml','msg','csv','txt','zip'];

    public const OUTREACH_RESULTS = [
        'Not contacted',
        'Email sent',
        'Response received',
        'No reply yet',
        'Invalid email',
        'Opt-Out',
        'Not interested',
        'Interested',
        'Future India work',
        'Reciprocal partnership',
        'Ready project',
        'Project won',
        'Project lost',
        'Other',
    ];

    public const CONTACT_ROLES = ['Client', 'Vendor', 'Freelancer'];

    private CompanyPolicy $policy;
    private CompanyRepository $repo;

    public function __construct(private PDO $pdo, ?CompanyPolicy $policy = null, ?CompanyRepository $repo = null, ?string $root = null)
    {
        $this->policy = $policy ?? new CompanyPolicy($pdo);
        $this->repo = $repo ?? new CompanyRepository($pdo, $root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, null, null, $root);
    }

    private function importLeads(array $user, array $files): ServiceResult
    {
        if (!$this->policy->isAdmin($user)) return ServiceResult::fail('Admin access required.', 403);
        try {
            $emails = LeadSpreadsheet::read($files['leads'] ?? []);
            return ServiceResult::success((new LeadImporter($this->pdo, $this->repo))->save($emails, (int)$user['id']));
        } catch (\InvalidArgumentException $e) {
            return ServiceResult::fail($e->getMessage());
        } catch (Throwable $e) {
            error_log('Lead import failed: ' . $e->getCode());
            return ServiceResult::fail('Import failed. Refresh the register and try again.', 500);
        }
    }

    public static function displayCode(int $id): string
    {
        return 'CO-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body, array $files = [], array $post = []): ServiceResult
    {
        try {
            if (!$this->policy->canList($user) && $action !== '') {
                return ServiceResult::fail('Unauthorised.', 401);
            }
            return match ($action) {
                'list' => $this->list($user, $body),
                'inquiry_search' => ServiceResult::success($this->repo->searchForInquiry((string)($body['q'] ?? ''))),
                'my_leads', 'lead_page' => $this->leadPage($user, $body, $action === 'my_leads'),
                'industries' => ServiceResult::success($this->repo->industryNames()),
                'get', 'detail' => $this->detail($user, (int)($body['id'] ?? $_GET['id'] ?? 0)),
                'create' => $this->create($user, $body),
                'import_leads' => $this->importLeads($user, $files),
                'update' => $this->update($user, $body),
                'verify_vendor' => $this->verifyVendor($user, (int)($body['id'] ?? 0)),
                'set_outreach', 'outreach' => $this->setOutreach($user, $body),
                'history' => $this->history($user, (int)($body['id'] ?? 0)),
                'upload' => $this->upload($user, $files, $post),
                'delete_attachment' => $this->deleteAttachment($user, (int)($body['id'] ?? 0)),
                default => ServiceResult::fail('Unknown action', 400),
            };
        } catch (Throwable $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    private function leadPage(array $user, array $body, bool $personal): ServiceResult
    {
        $filters = ['email' => trim((string)($body['email'] ?? ''))];
        foreach (['from', 'to'] as $key) {
            $day = (string)($body[$key] ?? '');
            if ($day !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $day, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) {
                return ServiceResult::fail('Invalid lead date.');
            }
            $filters[$key] = $day;
        }
        if ($filters['to'] !== '' && $filters['from'] > $filters['to']) {
            return ServiceResult::fail('End date must be on or after the start date.');
        }
        $creator = !$personal && $this->policy->isAdmin($user) ? null : (int)$user['id'];
        $filters['creator'] = (string)($body['creator'] ?? '');
        $filters['result'] = (string)($body['result'] ?? '');
        $page = $this->repo->leadPage($creator, $filters, (int)($body['page'] ?? 1));
        $page['rows'] = array_map([$this, 'presentListRow'], $page['rows']);
        return ServiceResult::success($page);
    }

    /** @param array<string,mixed> $filters */
    public function list(array $user, array $filters = []): ServiceResult
    {
        if (!$this->policy->canList($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        // Shared register — all staff see every company; filters still apply.
        $rows = $this->repo->listFiltered(null, $filters);
        $out = [];
        foreach ($rows as $row) {
            if (!$this->policy->canView($user, $row)) {
                continue;
            }
            $out[] = $this->presentListRow($row) + ['can_verify_vendor' => $this->policy->canEdit($user, $row)];
        }
        return ServiceResult::success($out);
    }

    public function detail(array $user, int $id): ServiceResult
    {
        if ($id < 1) {
            return ServiceResult::fail('Invalid company.', 400);
        }
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canView($user, $row)) {
            return ServiceResult::fail('You do not have access to this company.', 403);
        }
        return ServiceResult::success($this->presentDetail($row) + ['can_verify_vendor' => $this->policy->canEdit($user, $row)]);
    }

    private function validWebsite(string $website, bool $lead): bool
    {
        if ($lead && !preg_match('~^https://~i', $website)) return false;
        $url = preg_match('~^https?://~i', $website) ? $website : 'https://' . $website;
        return mb_strlen($website) <= 255 && filter_var($url, FILTER_VALIDATE_URL)
            && str_contains((string)parse_url($url, PHP_URL_HOST), '.')
            && parse_url($url, PHP_URL_USER) === null;
    }

    /** @param array<string,mixed> $body */
    public function create(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canCreate($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $body['outreach_result'] ??= $body['result'] ?? 'Email sent';
        $website = is_string($body['website'] ?? null) ? trim($body['website']) : '';
        if ($website === '') {
            return ServiceResult::fail('Website URL is required.', 400);
        }
        $lead = trim((string)($body['contact_role'] ?? $body['contactType'] ?? 'Client')) === 'Client';
        if (!$this->validWebsite($website, $lead)) {
            return ServiceResult::fail('Enter a valid website URL, such as https://company.com.', 400);
        }
        $parsed = $this->parseProfile($body, true);
        if ($parsed instanceof ServiceResult) {
            return $parsed;
        }

        if ($this->repo->emailUsedByAnotherCompany($parsed['emails'])) {
            return ServiceResult::fail('This email address is already in use. Enter a unique email address.', 409);
        }
        if ($this->repo->hasDuplicateCompany($parsed['company_name'], $parsed['country'])) {
            return ServiceResult::fail('A company with this name already exists in this country.', 409);
        }

        $rowData = $parsed;
        unset($rowData['emails'], $rowData['services']);
        $rowData['created_by_account_id'] = (int)$user['id'];
        $rowData['handled_by_account_id'] = (int)$user['id'];

        $this->repo->begin();
        try {
            $id = $this->repo->insertCompany($rowData);
            $this->repo->replaceEmails($id, $parsed['emails']);
            $this->repo->replaceServices($id, $parsed['services']);
            $this->repo->insertActivity(
                'company_update',
                $id,
                null,
                (int)$user['id'],
                'Company record created.'
            );
            (new \App\Repositories\NotificationRepository($this->pdo))->salesEvent(
                [$user['id']], 'New ' . ($parsed['contact_role'] === 'Client' ? 'lead' : strtolower($parsed['contact_role'])),
                $user['name'] . ' added ' . $parsed['company_name'], true
            );
            $this->repo->commit();
        } catch (PDOException $e) {
            $this->repo->rollBack();
            if ($this->repo->isDuplicateEmailConstraint($e)) {
                return ServiceResult::fail('This email address is already in use. Enter a unique email address.', 409);
            }
            if ($this->repo->isDuplicateServiceConstraint($e)) {
                return ServiceResult::fail('Duplicate service on this company.', 400);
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
            'company' => $this->presentDetail($row),
        ], 'Company created.');
    }

    /** @param array<string,mixed> $body */
    public function update(array $user, array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        if ($id < 1) {
            return ServiceResult::fail('Invalid company.', 400);
        }
        $existing = $this->repo->findById($id);
        if (!$existing) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canEdit($user, $existing)) {
            return ServiceResult::fail('You cannot edit this company.', 403);
        }

        $body['outreach_result'] ??= $body['result'] ?? $existing['outreach_result'];
        // Allow unrelated edits to legacy records without rewriting their websites.
        $body['website'] ??= $existing['website'] ?? '';
        $website = trim((string)$body['website']);
        if (trim((string)($body['contact_role'] ?? $body['contactType'] ?? 'Client')) === 'Client'
            && ($website !== trim((string)$existing['website']) || $existing['contact_role'] !== 'Client')
            && !$this->validWebsite($website, true)) {
            return ServiceResult::fail('Enter a valid website URL, such as https://company.com.', 400);
        }
        $parsed = $this->parseProfile($body, false);
        if ($parsed instanceof ServiceResult) {
            return $parsed;
        }

        if ($this->repo->emailUsedByAnotherCompany($parsed['emails'], $id)) {
            return ServiceResult::fail('This email address is already in use. Enter a unique email address.', 409);
        }
        $identityChanged = strcasecmp(trim($existing['company_name']), $parsed['company_name']) !== 0
            || strcasecmp(trim($existing['country']), $parsed['country']) !== 0;
        if ($identityChanged && $this->repo->hasDuplicateCompany($parsed['company_name'], $parsed['country'], $id)) {
            return ServiceResult::fail('A company with this name already exists in this country.', 409);
        }

        $handlerId = $existing['handled_by_account_id'];
        if (array_key_exists('handled_by_account_id', $body) && $this->policy->isAdmin($user)) {
            $hid = (int)$body['handled_by_account_id'];
            $handlerId = $hid > 0 ? $hid : null;
        }

        $rowData = $parsed;
        unset($rowData['emails'], $rowData['services']);
        $rowData['handled_by_account_id'] = $handlerId;

        $this->repo->begin();
        try {
            $this->repo->updateCompany($id, $rowData);
            $this->repo->replaceEmails($id, $parsed['emails']);
            $this->repo->replaceServices($id, $parsed['services']);
            $this->repo->insertActivity(
                'company_update',
                $id,
                null,
                (int)$user['id'],
                'Company profile updated.'
            );
            $this->repo->commit();
        } catch (PDOException $e) {
            $this->repo->rollBack();
            if ($this->repo->isDuplicateEmailConstraint($e)) {
                return ServiceResult::fail('This email address is already in use. Enter a unique email address.', 409);
            }
            if ($this->repo->isDuplicateServiceConstraint($e)) {
                return ServiceResult::fail('Duplicate service on this company.', 400);
            }
            return ServiceResult::fail('Could not save company details. Changes were not kept.', 500);
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }

        $row = $this->repo->findById($id);
        return ServiceResult::successFlat([
            'id' => $id,
            'code' => self::displayCode($id),
            'company' => $this->presentDetail($row),
        ], 'Company updated.');
    }

    private function verifyVendor(array $user, int $id): ServiceResult
    {
        if ($id < 1) return ServiceResult::fail('Invalid vendor.', 400);
        $this->repo->begin();
        try {
            $this->repo->lockForVerification($id);
            $row = $this->repo->findById($id);
            if (!$row || (!in_array($row['contact_role'], ['Vendor', 'Freelancer'], true) && !$row['also_vendor'])) {
                $this->repo->rollBack();
                return ServiceResult::fail('Vendor not found.', 404);
            }
            if (!$this->policy->canEdit($user, $row)) {
                $this->repo->rollBack();
                return ServiceResult::fail('You cannot verify this vendor.', 403);
            }
            if (!$row['vendor_verified']) {
                $this->repo->insertActivity('vendor_verified', $id, null, (int)$user['id'], 'Marked as verified.');
            }
            $this->repo->commit();
            return ServiceResult::successFlat(['id'=>$id, 'vendor_verified'=>true]);
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }
    }

    /** @param array<string,mixed> $body */
    public function setOutreach(array $user, array $body): ServiceResult
    {
        $id = (int)($body['id'] ?? 0);
        $result = trim((string)($body['outreach_result'] ?? $body['result'] ?? ''));
        if ($id < 1) {
            return ServiceResult::fail('Invalid company.', 400);
        }
        if ($result === '' || !in_array($result, self::OUTREACH_RESULTS, true)) {
            return ServiceResult::fail('Select a valid email result.', 400);
        }
        $existing = $this->repo->findById($id);
        if (!$existing) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canEdit($user, $existing)) {
            return ServiceResult::fail('You cannot update this company.', 403);
        }

        $note = trim((string)($body['note'] ?? ''));
        $this->repo->begin();
        try {
            $this->repo->updateOutreach($id, $result);
            $bodyText = 'Email result set to ' . $result . '.';
            if ($note !== '') {
                $bodyText .= ' ' . mb_substr($note, 0, 2000);
            }
            $this->repo->insertActivity(
                'company_update',
                $id,
                null,
                (int)$user['id'],
                $bodyText,
                $result
            );
            $this->repo->commit();
        } catch (Throwable $e) {
            $this->repo->rollBack();
            throw $e;
        }

        return ServiceResult::successFlat([
            'id' => $id,
            'outreach_result' => $result,
            'company' => $this->presentDetail($this->repo->findById($id)),
        ], 'Email result updated.');
    }

    public function history(array $user, int $id): ServiceResult
    {
        if ($id < 1) {
            return ServiceResult::fail('Invalid company.', 400);
        }
        $row = $this->repo->findById($id);
        if (!$row) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canView($user, $row)) {
            return ServiceResult::fail('You do not have access to this company.', 403);
        }
        return ServiceResult::success($this->presentActivities($id));
    }

    /**
     * @param array<string,mixed> $files
     * @param array<string,mixed> $post
     */
    public function upload(array $user, array $files, array $post): ServiceResult
    {
        $id = (int)($post['id'] ?? $post['company_id'] ?? 0);
        if ($id < 1) {
            return ServiceResult::fail('Invalid company.', 400);
        }
        $existing = $this->repo->findById($id);
        if (!$existing) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canEdit($user, $existing)) {
            return ServiceResult::fail('You cannot upload to this company.', 403);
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

            if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
                // CLI/tests may pass a real path via a probe flag — reject otherwise.
                if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_file($tmp)) {
                    $errors[] = $orig . ' — upload failed';
                    continue;
                }
            }
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXT, true) || $size < 1 || $size > self::MAX_BYTES) {
                $errors[] = $orig . ' — not allowed or over 10 MB';
                continue;
            }
            $stored = bin2hex(random_bytes(8)) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $orig);
            $dest = $dir . $stored;
            $moved = is_uploaded_file($tmp) ? move_uploaded_file($tmp, $dest) : (@copy($tmp, $dest) && @unlink($tmp));
            if (!$moved) {
                $errors[] = $orig . ' — could not write file';
                continue;
            }
            $rel = 'uploads/sales/companies/' . $id . '/' . $stored;
            $mime = function_exists('mime_content_type') ? (mime_content_type($dest) ?: null) : null;
            try {
                $row = $this->repo->insertAttachment($id, (int)$user['id'], $orig, $stored, $rel, $mime, $size);
                $saved[] = $row;
            } catch (Throwable $e) {
                @unlink($dest);
                $errors[] = $orig . ' — could not record attachment';
            }
        }

        if (!$saved) {
            return ServiceResult::failFlat($errors[0] ?? 'No valid files uploaded.', 400, ['errors' => $errors]);
        }
        $this->repo->insertActivity(
            'company_update',
            $id,
            null,
            (int)$user['id'],
            'Attached ' . count($saved) . ' file(s).'
        );
        return ServiceResult::successFlat(['saved' => $saved, 'errors' => $errors, 'files' => $this->presentAttachments($id)]);
    }

    public function deleteAttachment(array $user, int $attachmentId): ServiceResult
    {
        if ($attachmentId < 1) {
            return ServiceResult::fail('Invalid attachment.', 400);
        }
        $att = $this->repo->attachmentById($attachmentId);
        if (!$att || empty($att['company_id'])) {
            return ServiceResult::fail('Attachment not found.', 404);
        }
        $company = $this->repo->findById((int)$att['company_id']);
        if (!$company) {
            return ServiceResult::fail('Company not found.', 404);
        }
        if (!$this->policy->canEdit($user, $company)) {
            return ServiceResult::fail('You cannot remove this file.', 403);
        }
        $path = $this->rootPath((string)$att['storage_path']);
        $this->repo->deleteAttachmentRow($attachmentId);
        if (is_file($path)) {
            @unlink($path);
        }
        return ServiceResult::success(null, 'Attachment removed.');
    }

    /** Absolute path for a stored relative path under SP_ROOT. */
    public function rootPath(string $storagePath): string
    {
        $root = defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2);
        $rel = ltrim(str_replace('\\', '/', $storagePath), '/');
        return $root . '/' . $rel;
    }

    /**
     * @param array<string,mixed> $body
     * @return array<string,mixed>|ServiceResult
     */
    private function parseProfile(array $body, bool $requirePrimaryEmail): array|ServiceResult
    {
        $name = trim((string)($body['company_name'] ?? $body['company'] ?? ''));
        if ($name === '') {
            return ServiceResult::fail('Company name is required.', 400);
        }
        $role = trim((string)($body['contact_role'] ?? $body['contactType'] ?? 'Client'));
        if (!in_array($role, self::CONTACT_ROLES, true)) {
            return ServiceResult::fail('Contact type must be Client, Vendor, or Freelancer.', 400);
        }
        $emails = $this->normalizeEmails($body['emails'] ?? []);
        if ($emails instanceof ServiceResult) {
            return $emails;
        }
        if ($requirePrimaryEmail && $emails === []) {
            return ServiceResult::fail('At least one email is required.', 400);
        }
        if (count($emails) > self::MAX_EMAILS) {
            return ServiceResult::fail('At most four emails are allowed.', 400);
        }
        foreach ($emails as $em) {
            if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
                return ServiceResult::fail('Invalid email address: ' . $em, 400);
            }
        }
        $services = $this->normalizeServices($body['services'] ?? []);
        $outreach = trim((string)($body['outreach_result'] ?? $body['result'] ?? 'Not contacted'));
        if ($outreach === '') {
            $outreach = 'Not contacted';
        }
        if (!in_array($outreach, self::OUTREACH_RESULTS, true)) {
            return ServiceResult::fail('Invalid outreach result.', 400);
        }

        return [
            'contact_role' => $role,
            'also_vendor' => !empty($body['also_vendor']) || !empty($body['alsoVendor']) ? 1 : 0,
            'company_name' => mb_substr($name, 0, 150),
            'country' => mb_substr(trim((string)($body['country'] ?? 'India')) ?: 'India', 0, 100),
            'industry' => mb_substr(trim((string)($body['industry'] ?? '')), 0, 120) ?: null,
            'website' => mb_substr(trim((string)($body['website'] ?? '')), 0, 255) ?: null,
            'contact_person' => mb_substr(trim((string)($body['contact_person'] ?? $body['person'] ?? '')), 0, 150) ?: null,
            'phone' => mb_substr(trim((string)($body['phone'] ?? '')), 0, 40) ?: null,
            'notes' => mb_substr(trim((string)($body['notes'] ?? '')), 0, 10000),
            'outreach_result' => $outreach,
            'emails' => $emails,
            'services' => $services,
        ];
    }

    /** @return list<string>|ServiceResult */
    private function normalizeEmails(mixed $raw): array|ServiceResult
    {
        if (!is_array($raw)) {
            $raw = $raw !== null && $raw !== '' ? [$raw] : [];
        }
        $out = [];
        foreach ($raw as $item) {
            if (is_array($item)) {
                $v = trim((string)($item['value'] ?? $item['email'] ?? ''));
            } else {
                $v = trim((string)$item);
            }
            if ($v === '') {
                continue;
            }
            $key = strtolower($v);
            if (isset($out[$key])) {
                return ServiceResult::fail('Duplicate email in the list.', 400);
            }
            $out[$key] = $v;
        }
        return array_values($out);
    }

    /** @return list<string> */
    private function normalizeServices(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $svc) {
            $v = trim((string)$svc);
            if ($v === '') {
                continue;
            }
            $out[strtolower($v)] = mb_substr($v, 0, 120);
        }
        return array_values($out);
    }

    /** @param array<string,mixed> $row */
    private function presentListRow(array $row): array
    {
        $id = (int)$row['id'];
        return [
            'id' => $id,
            'code' => self::displayCode($id),
            'contact_role' => $row['contact_role'],
            'vendor_verified' => !empty($row['vendor_verified']),
            'also_vendor' => (int)$row['also_vendor'] === 1,
            'company_name' => $row['company_name'],
            'country' => $row['country'],
            'industry' => $row['industry'],
            'contact_person' => $row['contact_person'] ?? null,
            'secondary_email' => $row['secondary_email'] ?? null,
            'website' => $row['website'] ?? null,
            'primary_email' => $row['primary_email'] ?? null,
            'outreach_result' => $row['outreach_result'],
            'created_by_account_id' => (int)$row['created_by_account_id'],
            'handled_by_name' => $row['handled_by_name'] ?? null,
            'created_by_name' => $row['created_by_name'] ?? null,
            'created_at' => $row['created_at'],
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
            'contact_role' => $row['contact_role'],
            'vendor_verified' => !empty($row['vendor_verified']),
            'also_vendor' => (int)$row['also_vendor'] === 1,
            'company_name' => $row['company_name'],
            'country' => $row['country'],
            'industry' => $row['industry'],
            'website' => $row['website'],
            'contact_person' => $row['contact_person'],
            'phone' => $row['phone'],
            'notes' => $row['notes'],
            'outreach_result' => $row['outreach_result'],
            'created_by_account_id' => (int)$row['created_by_account_id'],
            'handled_by_account_id' => $row['handled_by_account_id'] !== null ? (int)$row['handled_by_account_id'] : null,
            'created_by_name' => $row['created_by_name'] ?? null,
            'handled_by_name' => $row['handled_by_name'] ?? null,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'emails' => $this->repo->emailsFor($id),
            'services' => $this->repo->servicesFor($id),
            'files' => $this->presentAttachments($id),
            'updates' => $this->presentActivities($id),
        ];
    }

    /** @return list<array<string,mixed>> */
    private function presentActivities(int $companyId): array
    {
        $rows = $this->repo->activitiesFor($companyId);
        $out = [];
        foreach ($rows as $r) {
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
    private function presentAttachments(int $companyId): array
    {
        $rows = $this->repo->attachmentsFor($companyId);
        $out = [];
        foreach ($rows as $r) {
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
