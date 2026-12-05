<?php
declare(strict_types=1);
/**
 * Hard-delete messages that were soft-deleted longer than the retention window
 * ago, and remove their attachment files.
 *
 *     php bin/purge-deleted.php            # dry run, 30-day window
 *     php bin/purge-deleted.php --days=7   # dry run, 7-day window
 *     php bin/purge-deleted.php --apply    # actually delete
 *
 * Dry run by default on purpose: this is the only place in the application that
 * destroys message data for good.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';

use App\Repositories\MessageRepository;

$apply = in_array('--apply', $argv, true);
$days  = 30;
foreach ($argv as $a) {
    if (preg_match('/^--days=(\d+)$/', $a, $m)) {
        $days = max(0, (int)$m[1]);
    }
}

$repo = new MessageRepository($pdo, SP_ROOT);
$repo->ensureSchema();

printf("%s — removing messages soft-deleted more than %d day(s) ago\n\n", $apply ? 'PURGE' : 'DRY RUN', $days);

$totalRows = 0;
$totalFiles = 0;

foreach ([false, true] as $isGroup) {
    $label = $isGroup ? 'group_messages' : 'messages';
    $rows = $repo->deletedBefore($isGroup, $days);
    if ($rows === []) {
        printf("  %-16s nothing to purge\n", $label);
        continue;
    }
    foreach ($rows as $row) {
        $id    = (int)$row['id'];
        $files = MessageRepository::parseAttachmentList($row['attachment'] ?? null);
        $dir   = $isGroup ? $repo->groupMsgUploadDir($id) : $repo->msgUploadDir($id);
        $onDisk = is_dir($dir) ? count(glob($dir . '*') ?: []) : 0;

        printf("  %-16s #%-6s %d attachment(s), %d file(s) on disk\n", $label, $id, count($files), $onDisk);

        if ($apply) {
            $repo->purgeUploadDir($dir);
            $isGroup ? $repo->deleteGroupMessage($id) : $repo->deleteMessage($id);
        }
        $totalRows++;
        $totalFiles += $onDisk;
    }
}

printf("\n%d row(s), %d file(s)%s\n", $totalRows, $totalFiles,
    $apply ? ' permanently removed.' : ' would be removed. Re-run with --apply.');
exit(0);
