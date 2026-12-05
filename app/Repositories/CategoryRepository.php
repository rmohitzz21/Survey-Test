<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use PDOException;

/**
 * project_categories catalog + seed / schema helpers.
 */
final class CategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function ensureSchemaAndSeed(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            is_default TINYINT(1)   NOT NULL DEFAULT 0,
            created_by VARCHAR(100) NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_category_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $seed = $this->pdo->query('SELECT COUNT(*) FROM project_categories')->fetchColumn();
        if ((int)$seed === 0) {
            $ins = $this->pdo->prepare('INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)');
            $ins->execute(['Online', 1, 'system']);
            $ins->execute(['Offline', 1, 'system']);
        } else {
            foreach (['Online', 'Offline'] as $def) {
                $chk = $this->pdo->prepare('SELECT id FROM project_categories WHERE LOWER(TRIM(name))=LOWER(?)');
                $chk->execute([$def]);
                if (!$chk->fetch()) {
                    $this->pdo->prepare('INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)')
                        ->execute([$def, 1, 'system']);
                }
            }
        }

        try {
            $has = $this->pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='project_category'")->fetchColumn();
            if ((int)$has === 0) {
                $this->pdo->exec('ALTER TABLE inquiries ADD COLUMN project_category VARCHAR(100) NULL AFTER inquiry_type');
            }
        } catch (\Exception $e) {
            /* create still works without the column */
        }
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id, name, is_default, created_by, created_at
             FROM project_categories ORDER BY is_default DESC, name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByName(string $name): ?array
    {
        $chk = $this->pdo->prepare(
            'SELECT id, name, is_default, created_by, created_at
             FROM project_categories WHERE LOWER(TRIM(name))=LOWER(TRIM(?))'
        );
        $chk->execute([$name]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, name, is_default FROM project_categories WHERE id=?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByNameLite(string $name): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT id, name, is_default FROM project_categories WHERE LOWER(TRIM(name))=LOWER(TRIM(?))'
        );
        $st->execute([$name]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function insert(string $name, string $createdBy): int
    {
        try {
            $this->pdo->prepare('INSERT INTO project_categories (name, is_default, created_by) VALUES (?,?,?)')
                ->execute([$name, 0, $createdBy]);
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                return 0; // race — caller re-fetches
            }
            throw $e;
        }
    }

    public function findByIdFull(int $id): ?array
    {
        $row = $this->pdo->prepare(
            'SELECT id, name, is_default, created_by, created_at FROM project_categories WHERE id=?'
        );
        $row->execute([$id]);
        $r = $row->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function deleteCustom(int $id): void
    {
        $this->pdo->prepare('DELETE FROM project_categories WHERE id=? AND is_default=0')->execute([$id]);
    }
}
