<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $columns = $pdo->query('SHOW COLUMNS FROM inquiries')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['project_launch_date', 'project_end_date'] as $column) {
        if (!in_array($column, $columns, true)) {
            $pdo->exec("ALTER TABLE inquiries ADD COLUMN `$column` DATE NULL");
        }
    }
    // Refresh the explicit workflow projection to include the two new columns.
    $fields = [
        'legacy_inquiry_id' => 'id', 'source_type' => 'inquiry_type',
        'subject' => 'email_subject', 'requirement' => 'requirement',
        'created_by' => 'created_by', 'current_owner' => 'current_owner',
        'due_date' => 'due_date', 'due_time' => 'due_time', 'project_status' => 'project_status',
    ];
    $projection = [];
    $typedFields = array_flip($fields);
    foreach ($pdo->query('SHOW COLUMNS FROM inquiries')->fetchAll(PDO::FETCH_COLUMN) as $column) {
        $quoted = '`' . str_replace('`', '``', $column) . '`';
        if ($column === 'inquiry_type') {
            $projection[] = "IF(t.id IS NULL, i.inquiry_type, 'Internal Usage') AS inquiry_type";
        } elseif ($column !== 'id' && isset($typedFields[$column])) {
            $projection[] = "IF(t.id IS NULL, i.$quoted, t.{$typedFields[$column]}) AS $quoted";
        } else {
            $projection[] = "i.$quoted";
        }
    }
    $projection[] = "IF(t.id IS NULL,NULL,CONCAT('IT-',LPAD(t.id,GREATEST(6,CHAR_LENGTH(t.id)),'0'))) AS internal_task_code";
    $pdo->exec('CREATE OR REPLACE SQL SECURITY INVOKER VIEW workflow_inquiries AS SELECT '
        . implode(', ', $projection) . ' FROM inquiries i LEFT JOIN internal_tasks t ON t.legacy_inquiry_id=i.id');
    return ['Project dates available on the workflow board.'];
};
