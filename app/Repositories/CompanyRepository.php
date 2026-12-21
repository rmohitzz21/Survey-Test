<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use PDOException;
use RuntimeException;

final class CompanyRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, ?string $root = null)
    {
        $this->pdo = $pdo;
        $this->root = $root ?? (defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2));
    }

    public function uploadDir(int $companyId): string
    {
        return $this->root . '/uploads/sales/companies/' . $companyId . '/';
    }

    /** @return list<string> */
    public function industryNames(): array
    {
        return $this->pdo->query(
            "SELECT MIN(TRIM(industry)) AS industry FROM companies
             WHERE industry IS NOT NULL AND TRIM(industry) <> ''
             GROUP BY LOWER(TRIM(industry)) ORDER BY industry"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function emailUsedByAnotherCompany(array $emails, int $excludeId = 0): bool
    {
        if (!$emails) return false;
        $slots = implode(',', array_fill(0, count($emails), '?'));
        $query = $this->pdo->prepare("SELECT 1 FROM company_emails WHERE email IN ($slots) AND company_id <> ? LIMIT 1");
        $query->execute([...$emails, $excludeId]);
        return (bool)$query->fetchColumn();
    }

    public function hasDuplicateCompany(string $name, string $country, int $excludeId = 0): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM companies
             WHERE LOWER(TRIM(company_name)) = LOWER(?) AND LOWER(TRIM(country)) = LOWER(?)
               AND id <> ? LIMIT 1'
        );
        $stmt->execute([$name, $country, $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT c.*,
                    EXISTS (SELECT 1 FROM sales_activities v WHERE v.company_id=c.id AND v.activity_type='vendor_verified') AS vendor_verified,
                    ca.name AS created_by_name,
                    ha.name AS handled_by_name
             FROM companies c
             LEFT JOIN accounts ca ON ca.id = c.created_by_account_id
             LEFT JOIN accounts ha ON ha.id = c.handled_by_account_id
             WHERE c.id = ?"
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param list<int>|null $accountIds restrict to creator/handler in this set (null = all)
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
            $where[] = "(c.created_by_account_id IN ($ph) OR c.handled_by_account_id IN ($ph))";
            $params = array_merge($params, $accountIds, $accountIds);
        }

        if (($filters['role'] ?? '') !== '') {
            $role = (string)$filters['role'];
            if ($role === 'Client') {
                $where[] = "(c.contact_role = 'Client' OR c.also_vendor = 1)";
            } elseif ($role === 'Vendor') {
                $where[] = "(c.contact_role = 'Vendor' OR c.also_vendor = 1)";
            } else {
                $where[] = 'c.contact_role = ?';
                $params[] = $role;
            }
        }
        if (($filters['country'] ?? '') !== '') {
            $where[] = 'c.country = ?';
            $params[] = (string)$filters['country'];
        }
        if (($filters['owner'] ?? '') !== '') {
            $where[] = 'ha.name = ?';
            $params[] = (string)$filters['owner'];
        }
        if (($filters['result'] ?? '') !== '') {
            $where[] = 'c.outreach_result = ?';
            $params[] = (string)$filters['result'];
        }
        if (($filters['month'] ?? '') !== '') {
            $where[] = "DATE_FORMAT(c.created_at, '%Y-%m') = ?";
            $params[] = (string)$filters['month'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(c.company_name LIKE ? OR c.contact_person LIKE ? OR c.industry LIKE ?)';
            $q = '%' . (string)$filters['q'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = "SELECT c.*,
                       EXISTS (SELECT 1 FROM sales_activities v WHERE v.company_id=c.id AND v.activity_type='vendor_verified') AS vendor_verified,
                       ca.name AS created_by_name,
                       ha.name AS handled_by_name,
                       (SELECT e.email FROM company_emails e
                         WHERE e.company_id = c.id ORDER BY e.sort_order ASC, e.id ASC LIMIT 1) AS primary_email,
                       (SELECT e.email FROM company_emails e
                         WHERE e.company_id = c.id ORDER BY e.sort_order ASC, e.id ASC LIMIT 1 OFFSET 1) AS secondary_email
                FROM companies c
                LEFT JOIN accounts ca ON ca.id = c.created_by_account_id
                LEFT JOIN accounts ha ON ha.id = c.handled_by_account_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.updated_at DESC, c.id DESC';

        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resolve account IDs for Member scope: self + granted subjects' account ids.
     *
     * @return list<int>
     */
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

    /** @return list<string> */
    public function emailsFor(int $companyId): array
    {
        $st = $this->pdo->prepare(
            'SELECT email FROM company_emails WHERE company_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $st->execute([$companyId]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<string> */
    public function servicesFor(int $companyId): array
    {
        $st = $this->pdo->prepare(
            'SELECT service_name FROM company_services WHERE company_id = ? ORDER BY id ASC'
        );
        $st->execute([$companyId]);
        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<array<string,mixed>> */
    public function activitiesFor(int $companyId): array
    {
        $st = $this->pdo->prepare(
            "SELECT a.id, a.activity_type, a.body, a.workflow_label, a.created_at,
                    ac.name AS author_name
             FROM sales_activities a
             LEFT JOIN accounts ac ON ac.id = a.author_account_id
             WHERE a.company_id = ?
             ORDER BY a.created_at DESC, a.id DESC"
        );
        $st->execute([$companyId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function attachmentsFor(int $companyId): array
    {
        $st = $this->pdo->prepare(
            "SELECT id, original_name, stored_name, mime_type, size_bytes, created_at,
                    uploaded_by_account_id
             FROM sales_attachments
             WHERE company_id = ?
             ORDER BY id ASC"
        );
        $st->execute([$companyId]);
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

    /**
     * @param array<string,mixed> $data
     */
    public function insertCompany(array $data): int
    {
        $st = $this->pdo->prepare(
            "INSERT INTO companies (
                contact_role, also_vendor, company_name, country, industry, website,
                contact_person, phone, notes, outreach_result,
                created_by_account_id, handled_by_account_id
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $st->execute([
            $data['contact_role'],
            (int)$data['also_vendor'],
            $data['company_name'],
            $data['country'],
            $data['industry'],
            $data['website'],
            $data['contact_person'],
            $data['phone'],
            $data['notes'],
            $data['outreach_result'],
            (int)$data['created_by_account_id'],
            $data['handled_by_account_id'] !== null ? (int)$data['handled_by_account_id'] : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function updateCompany(int $id, array $data): void
    {
        $st = $this->pdo->prepare(
            "UPDATE companies SET
                contact_role = ?, also_vendor = ?, company_name = ?, country = ?,
                industry = ?, website = ?, contact_person = ?, phone = ?, notes = ?,
                outreach_result = ?, handled_by_account_id = ?
             WHERE id = ?"
        );
        $st->execute([
            $data['contact_role'],
            (int)$data['also_vendor'],
            $data['company_name'],
            $data['country'],
            $data['industry'],
            $data['website'],
            $data['contact_person'],
            $data['phone'],
            $data['notes'],
            $data['outreach_result'],
            $data['handled_by_account_id'] !== null ? (int)$data['handled_by_account_id'] : null,
            $id,
        ]);
    }

    public function replaceEmails(int $companyId, array $emails): void
    {
        $this->pdo->prepare('DELETE FROM company_emails WHERE company_id = ?')->execute([$companyId]);
        $ins = $this->pdo->prepare(
            'INSERT INTO company_emails (company_id, email, sort_order) VALUES (?,?,?)'
        );
        foreach (array_values($emails) as $i => $email) {
            $ins->execute([$companyId, $email, $i]);
        }
    }

    public function replaceServices(int $companyId, array $services): void
    {
        $this->pdo->prepare('DELETE FROM company_services WHERE company_id = ?')->execute([$companyId]);
        $ins = $this->pdo->prepare(
            'INSERT INTO company_services (company_id, service_name) VALUES (?,?)'
        );
        foreach ($services as $svc) {
            $ins->execute([$companyId, $svc]);
        }
    }

    public function insertActivity(
        string $type,
        ?int $companyId,
        ?int $salesInquiryId,
        int $authorId,
        string $body,
        ?string $workflow = null
    ): int {
        $st = $this->pdo->prepare(
            "INSERT INTO sales_activities
                (activity_type, company_id, sales_inquiry_id, author_account_id, body, workflow_label)
             VALUES (?,?,?,?,?,?)"
        );
        $st->execute([$type, $companyId, $salesInquiryId, $authorId, $body, $workflow]);
        return (int)$this->pdo->lastInsertId();
    }

    public function lockForVerification(int $id): void
    {
        // Read verification history only after concurrent verifiers finish.
        $stmt = $this->pdo->prepare('SELECT id FROM companies WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $stmt->closeCursor();
    }

    public function updateOutreach(int $companyId, string $result): void
    {
        $this->pdo->prepare('UPDATE companies SET outreach_result = ? WHERE id = ?')
            ->execute([$result, $companyId]);
    }

    /**
     * @return array{id:int,stored_name:string,storage_path:string}
     */
    public function insertAttachment(
        int $companyId,
        int $uploaderId,
        string $original,
        string $stored,
        string $path,
        ?string $mime,
        int $size
    ): array {
        $st = $this->pdo->prepare(
            "INSERT INTO sales_attachments
                (company_id, uploaded_by_account_id, original_name, stored_name, mime_type, size_bytes, storage_path)
             VALUES (?,?,?,?,?,?,?)"
        );
        $st->execute([$companyId, $uploaderId, $original, $stored, $mime, $size, $path]);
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

    public function isDuplicateEmailConstraint(PDOException $e): bool
    {
        return (int)$e->errorInfo[1] === 1062
            && (str_contains($e->getMessage(), 'uq_company_email')
                || str_contains($e->getMessage(), 'company_emails'));
    }

    public function isDuplicateServiceConstraint(PDOException $e): bool
    {
        return (int)$e->errorInfo[1] === 1062
            && str_contains($e->getMessage(), 'uq_company_service');
    }
}
