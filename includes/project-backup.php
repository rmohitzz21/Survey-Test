<?php
declare(strict_types=1);

// Private, server-local archives only. No uploads, external paths, SQL execution
// from backups, or extraction into the active installation.
final class ProjectBackup
{
    private string $vault;
    private string $root;
    private const OMIT = [
        '.git', 'storage/sessions', 'storage/maintain-sessions', 'storage/maintain-library',
        'storage/portal-code.lock', 'storage/portal-database.lock'
    ];

    public function __construct(private PDO $db, string $root, string $documentRoot)
    {
        $this->root = realpath($root) ?: throw new RuntimeException('Invalid project root.');
        $web = realpath($documentRoot);
        if (!$web || $documentRoot === '') throw new RuntimeException('Unknown document root.');
        $parent = dirname($web);
        if (self::inside($parent, $this->root)) $parent = dirname($this->root);
        if (self::inside($parent, $web) || self::inside($parent, $this->root) || dirname($parent) === $parent) {
            throw new RuntimeException('No private parent directory.');
        }
        $this->vault = $parent . DIRECTORY_SEPARATOR . '.sp-backups-' . substr(hash('sha256', $this->root), 0, 12);
        if (is_link($this->vault)) throw new RuntimeException('Invalid backup location.');
    }

    private static function inside(string $path, string $base): bool
    {
        return str_starts_with(strtolower($path . DIRECTORY_SEPARATOR), strtolower($base . DIRECTORY_SEPARATOR));
    }

    public function location(): string { return $this->vault; }

    private static function validPath(string $path): bool
    {
        return !preg_match('~[\\\\:\x00-\x1f]|(^|/)(\.{1,2}|)(/|$)~', $path) && preg_match('//u', $path);
    }

