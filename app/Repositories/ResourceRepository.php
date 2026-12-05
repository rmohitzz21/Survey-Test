<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ResourceRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, string $root)
    {
        $this->pdo  = $pdo;
        $this->root = $root;
    }

    public function dir(): string
    {
        return $this->root . '/uploads/resources/';
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS resources (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                title       VARCHAR(200) NOT NULL,
                filename    VARCHAR(255) NOT NULL,
                uploaded_by VARCHAR(100) NOT NULL,
                created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        $rows = $this->pdo->query(
            'SELECT id, title, filename, uploaded_by, created_at FROM resources ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $dir = $this->dir();
        foreach ($rows as &$r) {
            $p = $dir . $r['filename'];
            $r['size'] = file_exists($p) ? (int)filesize($p) : 0;
            $r['ext']  = strtolower(pathinfo($r['filename'], PATHINFO_EXTENSION));
        }
        unset($r);
        return $rows;
    }

    public function insert(string $title, string $filename, string $uploadedBy): void
    {
        $this->pdo->prepare('INSERT INTO resources (title, filename, uploaded_by) VALUES (?,?,?)')
            ->execute([$title, $filename, $uploadedBy]);
    }

    public function rename(int $id, string $title): void
    {
        $this->pdo->prepare('UPDATE resources SET title=? WHERE id=?')->execute([$title, $id]);
    }

    public function findFilename(int $id): ?string
    {
        $sel = $this->pdo->prepare('SELECT filename FROM resources WHERE id=?');
        $sel->execute([$id]);
        $fn = $sel->fetchColumn();
        return $fn === false ? null : (string)$fn;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM resources WHERE id=?')->execute([$id]);
    }

    public function countByFilename(string $filename): int
    {
        $still = $this->pdo->prepare('SELECT COUNT(*) FROM resources WHERE filename=?');
        $still->execute([$filename]);
        return (int)$still->fetchColumn();
    }
}
