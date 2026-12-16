<?php
declare(strict_types=1);

use App\Middleware\JsonApiGate;

require_once __DIR__ . '/_bootstrap.php';
require_once SP_ROOT . '/includes/auth.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

require_once SP_ROOT . '/includes/drive.php';

function driveName(array $input): string
{
    $name = trim((string)($input['name'] ?? ''));
    if ($name === '' || in_array($name, ['.', '..'], true) || mb_strlen($name) > 255
        || preg_match('~[\x00-\x1f/\\\\]~', $name)) driveError('Choose a valid name without slashes.');
    return $name;
}

function driveError(string $message, int $status = 400): never
{
    json_response(['ok' => false, 'message' => $message], $status);
}

[$user, $body, $method] = JsonApiGate::authGetOrPost();
$owner = (int)$user['id'];
$admin = is_admin();
session_write_close();
$input = $method === 'GET' ? $_GET : ($_POST ?: $body);
$action = $input['action'] ?? 'list';
$parent = (int)($input['parent'] ?? 0);
$directory = SP_ROOT . '/storage/drive/';
header('Cache-Control: private, no-store');

try {
    if ($action === 'download') {
        $query = $pdo->prepare("SELECT * FROM drive_items WHERE id=? AND kind='file'");
        $query->execute([(int)($input['id'] ?? 0)]);
        $file = $query->fetch();
        if (!$file || (!$admin && (int)$file['owner_id'] !== $owner && !driveShared($pdo,(int)$file['id'],$owner))) driveError('File unavailable.', 404);
        $path = $directory . $file['storage_key'];
        if (!is_file($path)) driveError('File unavailable.', 404);
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($file['name']));
        header('Content-Length: ' . $file['bytes']);
        readfile($path);
        exit;
    }

    $all = $admin && $action === 'list' && !empty($input['all']);
    $shared = $action === 'list' && !empty($input['shared']);
    if ($method === 'POST' && $action !== 'list') {
        // Serialize folder changes and upload finalization for each owner.
        $pdo->beginTransaction();
        $pdo->prepare('SELECT id FROM accounts WHERE id=? FOR UPDATE')->execute([$owner]);
        if (!in_array($action, ['folder','upload'], true)) {
            driveManage($pdo,$owner,$input,$directory);
        }
    }
    if ($parent) {
        $query = $pdo->prepare("SELECT owner_id FROM drive_items WHERE id=? AND kind='folder'");
        $query->execute([$parent]);
        $folderOwner = (int)$query->fetchColumn();
        if (!$folderOwner || (!$all && $folderOwner !== $owner && !($shared && driveShared($pdo,$parent,$owner)))) driveError('Folder unavailable.', 404);
    }

    if ($action === 'list') {
        $sql = "SELECT d.id,d.name,d.kind,d.bytes,d.created_at,a.name AS owner
                FROM drive_items d LEFT JOIN accounts a ON a.id=d.owner_id WHERE d.parent_id=?";
        $args = [$parent];
        if ($shared && !$parent) {
            $sql = "SELECT d.id,d.name,d.kind,d.bytes,d.created_at,a.name AS owner
                    FROM drive_shares s JOIN drive_items d ON d.id=s.item_id
                    LEFT JOIN accounts a ON a.id=d.owner_id WHERE s.recipient_id=?";
            $args = [$owner];
        } elseif (!$all && !$shared) {
            $sql .= ' AND d.owner_id=?';
            $args[] = $owner;
        }
        $query = $pdo->prepare($sql . ' ORDER BY d.kind,d.name,d.id');
        $query->execute($args);
        json_response(['ok'=>true, 'items'=>$query->fetchAll(PDO::FETCH_ASSOC), 'admin'=>$admin]);
    }

    if ($method !== 'POST') driveError('POST required.', 405);
    $name = driveName($input);
    if ($action === 'folder') {
        $pdo->prepare("INSERT INTO drive_items(owner_id,parent_id,name,kind) VALUES(?,?,?,'folder')")
            ->execute([$owner,$parent,$name]);
        $pdo->commit();
        json_response(['ok'=>true]);
    }
    if ($action !== 'upload') driveError('Unknown action.');
    $chunk = $_FILES['chunk'] ?? [];
    $offset = filter_var($input['offset'] ?? null, FILTER_VALIDATE_INT);
    $total = filter_var($input['total'] ?? null, FILTER_VALIDATE_INT);
    $token = $input['token'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/D', $token) || $offset === false || $total === false
        || $offset < 0 || $total < 0 || ($chunk['error'] ?? -1) !== UPLOAD_ERR_OK
        || $offset + $chunk['size'] > $total) driveError('Invalid upload. Please retry.');
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        driveError('File storage is unavailable.', 503);
    }
    $key = hash('sha256', json_encode([$owner,$parent,$name,$token,$total], JSON_THROW_ON_ERROR));
    $path = $directory . $key;
    $partial = $path . '.part';
    if ($offset === 0) {
        $duplicate = $pdo->prepare('SELECT storage_key FROM drive_items WHERE owner_id=? AND parent_id=? AND name=?');
        $duplicate->execute([$owner,$parent,$name]);
        $pdo->commit();
        $existing = $duplicate->fetch();
        if ($existing && $existing['storage_key'] !== $key) driveError('This name already exists in the folder.',409);
        foreach (glob($directory . '*.part') ?: [] as $old) {
            if (is_file($old) && filemtime($old) < time()-86400) @unlink($old);
        }
    }
    if (is_file($path)) {
        $check = $pdo->prepare('SELECT id FROM drive_items WHERE storage_key=?');
        $check->execute([$key]);
        if ($check->fetchColumn()) json_response(['ok'=>true]);
        driveError('Upload is being finalized.',409);
    }
    $stream = fopen($partial, 'c+b');
    if (!$stream || !flock($stream, LOCK_EX)) driveError('Storage unavailable.',503);
    $size = fstat($stream)['size'];
    if ($size === $offset) {
        fseek($stream, $offset);
        $source = fopen($chunk['tmp_name'],'rb');
        $written = stream_copy_to_stream($source,$stream);
        if ($written !== $chunk['size'] || !fflush($stream)) {
            ftruncate($stream,$offset);
            driveError('Storage full or unavailable.',507);
        }
        $size += $written;
    } elseif ($size !== $offset + $chunk['size']) {
        driveError('Upload interrupted. Please restart.',409);
    }
    fclose($stream);
    if ($size === $total) {
        if (!rename($partial,$path)) driveError('Could not finish upload.',503);
        try {
            $pdo->prepare("INSERT INTO drive_items(owner_id,parent_id,name,kind,storage_key,bytes) VALUES(?,?,?,'file',?,?)")
                ->execute([$owner,$parent,$name,$key,$total]);
        } catch (Throwable $e) {
            unlink($path);
            throw $e;
        }
    }
    $pdo->commit();
    json_response(['ok'=>true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
        driveError('This name already exists in the folder.',409);
    }
    error_log('Drive: ' . $e->getMessage());
    driveError('Data storage unavailable. Check the drive migration and storage permissions.',503);
}