    private function scan(string $prefix, array &$entries): void
    {
        $names = scandir($this->root . '/' . $prefix);
        if (!$names) throw new RuntimeException('Unreadable folder.');
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') continue;
            $relative = $prefix . $name;
            $path = $this->root . '/' . $relative;
            if (in_array($relative, self::OMIT, true) || is_link($path)) continue;
            if (!self::validPath($relative) || !realpath($path) || !self::inside(realpath($path), $this->root)) {
                throw new RuntimeException('Unsupported path.');
            }
            if (is_dir($path)) {
                if (realpath($path) !== str_replace('/', DIRECTORY_SEPARATOR, $path)) {
                    throw new RuntimeException('Folder resolves outside its expected location.');
                }
                $entries[] = 'files/' . $relative . '/';
                $this->scan($relative . '/', $entries);
            } elseif (is_file($path)) {
                $entries[] = 'files/' . $relative;
            }
        }
    }

    public function inventory(): array
    {
        $entries = [];
        $this->scan('', $entries);
        $tables = $this->db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        sort($tables, SORT_STRING);
        foreach ($tables as $table) $entries[] = 'tables/' . rawurlencode($table) . '.sql';
        return $entries;
    }

    public function versions(): array
    {
        $list = [];
        if (!is_dir($this->vault)) return [];
        foreach (scandir($this->vault, SCANDIR_SORT_DESCENDING) as $id) {
            if (preg_match('/^\d{8}-\d{6}-[a-f0-9]{12}$/D', $id) && !is_link($this->vault . '/' . $id)
                && is_file($this->vault . "/$id/complete.json")) $list[] = $id;
        }
        return $list;
    }

    public function manifest(string $id): array
    {
        if (!in_array($id, $this->versions(), true)) throw new DomainException('Choose an available backup.');
        return json_decode(file_get_contents($this->vault . "/$id/complete.json"), true, 512, JSON_THROW_ON_ERROR);
    }

    private static function quoteName(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    private static function write($out, string $text): void
    {
        if (fwrite($out, $text) !== strlen($text)) throw new RuntimeException('Incomplete write.');
    }

    private function exportTable(string $entry, string $path): void
    {
        $name = self::quoteName(rawurldecode(substr($entry, 7, -4)));
        $ddl = $this->db->query("SHOW CREATE TABLE $name")->fetch(PDO::FETCH_NUM)[1];
        $fields = [];
        foreach ($this->db->query("SHOW FULL COLUMNS FROM $name") as $column) {
            if (!preg_match('/(VIRTUAL|STORED|PERSISTENT) GENERATED/i', $column['Extra'])) {
                $fields[] = self::quoteName($column['Field']);
            }
        }
        $columns = implode(',', $fields);
        $out = fopen($path, 'xb');
        if (!$out) throw new RuntimeException('Cannot create table export.');
        try {
            self::write($out, "SET NAMES utf8mb4;\nSET time_zone='+05:30';\n$ddl;\n");
            $query = $this->db->query("SELECT $columns FROM $name");
            while ($row = $query->fetch(PDO::FETCH_NUM)) {
                $values = array_map(static fn($value) => $value === null ? 'NULL' : "UNHEX('" . bin2hex((string)$value) . "')", $row);
                self::write($out, "INSERT INTO $name ($columns) VALUES (" . implode(',', $values) . ");\n");
            }
            $query->closeCursor();
            if (!fflush($out)) throw new RuntimeException('Incomplete table export.');
        } finally { fclose($out); }
    }

    private static function checkSpace(string $path, int $needed = 0): void
    {
        $free = disk_free_space($path);
        if ($free !== false && $free < $needed + 67108864) throw new DomainException('Insufficient space for a safe copy.');
    }

    public function run(string $version, string $revision, array $indices): string
    {
        if (!class_exists(ZipArchive::class)) throw new DomainException('Enable the PHP ZIP extension first.');
        if (!is_dir($this->vault) && !mkdir($this->vault, 0700)) throw new RuntimeException('Cannot create private folder.');
        $lock = fopen($this->vault . '/operation.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new DomainException('A backup or restore is already running.');
        try {
            $manifest = $version === '' ? null : $this->manifest($version);
            $catalog = $manifest['entries'] ?? $this->inventory();
            if (!hash_equals(self::revision($catalog), $revision)) throw new DomainException('Inventory changed. Reload and select again.');
            $selected = [];
            foreach ($indices as $i) {
                if (!is_int($i) || !isset($catalog[$i])) throw new DomainException('Invalid selection.');
                $selected[$i] = $catalog[$i];
            }
            if (!$selected) throw new DomainException('Select files, folders or tables first.');
            ksort($selected);
            self::checkSpace($this->vault);
            $id = date('Ymd-His') . '-' . bin2hex(random_bytes(6));
            $dir = $this->vault . '/' . ($manifest ? 'incomplete-' : '') . $id;
            if (!mkdir($dir, 0700)) throw new RuntimeException('Cannot create private workspace.');
            if ($manifest) {
                $this->recover($version, $manifest, $selected, $dir);
                if (!rename($dir, $this->vault . '/recovery-' . $id)) throw new RuntimeException('Could not finalize recovery.');
                return "Recovered " . count($selected) . " entries to recovery-$id. Live files and tables unchanged.";
            }
            $this->backup(array_values($selected), $dir);
            return "Verified backup $id · " . count($selected) . ' entries.';
        } finally { fclose($lock); }
    }

    public static function revision(array $entries): string
    {
        return hash('sha256', json_encode($entries, JSON_THROW_ON_ERROR));
    }

    private function backup(array $entries, string $dir): void
    {
        $zip = new ZipArchive();
        $archive = $dir . '/backup.zip';
        if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create archive.');
        $temps = [];
        $hashes = [];
        $bytes = 0;
        try {
            foreach ($entries as $i=>$entry) {
                if (str_ends_with($entry, '/')) {
                    if (!$zip->addEmptyDir($entry)) throw new RuntimeException('Folder entry failed.');
                    continue;
                }
                if (str_starts_with($entry, 'tables/')) {
                    if (!$temps) {
                        $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                        $this->db->beginTransaction();
                        $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                    }
                    $path = $temps[] = $dir . "/table-$i.tmp";
                    $this->exportTable($entry, $path);
                } else {
                    $path = $this->root . '/' . substr($entry, 6);
                }
                $bytes += filesize($path);
                self::checkSpace($dir, $bytes);
                $hashes[$i] = hash_file('sha256', $path);
                if (!$hashes[$i] || !$zip->addFile($path, $entry)) throw new RuntimeException('File entry failed.');
            }
            if ($this->db->inTransaction()) $this->db->commit();
            if (!$zip->close()) throw new RuntimeException('Archive write failed.');
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($temps) $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            unset($zip);
            foreach ($temps as $temp) if (is_file($temp)) unlink($temp);
        }
        $zip = new ZipArchive();
        if ($zip->open($archive, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('Archive validation failed.');
        foreach ($hashes as $i=>$expected) {
            $stream = $zip->getStream($entries[$i]);
            if (!$stream) throw new RuntimeException('Missing archive entry.');
            $ctx = hash_init('sha256');
            hash_update_stream($ctx, $stream);
            fclose($stream);
            if (!hash_equals($expected, hash_final($ctx))) throw new RuntimeException('Backup verification failed.');
        }
        $zip->close();
        $json = json_encode(['entries'=>$entries, 'hashes'=>$hashes, 'digest'=>hash_file('sha256', $archive)], JSON_THROW_ON_ERROR);
        if (file_put_contents("$dir/manifest.tmp", $json) !== strlen($json) || !rename("$dir/manifest.tmp", "$dir/complete.json")) {
            throw new RuntimeException('Could not finalize backup.');
        }
    }

    private function recover(string $version, array $manifest, array $selected, string $dir): void
    {
        $archive = $this->vault . "/$version/backup.zip";
        if (!hash_equals($manifest['digest'], hash_file('sha256', $archive))) throw new DomainException('Backup integrity check failed.');
        $zip = new ZipArchive();
        if ($zip->open($archive, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('Cannot read archive.');
        foreach ($selected as $i=>$entry) {
            if (!self::validPath(rtrim($entry, '/')) || !preg_match('~^(files|tables)/~', $entry)) throw new RuntimeException('Invalid path.');
            $target = $dir . '/' . $entry;
            $folder = str_ends_with($entry, '/') ? $target : dirname($target);
            if (!is_dir($folder) && !mkdir($folder, 0700, true)) throw new RuntimeException('Cannot create recovery folder.');
            if (str_ends_with($entry, '/')) continue;
            self::checkSpace($dir, $zip->statName($entry)['size']);
            $in = $zip->getStream($entry);
            $out = fopen($target, 'xb');
            if (!$in || !$out) throw new RuntimeException('Cannot recover entry.');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            if (!hash_equals($manifest['hashes'][$i], hash_file('sha256', $target))) throw new RuntimeException('Recovery verification failed.');
        }
        $zip->close();
    }
}
