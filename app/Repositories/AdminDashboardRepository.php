<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AdminDashboardRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return list<array<string,mixed>> */
    public function allInquiriesLite(): array
    {
        return $this->pdo->query(
            'SELECT id, client, company, due_date, due_time, stage, outcome, project_status, current_owner, email_subject, created_at
             FROM inquiries ORDER BY created_at DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function approvedStaffCount(): int
    {
        return (int)$this->pdo->query(
            "SELECT COUNT(*) FROM accounts WHERE status='approved' AND role<>'Client'"
        )->fetchColumn();
    }

    /** @return array<string,mixed> */
    public function viewGrantsMap(): array
    {
        return load_view_grants_map($this->pdo);
    }
}
