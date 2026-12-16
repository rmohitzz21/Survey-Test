<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\InquiryPolicy;
use App\Policies\SalesInquiryPolicy;
use App\Repositories\CompanyRepository;
use App\Repositories\InquiryRepository;
use App\Repositories\SalesInquiryRepository;
use App\Support\ServiceResult;
use Exception;
use PDO;
use PDOException;

/**
 * Inquiry application service — list / create / delete / stage / steps (Phase 6).
 */
final class InquiryService
{
    private const STEP_STATUSES = [
        'New', 'Pending', 'In Progress', 'Client/Team Se Reply Pending', 'Checking Me',
        'On Hold', 'Blocked', 'Submitted for Review', 'Other', 'Completed', 'Done',
        'Rejected', 'Cancelled',
    ];

    private InquiryPolicy $policy;
    private InquiryRepository $repo;

    public function __construct(PDO $pdo, string $root, ?InquiryPolicy $policy = null, ?InquiryRepository $repo = null)
    {
        $this->policy = $policy ?? new InquiryPolicy($pdo);
        $this->repo   = $repo ?? new InquiryRepository($pdo, $root);
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self($pdo, $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2)));
    }

    /** Dispatch a single-inquiry API action (public/api/inquiry.php). */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        switch ($action) {
            case 'update':
                return $this->update($user, $body);
            case 'load_history':
                return $this->loadHistory($user, (string)($body['id'] ?? ''));
            case 'stage_update':
                return $this->stageUpdate($user, $body);
            case 'project_status':
                return $this->projectStatus($user, $body);
            case 'add_step':
                return $this->addStep($user, $body);
            case 'step_status':
                return $this->stepStatus($user, $body);
            case 'admin_remark':
                return $this->adminRemark($user, $body);
            case 'team_remark':
                return $this->teamRemark($user, $body);
            case 'step_remark':
                return $this->stepRemark($user, $body);
            case 'step_instruction':
                return ServiceResult::fail('Task instructions are locked after creation.', 403);
            case 'delete_step':
                return $this->deleteStep($user, $body);
            case 'update_step_due':
                return $this->updateStepDue($user, $body);
            case 'update_step_assignee':
                return $this->updateStepAssignee($user, $body);
            case 'delete_inquiry_attachment':
                return $this->deleteInquiryAttachment($user, $body);
            case 'delete_inquiry':
                return $this->delete($user, (string)($body['id'] ?? ''));
            case 'delete_step_attachment':
                return $this->deleteStepAttachment($user, $body);
            default:
                return ServiceResult::fail('Unknown action', 400);
        }
    }

    public function listFor(?array $user): ServiceResult
    {
        if (!$this->policy->canList($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        return ServiceResult::success($this->repo->listVisibleTo($user));
    }

    private function okReload(array $user): ServiceResult
    {
        return ServiceResult::success($this->repo->listVisibleTo($user));
    }

    private function projectDates(array $body): array|ServiceResult
    {
        if (!array_key_exists('projectLaunchDate', $body) && !array_key_exists('projectEndDate', $body)) {
            return [];
        }
        $launch = $body['projectLaunchDate'] ?? '';
        $end = $body['projectEndDate'] ?? '';
        foreach ([$launch, $end] as $date) {
            if ($date === '') continue;
            if (!is_string($date) || !preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                return ServiceResult::fail('Enter a valid project date.', 400);
            }
        }
        if ($end !== '' && ($launch === '' || $end < $launch)) {
            return ServiceResult::fail('Choose a launch date on or before the end date.', 400);
        }
        return [$launch ?: null, $end ?: null];
    }

    /**
     * @param array<string,mixed> $user
     * @param array<string,mixed> $body
     */
    public function create(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canCreate($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        try {
            $createdBy   = (string)$user['name'];
            $inquiryType = ($body['inquiryType'] ?? 'Client Project') === 'Internal Usage' ? 'Internal Usage' : 'Client Project';
            $clientType  = $body['clientType'] ?? 'New';
            if (!in_array($clientType, ['New', 'Existing Contact / Prospect', 'Repeat', 'Existing'], true)) {
                $clientType = 'New';
            }

            $client  = trim((string)($body['client'] ?? ''));
            $company = trim((string)($body['company'] ?? ''));
            if ($inquiryType === 'Internal Usage') {
                if ($client === '') {
                    $client = 'Internal';
                }
                if ($company === '') {
                    $company = 'Internal';
                }
                $body['dueDate'] = date('d M Y');
            }

            $emailSubject = trim((string)($body['emailSubject'] ?? ''));
            if ($emailSubject === '') {
                return ServiceResult::fail('Email subject is required.', 400);
            }
            if (mb_strlen($emailSubject) > 255) {
                $emailSubject = mb_substr($emailSubject, 0, 255);
            }

            // "Assign First Task To" may name several people — one first task each.
            $firstAssignees = self::assigneeNames($body['assignTo'] ?? '');

            $wantFollowUp = !empty($body['scheduleFollowUp']);
            $fuNote       = trim((string)($body['followUpNote'] ?? ''));
            $fuDate       = (string)($body['followUpDate'] ?? '');
            $fuTimeRaw    = trim((string)($body['followUpTime'] ?? ''));
            $fuTime       = preg_match('/^\d{2}:\d{2}$/', $fuTimeRaw) ? $fuTimeRaw : null;
            $fuAssigned   = trim((string)($body['followUpAssignedTo'] ?? ''));
            if ($fuAssigned === '') {
                $fuAssigned = $createdBy;
            }
            if ($wantFollowUp && ($fuNote === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fuDate))) {
                return ServiceResult::fail('Follow-up note and date are required when scheduling a reminder.', 400);
            }

            if ($firstAssignees === []) {
                return ServiceResult::fail('Select at least one assignee.', 400);
            }

            if ($clientType === 'New' && $inquiryType === 'Client Project' && $client !== '') {
                if ($this->repo->clientNameExists($client)) {
                    $clientType = 'Repeat';
                }
            }

            $dueTime = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', (string)($body['dueTime'] ?? '')) ? $body['dueTime'] : null;
            if ($inquiryType === 'Internal Usage' && $dueTime === null) {
                return ServiceResult::fail('Due time is required for Internal Tasks.', 400);
            }
            $dueDateRaw = trim((string)($body['dueDate'] ?? ''));
            if ($dueDateRaw === '' || strtoupper($dueDateRaw) === 'TBD') {
                return ServiceResult::fail('Due date is required.', 400);
            }
            $projectCategory = trim((string)($body['projectCategory'] ?? ''));
            if (mb_strlen($projectCategory) > 100) {
                $projectCategory = mb_substr($projectCategory, 0, 100);
            }

            if ($projectCategory !== '') {
                try {
                    $this->repo->ensureProjectCategoriesTable();
                    $existingCat = $this->repo->findCategoryCanonical($projectCategory);
                    if ($existingCat !== null) {
                        $projectCategory = $existingCat;
                    } elseif ($this->policy->canAddCategory($user)) {
                        $this->repo->insertCategory($projectCategory, $createdBy);
                    } else {
                        return ServiceResult::fail('Unknown project category. Ask an Admin to add it.', 400);
                    }
                } catch (Exception $e) {
                    if ($e instanceof \PDOException) {
                        throw $e;
                    }
                }
            }

            $followUpId = null;
            $notifyTask = []; // one entry per first-task assignee
            $notifyFu   = null;

            $dates = $inquiryType === 'Client Project' ? $this->projectDates($body) : [];
            if ($dates instanceof ServiceResult) return $dates;
            if ($wantFollowUp || $dates) {
                $this->repo->beginTransaction();
            }

            $insertFields = [
                'date'             => $inquiryType === 'Client Project' ? date('d M Y') : ($body['date'] ?? date('d M Y')),
                'inquiry_type'     => $inquiryType,
                'project_category' => $projectCategory !== '' ? $projectCategory : null,
                'client'           => $client,
                'designation'      => $body['designation'] ?? '',
                'company'          => $company,
                'country'          => $body['country'] ?? 'India',
                'is_new'           => $clientType === 'New' ? 1 : 0,
                'client_type'      => $clientType,
                'requirement'      => $body['requirement'] ?? '',
                'created_by'       => $createdBy,
                'current_owner'    => $firstAssignees[0] ?? $createdBy,
                'due_date'         => $body['dueDate'],
                'due_time'         => $dueTime,
                'project_status'   => 'Active',
                'proposal_value'   => $body['proposalValue'] ?? '',
                'email'            => $body['email'] ?? '',
                'secondary_email'  => $body['emailSecondary'] ?? '',
                'phone'            => $body['phone'] ?? '',
                'website'          => $body['website'] ?? '',
                'email_subject'    => $emailSubject,
            ];
            $sourceSalesId = (int)($body['source_sales_inquiry_id'] ?? $body['sourceSalesInquiryId'] ?? 0);
            if ($sourceSalesId > 0) {
                $insertFields['source_sales_inquiry_id'] = $sourceSalesId;
            }

            $id = $this->repo->insertInquiry($insertFields);

            $projectSubcat = trim((string)($body['projectSubcategory'] ?? ''));
            if (mb_strlen($projectSubcat) > 100) $projectSubcat = mb_substr($projectSubcat, 0, 100);
            if ($projectCategory !== '' && $projectSubcat !== '') {
                $this->repo->saveProjectSubcategory($id, $projectSubcat);
            }
            if ($dates) $this->repo->saveProjectDates($id, ...$dates);
            $this->repo->insertInitialHistory($id, $createdBy);

            $instruction = $body['taskInstruction'] ?? 'Review inquiry and revert.';
            $stepDue     = $body['dueDate'];
            if ($stepDue !== 'TBD' && !empty($body['dueTime'])) {
                $stepDue .= ' · ' . date('h:i A', strtotime((string)$body['dueTime']));
            }
            $preview = mb_strimwidth(strip_tags((string)$instruction), 0, 80, '…');
            // One first task each — same instruction and due date, separate owners.
            foreach ($firstAssignees as $who) {
                $this->repo->insertFirstStep($id, $createdBy, $who, (string)$instruction, (string)$stepDue);
                $notifyTask[] = [$who, 'New task — ' . $id, $createdBy . ' assigned: ' . $preview, $id];
            }

            if ($wantFollowUp) {
                $followUpId = $this->repo->insertFollowUp($id, $fuNote, $fuDate, $fuTime, $fuAssigned, $createdBy);
                if ($fuAssigned !== $user['name']) {
                    $notifyFu = [
                        $fuAssigned,
                        'Follow-up scheduled — ' . $id,
                        $user['name'] . ' scheduled a follow-up on ' . date('d M Y', strtotime($fuDate)) . ': ' . $fuNote,
                        $id,
                    ];
                }
            }
            if ($wantFollowUp || $dates) {
                $this->repo->commit();
            }

            $pdo = $this->repo->pdo();
            foreach ($notifyTask as $n) {
                notify_user($pdo, $n[0], $n[1], $n[2], $n[3]);
            }
            if ($notifyFu) {
                notify_user($pdo, $notifyFu[0], $notifyFu[1], $notifyFu[2], $notifyFu[3]);
            }

            return ServiceResult::successFlat([
                'id'         => $id,
                'inquiry'    => $this->repo->loadCreatedPayload($id),
                'followUpId' => $followUpId,
                'replayed'   => false,
            ]);
        } catch (PDOException $e) {
            $this->repo->rollBackQuiet();
            $sourceSalesId = (int)($body['source_sales_inquiry_id'] ?? $body['sourceSalesInquiryId'] ?? 0);
            if ($sourceSalesId > 0 && $this->repo->isDuplicateSourceSales($e)) {
                $existing = $this->repo->findIdBySourceSalesInquiry($sourceSalesId);
                if ($existing) {
                    return ServiceResult::successFlat([
                        'id'         => $existing,
                        'inquiry'    => $this->repo->loadCreatedPayload($existing),
                        'followUpId' => null,
                        'replayed'   => true,
                    ], 'Project already launched (retry).');
                }
            }
            error_log('inquiries create failed: ' . $e->getMessage());
            return ServiceResult::fail('Server error. Please try again.', 500);
        } catch (Exception $e) {
            $this->repo->rollBackQuiet();
            error_log('inquiries create failed: ' . $e->getMessage());
            return ServiceResult::fail('Server error. Please try again.', 500);
        }
    }

    /**
     * Update Launch Project profile fields (no first-task recreation).
     *
     * @param array<string,mixed> $user
     * @param array<string,mixed> $body
     */
    public function update(array $user, array $body): ServiceResult
    {
        $id = trim((string)($body['id'] ?? ''));
        if ($id === '') {
            return ServiceResult::fail('Inquiry id is required.', 400);
        }
        $resolved = $this->repo->resolveId($id);
        if ($resolved === null || $resolved === 'ambiguous') {
            return ServiceResult::fail('Inquiry not found.', 404);
        }
        $id = $resolved;

        if (!$this->policy->canAccess($id, $user)) {
            return ServiceResult::fail('Unauthorised.', 403);
        }
        $creator = $this->repo->creatorOf($id);
        if (!$this->policy->canUpdateProfile($user, $creator)) {
            return ServiceResult::fail('Only admins or the inquiry creator can edit this project.', 403);
        }

        $type = $this->repo->inquiryTypeOf($id);
        if ($type === 'Internal Usage') {
            return ServiceResult::fail('Use Internal Task tools for internal rows.', 400);
        }

        $client  = trim((string)($body['client'] ?? ''));
        $company = trim((string)($body['company'] ?? ''));
        if ($client === '' || $company === '') {
            return ServiceResult::fail('Client and company are required.', 400);
        }

        $emailSubject = trim((string)($body['emailSubject'] ?? ''));
        if ($emailSubject === '') {
            return ServiceResult::fail('Email subject is required.', 400);
        }
        if (mb_strlen($emailSubject) > 255) {
            $emailSubject = mb_substr($emailSubject, 0, 255);
        }

        $requirement = trim((string)($body['requirement'] ?? ''));
        if (strip_tags($requirement) === '') {
            return ServiceResult::fail('Requirement is required.', 400);
        }

        $country = trim((string)($body['country'] ?? ''));
        if ($country === '') {
            return ServiceResult::fail('Country is required.', 400);
        }
        $website = trim((string)($body['website'] ?? ''));
        if ($website === '') {
            return ServiceResult::fail('Website is required.', 400);
        }

        $email = trim((string)($body['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ServiceResult::fail('A valid primary email is required.', 400);
        }
        $emailSecondary = trim((string)($body['emailSecondary'] ?? ''));
        if ($emailSecondary !== '' && !filter_var($emailSecondary, FILTER_VALIDATE_EMAIL)) {
            return ServiceResult::fail('Secondary email is invalid.', 400);
        }

        $clientType = (string)($body['clientType'] ?? 'New');
        if (!in_array($clientType, ['New', 'Existing Contact / Prospect', 'Repeat', 'Existing'], true)) {
            $clientType = 'New';
        }

        $projectCategory = trim((string)($body['projectCategory'] ?? ''));
        if (mb_strlen($projectCategory) > 100) {
            $projectCategory = mb_substr($projectCategory, 0, 100);
        }
        if ($projectCategory !== '') {
            try {
                $this->repo->ensureProjectCategoriesTable();
                $existingCat = $this->repo->findCategoryCanonical($projectCategory);
                if ($existingCat !== null) {
                    $projectCategory = $existingCat;
                } elseif ($this->policy->canAddCategory($user)) {
                    $this->repo->insertCategory($projectCategory, (string)$user['name']);
                } else {
                    return ServiceResult::fail('Unknown project category. Ask an Admin to add it.', 400);
                }
            } catch (Exception $e) {
                if ($e instanceof PDOException) {
                    throw $e;
                }
            }
        }

        $dates = $this->projectDates($body);
        if ($dates instanceof ServiceResult) return $dates;
        try {
            if ($dates) {
                $this->repo->beginTransaction();
                $this->repo->saveProjectDates($id, ...$dates);
            }
            $this->repo->updateProfile($id, [
                'project_category' => $projectCategory !== '' ? $projectCategory : null,
                'client'           => $client,
                'designation'      => trim((string)($body['designation'] ?? '')),
                'company'          => $company,
                'country'          => $country,
                'is_new'           => $clientType === 'New' ? 1 : 0,
                'client_type'      => $clientType,
                'requirement'      => $requirement,
                'proposal_value'   => trim((string)($body['proposalValue'] ?? '')),
                'email'            => $email,
                'secondary_email'  => $emailSecondary,
                'phone'            => trim((string)($body['phone'] ?? '')),
                'website'          => $website,
                'email_subject'    => $emailSubject,
            ]);
            $projectSubcat = trim((string)($body['projectSubcategory'] ?? ''));
            if (mb_strlen($projectSubcat) > 100) $projectSubcat = mb_substr($projectSubcat, 0, 100);
            $this->repo->saveProjectSubcategory($id, ($projectCategory !== '' && $projectSubcat !== '') ? $projectSubcat : null);

            if ($dates) $this->repo->commit();
            return ServiceResult::successFlat([
                'id'      => $id,
                'inquiry' => $this->repo->loadCreatedPayload($id),
            ]);
        } catch (PDOException $e) {
            if ($dates) $this->repo->rollBackQuiet();
            error_log('inquiries update failed: ' . $e->getMessage());
            return ServiceResult::fail('Server error. Please try again.', 500);
        } catch (Exception $e) {
            if ($dates) $this->repo->rollBackQuiet();
            error_log('inquiries update failed: ' . $e->getMessage());
            return ServiceResult::fail('Server error. Please try again.', 500);
        }
    }

    /**
     * Convert a sales inquiry into one Client Project (Launch Project).
     * One launch per sales inquiry; retries return the existing project.
     *
     * @param array<string,mixed> $user
     * @param array<string,mixed> $body
     */
    public function launchFromSales(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canCreate($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        $salesId = (int)($body['id'] ?? $body['sales_inquiry_id'] ?? 0);
        if ($salesId < 1) {
            return ServiceResult::fail('Select a sales inquiry to launch.', 400);
        }

        $salesRepo = new SalesInquiryRepository($this->repo->pdo(), $this->repo->root());
        $salesPolicy = new SalesInquiryPolicy($this->repo->pdo());
        $sales = $salesRepo->findById($salesId);
        if (!$sales) {
            return ServiceResult::fail('Sales inquiry not found.', 404);
        }
        $sales['active_assignee_ids'] = $salesRepo->activeAssigneeIds($salesId);
        $sales['active_assignee_names'] = $salesRepo->activeAssigneeNames($salesId);
        $sales['original_assignee_names'] = $salesRepo->originalAssigneeNames($salesId);
        if (!$salesPolicy->canLaunch($user, $sales)) {
            return ServiceResult::fail('You cannot launch this inquiry.', 403);
        }

        $existing = $this->repo->findIdBySourceSalesInquiry($salesId);
        if ($existing) {
            return ServiceResult::successFlat([
                'id' => $existing,
                'inquiry' => $this->repo->loadCreatedPayload($existing),
                'followUpId' => null,
                'replayed' => true,
                'source_sales_inquiry_id' => $salesId,
            ], 'Project already launched (retry).');
        }

        $companies = new CompanyRepository($this->repo->pdo(), $this->repo->root());
        $company = $companies->findById((int)$sales['company_id']);
        if (!$company) {
            return ServiceResult::fail('Linked company not found.', 400);
        }
        $emails = $companies->emailsFor((int)$company['id']);
        $primaryEmail = $emails[0] ?? '';
        $secondaryEmail = $emails[1] ?? '';

        $assignees = self::assigneeNames($body['assignTo'] ?? $body['assign_to'] ?? []);
        if ($assignees === []) {
            $assignees = $sales['active_assignee_names'] ?? [];
        }
        if ($assignees === []) {
            $fallback = trim((string)($sales['handled_by_name'] ?? $sales['created_by_name'] ?? $user['name'] ?? ''));
            if ($fallback !== '') {
                $assignees = [$fallback];
            }
        }
        if ($assignees === []) {
            return ServiceResult::fail('Select at least one assignee for the launched project.', 400);
        }

        $dueIso = trim((string)($body['dueDate'] ?? $body['due_date'] ?? $sales['due_date'] ?? ''));
        if ($dueIso !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueIso)) {
            $dueDate = date('d M Y', strtotime($dueIso));
        } elseif ($dueIso !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueIso)) {
            $dueDate = $dueIso;
        } else {
            $dueDate = date('d M Y', strtotime('+7 days'));
        }

        $clientName = trim((string)($body['client'] ?? $company['contact_person'] ?? $company['company_name'] ?? ''));
        if ($clientName === '') {
            $clientName = (string)$company['company_name'];
        }

        $createBody = [
            'inquiryType' => 'Client Project',
            'client' => $clientName,
            'company' => (string)$company['company_name'],
            'country' => (string)($company['country'] ?? 'India'),
            'designation' => (string)($body['designation'] ?? ''),
            'clientType' => (string)($body['clientType'] ?? 'Existing Contact / Prospect'),
            'requirement' => (string)($sales['requirement'] ?? ''),
            'emailSubject' => (string)($sales['subject'] ?? ''),
            'email' => (string)($body['email'] ?? $primaryEmail),
            'emailSecondary' => (string)($body['emailSecondary'] ?? $secondaryEmail),
            'phone' => (string)($body['phone'] ?? $company['phone'] ?? ''),
            'website' => (string)($body['website'] ?? $company['website'] ?? ''),
            'assignTo' => $assignees,
            'dueDate' => $dueDate,
            'dueTime' => (string)($body['dueTime'] ?? ''),
            'taskInstruction' => (string)($body['taskInstruction'] ?? ('Continue from sales inquiry INQ-' . str_pad((string)$salesId, 6, '0', STR_PAD_LEFT) . '.')),
            'projectCategory' => (string)($body['projectCategory'] ?? ''),
            'proposalValue' => (string)($body['proposalValue'] ?? ''),
            'date' => date('d M Y'),
            ...array_intersect_key($body, array_flip(['projectLaunchDate', 'projectEndDate'])),
            'source_sales_inquiry_id' => $salesId,
        ];

        $result = $this->create($user, $createBody);
        if (!$result->ok) {
            return $result;
        }

        $payload = $result->toArray();
        $projectId = (string)($payload['id'] ?? '');
        if ($projectId !== '' && empty($payload['replayed'])) {
            try {
                $salesRepo->insertActivity(
                    'inquiry_workflow',
                    $salesId,
                    (int)$user['id'],
                    'Launched Launch Project ' . $projectId . '.',
                    'PM assigned'
                );
                if (($sales['result'] ?? '') !== 'Won' && ($sales['result'] ?? '') !== 'Lost') {
                    $salesRepo->setResult($salesId, 'PM assigned');
                }
            } catch (Exception $e) {
                error_log('sales launch activity failed: ' . $e->getMessage());
            }
        }

        return ServiceResult::successFlat([
            'id' => $projectId,
            'inquiry' => $payload['inquiry'] ?? null,
            'followUpId' => $payload['followUpId'] ?? null,
            'replayed' => !empty($payload['replayed']),
            'source_sales_inquiry_id' => $salesId,
        ], !empty($payload['replayed']) ? 'Project already launched (retry).' : 'Project launched.');
    }

    public function delete(array $user, string $rawId): ServiceResult
    {
        if (!$this->policy->canDelete($user)) {
            return ServiceResult::fail('Only Master Admin can delete an inquiry.', 403);
        }

        $id = trim($rawId);
        if ($id === '') {
            return ServiceResult::fail('Inquiry ID is required.', 400);
        }

        $resolved = $this->repo->resolveId($id);
        if ($resolved === 'ambiguous') {
            return ServiceResult::fail('Multiple inquiries match that ID. Use the full Inquiry ID.', 400);
        }
        if ($resolved === null) {
            return ServiceResult::fail('Inquiry not found.', 404);
        }

        $this->repo->deleteCascade($resolved);

        return ServiceResult::success(
            $this->repo->listVisibleTo($user),
            'Inquiry deleted.'
        );
    }

    public function canAccess(string $inquiryId, array $user): bool
    {
        return $this->policy->canAccess($inquiryId, $user);
    }

    // ─── Phase 6 mutations ────────────────────────────────────────────────────

    public function loadHistory(array $user, string $id): ServiceResult
    {
        if (!$this->policy->canAccess($id, $user)) {
            return ServiceResult::fail('Not authorised to view this inquiry history.', 403);
        }
        return ServiceResult::success($this->repo->loadHistory($id));
    }

    public function stageUpdate(array $user, array $b): ServiceResult
    {
        $id = (string)($b['id'] ?? '');
        $creator = $this->repo->creatorOf($id);
        if (!$this->policy->canUpdateStage($user, $creator)) {
            return ServiceResult::fail('Only admins or the inquiry creator can update the stage.', 403);
        }

        $projectStatus = normalize_project_status($b['projectStatus'] ?? $b['project_status'] ?? null);
        $closingByStage = is_completing_inquiry($b['stage'] ?? '', $b['outcome'] ?? '');
        if ($closingByStage && $projectStatus === 'Active') {
            $projectStatus = 'Closed';
        }
        $b['projectStatus'] = $projectStatus;
        $willClose = is_closed_inquiry($b['stage'] ?? '', $b['outcome'] ?? '', $projectStatus);

        if ($willClose && $projectStatus === 'Closed') {
            $openSteps = $this->repo->openStepNames($id);
            if ($openSteps) {
                $shown = array_map(static fn($t) => mb_strimwidth(trim($t), 0, 40, '…'), array_slice($openSteps, 0, 3));
                $msg = 'Cannot set Closed — ' . count($openSteps) . ' task' . (count($openSteps) === 1 ? '' : 's')
                    . ' still open: ' . implode(', ', $shown) . (count($openSteps) > 3 ? ' …' : '')
                    . '. Mark them Done or Cancelled first.';
                return ServiceResult::failFlat($msg, 409, ['openSteps' => count($openSteps)]);
            }
        }

        $b['_by_user'] = $user['name'];
        $this->repo->updateStage($id, $b, $willClose);

        $inqRow = $this->repo->partiesForNotify($id);
        if ($inqRow) {
            $pdo    = $this->repo->pdo();
            $ntitle = 'Stage updated — ' . $id;
            $nbody  = $user['name'] . ' changed stage to "' . $b['stage'] . '" (' . $inqRow['client'] . ')';
            if ($inqRow['created_by'] !== $user['name']) {
                notify_user($pdo, $inqRow['created_by'], $ntitle, $nbody, $id);
            }
            if ($inqRow['current_owner'] !== $user['name'] && $inqRow['current_owner'] !== $inqRow['created_by']) {
                notify_user($pdo, $inqRow['current_owner'], $ntitle, $nbody, $id);
            }
        }

        return $this->okReload($user);
    }

    /** @param array<string,mixed> $b */
    public function projectStatus(array $user, array $b): ServiceResult
    {
        $id = (string)($b['id'] ?? '');
        $creator = $this->repo->creatorOf($id);
        if (!$this->policy->canUpdateStage($user, $creator)) {
            return ServiceResult::fail('Only admins or the inquiry creator can update project status.', 403);
        }

        $status = normalize_project_status($b['projectStatus'] ?? $b['status'] ?? null);
        if (!in_array($status, \PROJECT_STATUSES, true)) {
            return ServiceResult::fail('Invalid project status.', 400);
        }

        if ($status === 'Closed') {
            $openSteps = $this->repo->openStepNames($id);
            if ($openSteps) {
                $shown = array_map(static fn($t) => mb_strimwidth(trim($t), 0, 40, '…'), array_slice($openSteps, 0, 3));
                $msg = 'Cannot set Closed — ' . count($openSteps) . ' task' . (count($openSteps) === 1 ? '' : 's')
                    . ' still open: ' . implode(', ', $shown) . (count($openSteps) > 3 ? ' …' : '')
                    . '. Mark them Done or Cancelled first.';
                return ServiceResult::failFlat($msg, 409, ['openSteps' => count($openSteps)]);
            }
        }

        $willClose = in_array($status, \CLOSED_PROJECT_STATUSES, true);
        $this->repo->updateProjectStatus($id, $status, $willClose);
        return $this->okReload($user);
    }

    /** Guards against a crafted request fanning out thousands of rows. */
    private const MAX_ASSIGNEES = 20;

    /**
     * Normalise an assignee field into a list of names.
     * Accepts the multi-select array or a single name, so older clients and
     * any saved payloads keep working unchanged.
     *
     * @param mixed $raw
     * @return list<string>
     */
    private static function assigneeNames($raw): array
    {
        $names = is_array($raw) ? $raw : [$raw];
        $out = [];
        foreach ($names as $n) {
            $n = trim((string)$n);
            if ($n !== '' && !in_array($n, $out, true)) {
                $out[] = $n;
            }
        }
        return array_slice($out, 0, self::MAX_ASSIGNEES);
    }

    public function addStep(array $user, array $b): ServiceResult
    {
        $inqId = (string)($b['inquiryId'] ?? '');
        $creator = $this->repo->creatorOf($inqId);
        $assigned = $this->repo->userHasStepOnInquiry($inqId, (string)$user['name']);
        if (!$this->policy->canAddStep($user, $creator, $assigned)) {
            return ServiceResult::fail('Only admins, the inquiry creator, or assigned team members can add steps.', 403);
        }

        $due = $b['due'] ?? 'TBD';
        if ($this->repo->inquiryTypeOf($inqId) === 'Internal Usage') {
            $due = date('Y-m-d');
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', (string)($b['dueTime'] ?? ''))) {
                return ServiceResult::fail('Enter a valid due time for Internal Tasks.', 400);
            }
        }
        $due = $this->formatDue($due, $b['dueTime'] ?? null);

        // One step per assignee: each owner gets their own status, remark and due,
        // which is what every assigned_to check in the app already expects.
        $assignees = self::assigneeNames($b['assignedTo'] ?? '');
        if ($assignees === []) {
            return ServiceResult::fail('Please select at least one user to assign to.', 400);
        }

        $preview = mb_strimwidth(strip_tags((string)($b['instruction'] ?? '')), 0, 80, '…');
        $stepIds = [];
        foreach ($assignees as $who) {
            $stepIds[] = $this->repo->insertStep($inqId, (string)$user['name'], $who, (string)($b['instruction'] ?? ''), $due);
            notify_user($this->repo->pdo(), $who, 'New task — ' . $inqId, $user['name'] . ' assigned: ' . $preview, $inqId);
        }
        $this->repo->setCurrentOwner($inqId, $assignees[0]);

        return ServiceResult::successFlat([
            'stepId'  => $stepIds[0], // kept for callers that expect one id
            'stepIds' => $stepIds,
            'data'    => $this->repo->listVisibleTo($user),
        ]);
    }

    public function stepStatus(array $user, array $b): ServiceResult
    {
        $newStatus = (string)($b['status'] ?? '');
        $stepId    = (int)($b['stepId'] ?? 0);
        if (!in_array($newStatus, self::STEP_STATUSES, true)) {
            return ServiceResult::fail('Invalid status value.', 400);
        }

        $srow = $this->repo->findStepWithInquiry($stepId);
        if (!$srow) {
            return ServiceResult::fail('Step not found.', 404);
        }
        if (!$this->policy->canUpdateStepStatus($user, $srow)) {
            return ServiceResult::fail('Only the assignee, assigner, inquiry creator, or an admin can update this step.', 403);
        }
        if ($newStatus === 'Rejected' && !$this->policy->canRejectStep($user, $srow)) {
            return ServiceResult::fail('Only the task assigner, inquiry creator, or an admin can reject a step.', 403);
        }

        $this->repo->updateStepStatus($stepId, $newStatus, in_array($newStatus, ['Done', 'Completed'], true));

        $pdo = $this->repo->pdo();
        $preview = mb_strimwidth(strip_tags((string)$srow['instruction']), 0, 60, '…');
        $remarkText = trim(strip_tags((string)($srow['remark'] ?? '')));
        $remarkSuffix = $remarkText ? ' — "' . mb_strimwidth($remarkText, 0, 80, '…') . '"' : '';

        if ($newStatus === 'Submitted for Review') {
            if ($srow['assigned_by'] !== $user['name']) {
                notify_user($pdo, $srow['assigned_by'],
                    'Work submitted for review — ' . $srow['inq_id'],
                    $user['name'] . ' submitted work (' . $srow['client'] . '): ' . $preview . '. Please review and approve.' . $remarkSuffix,
                    $srow['inq_id']);
            }
        } elseif (in_array($newStatus, ['Done', 'Completed'], true)) {
            if ($srow['created_by'] !== $user['name']) {
                notify_user($pdo, $srow['created_by'],
                    'Task completed — ' . $srow['inq_id'],
                    $user['name'] . ' completed a task (' . $srow['client'] . '): ' . $preview . $remarkSuffix,
                    $srow['inq_id']);
            }
            if ($srow['assigned_by'] !== $user['name'] && $srow['assigned_by'] !== $srow['created_by']) {
                notify_user($pdo, $srow['assigned_by'],
                    'Task completed — ' . $srow['inq_id'],
                    $user['name'] . ' completed a task you assigned (' . $srow['client'] . '): ' . $preview . $remarkSuffix,
                    $srow['inq_id']);
            }
        } elseif ($newStatus === 'Rejected') {
            if ($srow['assigned_to'] !== $user['name']) {
                notify_user($pdo, $srow['assigned_to'],
                    'Work rejected — ' . $srow['inq_id'],
                    $user['name'] . ' rejected your task (' . $srow['client'] . '): ' . $preview . '. Please rework and resubmit.',
                    $srow['inq_id']);
            }
        } elseif ($srow['assigned_by'] !== $user['name']) {
            notify_user($pdo, $srow['assigned_by'],
                'Task updated — ' . $srow['inq_id'],
                $user['name'] . ' set status to "' . $newStatus . '" (' . $srow['client'] . '): ' . $preview . $remarkSuffix,
                $srow['inq_id']);
        }

        if (in_array($newStatus, ['Done', 'Completed'], true)) {
            if ($this->repo->countActiveSteps($srow['inq_id']) === 0) {
                $this->repo->setCurrentOwner($srow['inq_id'], $srow['created_by']);
            }
        }

        return $this->okReload($user);
    }

    public function adminRemark(array $user, array $b): ServiceResult
    {
        if (!$this->policy->canAdminRemark($user)) {
            return ServiceResult::fail('Admin only', 403);
        }
        $this->repo->setAdminRemark((string)($b['inquiryId'] ?? ''), $b['remark'] ?? null);
        return $this->okReload($user);
    }

    public function teamRemark(array $user, array $b): ServiceResult
    {
        $id = (string)($b['inquiryId'] ?? '');
        $onTeam = $this->repo->userOnInquiryTeam($id, (string)$user['name']);
        if (!$this->policy->canTeamRemark($user, $onTeam)) {
            return ServiceResult::fail('Only the inquiry creator or someone on its team can add a remark.', 403);
        }
        $this->repo->setTeamRemark($id, $b['remark'] ?? null, (string)$user['name']);
        return $this->okReload($user);
    }

    public function stepRemark(array $user, array $b): ServiceResult
    {
        $stepId = (int)($b['stepId'] ?? 0);
        $assignee = $this->repo->stepAssignee($stepId);
        if (!$this->policy->canWriteStepRemark($user, $assignee)) {
            return ServiceResult::fail('Only the task assignee can write a remark.', 403);
        }
        $this->repo->setStepRemark($stepId, $b['remark'] ?? null);
        return $this->okReload($user);
    }

    public function deleteStep(array $user, array $b): ServiceResult
    {
        $stepId = (int)($b['stepId'] ?? 0);
        $assignedBy = $this->repo->stepAssignedBy($stepId);
        if (!$this->policy->canDeleteStep($user, $assignedBy)) {
            return ServiceResult::fail('Only the task assigner or an admin can delete this step.', 403);
        }
        $this->repo->deleteStepWithFiles($stepId);
        return $this->okReload($user);
    }

    public function updateStepDue(array $user, array $b): ServiceResult
    {
        $stepId = (int)($b['stepId'] ?? 0);
        $row = $this->repo->stepDueAuthRow($stepId);
        if (!$row || !$this->policy->canChangeStepDueOrAssignee($user, $row['assigned_by'] ?? null, $row['created_by'] ?? null)) {
            return ServiceResult::fail('Only the task assigner, inquiry creator, or an admin can change the due date.', 403);
        }

        $due = $b['due'] ?? 'TBD';
        if ($this->repo->inquiryTypeForStep($stepId) === 'Internal Usage') {
            $due = date('Y-m-d');
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', (string)($b['dueTime'] ?? ''))) {
                return ServiceResult::fail('Enter a valid due time for Internal Tasks.', 400);
            }
        }
        $this->repo->setStepDue($stepId, $this->formatDue($due, $b['dueTime'] ?? null));
        return $this->okReload($user);
    }

    public function updateStepAssignee(array $user, array $b): ServiceResult
    {
        $stepId = (int)($b['stepId'] ?? 0);
        $row = $this->repo->stepDueAuthRow($stepId);
        if (!$row || !$this->policy->canChangeStepDueOrAssignee($user, $row['assigned_by'] ?? null, $row['created_by'] ?? null)) {
            return ServiceResult::fail('Only the task assigner, inquiry creator, or an admin can reassign a step.', 403);
        }

        $assignedTo = (string)($b['assignedTo'] ?? '');
        $old = $this->repo->findStepAssigneeInstruction($stepId);
        $clearRemark = $old && ($old['assigned_to'] ?? '') !== $assignedTo;
        $this->repo->reassignStep($stepId, $assignedTo, (bool)$clearRemark);

        if ($clearRemark) {
            $this->repo->setCurrentOwner((string)$row['inquiry_id'], $assignedTo);
            $instr   = $old['instruction'] ?? '';
            $preview = mb_strimwidth(strip_tags($instr), 0, 80, '…');
            $pdo = $this->repo->pdo();
            notify_user($pdo, $assignedTo, 'Task assigned — ' . $row['inquiry_id'], $user['name'] . ' assigned you: ' . $preview, $row['inquiry_id']);
            if ($old && !empty($old['assigned_to']) && $old['assigned_to'] !== $assignedTo && $old['assigned_to'] !== $user['name']) {
                notify_user($pdo, $old['assigned_to'], 'Task removed — ' . $row['inquiry_id'], $user['name'] . ' reassigned your task to ' . $assignedTo . '.', $row['inquiry_id']);
            }
        }

        return $this->okReload($user);
    }

    public function deleteInquiryAttachment(array $user, array $b): ServiceResult
    {
        $attId = (int)($b['id'] ?? 0);
        $row = $this->repo->findInquiryAttachment($attId);
        if (!$row) {
            return ServiceResult::fail('Attachment not found', 404);
        }
        if (!$this->policy->canDeleteInquiryAttachment($user, $row['uploaded_by'] ?? null)) {
            return ServiceResult::fail('Only the uploader or an admin can delete this attachment.', 403);
        }
        $this->repo->deleteInquiryAttachment($attId, (string)$row['inquiry_id'], (string)$row['filename']);
        return $this->okReload($user);
    }

    public function deleteStepAttachment(array $user, array $b): ServiceResult
    {
        $stepId   = (int)($b['stepId'] ?? 0);
        $filename = basename((string)($b['filename'] ?? ''));
        if (!$stepId || $filename === '') {
            return ServiceResult::fail('Missing params', 400);
        }
        if (!$this->policy->isAdmin($user)) {
            $row = $this->repo->findStepParties($stepId);
            if (!$row || !$this->policy->canDeleteStepAttachment($user, $row)) {
                return ServiceResult::fail('Not authorised to delete this attachment.', 403);
            }
        }
        $this->repo->deleteStepAttachmentFile($stepId, $filename);
        return ServiceResult::success();
    }

    /** @param mixed $dueTime */
    private function formatDue($due, $dueTime): string
    {
        $due = (string)$due;
        if ($due && preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            $due = date('d M Y', strtotime($due));
            if (!empty($dueTime)) {
                $due .= ' · ' . date('h:i A', strtotime((string)$dueTime));
            }
        }
        return $due;
    }
}
