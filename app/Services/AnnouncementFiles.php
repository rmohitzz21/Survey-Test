<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use InvalidArgumentException;

final class AnnouncementFiles
{
    private const DIR = SP_ROOT . '/storage/announcements/';
    private const TYPES = ['pdf','doc','docx','xls','xlsx','ppt','pptx','csv','txt','jpg','jpeg','png','webp'];

    public function __construct(private PDO $pdo) {}

    public function populate(array $posts): array
    {
        $files = [];
        foreach ($this->pdo->query('SELECT id, announcement_id, filename, bytes FROM announcement_attachments ORDER BY id') as $file) {
            $files[$file['announcement_id']][] = $file;
        }
        foreach ($posts as &$post) {
            $post['attachments'] = $files[$post['id']] ?? [];
        }
        return $posts;
    }

    public function download(int $id): void
    {
        $query = $this->pdo->prepare('SELECT filename, storage_key FROM announcement_attachments WHERE id=?');
        $query->execute([$id]);
        $file = $query->fetch(PDO::FETCH_ASSOC);
        if (!$file || !is_file($path = self::DIR . $file['storage_key'])) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['filename']));
        session_write_close();
        readfile($path);
        exit;
    }

    // Lock the post during edits so concurrent saves cannot exceed the file limit.
    public function save(int $id, array $upload, array $remove, callable $write, bool $delete = false): int
    {
        $added = $obsolete = [];
        $this->pdo->beginTransaction();
        try {
            $existing = [];
            if ($id) {
                $lock = $this->pdo->prepare('SELECT id FROM announcements WHERE id=? FOR UPDATE');
                $lock->execute([$id]);
                if (!$lock->fetchColumn()) {
                    $this->pdo->rollBack();
                    return 0;
                }
                $query = $this->pdo->prepare('SELECT id, storage_key FROM announcement_attachments WHERE announcement_id=?');
                $query->execute([$id]);
                $existing = $query->fetchAll(PDO::FETCH_KEY_PAIR);
            }
            $remove = $delete ? array_keys($existing) : array_map('intval', $remove);
            foreach (array_intersect_key($existing, array_flip($remove)) as $key => $name) {
                $obsolete[] = self::DIR . $name;
                $this->pdo->prepare('DELETE FROM announcement_attachments WHERE id=?')->execute([$key]);
            }
            $names = $upload['name'] ?? [];
            if (!is_array($names) || count($existing) - count($obsolete) + count($names) > 5) {
                throw new InvalidArgumentException('Attach up to 5 files per announcement.');
            }
            $id = $write();
            foreach ($names as $i => $name) {
                if (!is_int($i) || !is_string($name) || !sp_upload_ok($upload, $i, self::TYPES, 10485760)) {
                    throw new InvalidArgumentException('Invalid upload. Choose a supported, non-empty file up to 10 MB within the server limit.');
                }
                if (!is_dir(self::DIR) && !mkdir(self::DIR, 0750, true) && !is_dir(self::DIR)) {
                    throw new RuntimeException('Attachment storage unavailable.');
                }
                $key = bin2hex(random_bytes(16));
                if (!move_uploaded_file($upload['tmp_name'][$i], self::DIR . $key)) {
                    throw new RuntimeException('Cannot store attachment.');
                }
                $added[] = self::DIR . $key;
                $this->pdo->prepare('INSERT INTO announcement_attachments (announcement_id,filename,storage_key,bytes) VALUES (?,?,?,?)')
                    ->execute([$id, mb_substr(basename($name),0,255), $key, $upload['size'][$i]]);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            foreach ($added as $path) unlink($path);
            throw $e;
        }
        foreach ($obsolete as $path) {
            if (is_file($path) && !@unlink($path)) error_log('Announcement file cleanup failed: ' . basename($path));
        }
        return $id;
    }
}
