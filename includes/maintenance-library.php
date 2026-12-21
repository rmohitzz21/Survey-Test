<?php
declare(strict_types=1);

// Only shared company documents and these two self-contained tables are selectable.
final class MaintenanceLibrary {
    public const TABLES = [
        'resources' => 'id,title,filename,uploaded_by,created_at',
        'calendar_holidays' => 'id,holiday_date,title,holiday_type,color,created_by,created_at,updated_at',
    ];
    private const MAX_BYTES = 10485760;
    private string $dir;

    public function __construct(private PDO $db, private string $root) {
        $this->dir = $root . '/storage/maintain-library';
    }

    public static function fileKey(string $name): string {
        return 'file-' . hash('sha256', strtolower(basename($name)));
    }

    public static function blocked(string $key): bool {
        return is_file(SP_ROOT . '/storage/maintain-library/' . $key . '.hold');
    }

    public static function guard(string $key): void {
        if (self::blocked($key)) {
            json_response(['ok'=>false, 'message'=>'Temporarily quarantined by Maintain.'], 423);
        }
    }

    private function document(string $name): string {
        $dir = $this->root . '/uploads/resources';
        $path = $dir . '/' . $name;
        if (!preg_match('/\A[\pL\pN_ -][\pL\pN_. ()-]*\.(pdf|docx?|xlsx?|pptx?|jpe?g|png|gif|zip|csv|txt)\z/iuD', $name)
            || is_link($this->root . '/uploads') || is_link($dir) || is_link($path)
            || !is_dir($dir) || (file_exists($path) && !is_file($path))) {
            throw new DomainException('Unsupported document path.');
        }
        return $path;
    }

    public function items(): array {
        $items = [];
        foreach (self::TABLES as $table => $columns) {
            $items[$table] = ['name'=>$table, 'info'=>'Table · ' . $this->db->query("SELECT COUNT(*) FROM $table")->fetchColumn() . ' rows'];
        }
        foreach ($this->db->query('SELECT title,filename FROM resources ORDER BY title') as $row) {
            $name = $row['filename'];
            try { $file = $this->document($name); } catch (DomainException $e) { continue; }
            $items[self::fileKey($name)] = ['name'=>$name, 'info'=>$row['title'] . (is_file($file) ? '' : ' · file missing')];
        }
        return $items;
    }

    public function history(): array {
        $history = [];
        foreach (glob($this->dir . '/*.snapshot') ?: [] as $path) {
            $id = basename($path, '.snapshot');
            if (!preg_match('/^([a-z_]+|file-[a-f0-9]{64})-([a-f0-9]{64})$/D', $id, $m)) continue;
            $history[$m[1]][$m[2]] = filemtime($path);
        }
        foreach ($history as &$versions) arsort($versions);
        return $history;
    }

