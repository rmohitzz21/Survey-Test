<?php
declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Applies numbered PHP migrations under database/migrations/.
 *
 * Each file returns a callable(PDO): list<string>. Applied versions are stored
 * in schema_migrations. Intended for disposable staging DBs and explicit
 * deploy steps — not for the per-request SchemaGuard path.
 */
final class VersionedMigrator
{
    public function __construct(
        private PDO $pdo,
        private string $migrationsDir
    ) {}

    /** Ensure tracking table exists. */
    public function ensureTracking(): void
    {
        if (defined('SP_DB_FROZEN')) return;
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS schema_migrations (
                version     VARCHAR(120) NOT NULL,
                applied_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /** @return list<string> versions already applied */
    public function applied(): array
    {
        $this->ensureTracking();
        $rows = $this->pdo->query('SELECT version FROM schema_migrations ORDER BY version')
            ->fetchAll(PDO::FETCH_COLUMN);
        return array_map('strval', $rows ?: []);
    }

    /**
     * @return list<array{version:string,file:string}>
     */
    public function pending(): array
    {
        $applied = array_fill_keys($this->applied(), true);
        $out = [];
        foreach ($this->discover() as $item) {
            if (!isset($applied[$item['version']])) {
                $out[] = $item;
            }
        }
        return $out;
    }

    /**
     * Apply all pending migrations in one outer transaction per file.
     *
     * @return list<array{version:string,steps:list<string>}>
     */
    public function migrate(): array
    {
        $results = [];
        foreach ($this->pending() as $item) {
            $results[] = $this->applyOne($item['version'], $item['file']);
        }
        return $results;
    }

    /**
     * @return array{version:string,steps:list<string>}
     */
    public function applyOne(string $version, string $file): array
    {
        $this->ensureTracking();
        $callable = require $file;
        if (!is_callable($callable)) {
            throw new RuntimeException("Migration $version did not return a callable");
        }

        // DDL statements implicitly commit on MariaDB/MySQL — do not wrap in a
        // transaction that cannot roll back table creates. Migrations must be
        // idempotent so a partial apply can be re-run safely.
        try {
            /** @var list<string> $steps */
            $steps = $callable($this->pdo);
            $ins = $this->pdo->prepare(
                'INSERT INTO schema_migrations (version) VALUES (?)'
            );
            $ins->execute([$version]);
            return ['version' => $version, 'steps' => $steps];
        } catch (Throwable $e) {
            throw new RuntimeException(
                "Migration $version failed: " . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * @return list<array{version:string,file:string}>
     */
    public function discover(): array
    {
        $files = glob($this->migrationsDir . '/*.php') ?: [];
        sort($files, SORT_STRING);
        $out = [];
        foreach ($files as $file) {
            $base = basename($file, '.php');
            if ($base === '' || str_starts_with($base, '.')) {
                continue;
            }
            $out[] = ['version' => $base, 'file' => $file];
        }
        return $out;
    }

    public function databaseName(): string
    {
        return (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
    }
}
