<?php
declare(strict_types=1);
/**
 * "Assign First Task To" and "Assign To" accept several people.
 * Each one gets their own step, so every existing assigned_to check keeps working.
 * Creates a throwaway inquiry and removes it again.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';
require_once SP_ROOT . '/includes/functions.php';

use App\Services\InquiryService;

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "Multi-assignee tasks\n";

/** @var PDO $pdo */
$svc = InquiryService::make($pdo);

// The normaliser is the whole contract: array or scalar in, clean list out.
$norm = new ReflectionMethod(InquiryService::class, 'assigneeNames');
$norm->setAccessible(true);
$n = static fn($v) => $norm->invoke(null, $v);

ok($n(['Asha', 'Rahul']) === ['Asha', 'Rahul'], 'array passes through');
ok($n('Solo') === ['Solo'], 'a plain string still works (older clients)');
ok($n(['Asha', 'Asha']) === ['Asha'], 'duplicates collapse — nobody gets two copies');
ok($n(['', '  ', ' Asha ']) === ['Asha'], 'blanks dropped, names trimmed');
ok($n([]) === [], 'empty stays empty');
ok($n('') === [], 'empty string is not an assignee');
ok(count($n(array_map(static fn($i) => "U$i", range(1, 50)))) === 20, 'capped at 20 per request');