    public function run(string $action, array $selected, array $versions): array {
        if (!in_array($action, ['backup','quarantine','restore','release'], true) || !$selected || count($selected)>25) {
            throw new DomainException('Choose an action and between 1 and 25 items.');
        }
        if (is_link($this->dir) || (!is_dir($this->dir) && !@mkdir($this->dir, 0700, true) && !is_dir($this->dir))) {
            throw new DomainException('Private backup storage unavailable.');
        }
        $lock = @fopen($this->dir . '/library.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new DomainException('Library busy. Please retry.');
        try {
            if (!is_file($this->dir . '/.htaccess') && !file_put_contents($this->dir . '/.htaccess', "Require all denied\n")) {
                throw new DomainException('Cannot protect backup storage.');
            }
            $items = $this->items();
            foreach ($selected as $key) {
                if (!is_string($key) || !isset($items[$key])) throw new DomainException('Selection changed. Refresh and retry.');
            }
            $messages = [];
            foreach (array_unique($selected) as $key) {
                try {
                    $result = $this->process($action, $key, $items[$key]['name'], $versions[$key] ?? '');
                    sp_system_mode_audit('library-' . $action, 'Maintain', $key);
                } catch (Throwable $e) {
                    if ($this->db->inTransaction()) $this->db->rollBack();
                    $result = $e instanceof DomainException ? $e->getMessage() : 'Operation failed. Check storage, database or record conflicts.';
                }
                $messages[] = $items[$key]['name'] . ' — ' . $result;
            }
            return $messages;
        } finally { fclose($lock); }
    }

    private function process(string $action, string $key, string $name, string $version): string {
        $base = $this->dir . '/' . $key;
        $marker = $base . '.hold';
        if ($action === 'release') {
            if (!is_file($marker)) return 'Already available.';
            if (!unlink($marker)) throw new DomainException('Could not release quarantine.');
            return 'Quarantine lifted. Other locks still apply.';
        }
        $table = isset(self::TABLES[$key]);
        $path = $table ? '' : $this->document($name);
        if ($action === 'restore') {
            if (!preg_match('/^[a-f0-9]{64}$/D', $version)) throw new DomainException('Select a backup first.');
            $snapshot = "$base-$version.snapshot";
            if (!is_file($snapshot) || is_link($snapshot)) throw new DomainException('Backup unavailable.');
            $data = file_get_contents($snapshot);
            if ($data === false || hash('sha256', $key . $data) !== $version) throw new DomainException('Backup failed verification.');
            if ($table) return $this->restoreRows($key, json_decode($data, true, 512, JSON_THROW_ON_ERROR));
            if (file_exists($path)) return 'Existing file kept.';
            $this->writeNew($path, $data);
            return 'Missing file restored.';
        }
        if ($table) {
            $columns = self::TABLES[$key];
            $rows = $this->db->query("SELECT $columns FROM $key ORDER BY id LIMIT 10001")->fetchAll(PDO::FETCH_NUM);
            if (count($rows)>10000) throw new DomainException('Table exceeds 10,000 rows.');
            $data = json_encode($rows, JSON_THROW_ON_ERROR);
        } else {
            if (!is_file($path) || filesize($path)>self::MAX_BYTES) throw new DomainException('File missing or over 10 MB.');
            $data = file_get_contents($path);
        }
        if ($data === false || strlen($data)>self::MAX_BYTES) throw new DomainException('Unable to back up item within 10 MB.');
        $digest = hash('sha256', $key . $data);
        $snapshot = "$base-$digest.snapshot";
        if (!file_exists($snapshot)) $this->writeNew($snapshot, $data);
        if (is_link($snapshot) || file_get_contents($snapshot) !== $data) throw new DomainException('Backup failed verification.');
        if ($action === 'backup') return 'Backup verified.';
        if (!is_file($marker)) $this->writeNew($marker, $digest);
        return 'Backup verified and portal access quarantined.';
    }

    private function writeNew(string $path, string $data): void {
        $fp = @fopen($path, 'xb');
        if (!$fp) throw new DomainException('Could not create a new file.');
        $ok = fwrite($fp, $data) === strlen($data) && fflush($fp);
        fclose($fp);
        if (!$ok) {
            unlink($path); // Only the incomplete file exclusively created above.
            throw new DomainException('Incomplete write. Check available space.');
        }
    }

    private function restoreRows(string $table, array $rows): string {
        $columns = self::TABLES[$table];
        $params = implode(',', array_fill(0, substr_count($columns, ',')+1, '?'));
        $this->db->beginTransaction();
        $ids = array_flip($this->db->query("SELECT id FROM $table")->fetchAll(PDO::FETCH_COLUMN));
        $insert = $this->db->prepare("INSERT INTO $table ($columns) VALUES ($params)");
        $count = 0;
        foreach ($rows as $row) {
            if (isset($ids[$row[0]])) continue;
            $insert->execute($row);
            $count++;
        }
        $this->db->commit();
        return "$count missing rows restored. Existing rows kept.";
    }
}
