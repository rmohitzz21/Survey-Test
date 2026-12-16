<?php
declare(strict_types=1);

function driveShared(PDO $db, int $id, int $viewer): bool
{
    $lookup = $db->prepare('SELECT d.parent_id, s.recipient_id FROM drive_items d
        LEFT JOIN drive_shares s ON s.item_id=d.id AND s.recipient_id=? WHERE d.id=?');
    while ($id) {
        $lookup->execute([$viewer, $id]);
        $row = $lookup->fetch();
        if (!$row) return false;
        if ($row['recipient_id']) return true;
        $id = (int)$row['parent_id'];
    }
    return false;
}

function driveManage(PDO $db, int $owner, array $input, string $directory): never
{
    $id = (int)($input['id'] ?? 0);
    $action = $input['action'];
    $query = $db->prepare('SELECT * FROM drive_items WHERE id=? AND owner_id=?');
    $query->execute([$id,$owner]);
    $item = $query->fetch();
    if (!$item) driveError('Only the owner can manage this item.',403);

    if ($action === 'people' || $action === 'share') {
        $query = $db->prepare("SELECT a.id,a.name,s.item_id IS NOT NULL AS selected
            FROM accounts a LEFT JOIN drive_shares s ON s.recipient_id=a.id AND s.item_id=?
            WHERE a.id<>? AND a.status='approved' ORDER BY a.name,a.id");
        $query->execute([$id,$owner]);
        $people = $query->fetchAll(PDO::FETCH_ASSOC);
        if ($action === 'people') json_response(['ok'=>true,'people'=>$people]);
        $ids = $input['recipients'] ?? null;
        if (!is_array($ids) || array_diff($ids,array_column($people,'id'))) driveError('Select valid users.');
        $db->prepare('DELETE FROM drive_shares WHERE item_id=?')->execute([$id]);
        $insert = $db->prepare('INSERT INTO drive_shares(item_id,recipient_id) VALUES(?,?)');
        foreach (array_unique($ids) as $recipient) $insert->execute([$id,$recipient]);
    } elseif ($action === 'rename') {
        $db->prepare('UPDATE drive_items SET name=? WHERE id=?')->execute([driveName($input),$id]);
    } elseif ($action === 'move' || $action === 'destinations') {
        $query = $db->prepare("SELECT id,parent_id,name FROM drive_items WHERE owner_id=? AND kind='folder' AND id<>?");
        $query->execute([$owner,$id]);
        $children = [];
        foreach ($query as $folder) $children[$folder['parent_id']][] = $folder;
        // Traversing from root without the selected item excludes its entire subtree.
        $paths = [0=>'My files'];
        $queue = [0];
        for ($i=0; $i<count($queue); $i++) {
            $parent = $queue[$i];
            foreach ($children[$parent] ?? [] as $folder) {
                $paths[$folder['id']] = $paths[$parent].' / '.$folder['name'];
                $queue[] = $folder['id'];
            }
        }
        if ($action === 'destinations') {
            natcasesort($paths);
            $options = [];
            foreach ($paths as $key=>$path) $options[] = ['id'=>$key,'path'=>$path];
            json_response(['ok'=>true,'folders'=>$options]);
        }
        $target = filter_var($input['target'] ?? null,FILTER_VALIDATE_INT);
        if ($target === false || !isset($paths[$target])) driveError('Choose a valid destination.');
        $db->prepare('UPDATE drive_items SET parent_id=? WHERE id=?')->execute([$target,$id]);
    } elseif ($action === 'delete') {
        $items = [$item];
        $children = $db->prepare('SELECT * FROM drive_items WHERE owner_id=? AND parent_id=?');
        for ($i=0; $i<count($items); $i++) {
            if ($items[$i]['kind'] !== 'folder') continue;
            $children->execute([$owner,$items[$i]['id']]);
            foreach ($children as $child) $items[] = $child;
        }
        $delete = $db->prepare('DELETE FROM drive_items WHERE owner_id=? AND id=?');
        foreach ($items as $row) $delete->execute([$owner,$row['id']]);
        $db->commit();
        foreach ($items as $row) {
            if ($row['storage_key'] && !@unlink($directory.$row['storage_key'])) {
                error_log('Drive file cleanup failed for item '.$row['id']);
            }
        }
        json_response(['ok'=>true]);
    } else {
        driveError('Unknown action.');
    }
    $db->commit();
    json_response(['ok'=>true]);
}
