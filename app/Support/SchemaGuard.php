<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Keeps schema DDL out of the request path.
 *
 * Repositories used to issue CREATE TABLE IF NOT EXISTS / SHOW COLUMNS on every
 * call — 51 call sites, ~215ms per repository, on endpoints the portal polls
 * every 10 seconds. The DDL itself is worth keeping (it is what lets a fresh
 * XAMPP checkout just work), so this gates it instead of deleting it:
 *
 *   - once `bin/migrate.php` has run, a lock file marks the schema current and
 *     every ensureSchema() returns immediately, with no query at all;
 *   - without the lock, behaviour is exactly as before, except each repository
 *     runs its DDL at most once per request instead of once per call.
 *
 * Missing lock therefore degrades to "correct but slower", never to "broken",
 * which is what you want when someone forgets a deploy step.
 */
final class SchemaGuard
{
    /** Bump when any repository's DDL changes, so deploys re-run migrations. */
    public const VERSION = '2026-12-03-msg-cols-live';

    /**
     * Columns that exist only because an ALTER in some ensureSchema() added them.
     * A database older than that ALTER does not have them, and the lock must not
     * be trusted on such a database — skipping the DDL there leaves queries
     * selecting columns that are not present, which surfaces as empty screens.
     *
     * Checking these costs one information_schema query per request; running the
     * DDL blind cost ~215ms. Add a row here whenever a repository gains an ALTER.
     *
     * @var array<string,list<string>>
     */
    private const REQUIRED_COLUMNS = [
        'inquiries'      => ['project_category'],
        'leave_requests' => ['leave_type'],
        'messages'       => ['attachment', 'reply_to_id', 'edited_at', 'deleted_at'],
        'group_messages' => ['reply_to_id', 'edited_at', 'deleted_at'],
    ];

    /** @var array<string,true> repositories already migrated in this process */
    private static array $done = [];

    private static ?bool $locked = null;
    private static ?bool $verified = null;
    /** @var list<string> tables/columns found missing by the last verify() */
    private static array $missing = [];

    /**
     * Run $migrate at most once, and not at all when the schema is marked current.
     *
     * @param string   $key     caller's class name
     * @param callable $migrate the DDL block
     */
    public static function once(string $key, ?\PDO $pdo, callable $migrate): void
    {
        if (defined('SP_DB_FROZEN')) return;
        if (isset(self::$done[$key])) {
            return;
        }
        // The lock is only believed when the database actually has the columns it
        // claims. Otherwise a server whose tables predate an ALTER would keep
        // skipping the repair and serving empty lists.
        if (self::isLocked() && ($pdo === null || self::verify($pdo))) {
            self::$done[$key] = true;
            return;
        }
        $migrate();
        self::$done[$key] = true;
    }

    /**
     * True when every REQUIRED_COLUMNS entry is present. One query, memoised
     * for the request. A missing table counts as missing columns, which is the
     * right answer — the DDL will create it.
     */
    public static function verify(\PDO $pdo): bool
    {
        if (self::$verified !== null) {
            return self::$verified;
        }
        self::$missing = [];
        try {
            $tables = array_keys(self::REQUIRED_COLUMNS);
            $in = implode(',', array_fill(0, count($tables), '?'));
            $stmt = $pdo->prepare(
                "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($in)"
            );
            $stmt->execute($tables);
            $have = [];
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                // MySQL returns these upper- or lower-cased depending on version.
                $t = strtolower((string)($r['TABLE_NAME'] ?? $r['table_name'] ?? ''));
                $c = strtolower((string)($r['COLUMN_NAME'] ?? $r['column_name'] ?? ''));
                $have[$t][$c] = true;
            }
            foreach (self::REQUIRED_COLUMNS as $table => $cols) {
                foreach ($cols as $col) {
                    if (!isset($have[strtolower($table)][strtolower($col)])) {
                        self::$missing[] = "$table.$col";
                    }
                }
            }
        } catch (\Throwable $e) {
            // Could not check — assume stale and let the DDL run. Slower, never wrong.
            self::$missing = ['(verification failed: ' . $e->getMessage() . ')'];
        }
        self::$verified = self::$missing === [];
        return self::$verified;
    }

    /** @return list<string> what verify() found missing, for diagnostics. */
    public static function missing(): array
    {
        return self::$missing;
    }

    /** True when migrations for this VERSION have been applied. */
    public static function isLocked(): bool
    {
        if (self::$locked === null) {
            self::$locked = is_file(self::lockFile());
        }
        return self::$locked;
    }

    /** Called by bin/migrate.php once every repository has migrated. */
    public static function lock(): void
    {
        $dir = dirname(self::lockFile());
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (file_put_contents(self::lockFile(), self::VERSION . "\n" . date('c') . "\n") === false) {
            throw new \RuntimeException('Cannot write the schema lock. Check storage permissions.');
        }
        self::$locked = true;
    }

    /** Force the next ensureSchema() to run its DDL again (deploys, tests). */
    public static function unlock(): void
    {
        if (is_file(self::lockFile())) {
            @unlink(self::lockFile());
        }
        self::$locked = false;
        self::$done = [];
        self::$verified = null;
    }

    private static function lockFile(): string
    {
        $root = defined('SP_ROOT') ? SP_ROOT : dirname(__DIR__, 2);
        return $root . '/storage/schema-' . self::VERSION . '.lock';
    }
}
