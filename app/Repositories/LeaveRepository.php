<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence for leave_requests (+ schema ensure).
 */
final class LeaveRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                account_id  INT         NOT NULL,
                leave_type  VARCHAR(40) NOT NULL DEFAULT 'Casual Leave',
                start_date  DATE        NOT NULL,
                end_date    DATE        NOT NULL,
                days        DECIMAL(4,1) NOT NULL,
                reason      TEXT        NOT NULL,
                status      ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
                reviewed_by VARCHAR(100) NULL,
                reviewed_at TIMESTAMP   NULL,
                review_note VARCHAR(255) NULL,
                created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_leave_account (account_id, status),
                INDEX idx_leave_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            try {
                $this->pdo->exec("ALTER TABLE leave_requests ADD COLUMN leave_type VARCHAR(40) NOT NULL DEFAULT 'Casual Leave' AFTER account_id");
            } catch (\Exception $e) {
            }
            try {
                $this->pdo->exec("ALTER TABLE leave_requests MODIFY days DECIMAL(4,1) NOT NULL");
            } catch (\Exception $e) {
            }
        });
    }

    /** @return array{entitlement:int,taken:float,pending:float,remaining:float,year:int} */
    public function summaryFor(int $accountId, int $year, int $entitlement): array
    {
        $q = $this->pdo->prepare("SELECT status, start_date, end_date, days
            FROM leave_requests WHERE account_id=? AND YEAR(start_date)=? AND status IN ('approved','pending')");
        $q->execute([$accountId, $year]);
        $totals = ['approved' => 0.0, 'pending' => 0.0];
        while ($row = $q->fetch(PDO::FETCH_ASSOC)) {
            $totals[$row['status']] += leave_counted_days($row);
        }
        $taken = $totals['approved'];
        $pending = $totals['pending'];
        return [
            'entitlement' => $entitlement,
            'taken'       => $taken,
            'pending'     => $pending,
            'remaining'   => max(0, $entitlement - $taken - $pending),
            'year'        => $year,
        ];
    }

    private static function withWorkingDays(array $row): array
    {
        $row['days'] = leave_counted_days($row);
        return $row;
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        $rows = $this->pdo->query(
            "SELECT r.*, COALESCE(a.name, CONCAT('User #', r.account_id)) AS name
             FROM leave_requests r
             LEFT JOIN accounts a ON a.id=r.account_id
             ORDER BY r.status='pending' DESC, r.created_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map([self::class, 'withWorkingDays'], $rows);
    }

    public function pendingCount(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public function listForAccount(int $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, COALESCE(a.name, CONCAT('User #', r.account_id)) AS name
             FROM leave_requests r
             LEFT JOIN accounts a ON a.id=r.account_id
             WHERE r.account_id=?
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([$accountId]);
        return array_map([self::class, 'withWorkingDays'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function hasOverlap(int $accountId, string $start, string $end): bool
    {
        $ov = $this->pdo->prepare(
            "SELECT start_date,end_date FROM leave_requests WHERE account_id=? AND status IN ('pending','approved') AND start_date<=? AND end_date>=?"
        );
        $ov->execute([$accountId, $end, $start]);
        // A Sunday shared by two adjacent requests is not a leave overlap.
        while ($row = $ov->fetch(PDO::FETCH_ASSOC)) {
            if (leave_working_days(max($start, $row['start_date']), min($end, $row['end_date'])) > 0) {
                return true;
            }
        }
        return false;
    }

    public function insert(int $accountId, string $type, string $start, string $end, float $days, string $reason): int
    {
        $this->pdo->prepare(
            'INSERT INTO leave_requests (account_id,leave_type,start_date,end_date,days,reason) VALUES (?,?,?,?,?,?)'
        )->execute([$accountId, $type, $start, $end, $days, $reason]);
        return (int)$this->pdo->lastInsertId();
    }

    /** @return list<string> */
    public function approvedAdminNames(string $exceptName): array
    {
        $admins = $this->pdo->prepare(
            "SELECT name FROM accounts WHERE role IN ('Master Admin','Admin') AND status='approved' AND name<>?"
        );
        $admins->execute([$exceptName]);
        return $admins->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findWithName(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, COALESCE(a.name, CONCAT('User #', r.account_id)) AS name
             FROM leave_requests r
             LEFT JOIN accounts a ON a.id=r.account_id
             WHERE r.id=?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::withWorkingDays($row) : null;
    }

    public function findAccountStatus(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT account_id,status FROM leave_requests WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function decide(int $id, string $status, string $reviewedBy, ?string $note): void
    {
        $this->pdo->prepare(
            'UPDATE leave_requests SET status=?, reviewed_by=?, reviewed_at=NOW(), review_note=? WHERE id=?'
        )->execute([$status, $reviewedBy, $note, $id]);
    }

    public function cancel(int $id): void
    {
        $this->pdo->prepare("UPDATE leave_requests SET status='cancelled' WHERE id=?")->execute([$id]);
    }
}
