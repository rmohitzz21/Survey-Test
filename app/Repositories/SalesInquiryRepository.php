<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use PDOException;

final class SalesInquiryRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, ?string $root = null)
    {
        $this->pdo = $pdo;
        $this->root = $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2));
    }

    public function uploadDir(int $inquiryId): string
    {
        return $this->root . '/uploads/sales/inquiries/' . $inquiryId . '/';
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT i.*,
                    c.company_name,
                    ca.name AS created_by_name,
                    ha.name AS handled_by_name
             FROM sales_inquiries i
             JOIN companies c ON c.id = i.company_id
             LEFT JOIN accounts ca ON ca.id = i.created_by_account_id
             LEFT JOIN accounts ha ON ha.id = i.handled_by_account_id
             WHERE i.id = ?"
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findIdByClientRequest(string $clientRequestId): ?int
    {
        $st = $this->pdo->prepare(
            'SELECT id FROM sales_inquiries WHERE client_request_id = ? LIMIT 1'
        );
        $st->execute([$clientRequestId]);
        $id = $st->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    /**
     * @param list<int>|null $accountIds
     * @return list<array<string,mixed>>
     */
    public function listFiltered(?array $accountIds, array $filters = []): array
    {
        $where = [];
        $params = [];

        if ($accountIds !== null) {
            if ($accountIds === []) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($accountIds), '?'));
            $where[] = "(i.created_by_account_id IN ($ph)
                         OR i.handled_by_account_id IN ($ph)
                         OR EXISTS (
                            SELECT 1 FROM sales_inquiry_assignees a
                            WHERE a.sales_inquiry_id = i.id
                              AND a.account_id IN ($ph)
                         ))";
            $params = array_merge($params, $accountIds, $accountIds, $accountIds);
        }

        if (($filters['result'] ?? '') !== '') {
            $where[] = 'i.result = ?';
            $params[] = (string)$filters['result'];
        }
        if (($filters['company_id'] ?? '') !== '') {
            $where[] = 'i.company_id = ?';
            $params[] = (int)$filters['company_id'];
        }
        if (($filters['owner'] ?? '') !== '') {
            $where[] = '(ha.name = ? OR EXISTS (
                SELECT 1 FROM sales_inquiry_assignees a
                JOIN accounts aa ON aa.id = a.account_id
                WHERE a.sales_inquiry_id = i.id AND a.ended_at IS NULL AND aa.name = ?
            ))';
            $params[] = (string)$filters['owner'];
            $params[] = (string)$filters['owner'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(i.subject LIKE ? OR c.company_name LIKE ? OR i.requirement LIKE ?)';
            $q = '%' . (string)$filters['q'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = "SELECT i.*,
                       c.company_name,
                       ca.name AS created_by_name,
                       ha.name AS handled_by_name
                FROM sales_inquiries i
                JOIN companies c ON c.id = i.company_id
                LEFT JOIN accounts ca ON ca.id = i.created_by_account_id
                LEFT JOIN accounts ha ON ha.id = i.handled_by_account_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY i.updated_at DESC, i.id DESC';

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<int> */
    public function scopedAccountIds(array $user): array
    {
        $uid = (int)$user['id'];
        $names = [(string)$user['name']];
        foreach (view_grant_subjects($this->pdo, (string)$user['name']) as $n) {
            $names[] = $n;
        }
        $names = array_values(array_unique(array_filter(array_map('trim', $names))));
        if ($names === []) {
            return [$uid];
        }
        $ph = implode(',', array_fill(0, count($names), '?'));
        $st = $this->pdo->prepare("SELECT id FROM accounts WHERE name IN ($ph)");
        $st->execute($names);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array($uid, $ids, true)) {
            $ids[] = $uid;
        }
        return $ids;
    }

    /** @return list<array<string,mixed>> */
    public function assigneesFor(int $inquiryId, bool $originalOnly = false): array
    {
        $sql = "SELECT a.id, a.account_id, a.assigned_at, a.ended_at, a.is_original, ac.name
                FROM sales_inquiry_assignees a
                JOIN accounts ac ON ac.id = a.account_id
                WHERE a.sales_inquiry_id = ?";
        if ($originalOnly) {
            $sql .= ' AND a.is_original = 1';
        }
        $sql .= ' ORDER BY a.is_original DESC, a.assigned_at ASC, a.id ASC';
        $st = $this->pdo->prepare($sql);
        $st->execute([$inquiryId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<int> */
    public function activeAssigneeIds(int $inquiryId): array
    {
        $st = $this->pdo->prepare(
            'SELECT account_id FROM sales_inquiry_assignees
             WHERE sales_inquiry_id = ? AND ended_at IS NULL ORDER BY id'
        );
        $st->execute([$inquiryId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<string> */
    public function activeAssigneeNames(int $inquiryId): array
    {
        $st = $this->pdo->prepare(
            "SELECT ac.name FROM sales_inquiry_assignees a
             JOIN accounts ac ON ac.id = a.account_id
             WHERE a.sales_inquiry_id = ? AND a.ended_at IS NULL
             ORDER BY a.id"
        );
        $st->execute([$inquiryId]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<string> */
    public function originalAssigneeNames(int $inquiryId): array
    {
        $st = $this->pdo->prepare(
            "SELECT ac.name FROM sales_inquiry_assignees a
             JOIN accounts ac ON ac.id = a.account_id
             WHERE a.sales_inquiry_id = ? AND a.is_original = 1
             ORDER BY a.id"
        );
        $st->execute([$inquiryId]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<array<string,mixed>> */
    public function activitiesFor(int $inquiryId): array
    {
        $st = $this->pdo->prepare(
            "SELECT a.id, a.activity_type, a.body, a.workflow_label, a.created_at,
                    ac.name AS author_name
             FROM sales_activities a
             LEFT JOIN accounts ac ON ac.id = a.author_account_id
             WHERE a.sales_inquiry_id = ?
             ORDER BY a.created_at DESC, a.id DESC"
        );
        $st->execute([$inquiryId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function attachmentsFor(int $inquiryId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, original_name, stored_name, mime_type, size_bytes, created_at
             FROM sales_attachments WHERE sales_inquiry_id = ? ORDER BY id ASC"
        );
        $st->execute([$inquiryId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function attachmentById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM sales_attachments WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function companyExists(int $companyId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM companies WHERE id = ?');
        $st->execute([$companyId]);
        return (bool)$st->fetchColumn();
    }

    /** @return array<string,mixed>|null */
    public function accountById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT id, name, role, status FROM accounts WHERE id = ? AND status = 'approved'"
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return array<string,mixed>|null */
    public function accountByName(string $name): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT id, name, role, status FROM accounts
             WHERE name = ? AND status = 'approved' AND role <> 'Client' LIMIT 1"
        );
        $st->execute([$name]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @param array<string,mixed> $data */
    public function insertInquiry(array $data): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO sales_inquiries (
                company_id, created_by_account_id, handled_by_account_id,
                subject, requirement, result, received_on, due_date, client_request_id
             ) VALUES (?,?,?,?,?,?,?,?,?)"
        );
        $st->execute([
            (int)$data['company_id'],
            (int)$data['created_by_account_id'],
            $data['handled_by_account_id'] !== null ? (int)$data['handled_by_account_id'] : null,
            $data['subject'],
            $data['requirement'],
            $data['result'],
            $data['received_on'],
            $data['due_date'],
            $data['client_request_id'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function insertAssignee(int $inquiryId, int $accountId, bool $isOriginal): void
    {
        $this->pdo->prepare(
            'INSERT INTO sales_inquiry_assignees (sales_inquiry_id, account_id, is_original)
             VALUES (?,?,?)'
        )->execute([$inquiryId, $accountId, $isOriginal ? 1 : 0]);
    }

    public function endActiveAssignees(int $inquiryId, ?array $exceptAccountIds = null): void
    {
        if ($exceptAccountIds) {
            $ph = implode(',', array_fill(0, count($exceptAccountIds), '?'));
            $st = $this->pdo->prepare(
                "UPDATE sales_inquiry_assignees
                 SET ended_at = NOW()
                 WHERE sales_inquiry_id = ? AND ended_at IS NULL AND account_id NOT IN ($ph)"
            );
            $st->execute(array_merge([$inquiryId], array_map('intval', $exceptAccountIds)));
            return;
        }
        $this->pdo->prepare(
            'UPDATE sales_inquiry_assignees SET ended_at = NOW()
             WHERE sales_inquiry_id = ? AND ended_at IS NULL'
        )->execute([$inquiryId]);
    }

    public function insertActivity(
        string $type,
        int $inquiryId,
        int $authorId,
        string $body,
        ?string $workflow = null
    ): int {
        $st = $this->pdo->prepare(
            "INSERT INTO sales_activities
                (activity_type, sales_inquiry_id, author_account_id, body, workflow_label)
             VALUES (?,?,?,?,?)"
        );
        $st->execute([$type, $inquiryId, $authorId, $body, $workflow]);
        return (int)$this->pdo->lastInsertId();
    }

    public function touchUpdated(int $inquiryId): void
    {
        $this->pdo->prepare('UPDATE sales_inquiries SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$inquiryId]);
    }

    public function setResult(int $inquiryId, string $result): void
    {
        $this->pdo->prepare('UPDATE sales_inquiries SET result = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$result, $inquiryId]);
    }

    public function setDueDate(int $inquiryId, ?string $dueDate): void
    {
        $this->pdo->prepare('UPDATE sales_inquiries SET due_date = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$dueDate, $inquiryId]);
    }

    public function setHandler(int $inquiryId, ?int $handlerId): void
    {
        $this->pdo->prepare(
            'UPDATE sales_inquiries SET handled_by_account_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        )->execute([$handlerId, $inquiryId]);
    }

    /**
     * @return array{id:int,stored_name:string,storage_path:string}
     */
    public function insertAttachment(
        int $inquiryId,
        int $uploaderId,
        string $original,
        string $stored,
        string $path,
        ?string $mime,
        int $size
    ): array {
        $st = $this->pdo->prepare(
            "INSERT INTO sales_attachments
                (sales_inquiry_id, uploaded_by_account_id, original_name, stored_name, mime_type, size_bytes, storage_path)
             VALUES (?,?,?,?,?,?,?)"
        );
        $st->execute([$inquiryId, $uploaderId, $original, $stored, $mime, $size, $path]);
        return [
            'id' => (int)$this->pdo->lastInsertId(),
            'stored_name' => $stored,
            'storage_path' => $path,
        ];
    }

    public function deleteAttachmentRow(int $id): void
    {
        $this->pdo->prepare('DELETE FROM sales_attachments WHERE id = ?')->execute([$id]);
    }

    public function begin(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function isDuplicateClientRequest(PDOException $e): bool
    {
        return (int)($e->errorInfo[1] ?? 0) === 1062
            && str_contains($e->getMessage(), 'uq_sales_inq_client_request');
    }

    public function isDuplicateActiveAssignee(PDOException $e): bool
    {
        return (int)($e->errorInfo[1] ?? 0) === 1062
            && str_contains($e->getMessage(), 'uq_sales_assign_active');
    }
}
