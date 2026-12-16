<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/functions.php';

$db = $argv[1] ?? '';
if (!preg_match('/^sp_(?:review_[a-f0-9]+|work_phase\w+)$/D', $db)) {
    throw new RuntimeException('Supply an explicit staging database.');
}
$pdo = new PDO("mysql:host=localhost;dbname=$db;charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
function verify(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
verify($pdo->query('SELECT DATABASE()')->fetchColumn() === $db, 'staging target');
verify(workflow_inquiry_source($pdo) === 'workflow_inquiries', 'migrated board read path');
$missing = $pdo->query("SELECT COUNT(*) FROM inquiries i LEFT JOIN internal_tasks t ON t.legacy_inquiry_id=i.id
    WHERE i.inquiry_type IN ('Internal','Internal Usage') AND (t.id IS NULL
    OR NOT (t.source_type <=> i.inquiry_type AND t.subject <=> i.email_subject AND t.requirement <=> i.requirement
    AND t.created_by <=> i.created_by AND t.current_owner <=> i.current_owner AND t.due_date <=> i.due_date
    AND t.due_time <=> i.due_time AND t.project_status <=> i.project_status))")->fetchColumn();
verify((int)$missing === 0, 'all task fields and legacy classifications reconcile');
$rows = $pdo->query("SELECT id,internal_task_code FROM workflow_inquiries WHERE inquiry_type='Internal Usage'")->fetchAll();
verify(count($rows) === (int)$pdo->query('SELECT COUNT(*) FROM internal_tasks')->fetchColumn(), 'one board row per mapped task');
foreach ($rows as $row) {
    verify(resolve_inquiry_id($pdo, $row['internal_task_code']) === $row['id']
        && resolve_inquiry_id($pdo, $row['id']) === $row['id'], 'both IDs resolve for '.$row['internal_task_code']);
}
verify(!(int)$pdo->query("SELECT COUNT(*) FROM workflow_inquiries WHERE inquiry_type='Client Project' AND internal_task_code IS NOT NULL")->fetchColumn(), 'client projects retain project IDs');
$pdo->beginTransaction();
try {
    $legacy = 'QA-' . bin2hex(random_bytes(6));
    $pdo->prepare("INSERT INTO inquiries(id,date,inquiry_type,client,company,requirement,created_by,current_owner,due_date,due_time)
        VALUES (?,CURRENT_DATE,'Internal Usage','Internal','Internal','Initial work','QA','QA',CURRENT_DATE,'15:00')")->execute([$legacy]);
    $repo = new App\Repositories\InquiryRepository($pdo, SP_ROOT);
    $created = $repo->loadCreatedPayload($legacy);
    verify((bool)preg_match('/^IT-[0-9]{6,}$/D', $created['internal_task_code']), 'new task returns database-allocated ID');
    $pdo->prepare("UPDATE inquiries SET requirement='Updated work', due_time='17:30', project_status='Hold' WHERE id=?")->execute([$legacy]);
    $updated = $repo->loadCreatedPayload($legacy);
    verify($updated['internal_task_code'] === $created['internal_task_code'] && $updated['requirement'] === 'Updated work'
        && $updated['due_time'] === '17:30' && $updated['project_status'] === 'Hold', 'existing writer updates typed record without changing ID');
    $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$legacy]);
    verify(resolve_inquiry_id($pdo, $created['internal_task_code']) === null, 'parent deletion removes typed record');
} finally {
    $pdo->rollBack();
}
