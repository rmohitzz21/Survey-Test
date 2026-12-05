<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class HolidayRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS calendar_holidays (
                id            INT AUTO_INCREMENT PRIMARY KEY,
                holiday_date  DATE         NOT NULL,
                title         VARCHAR(150) NOT NULL,
                holiday_type  ENUM('festival','leave','other') NOT NULL DEFAULT 'leave',
                color         VARCHAR(7)   NULL,
                created_by    VARCHAR(100) NOT NULL,
                created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at    TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_holiday_date_title (holiday_date, title),
                INDEX idx_holiday_date (holiday_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    /** @return list<array<string,mixed>> */
    public function listForYear(int $year): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM calendar_holidays WHERE YEAR(holiday_date)=? ORDER BY holiday_date ASC, title ASC'
        );
        $stmt->execute([$year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function exists(int $id): bool
    {
        $chk = $this->pdo->prepare('SELECT id FROM calendar_holidays WHERE id=?');
        $chk->execute([$id]);
        return (bool)$chk->fetch();
    }

    public function update(int $id, string $date, string $title, string $type, ?string $color): void
    {
        $this->pdo->prepare(
            'UPDATE calendar_holidays SET holiday_date=?, title=?, holiday_type=?, color=? WHERE id=?'
        )->execute([$date, $title, $type, $color, $id]);
    }

    public function insert(string $date, string $title, string $type, ?string $color, string $createdBy): int
    {
        $this->pdo->prepare(
            'INSERT INTO calendar_holidays (holiday_date, title, holiday_type, color, created_by) VALUES (?,?,?,?,?)'
        )->execute([$date, $title, $type, $color, $createdBy]);
        return (int)$this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = $this->pdo->prepare('SELECT * FROM calendar_holidays WHERE id=?');
        $row->execute([$id]);
        $r = $row->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM calendar_holidays WHERE id=?')->execute([$id]);
    }
}
