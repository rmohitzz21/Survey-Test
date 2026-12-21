<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use PDOException;

/**
 * Persistence helpers for inquiries + steps.
 * List/delete still wrap legacy helpers; create + mutations SQL live here.
 */
final class InquiryRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, string $root)
    {
        $this->pdo  = $pdo;
        $this->root = $root;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function root(): string
    {
        return $this->root;
    }

    /** @return list<array<string,mixed>> */
    public function listVisibleTo(?array $user): array
    {
        return load_inquiries($this->pdo, $user);
    }

    public function findRaw(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM inquiries WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function creatorOf(string $id): ?string
    {
        $stmt = $this->pdo->prepare('SELECT created_by FROM inquiries WHERE id=?');
        $stmt->execute([$id]);
        $v = $stmt->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    public function inquiryTypeOf(string $id): string
    {
        $source = workflow_inquiry_source($this->pdo);
        $stmt = $this->pdo->prepare("SELECT inquiry_type FROM $source WHERE id=?");
        $stmt->execute([$id]);
        $v = $stmt->fetchColumn();
        return $v === false ? '' : (string)$v;
    }

    /**
     * @return string|null canonical id, or the literal 'ambiguous'
     */
    public function resolveId(string $raw): ?string
    {
        return resolve_inquiry_id($this->pdo, $raw);
    }

    public function nextId(): string
    {
        return next_inquiry_id($this->pdo);
    }

    public function deleteCascade(string $id): void
    {
        delete_inquiry_cascade($this->pdo, $id, $this->root);
    }

    public function clientNameExists(string $client): bool
    {
        $ck = $this->pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE LOWER(TRIM(client))=LOWER(TRIM(?))');
        $ck->execute([$client]);
        return (int)$ck->fetchColumn() > 0;
    }

    public function findIdBySourceSalesInquiry(int $salesInquiryId): ?string
    {
        if ($salesInquiryId < 1) {
            return null;
        }
        try {
            $st = $this->pdo->prepare(
                'SELECT id FROM inquiries WHERE source_sales_inquiry_id = ? LIMIT 1'
            );
            $st->execute([$salesInquiryId]);
            $id = $st->fetchColumn();
            return $id === false || $id === null || $id === '' ? null : (string)$id;
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'Unknown column') !== false) {
                return null;
            }
            throw $e;
        }
    }

    public function isDuplicateSourceSales(PDOException $e): bool
    {
        $msg = $e->getMessage();
        return $e->getCode() === '23000'
            && (
                stripos($msg, 'uq_inquiries_source_sales') !== false
                || stripos($msg, 'source_sales_inquiry_id') !== false
            );
    }

    public function ensureProjectCategoriesTable(): void
    {
        if (defined('SP_DB_FROZEN')) return;
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            is_default TINYINT(1)   NOT NULL DEFAULT 0,
            created_by VARCHAR(100) NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_category_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function findCategoryCanonical(string $name): ?string
    {
        $cChk = $this->pdo->prepare('SELECT name FROM project_categories WHERE LOWER(TRIM(name))=LOWER(TRIM(?))');
        $cChk->execute([$name]);
        $existing = $cChk->fetchColumn();
        return $existing !== false ? (string)$existing : null;
    }

    public function insertCategory(string $name, string $createdBy): void
    {
        $this->pdo->prepare('INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)')
            ->execute([$name, 0, $createdBy]);
    }

    /**
     * @param array<string,mixed> $fields
     */
    public function insertInquiry(array $fields): string
    {
        $id = null;
        $sourceSalesId = isset($fields['source_sales_inquiry_id']) && (int)$fields['source_sales_inquiry_id'] > 0
            ? (int)$fields['source_sales_inquiry_id']
            : null;
        for ($try = 0; $try < 3; $try++) {
            try {
                $id = $this->nextId();
                try {
                    if ($sourceSalesId !== null) {
                        $ins = $this->pdo->prepare("INSERT INTO inquiries
                            (id,source_sales_inquiry_id,date,inquiry_type,project_category,client,designation,company,country,is_new,client_type,requirement,created_by,current_owner,due_date,due_time,slot_date,slot_start,stage,outcome,project_status,proposal_value,email,secondary_email,phone,website,email_subject)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,NULL,'Inquiry Received','In Progress',?,?,?,?,?,?,?)");
                        $ins->execute([
                            $id,
                            $sourceSalesId,
                            $fields['date'],
                            $fields['inquiry_type'],
                            $fields['project_category'],
                            $fields['client'],
                            $fields['designation'],
                            $fields['company'],
                            $fields['country'],
                            $fields['is_new'],
                            $fields['client_type'],
                            $fields['requirement'],
                            $fields['created_by'],
                            $fields['current_owner'],
                            $fields['due_date'],
                            $fields['due_time'],
                            $fields['project_status'] ?? 'Active',
                            $fields['proposal_value'],
                            $fields['email'],
                            $fields['secondary_email'],
                            $fields['phone'],
                            $fields['website'],
                            $fields['email_subject'],
                        ]);
                    } else {
                        $ins = $this->pdo->prepare("INSERT INTO inquiries
                            (id,date,inquiry_type,project_category,client,designation,company,country,is_new,client_type,requirement,created_by,current_owner,due_date,due_time,slot_date,slot_start,stage,outcome,project_status,proposal_value,email,secondary_email,phone,website,email_subject)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,NULL,'Inquiry Received','In Progress',?,?,?,?,?,?,?)");
                        $ins->execute([
                            $id,
                            $fields['date'],
                            $fields['inquiry_type'],
                            $fields['project_category'],
                            $fields['client'],
                            $fields['designation'],
                            $fields['company'],
                            $fields['country'],
                            $fields['is_new'],
                            $fields['client_type'],
                            $fields['requirement'],
                            $fields['created_by'],
                            $fields['current_owner'],
                            $fields['due_date'],
                            $fields['due_time'],
                            $fields['project_status'] ?? 'Active',
                            $fields['proposal_value'],
                            $fields['email'],
                            $fields['secondary_email'],
                            $fields['phone'],
                            $fields['website'],
                            $fields['email_subject'],
                        ]);
                    }
                } catch (PDOException $e) {
                    if ($this->isDuplicateSourceSales($e)) {
                        throw $e;
                    }
                    if (stripos($e->getMessage(), 'Unknown column') === false) {
                        throw $e;
                    }
                    $ins = $this->pdo->prepare("INSERT INTO inquiries
                        (id,date,inquiry_type,client,designation,company,country,is_new,client_type,requirement,created_by,current_owner,due_date,due_time,stage,outcome,proposal_value,email,secondary_email,phone,website,email_subject)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Inquiry Received','In Progress',?,?,?,?,?,?)");
                    $ins->execute([
                        $id,
                        $fields['date'],
                        $fields['inquiry_type'],
                        $fields['client'],
                        $fields['designation'],
                        $fields['company'],
                        $fields['country'],
                        $fields['is_new'],
                        $fields['client_type'],
                        $fields['requirement'],
                        $fields['created_by'],
                        $fields['current_owner'],
                        $fields['due_date'],
                        $fields['due_time'],
                        $fields['proposal_value'],
                        $fields['email'],
                        $fields['secondary_email'],
                        $fields['phone'],
                        $fields['website'],
                        $fields['email_subject'],
                    ]);
                }
                break;
            } catch (PDOException $e) {
                if ($this->isDuplicateSourceSales($e)) {
                    throw $e;
                }
                if ($e->getCode() !== '23000' || $try === 2) {
                    throw $e;
                }
            }
        }
        if ($id === null || $id === '') {
            throw new PDOException('Failed to allocate inquiry id');
        }
        return $id;
    }

    public function insertInitialHistory(string $id, string $createdBy): void
    {
        $this->pdo->prepare('INSERT INTO stage_history (inquiry_id,stage,outcome,by_user,date,remark) VALUES (?,?,?,?,?,?)')
            ->execute([$id, 'Inquiry Received', 'In Progress', $createdBy, date('d M Y · H:i'), 'Inquiry logged']);
    }

    public function insertFirstStep(string $id, string $createdBy, string $assignTo, string $instruction, string $due): void
    {
        $this->pdo->prepare('INSERT INTO inquiry_steps (inquiry_id,assigned_by,assigned_to,instruction,status,due) VALUES (?,?,?,?,?,?)')
            ->execute([$id, $createdBy, $assignTo, $instruction, 'Pending', $due]);
    }

    public function insertFollowUp(
        string $id,
        string $note,
        string $date,
        ?string $time,
        string $assignedTo,
        string $createdBy
    ): int {
        $this->pdo->prepare('INSERT INTO follow_ups (inquiry_id,note,follow_up_date,follow_up_time,assigned_to,created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$id, $note, $date, $time, $assignedTo, $createdBy]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Fresh row + steps shape matching the legacy create response. */
    public function loadCreatedPayload(string $id): array
    {
        $source = workflow_inquiry_source($this->pdo);
        $stmt = $this->pdo->prepare("SELECT * FROM $source WHERE id=?");
        $stmt->execute([$id]);
        $inqRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$inqRow) {
            return [];
        }
        $inqRow['is_new']      = (bool)$inqRow['is_new'];
        $inqRow['overdue']     = false;
        $inqRow['late']        = false;
        $inqRow['history']     = [];
        $inqRow['attachments'] = [];
        $sStmt = $this->pdo->prepare('SELECT s.* FROM inquiry_steps s WHERE s.inquiry_id=? ORDER BY s.id');
        $sStmt->execute([$id]);
        $inqRow['steps'] = array_map(
            static fn($s) => array_merge($s, ['attachments' => [], 'overdue' => false, 'late' => false]),
            $sStmt->fetchAll(PDO::FETCH_ASSOC)
        );
        return $inqRow;
    }

    /** @return list<array<string,mixed>> */
    public function loadHistory(string $id): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM stage_history WHERE inquiry_id=? ORDER BY id DESC');
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<string> */
    public function openStepNames(string $inquiryId): array
    {
        return open_step_names($this->pdo, $inquiryId);
    }

    /** Persist optional project_subcategory (safe no-op if column not migrated). */
    public function saveProjectSubcategory(string $id, ?string $subcategory): void
    {
        try {
            $this->pdo->prepare('UPDATE inquiries SET project_subcategory=? WHERE id=?')
                ->execute([$subcategory, $id]);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'Unknown column') === false) {
                throw $e;
            }
        }
    }

    /**
     * Update editable Launch Project profile fields (no first-task / assignee changes).
     *
     * @param array{
     *   project_category?:?string,client:string,designation:string,company:string,country:string,
     *   is_new:int,client_type:string,requirement:string,proposal_value:string,email:string,
     *   secondary_email:string,phone:string,website:string,email_subject:string
     * } $fields
     */
    public function updateProfile(string $id, array $fields): void
    {
        try {
            $this->pdo->prepare(
                'UPDATE inquiries SET project_category=?, client=?, designation=?, company=?, country=?, is_new=?, client_type=?, requirement=?, proposal_value=?, email=?, secondary_email=?, phone=?, website=?, email_subject=? WHERE id=?'
            )->execute([
                $fields['project_category'] ?? null,
                $fields['client'],
                $fields['designation'],
                $fields['company'],
                $fields['country'],
                $fields['is_new'],
                $fields['client_type'],
                $fields['requirement'],
                $fields['proposal_value'],
                $fields['email'],
                $fields['secondary_email'],
                $fields['phone'],
                $fields['website'],
                $fields['email_subject'],
                $id,
            ]);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'Unknown column') === false) {
                throw $e;
            }
            $this->pdo->prepare(
                'UPDATE inquiries SET client=?, designation=?, company=?, country=?, is_new=?, client_type=?, requirement=?, proposal_value=?, email=?, secondary_email=?, phone=?, website=?, email_subject=? WHERE id=?'
            )->execute([
                $fields['client'],
                $fields['designation'],
                $fields['company'],
                $fields['country'],
                $fields['is_new'],
                $fields['client_type'],
                $fields['requirement'],
                $fields['proposal_value'],
                $fields['email'],
                $fields['secondary_email'],
                $fields['phone'],
                $fields['website'],
                $fields['email_subject'],
                $id,
            ]);
        }
    }

    public function saveProjectDates(string $id, ?string $launch, ?string $end): void
    {
        $this->pdo->prepare('UPDATE inquiries SET project_launch_date=?, project_end_date=? WHERE id=?')
            ->execute([$launch, $end, $id]);
    }

    public function updateStage(string $id, array $b, bool $isClosed): void
    {
        $closedAt = $isClosed ? 'COALESCE(closed_at,NOW())' : 'NULL';
        $projectStatus = normalize_project_status($b['projectStatus'] ?? ($isClosed ? 'Closed' : null));
        if ($isClosed && !in_array($projectStatus, \CLOSED_PROJECT_STATUSES, true)) {
            $projectStatus = 'Closed';
        }
        try {
            $this->pdo->prepare("UPDATE inquiries SET stage=?,outcome=?,outcome_reason=?,project_status=?,proposal_value=?,delivery_date=?,follow_up_date=?,final_value=?,closed_at=$closedAt WHERE id=?")
                ->execute([
                    $b['stage'],
                    $b['outcome'],
                    $b['outcomeReason'] ?? null,
                    $projectStatus,
                    $b['proposalValue'] ?? null,
                    $b['deliveryDate'] ?? null,
                    $b['followUpDate'] ?? null,
                    $b['finalValue'] ?? null,
                    $id,
                ]);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'Unknown column') === false) {
                throw $e;
            }
            $this->pdo->prepare("UPDATE inquiries SET stage=?,outcome=?,outcome_reason=?,proposal_value=?,delivery_date=?,follow_up_date=?,final_value=?,closed_at=$closedAt WHERE id=?")
                ->execute([
                    $b['stage'],
                    $b['outcome'],
                    $b['outcomeReason'] ?? null,
                    $b['proposalValue'] ?? null,
                    $b['deliveryDate'] ?? null,
                    $b['followUpDate'] ?? null,
                    $b['finalValue'] ?? null,
                    $id,
                ]);
        }
        $this->pdo->prepare('INSERT INTO stage_history (inquiry_id,stage,outcome,outcome_reason,by_user,date,remark,final_remark) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                $id,
                $b['stage'],
                $b['outcome'],
                $b['outcomeReason'] ?? '',
                $b['_by_user'],
                date('d M Y · H:i'),
                $b['remark'] ?? '',
                $b['finalRemark'] ?? '',
            ]);
    }

    public function updateProjectStatus(string $id, string $status, bool $isClosed): void
    {
        $status = normalize_project_status($status);
        if ($isClosed) {
            $this->pdo->prepare("UPDATE inquiries SET project_status=?, closed_at=COALESCE(closed_at,NOW()) WHERE id=?")
                ->execute([$status, $id]);
        } else {
            $this->pdo->prepare('UPDATE inquiries SET project_status=?, closed_at=NULL WHERE id=?')
                ->execute([$status, $id]);
        }
    }

    public function partiesForNotify(string $id): ?array
    {
        $inqStmt = $this->pdo->prepare('SELECT created_by, current_owner, client FROM inquiries WHERE id=?');
        $inqStmt->execute([$id]);
        $row = $inqStmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function userHasStepOnInquiry(string $inquiryId, string $userName): bool
    {
        $stepCheck = $this->pdo->prepare('SELECT COUNT(*) FROM inquiry_steps WHERE inquiry_id=? AND assigned_to=?');
        $stepCheck->execute([$inquiryId, $userName]);
        return (int)$stepCheck->fetchColumn() > 0;
    }

    public function insertStep(string $inquiryId, string $by, string $assignedTo, string $instruction, string $due): int
    {
        $ins = $this->pdo->prepare('INSERT INTO inquiry_steps (inquiry_id,assigned_by,assigned_to,instruction,status,due) VALUES (?,?,?,?,?,?)');
        $ins->execute([$inquiryId, $by, $assignedTo, $instruction, 'Pending', $due]);
        return (int)$this->pdo->lastInsertId();
    }

    public function setCurrentOwner(string $inquiryId, string $owner): void
    {
        $this->pdo->prepare('UPDATE inquiries SET current_owner=? WHERE id=?')->execute([$owner, $inquiryId]);
    }

    public function findStepWithInquiry(int $stepId): ?array
    {
        $sinfo = $this->pdo->prepare("SELECT s.assigned_by, s.assigned_to, s.instruction, s.remark,
            i.id AS inq_id, i.created_by, i.client
            FROM inquiry_steps s JOIN inquiries i ON i.id=s.inquiry_id WHERE s.id=?");
        $sinfo->execute([$stepId]);
        $row = $sinfo->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateStepStatus(int $stepId, string $status, bool $stampCompleted): void
    {
        $completedAt = $stampCompleted ? 'COALESCE(completed_at,NOW())' : 'NULL';
        $this->pdo->prepare("UPDATE inquiry_steps SET status=?, completed_at=$completedAt WHERE id=?")
            ->execute([$status, $stepId]);
    }

    public function countActiveSteps(string $inquiryId): int
    {
        $active = $this->pdo->prepare("SELECT COUNT(*) FROM inquiry_steps WHERE inquiry_id=? AND status NOT IN ('Done','Completed','Cancelled','Rejected')");
        $active->execute([$inquiryId]);
        return (int)$active->fetchColumn();
    }

    public function setAdminRemark(string $id, ?string $remark): void
    {
        $this->pdo->prepare('UPDATE inquiries SET admin_remark=? WHERE id=?')->execute([$remark, $id]);
    }

    public function userOnInquiryTeam(string $id, string $name): bool
    {
        $chk = $this->pdo->prepare("SELECT created_by FROM inquiries i WHERE i.id=? AND (
            i.created_by=? OR i.current_owner=?
            OR EXISTS (SELECT 1 FROM inquiry_steps s WHERE s.inquiry_id=i.id AND (s.assigned_to=? OR s.assigned_by=?))
        )");
        $chk->execute([$id, $name, $name, $name, $name]);
        return (bool)$chk->fetch();
    }

    public function setTeamRemark(string $id, ?string $remark, string $by): void
    {
        $this->pdo->prepare('UPDATE inquiries SET team_remark=?, team_remark_by=? WHERE id=?')
            ->execute([$remark, $by, $id]);
    }

    public function stepAssignee(int $stepId): ?string
    {
        $chk = $this->pdo->prepare('SELECT assigned_to FROM inquiry_steps WHERE id=?');
        $chk->execute([$stepId]);
        $v = $chk->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    public function setStepRemark(int $stepId, $remark): void
    {
        $this->pdo->prepare('UPDATE inquiry_steps SET remark=? WHERE id=?')->execute([$remark, $stepId]);
    }

    public function stepAssignedBy(int $stepId): ?string
    {
        $ownerStmt = $this->pdo->prepare('SELECT assigned_by FROM inquiry_steps WHERE id=?');
        $ownerStmt->execute([$stepId]);
        $v = $ownerStmt->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    public function deleteStepWithFiles(int $stepId): void
    {
        $saStmt = $this->pdo->prepare('SELECT filename FROM step_attachments WHERE step_id=?');
        $saStmt->execute([$stepId]);
        foreach ($saStmt->fetchAll(PDO::FETCH_ASSOC) as $sa) {
            $p = $this->root . '/uploads/' . $stepId . '/' . $sa['filename'];
            if (file_exists($p)) {
                unlink($p);
            }
        }
        @rmdir($this->root . '/uploads/' . $stepId);
        $this->pdo->prepare('DELETE FROM inquiry_steps WHERE id=?')->execute([$stepId]);
    }

    public function stepDueAuthRow(int $stepId): ?array
    {
        $chk = $this->pdo->prepare('SELECT s.inquiry_id, s.assigned_by, i.created_by FROM inquiry_steps s JOIN inquiries i ON i.id=s.inquiry_id WHERE s.id=?');
        $chk->execute([$stepId]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function inquiryTypeForStep(int $stepId): string
    {
        $source = workflow_inquiry_source($this->pdo);
        $typeChk = $this->pdo->prepare("SELECT i.inquiry_type FROM inquiry_steps s JOIN $source i ON i.id=s.inquiry_id WHERE s.id=?");
        $typeChk->execute([$stepId]);
        $v = $typeChk->fetchColumn();
        return $v === false ? '' : (string)$v;
    }

    public function setStepDue(int $stepId, string $due): void
    {
        $this->pdo->prepare('UPDATE inquiry_steps SET due=? WHERE id=?')->execute([$due, $stepId]);
    }

    public function findStepAssigneeInstruction(int $stepId): ?array
    {
        $oldRow = $this->pdo->prepare('SELECT assigned_to, instruction FROM inquiry_steps WHERE id=?');
        $oldRow->execute([$stepId]);
        $row = $oldRow->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function reassignStep(int $stepId, string $assignedTo, bool $clearRemark): void
    {
        if ($clearRemark) {
            $this->pdo->prepare('UPDATE inquiry_steps SET assigned_to=?, remark=NULL WHERE id=?')
                ->execute([$assignedTo, $stepId]);
        } else {
            $this->pdo->prepare('UPDATE inquiry_steps SET assigned_to=? WHERE id=?')
                ->execute([$assignedTo, $stepId]);
        }
    }

    public function findInquiryAttachment(int $attId): ?array
    {
        $chk = $this->pdo->prepare('SELECT uploaded_by, filename, inquiry_id FROM inquiry_attachments WHERE id=?');
        $chk->execute([$attId]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function deleteInquiryAttachment(int $attId, string $inquiryId, string $filename): void
    {
        $path = $this->root . '/uploads/inq/' . $inquiryId . '/' . $filename;
        if (file_exists($path)) {
            unlink($path);
        }
        $this->pdo->prepare('DELETE FROM inquiry_attachments WHERE id=?')->execute([$attId]);
    }

    public function findStepParties(int $stepId): ?array
    {
        $chk = $this->pdo->prepare('SELECT s.assigned_to, s.assigned_by, i.created_by FROM inquiry_steps s JOIN inquiries i ON i.id=s.inquiry_id WHERE s.id=?');
        $chk->execute([$stepId]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function deleteStepAttachmentFile(int $stepId, string $filename): void
    {
        $path = $this->root . '/uploads/' . $stepId . '/' . $filename;
        if (file_exists($path)) {
            unlink($path);
        }
        try {
            $this->pdo->prepare('DELETE FROM step_attachments WHERE step_id=? AND filename=?')->execute([$stepId, $filename]);
        } catch (\Exception $e) {
        }
    }

    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollBackQuiet(): void
    {
        if ($this->pdo->inTransaction()) {
            try {
                $this->pdo->rollBack();
            } catch (\Exception $ignored) {
            }
        }
    }
}
