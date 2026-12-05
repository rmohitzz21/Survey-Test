<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Persistence for follow_ups table.
 */
final class FollowUpRepository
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

    public function find(int $id): ?array
    {
        $row = $this->pdo->prepare('SELECT created_by, assigned_to FROM follow_ups WHERE id=?');
        $row->execute([$id]);
        $fu = $row->fetch(PDO::FETCH_ASSOC);
        return $fu ?: null;
    }

    public function findCreator(int $id): ?array
    {
        $row = $this->pdo->prepare('SELECT created_by FROM follow_ups WHERE id=?');
        $row->execute([$id]);
        $fu = $row->fetch(PDO::FETCH_ASSOC);
        return $fu ?: null;
    }

    public function insert(
        string $inquiryId,
        string $note,
        string $date,
        ?string $time,
        string $assignedTo,
        string $createdBy
    ): int {
        $this->pdo->prepare('INSERT INTO follow_ups (inquiry_id,note,follow_up_date,follow_up_time,assigned_to,created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$inquiryId, $note, $date, $time, $assignedTo, $createdBy]);
        return (int)$this->pdo->lastInsertId();
    }

    public function markComplete(int $id, string $by): void
    {
        $this->pdo->prepare('UPDATE follow_ups SET completed=1,completed_at=NOW(),completed_by=? WHERE id=?')
            ->execute([$by, $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM follow_ups WHERE id=?')->execute([$id]);
    }

    /** @return list<array<string,mixed>> */
    public function listForInquiry(string $inquiryId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM follow_ups WHERE inquiry_id=? ORDER BY completed ASC, follow_up_date ASC, follow_up_time ASC');
        $stmt->execute([$inquiryId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['completed'] = (int)$r['completed'];
        }
        unset($r);
        return $rows;
    }

    /** @return list<array<string,mixed>> */
    public function listAllWithInquiry(): array
    {
        $stmt = $this->pdo->prepare('SELECT f.*,i.client,i.company FROM follow_ups f JOIN inquiries i ON i.id=f.inquiry_id ORDER BY f.completed ASC,f.follow_up_date ASC,f.follow_up_time ASC');
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['completed'] = (int)$r['completed'];
        }
        unset($r);
        return $rows;
    }
}