$people = $pdo->query("SELECT name FROM accounts WHERE status='approved' AND role<>'Client'
                       ORDER BY id LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
if (count($people) < 3) {
    echo "  SKIP need three approved non-Client accounts\n";
    exit($fail ? 1 : 0);
}
$admin = ['id' => 1, 'name' => $people[0], 'role' => 'Master Admin', 'status' => 'approved'];

$id = null;
try {
    $r = $svc->create($admin, [
        'inquiryType' => 'Client Project', 'client' => 'ZZ Assignee Test', 'company' => 'ZZ Co',
        'requirement' => 'probe', 'emailSubject' => 'probe', 'taskInstruction' => 'shared instruction',
        'dueDate' => date('Y-m-d'), 'createdBy' => $people[0], 'assignTo' => $people,
    ]);
    ok($r->ok, 'inquiry created with three assignees');
    $id = $r->toArray()['id'] ?? null;
    ok($id !== null, 'inquiry id returned');

    $steps = $pdo->prepare('SELECT id,assigned_to,instruction,due,status FROM inquiry_steps WHERE inquiry_id=? ORDER BY id');
    $steps->execute([$id]);
    $rows = $steps->fetchAll(PDO::FETCH_ASSOC);
    ok(count($rows) === 3, 'one first task per person');
    ok(array_column($rows, 'assigned_to') === $people, 'each named person owns one');
    ok(count(array_unique(array_column($rows, 'id'))) === 3, 'three distinct steps, not one shared row');
    ok(count(array_unique(array_column($rows, 'instruction'))) === 1, 'same instruction on each');
    ok(count(array_unique(array_column($rows, 'due'))) === 1, 'same due date on each');

    $owner = $pdo->prepare('SELECT current_owner FROM inquiries WHERE id=?');
    $owner->execute([$id]);
    ok($owner->fetchColumn() === $people[0], 'current_owner is the first assignee');

    // Everyone assigned must actually be notified, not just the first.
    $notes = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE inquiry_id=?');
    $notes->execute([$id]);
    ok((int)$notes->fetchColumn() >= 3, 'every assignee is notified');

    // Add Task fans out the same way.
    $r2 = $svc->addStep($admin, [
        'inquiryId' => $id, 'assignedTo' => [$people[1], $people[2]],
        'instruction' => 'round two', 'due' => date('Y-m-d'),
    ]);
    ok($r2->ok, 'addStep accepts several');
    ok(count($r2->toArray()['stepIds'] ?? []) === 2, 'addStep reports one id per person');
    $steps->execute([$id]);
    ok(count($steps->fetchAll()) === 5, 'inquiry now holds five separate tasks');

    ok(!$svc->addStep($admin, ['inquiryId' => $id, 'assignedTo' => [], 'instruction' => 'x'])->ok,
       'addStep refuses an empty selection');
    ok($svc->addStep($admin, ['inquiryId' => $id, 'assignedTo' => $people[0], 'instruction' => 'legacy', 'due' => date('Y-m-d')])->ok,
       'addStep still accepts a single name');
} finally {
    if ($id !== null) {
        $pdo->prepare('DELETE FROM inquiry_steps WHERE inquiry_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM stage_history WHERE inquiry_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM notifications WHERE inquiry_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM follow_ups WHERE inquiry_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([$id]);
    }
}

// Both pickers are wired to the shared partial and hold lists, not strings.
$js = file_get_contents(SP_ROOT . '/includes/portal/app-script.php');
ok(str_contains($js, 'assignTo:[]'), 'Add Inquiry model is a list');
ok(str_contains($js, 'assignedTo:[]'), 'Add Task model is a list');
ok(str_contains($js, 'this.addInquiryForm.assignTo.length'), 'Add Inquiry validates on length');
ok(str_contains($js, 'this.taskForm.assignedTo.length'), 'Add Task validates on length');
ok(str_contains($js, 'd.stepIds?.length ? d.stepIds'), 'task files reach every assignee');

ok(is_file(SP_ROOT . '/includes/portal/_part_assignee_picker.php'), 'shared picker partial exists');
// ── "Me" first in every assignment picker ────────────────────────────────────
ok(str_contains($js, "get assignableAccounts()"), "one shared assignable list");
ok(str_contains($js, "_label: isMe ? \x27Me\x27 : a.name"), "you are shown as \"Me\"");
ok(str_contains($js, "(y._isMe - x._isMe) || x.name.localeCompare(y.name)"), "you sort first, rest A-Z");
ok(str_contains($js, "assigneeLabel(name)"), "label helper for chips and rows");
ok(str_contains($js, "assignableMembers(team)"), "team member lists get the same rule");

// Display only: what is stored and sent must stay the real account name.
$picker = file_get_contents(SP_ROOT . "/includes/portal/_part_assignee_picker.php");
ok(str_contains($picker, "includes(a.name)"), "picker still keys off the real name");
ok(str_contains($picker, "x-text=\"a._label\""), "picker shows the label, not the name");
ok(str_contains($picker, "assigneeLabel(n)"), "chips show Me for yourself");

// These three already offered "Me (Name)" first, then listed the same person
// again under their raw name. They must not do that any more.
foreach (["inquiry-complete-add", "inquiry-followup", "reminders"] as $f) {
    $src = file_get_contents(SP_ROOT . "/includes/portal/modals/$f.php");
    ok(str_contains($src, "assignableAccounts.filter(a=>!a._isMe)"), "$f: self excluded from the loop");
    ok(!str_contains($src, "accounts.filter(a=>a.status===\x27approved\x27)"), "$f: no raw account loop left");
    ok(str_contains($src, "Me ("), "$f: keeps its Me option first");
}
$teams = file_get_contents(SP_ROOT . "/views/teams.php");
ok(str_contains($teams, "assignableMembers(teamTaskFor)"), "team task select uses the shared rule");
ok(str_contains($teams, ":value=\"m.account_id\""), "team task still submits the account id");
foreach (['inquiry-complete-add', 'inquiry-stage-task'] as $modal) {
    $src = file_get_contents(SP_ROOT . "/includes/portal/modals/$modal.php");
    ok(str_contains($src, '_part_assignee_picker.php'), "$modal uses the shared picker");
    ok(!preg_match('/<select x-model="(addInquiryForm\.assignTo|taskForm\.assignedTo)"/', $src),
       "$modal no longer has a single-select");
}

exit($fail ? 1 : 0);
