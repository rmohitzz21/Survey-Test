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
        if (defined('SP_DB_FROZEN')) return;
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS project_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            parent_id  INT          NULL DEFAULT NULL,
            name       VARCHAR(100) NOT NULL,
            is_default TINYINT(1)   NOT NULL DEFAULT 0,
            created_by VARCHAR(100) NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cat_parent (parent_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        try {
            $hasParent = $this->pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='project_categories' AND COLUMN_NAME='parent_id'")->fetchColumn();
            if ((int)$hasParent === 0) {
                $this->pdo->exec('ALTER TABLE project_categories ADD COLUMN parent_id INT NULL DEFAULT NULL AFTER id, ADD INDEX idx_cat_parent (parent_id)');
            }
        } catch (\Exception $e) {
            /* ignore */
        }

        try {
            $hasUq = $this->pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='project_categories' AND INDEX_NAME='uq_category_name'")->fetchColumn();
            if ((int)$hasUq > 0) {
                $this->pdo->exec('ALTER TABLE project_categories DROP INDEX uq_category_name');
            }
        } catch (\Exception $e) {
            /* ignore */
        }

        $seed = $this->pdo->query('SELECT COUNT(*) FROM project_categories WHERE parent_id IS NULL')->fetchColumn();
        if ((int)$seed === 0) {
            $ins = $this->pdo->prepare('INSERT INTO project_categories (parent_id, name, is_default, created_by) VALUES (NULL,?,?,?)');
            $ins->execute(['Online', 1, 'system']);
            $ins->execute(['Offline', 1, 'system']);
        } else {
            foreach (['Online', 'Offline'] as $def) {
                $chk = $this->pdo->prepare('SELECT id FROM project_categories WHERE parent_id IS NULL AND LOWER(TRIM(name))=LOWER(?)');
                $chk->execute([$def]);
                if (!$chk->fetch()) {
                    $this->pdo->prepare('INSERT INTO project_categories (parent_id, name, is_default, created_by) VALUES (NULL,?,?,?)')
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
            $hasSub = $this->pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inquiries' AND COLUMN_NAME='project_subcategory'")->fetchColumn();
            if ((int)$hasSub === 0) {
                $this->pdo->exec('ALTER TABLE inquiries ADD COLUMN project_subcategory VARCHAR(100) NULL AFTER project_category');
            }
        } catch (\Exception $e) {
            /* create still works without the column */
        }
    }

    /** @return list<array<string,mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id, parent_id, name, is_default, created_by, created_at
             FROM project_categories ORDER BY is_default DESC, name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByName(string $name, ?int $parentId = null): ?array
    {
        if ($parentId !== null && $parentId > 0) {
            $chk = $this->pdo->prepare(
                'SELECT id, parent_id, name, is_default, created_by, created_at
                 FROM project_categories WHERE parent_id=? AND LOWER(TRIM(name))=LOWER(TRIM(?))'
            );
            $chk->execute([$parentId, $name]);
        } else {
            $chk = $this->pdo->prepare(
                'SELECT id, parent_id, name, is_default, created_by, created_at
                 FROM project_categories WHERE parent_id IS NULL AND LOWER(TRIM(name))=LOWER(TRIM(?))'
            );
            $chk->execute([$name]);
        }
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, parent_id, name, is_default FROM project_categories WHERE id=?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByNameLite(string $name, ?int $parentId = null): ?array
    {
        if ($parentId !== null && $parentId > 0) {
            $st = $this->pdo->prepare(
                'SELECT id, parent_id, name, is_default FROM project_categories WHERE parent_id=? AND LOWER(TRIM(name))=LOWER(TRIM(?))'
            );
            $st->execute([$parentId, $name]);
        } else {
            $st = $this->pdo->prepare(
                'SELECT id, parent_id, name, is_default FROM project_categories WHERE parent_id IS NULL AND LOWER(TRIM(name))=LOWER(TRIM(?))'
            );
            $st->execute([$name]);
        }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function insert(string $name, string $createdBy, ?int $parentId = null): int
    {
        try {
            $this->pdo->prepare('INSERT INTO project_categories (parent_id, name, is_default, created_by) VALUES (?,?,?,?)')
                ->execute([$parentId, $name, 0, $createdBy]);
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
            'SELECT id, parent_id, name, is_default, created_by, created_at FROM project_categories WHERE id=?'
        );
        $row->execute([$id]);
        $r = $row->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function deleteCustom(int $id): void
    {
        $this->pdo->prepare('DELETE FROM project_categories WHERE parent_id=? AND is_default=0')->execute([$id]);
        $this->pdo->prepare('DELETE FROM project_categories WHERE id=? AND is_default=0')->execute([$id]);
    }
}
