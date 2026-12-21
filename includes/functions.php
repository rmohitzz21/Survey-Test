<?php
// ─── Stage badge colour ───────────────────────────────────────────────────────

function stage_class(string $stage): string {
    $map = [
        'Inquiry Received'      => 'bg-[#EEF4FF] text-[#175CD3]',
        'Client Communication'  => 'bg-[#EFF8FF] text-[#026AA2]',
        'Client Decision Pending'=> 'bg-[#EFF8FF] text-[#026AA2]',
        'Client Not Replying'   => 'bg-[#EFF8FF] text-[#026AA2]',
        'Proposal Making'       => 'bg-[#F4F3FF] text-[#5925DC]',
        'Proposal Sent'         => 'bg-[#F4F3FF] text-[#5925DC]',
        'Meeting Scheduled'     => 'bg-[#FFF6ED] text-[#C4320A]',
        'Meeting Completed'     => 'bg-[#FFF6ED] text-[#C4320A]',
        'Proposal Won'          => 'bg-[#ECFDF3] text-[#16803C]',
        'Proposal Lost'         => 'bg-[#FEF3F2] text-[#B42318]',
        'Project Started'       => 'bg-[#F0F9FF] text-[#0369A1]',
        'Project in Progress'   => 'bg-[#F0F9FF] text-[#0369A1]',
        'Project Submitted'     => 'bg-[#F8FAFC] text-[#344054]',
        'Client Approval Pending'=> 'bg-[#F8FAFC] text-[#344054]',
        'Invoice Sent'          => 'bg-[#FFF7ED] text-[#C2410C]',
        'Payment Pending'       => 'bg-[#FFF7ED] text-[#C2410C]',
        'Payment Received'      => 'bg-[#ECFDF3] text-[#166534]',
        'Project Closed'        => 'bg-[#ECFDF3] text-[#166534]',
    ];
    return $map[$stage] ?? 'bg-[#F2F4F7] text-[#667085]';
}

// ─── Outcome badge colour ─────────────────────────────────────────────────────

function outcome_class(string $outcome): string {
    $map = [
        'In Progress'     => 'bg-[#EFF8FF] text-[#026AA2]',
        'Project Won'     => 'bg-[#ECFDF3] text-[#16803C]',
        'Payment Received'=> 'bg-[#ECFDF3] text-[#166534]',
        'Completed'       => 'bg-[#ECFDF3] text-[#166534]',
        'Invoice Sent'    => 'bg-[#EEF4FF] text-[#175CD3]',
        'Lost'            => 'bg-[#FEF3F2] text-[#B42318]',
        'No Reply'        => 'bg-[#FFFAEB] text-[#B54708]',
        'On Hold'         => 'bg-[#F2F4F7] text-[#344054]',
        'Cancelled'       => 'bg-[#F2F4F7] text-[#667085]',
    ];
    return $map[$outcome] ?? 'bg-[#F2F4F7] text-[#667085]';
}

// ─── Step status colour ───────────────────────────────────────────────────────

function step_status_class(string $status): string {
    $map = [
        'New'               => 'bg-[#EEF4FF] text-[#175CD3]',
        'Pending'           => 'bg-[#FFFAEB] text-[#B54708]',
        'In Progress'       => 'bg-[#EFF8FF] text-[#026AA2]',
        'Done'              => 'bg-[#ECFDF3] text-[#16803C]',
        'Blocked'           => 'bg-[#FEF3F2] text-[#B42318]',
        'On Hold'           => 'bg-[#F2F4F7] text-[#344054]',
        'Cancelled'         => 'bg-[#F2F4F7] text-[#667085]',
        'Checking Me'       => 'bg-[#F4F3FF] text-[#5925DC]',
        'Client Reply Pending'=> 'bg-[#FFF6ED] text-[#C4320A]',
    ];
    return $map[$status] ?? 'bg-[#F2F4F7] text-[#667085]';
}

// ─── Role badge HTML ─────────────────────────────────────────────────────────

function role_badge(string $role): string {
    return match(true) {
        $role === 'Master Admin' => '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#5925DC]"><i data-lucide="shield-check" class="w-3 h-3"></i>Master Admin</span>',
        $role === 'Admin'        => '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#175CD3]"><i data-lucide="shield-check" class="w-3 h-3"></i>Admin</span>',
        $role === 'Client'       => '<span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#B54708]"><i data-lucide="user" class="w-3 h-3"></i>Client</span>',
        $role === 'Member'       => '<span class="text-[10px] font-semibold text-[#344054]">Member</span>',
        default                  => '<span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#667085] bg-[#F2F4F7] px-1.5 py-0.5 rounded-[4px]"><i data-lucide="tag" class="w-3 h-3"></i>' . htmlspecialchars($role) . '</span>',
    };
}

// ─── Status pill HTML ─────────────────────────────────────────────────────────

function status_pill(string $status): string {
    return match($status) {
        'approved' => '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#ECFDF3] text-[#16803C]"><i data-lucide="check-circle" class="w-2.5 h-2.5"></i>Active</span>',
        'rejected' => '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FEF3F2] text-[#B42318]"><i data-lucide="x-circle" class="w-2.5 h-2.5"></i>Rejected</span>',
        'blocked'  => '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#F2F4F7] text-[#344054]"><i data-lucide="ban" class="w-2.5 h-2.5"></i>Blocked</span>',
        default    => '<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FFFAEB] text-[#B54708]"><i data-lucide="clock-3" class="w-2.5 h-2.5"></i>Pending</span>',
    };
}

// ─── Notifications ───────────────────────────────────────────────────────────

function notify_user(PDO $pdo, string $name, string $title, string $body, ?string $inquiry_id = null): void {
    $stmt = $pdo->prepare("SELECT id FROM accounts WHERE name=?");
    $stmt->execute([$name]);
    $account = $stmt->fetch();
    if (!$account) return; // team name with no account (e.g. "Project Team") — skip silently
    $pdo->prepare("INSERT INTO notifications (account_id,title,body,inquiry_id) VALUES (?,?,?,?)")
        ->execute([$account['id'], $title, $body, $inquiry_id]);
}

function load_notifications(PDO $pdo, int $account_id): array {
    $stmt = $pdo->prepare("SELECT id,title,body,is_read,inquiry_id,created_at FROM notifications WHERE account_id=? ORDER BY created_at DESC, id DESC LIMIT 50"); // time_label dropped; computed below
    $stmt->execute([$account_id]);
    $rows = $stmt->fetchAll();
    $now  = time();
    foreach ($rows as &$n) {
        $n['is_read'] = (bool)$n['is_read'];
        $diff = $now - strtotime($n['created_at']);
        if ($diff < 60)        $n['time_label'] = 'just now';
        elseif ($diff < 3600)  $n['time_label'] = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $n['time_label'] = floor($diff / 3600) . 'h ago';
        else                   $n['time_label'] = date('d M', strtotime($n['created_at']));
    }
    return $rows;
}

// ─── Due date + time → timestamp ─────────────────────────────────────────────

/**
 * "15 Aug 2026" + "14:30" → unix ts. Returns null for TBD / unparseable.
 * Steps store the time inline as "15 Aug 2026 · 03:00 PM" — strtotime chokes on
 * the separator, so strip it. A due with no time means end of that day.
 */
function due_ts(?string $date, ?string $time = null): ?int {
    $d = trim((string)$date);
    if ($d === '' || strcasecmp($d, 'TBD') === 0) return null;
    if (strpos($d, '·') !== false) {
        // Step rows carry the time inline: "01 Sep 2026 · 02:30 PM". A too-short column used to chop
        // that to "01 Sep 2026 · 02:30 ", and strtotime read the leftover as 02:30 AM — so a task due
        // this afternoon showed Overdue all day. A time missing its AM/PM can't be recovered, so
        // fall back to end of day rather than guessing the early half.
        [$d, $t] = array_map('trim', explode('·', $d, 2));
        $time = preg_match('/^\d{1,2}:\d{2}\s*[AP]M$/i', $t) ? $t : null;
    }
    $ts = strtotime($d . ' ' . ($time ?: '23:59'));
    return $ts === false ? null : $ts;
}

// ─── Closed / late ───────────────────────────────────────────────────────────

// Legacy stage/outcome closed lists (still used when project_status is absent on old rows).
const CLOSED_OUTCOMES = ['Payment Received','Inquiry Closed','Completed','Project Lost','Lost','Cancelled'];
const CLOSED_STAGES   = ['Payment Received','Project Closed','Proposal Lost','Closure','Cancelled'];

/** Canonical project status values (dashboard + inquiry UI). */
const PROJECT_STATUSES = ['Active', 'Hold', 'Closed', 'Invoiced'];
/** Statuses that count as closed for overdue/stats (not open work). */
const CLOSED_PROJECT_STATUSES = ['Closed', 'Invoiced'];

/**
 * Closed signal: project_status wins when set; otherwise legacy stage/outcome.
 * @param string|null $projectStatus Active|Hold|Closed|Invoiced
 */
function is_closed_inquiry(?string $stage, ?string $outcome, ?string $projectStatus = null): bool {
    if ($projectStatus !== null && $projectStatus !== '') {
        return in_array($projectStatus, CLOSED_PROJECT_STATUSES, true);
    }
    return in_array((string)$outcome, CLOSED_OUTCOMES, true)
        || in_array((string)$stage,   CLOSED_STAGES,   true);
}

function normalize_project_status(?string $status): string {
    $s = trim((string)$status);
    return in_array($s, PROJECT_STATUSES, true) ? $s : 'Active';
}

// Finishing an inquiry successfully requires its tasks to be finished too. Losing or cancelling
// one does not — abandoned work is not work anyone still owes, so those outcomes stay unblocked.
const COMPLETION_OUTCOMES = ['Payment Received','Inquiry Closed','Completed'];
const COMPLETION_STAGES   = ['Payment Received','Project Closed','Closure'];

function is_completing_inquiry(?string $stage, ?string $outcome): bool {
    return in_array((string)$outcome, COMPLETION_OUTCOMES, true)
        || in_array((string)$stage,   COMPLETION_STAGES,   true);
}

// A task still owes work until it reaches a terminal status. 'Completed' is the legacy spelling of
// 'Done' and still sits on older rows; 'Rejected' and 'Cancelled' are dead ends the assignee can no
// longer move. Matches the statuses the task UI already locks down.
const SETTLED_STEP_STATUSES = ['Done','Completed','Rejected','Cancelled'];

/** Instructions of the tasks still open on an inquiry; empty means nothing blocks completing it. */
function open_step_names(PDO $pdo, string $inquiryId): array {
    $ph = implode(',', array_fill(0, count(SETTLED_STEP_STATUSES), '?'));
    $st = $pdo->prepare("SELECT instruction FROM inquiry_steps WHERE inquiry_id=? AND status NOT IN ($ph) ORDER BY id");
    $st->execute(array_merge([$inquiryId], SETTLED_STEP_STATUSES));
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * True when work was *delivered after* its due moment. `$completedAt` is a DB TIMESTAMP
 * ('Y-m-d H:i:s'), or null while the work is still open — open work is overdue, not late.
 *
 * Overdue is a live state that vanishes the moment someone submits; late is the permanent
 * record of that miss, which is what the admin report has to count.
 */
function is_late(?string $completedAt, ?int $dueTs): bool {
    if ($dueTs === null || $completedAt === null || trim($completedAt) === '') return false;
    $ts = strtotime($completedAt);
    return $ts !== false && $ts > $dueTs;
}

/**
 * Internal-usage booking board: 12 × 2-hour slots covering 24 hours, starting at 10:00.
 * Returns [ ['start'=>'10:00','end'=>'12:00','label'=>'10:00 AM – 12:00 PM'], ... ]
 */
function inquiry_time_slots(): array {
    $slots = [];
    for ($i = 0; $i < 12; $i++) {
        $startMin = (10 * 60 + $i * 120) % (24 * 60);
        $endMin   = ($startMin + 120) % (24 * 60);
        $sh = intdiv($startMin, 60); $sm = $startMin % 60;
        $eh = intdiv($endMin, 60);   $em = $endMin % 60;
        $start = sprintf('%02d:%02d', $sh, $sm);
        $end   = sprintf('%02d:%02d', $eh, $em);
        $slots[] = [
            'start' => $start,
            'end'   => $end,
            'label' => date('g:i A', strtotime($start)) . ' – ' . date('g:i A', strtotime($end)),
        ];
    }
    return $slots;
}

function inquiry_slot_label(?string $slotStart): string {
    if (!$slotStart || !preg_match('/^\d{2}:\d{2}$/', $slotStart)) return '';
    foreach (inquiry_time_slots() as $s) {
        if ($s['start'] === $slotStart) return $s['label'];
    }
    return $slotStart;
}

function normalize_slot_date(?string $raw): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d', $ts) : null;
}

/** End time 'HH:MM' for a 2-hour slot start. */
function inquiry_slot_end(string $start): string {
    if (!preg_match('/^(\d{2}):(\d{2})$/', $start, $m)) return $start;
    $mins = ((int)$m[1] * 60 + (int)$m[2] + 120) % (24 * 60);
    return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
}

/** Display due string from slot: end of block; next calendar day if the slot wraps past midnight. */
function inquiry_slot_due_label(string $slotDate, string $slotStart): string {
    $end = inquiry_slot_end($slotStart);
    $day = $slotDate;
    if ($end <= $slotStart) {
        $day = date('Y-m-d', strtotime($slotDate.' +1 day'));
    }
    return date('d M Y', strtotime($day)).' · '.date('h:i A', strtotime($end));
}

/**
 * True if this day+start is already held by an inquiry or a workflow step.
 * Pass except inquiry/step ids when moving an existing booking.
 */
function slot_is_taken(PDO $pdo, string $slotDate, string $slotStart, ?string $exceptInqId = null, ?int $exceptStepId = null): ?string {
    $q1 = "SELECT id FROM inquiries WHERE slot_date=? AND slot_start=?";
    $a1 = [$slotDate, $slotStart];
    if ($exceptInqId) { $q1 .= " AND id<>?"; $a1[] = $exceptInqId; }
    $q1 .= " LIMIT 1";
    $st = $pdo->prepare($q1);
    $st->execute($a1);
    $id = $st->fetchColumn();
    if ($id) return (string)$id;

    try {
        $q2 = "SELECT inquiry_id FROM inquiry_steps WHERE slot_date=? AND slot_start=?";
        $a2 = [$slotDate, $slotStart];
        if ($exceptStepId) { $q2 .= " AND id<>?"; $a2[] = $exceptStepId; }
        $q2 .= " LIMIT 1";
        $st2 = $pdo->prepare($q2);
        $st2->execute($a2);
        $iid = $st2->fetchColumn();
        if ($iid) return (string)$iid;
    } catch (Exception $e) { /* column may not exist yet */ }

    return null;
}

// ─── Role view grants (HR-style: user A may view user B's data) ───────────────

function ensure_user_view_grants_table(PDO $pdo): void {
    static $ready = false;
    if ($ready) return;
    try {
        $pdo->query('SELECT 1 FROM user_view_grants LIMIT 1');
        $ready = true;
        return;
    } catch (Throwable $e) {
        /* table missing — create below */
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_view_grants (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        viewer_name  VARCHAR(100) NOT NULL,
        subject_name VARCHAR(100) NOT NULL,
        granted_by   VARCHAR(100) NULL,
        created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_viewer_subject (viewer_name, subject_name),
        INDEX idx_viewer (viewer_name),
        INDEX idx_subject (subject_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready = true;
}

/** Names whose inquiry/work data $viewerName is allowed to view (excluding self). */
function view_grant_subjects(PDO $pdo, string $viewerName): array {
    $viewerName = trim($viewerName);
    if ($viewerName === '') return [];
    try {
        ensure_user_view_grants_table($pdo);
        $st = $pdo->prepare(
            "SELECT subject_name FROM user_view_grants
             WHERE viewer_name=? AND subject_name<>?
             ORDER BY subject_name"
        );
        $st->execute([$viewerName, $viewerName]);
        return $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** All grants grouped by viewer_name → [subject_name, …] for admin UI. */
function load_view_grants_map(PDO $pdo): array {
    try {
        ensure_user_view_grants_table($pdo);
        $rows = $pdo->query(
            "SELECT viewer_name, subject_name FROM user_view_grants ORDER BY viewer_name, subject_name"
        )->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
    $map = [];
    foreach ($rows as $r) {
        $map[$r['viewer_name']][] = $r['subject_name'];
    }
    return $map;
}

/**
 * Replace the full subject list for one viewer.
 * $subjects = approved account names this viewer may inspect.
 */
function save_view_grants(PDO $pdo, string $viewerName, array $subjects, string $grantedBy = ''): void {
    $viewerName = trim($viewerName);
    if ($viewerName === '') throw new InvalidArgumentException('Viewer is required.');
    ensure_user_view_grants_table($pdo);

    $clean = [];
    foreach ($subjects as $s) {
        $s = trim((string)$s);
        if ($s === '' || strcasecmp($s, $viewerName) === 0) continue;
        $clean[$s] = true;
    }
    $list = array_keys($clean);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM user_view_grants WHERE viewer_name=?')->execute([$viewerName]);
        if ($list) {
            $ins = $pdo->prepare(
                'INSERT INTO user_view_grants (viewer_name, subject_name, granted_by) VALUES (?,?,?)'
            );
            foreach ($list as $subject) {
                $ins->execute([$viewerName, $subject, $grantedBy !== '' ? $grantedBy : null]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** True when $user may see inquiries belonging to $subjectName via admin role or a view grant. */
function can_view_user_data(PDO $pdo, array $user, string $subjectName): bool {
    if (in_array($user['role'] ?? '', ['Master Admin', 'Admin'], true)) return true;
    $viewer = trim((string)($user['name'] ?? ''));
    $subjectName = trim($subjectName);
    if ($viewer === '' || $subjectName === '') return false;
    if (strcasecmp($viewer, $subjectName) === 0) return true;
    return in_array($subjectName, view_grant_subjects($pdo, $viewer), true);
}

// ─── Load inquiries with steps + history ─────────────────────────────────────

/** Resolve the migration capability once per connection within a request. */
function workflow_inquiry_source(PDO $pdo): string {
    static $sources;
    $sources ??= new WeakMap();
    if (!isset($sources[$pdo])) {
        $available = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            && $pdo->query("SELECT 1 FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE()
                AND TABLE_NAME='workflow_inquiries'")->fetchColumn();
        $sources[$pdo] = $available ? 'workflow_inquiries' : 'inquiries';
    }
    return $sources[$pdo];
}

function load_inquiries(PDO $pdo, ?array $user = null): array {
    $source = workflow_inquiry_source($pdo);
    $adminRoles = ['Master Admin', 'Admin'];
    if ($user && !in_array($user['role'], $adminRoles, true)) {
        // Own work + any users this account is granted to view (HR-style)
        $n = $user['name'];
        $subjects = view_grant_subjects($pdo, $n);
        $names = array_values(array_unique(array_merge([$n], $subjects)));
        $ph = implode(',', array_fill(0, count($names), '?'));
        $stmt = $pdo->prepare("SELECT DISTINCT i.* FROM $source i
            LEFT JOIN inquiry_steps s ON s.inquiry_id=i.id
            WHERE i.created_by IN ($ph) OR i.current_owner IN ($ph)
               OR s.assigned_to IN ($ph) OR s.assigned_by IN ($ph)
            ORDER BY i.created_at DESC, i.id DESC");
        $stmt->execute(array_merge($names, $names, $names, $names));
        $inqs = $stmt->fetchAll();
    } else {
        $inqs = $pdo->query("SELECT * FROM $source ORDER BY created_at DESC, id DESC")->fetchAll();
    }

    if (empty($inqs)) return [];

    $ids  = array_column($inqs, 'id');
    $ph   = implode(',', array_fill(0, count($ids), '?'));

    try {
        $steps = $pdo->prepare("SELECT s.*, GROUP_CONCAT(a.filename ORDER BY a.id SEPARATOR '||') AS attachments
            FROM inquiry_steps s LEFT JOIN step_attachments a ON a.step_id = s.id
            WHERE s.inquiry_id IN ($ph) GROUP BY s.id ORDER BY s.id");
        $steps->execute($ids);
    } catch (Exception $e) {
        // step_attachments table missing — fall back to steps without attachments
        $steps = $pdo->prepare("SELECT s.*, NULL AS attachments FROM inquiry_steps s WHERE s.inquiry_id IN ($ph) ORDER BY s.id");
        $steps->execute($ids);
    }
    $now = time();

    // Closing an inquiry closes its tasks with it — a step left at "In Progress" on a won/lost
    // inquiry is not work anyone still owes, so it must never read as overdue.
    $closedIds = [];
    foreach ($inqs as $i) {
        if (is_closed_inquiry($i['stage'] ?? '', $i['outcome'] ?? '', $i['project_status'] ?? null)) {
            $closedIds[$i['id']] = true;
        }
    }

    $stepsBy = [];
    foreach ($steps->fetchAll() as $row) {
        $row['attachments'] = $row['attachments'] ? explode('||', $row['attachments']) : [];
        $dueTs = due_ts($row['due']);
        $row['overdue'] = ($dueTs !== null && $dueTs < $now
            && !in_array($row['status'], SETTLED_STEP_STATUSES, true)
            && !isset($closedIds[$row['inquiry_id']]));
        // Submitting late clears `overdue` — `late` keeps the miss on the record for the report.
        $row['late'] = is_late($row['completed_at'] ?? null, $dueTs);
        $stepsBy[$row['inquiry_id']][] = $row;
    }

    $attBy = [];
    try {
        $atts = $pdo->prepare("SELECT id, inquiry_id, filename, uploaded_by FROM inquiry_attachments WHERE inquiry_id IN ($ph) ORDER BY id");
        $atts->execute($ids);
        foreach ($atts->fetchAll() as $row) {
            $attBy[$row['inquiry_id']][] = $row;
        }
    } catch (Exception $e) { /* inquiry_attachments table not yet created — skip */ }

    foreach ($inqs as &$inq) {
        $inq['is_new'] = (bool)$inq['is_new'];
        $inq['project_status'] = normalize_project_status($inq['project_status'] ?? null);
        $dueTs = due_ts($inq['due_date'], $inq['due_time'] ?? null);
        // overdue computed here — not stored in DB
        $inq['overdue'] = ($dueTs !== null && $dueTs < $now && !isset($closedIds[$inq['id']]));
        $inq['late']    = is_late($inq['closed_at'] ?? null, $dueTs);
        $inq['steps']       = $stepsBy[$inq['id']] ?? [];
        $inq['history']     = []; // lazy-loaded on-demand via api/inquiry.php?action=load_history
        $inq['attachments'] = $attBy[$inq['id']] ?? [];
    }

    return $inqs;
}

/** True if the user may see/mutate this inquiry (admin, creator, owner, step party, or view-grant). */
function can_access_inquiry(PDO $pdo, string $id, array $user): bool {
    if ($id === '') return false;
    if (in_array($user['role'] ?? '', ['Master Admin', 'Admin'], true)) return true;
    $n = $user['name'] ?? '';
    if ($n === '') return false;
    $subjects = view_grant_subjects($pdo, $n);
    $names = array_values(array_unique(array_merge([$n], $subjects)));
    $ph = implode(',', array_fill(0, count($names), '?'));
    $stmt = $pdo->prepare("SELECT 1 FROM inquiries i
        LEFT JOIN inquiry_steps s ON s.inquiry_id = i.id
        WHERE i.id = ? AND (
            i.created_by IN ($ph) OR i.current_owner IN ($ph)
            OR s.assigned_to IN ($ph) OR s.assigned_by IN ($ph)
        )
        LIMIT 1");
    $stmt->execute(array_merge([$id], $names, $names, $names, $names));
    return (bool)$stmt->fetchColumn();
}

// ─── Load accounts ────────────────────────────────────────────────────────────

function load_accounts(PDO $pdo): array {
    // Keep this column list in sync with accounts_list() in api/accounts.php — if only one of the
    // two selects a field, it appears after a save and vanishes on reload.
    return $pdo->query("SELECT id,name,email,role,role_description,status,requested_at FROM accounts ORDER BY id")->fetchAll();
}

// ─── Next inquiry ID ─────────────────────────────────────────────────────────

function next_inquiry_id(PDO $pdo): string {
    // Re-query inside the insert transaction to minimise race window
    $max = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX(id,'-',-1) AS UNSIGNED)) FROM inquiries")->fetchColumn();
    // Year comes from the clock, not a literal — the sequence itself stays continuous across the
    // year boundary (…SP-2026-041 → SP-2027-042), so an ID is never reused and stays sortable.
    return 'SP-' . date('Y') . '-' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
}

/**
 * Last 4 digits of the inquiry sequence for compact UI (SP-2026-041 → 0041).
 * Full id stays the source of truth in the database and APIs.
 */
function short_inquiry_id(?string $id): string {
    $id = trim((string)$id);
    if ($id === '') return '';
    $parts = explode('-', $id);
    $last  = (string)end($parts);
    $digits = preg_replace('/\D/', '', $last) ?? '';
    if ($digits === '') return $id;
    return strlen($digits) >= 4 ? substr($digits, -4) : str_pad($digits, 4, '0', STR_PAD_LEFT);
}

/**
 * Resolve a typed inquiry reference to the canonical id.
 * Accepts full ids (SP-2026-041), short digits (041 / 0041), or trailing segments (2026-041).
 * Returns null when nothing matches, or the string 'ambiguous' when more than one row matches.
 */
function resolve_inquiry_id(PDO $pdo, string $raw): ?string {
    $raw = trim($raw);
    if ($raw === '') return null;

    $exact = $pdo->prepare('SELECT id FROM inquiries WHERE id=? LIMIT 1');
    $exact->execute([$raw]);
    $hit = $exact->fetchColumn();
    if ($hit) return (string)$hit;

    if (preg_match('/^IT-([0-9]{6,})$/iD', $raw, $code)
        && workflow_inquiry_source($pdo) === 'workflow_inquiries') {
        $task = $pdo->prepare('SELECT legacy_inquiry_id FROM internal_tasks WHERE id=?');
        $task->execute([$code[1]]);
        $legacyId = $task->fetchColumn();
        return $legacyId === false ? null : (string)$legacyId;
    }

    // Case-insensitive exact (typed sp-2026-041)
    $ci = $pdo->prepare('SELECT id FROM inquiries WHERE LOWER(id)=LOWER(?) LIMIT 1');
    $ci->execute([$raw]);
    $hit = $ci->fetchColumn();
    if ($hit) return (string)$hit;

    // Digits-only / short display id → match last hyphen segment (portable; no MySQL-only SQL)
    if (preg_match('/^\d{1,6}$/', $raw)) {
        $n = (int)$raw;
        $pads = array_unique([
            (string)$n,
            str_pad((string)$n, 3, '0', STR_PAD_LEFT),
            str_pad((string)$n, 4, '0', STR_PAD_LEFT),
        ]);
        $found = [];
        foreach ($pads as $p) {
            $q = $pdo->prepare('SELECT id FROM inquiries WHERE id LIKE ?');
            $q->execute(['%-' . $p]);
            foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $cand) {
                $parts = explode('-', (string)$cand);
                if ((int)end($parts) === $n) $found[(string)$cand] = true;
            }
        }
        $rows = array_keys($found);
        rsort($rows); // newest-looking ids first (SP-2026-… before SP-2025-…)
        if (count($rows) === 1) return (string)$rows[0];
        if (count($rows) > 1) return 'ambiguous';
        return null;
    }

    // Trailing segment like 2026-041
    if (preg_match('/^\d{4}-\d{1,6}$/', $raw)) {
        $q = $pdo->prepare('SELECT id FROM inquiries WHERE id LIKE ? ORDER BY id DESC LIMIT 2');
        $q->execute(['%-' . $raw]);
        $rows = $q->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) === 1) return (string)$rows[0];
        if (count($rows) > 1) return 'ambiguous';
        return null;
    }

    // Soft prefix / contains (SP-2026-04…)
    $q = $pdo->prepare('SELECT id FROM inquiries WHERE id LIKE ? ORDER BY id DESC LIMIT 2');
    $q->execute(['%' . $raw . '%']);
    $rows = $q->fetchAll(PDO::FETCH_COLUMN);
    if (count($rows) === 1) return (string)$rows[0];
    if (count($rows) > 1) return 'ambiguous';
    return null;
}

// ─── Leave notice window ──────────────────────────────────────────────────────
// Casual Leave / WFH / Sick Leave need ≥12 hours before the leave start (00:00 IST).
// Inside that window the form offers only Emergency Leave. Admin still must approve
// before any request counts toward taken leave (see summary_for in api/leave.php).

const LEAVE_ADVANCE_TYPES = ['Casual Leave', 'WFH', 'Sick Leave'];
const LEAVE_SHORT_TYPES   = ['Emergency Leave'];
const LEAVE_ALL_TYPES     = ['Casual Leave', 'WFH', 'Sick Leave', 'Emergency Leave'];

const LEAVE_NOTICE_SECONDS = 12 * 3600;

/** Inclusive Monday–Saturday count. Each complete week contains one Sunday. */
function leave_working_days(string $start, string $end): int {
    $a = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
    $b = DateTimeImmutable::createFromFormat('!Y-m-d', $end);
    if (!$a || !$b || $a->format('Y-m-d') !== $start || $b->format('Y-m-d') !== $end || $b < $a) {
        return 0;
    }
    $span = $a->diff($b)->days + 1;
    $sundays = intdiv($span + (int)$a->format('N') - 1, 7);
    return $span - $sundays;
}

/** Cap old calendar-day totals without charging twice or increasing half days. */
function leave_counted_days(array $row): float {
    return min((float)$row['days'], leave_working_days($row['start_date'], $row['end_date']));
}

/** True when leave start (midnight IST) is at least LEAVE_NOTICE_SECONDS from $now. */
function leave_has_notice(string $startDate, ?int $now = null): bool {
    $now = $now ?? time();
    $startTs = strtotime($startDate . ' 00:00:00');
    if ($startTs === false) return false;
    return ($startTs - $now) >= LEAVE_NOTICE_SECONDS;
}

/** Types the Request Leave dropdown may show for a given start date. */
function leave_types_for_start(string $startDate, ?int $now = null): array {
    return leave_has_notice($startDate, $now) ? LEAVE_ADVANCE_TYPES : LEAVE_SHORT_TYPES;
}

/** Server-side guard mirroring the dropdown. */
function leave_type_allowed(string $type, string $startDate, ?int $now = null): bool {
    return in_array($type, leave_types_for_start($startDate, $now), true);
}

// ─── Delete an inquiry and everything hanging off it ──────────────────────────

/**
 * Removes an inquiry's attachment files from disk, then its child rows, then the inquiry.
 * $root is the project root (the directory holding /uploads).
 * Used by admin tools, manage-user.php, and api/inquiry.php delete_inquiry.
 */
function delete_inquiry_cascade(PDO $pdo, string $id, string $root): void {
    $atts = $pdo->prepare("SELECT filename FROM inquiry_attachments WHERE inquiry_id=?");
    $atts->execute([$id]);
    foreach ($atts->fetchAll() as $a) {
        $p = $root.'/uploads/inq/'.$id.'/'.$a['filename'];
        if (file_exists($p)) unlink($p);
    }
    @rmdir($root.'/uploads/inq/'.$id);

    $steps = $pdo->prepare("SELECT id FROM inquiry_steps WHERE inquiry_id=?");
    $steps->execute([$id]);
    $stepIds = [];
    foreach ($steps->fetchAll() as $s) {
        $stepIds[] = (int)$s['id'];
        $sa = $pdo->prepare("SELECT filename FROM step_attachments WHERE step_id=?");
        $sa->execute([$s['id']]);
        foreach ($sa->fetchAll() as $f) {
            $p = $root.'/uploads/'.$s['id'].'/'.$f['filename'];
            if (file_exists($p)) unlink($p);
        }
        @rmdir($root.'/uploads/'.$s['id']);
    }

    $pdo->prepare("DELETE FROM notifications       WHERE inquiry_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM follow_ups          WHERE inquiry_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM inquiry_attachments WHERE inquiry_id=?")->execute([$id]);
    if ($stepIds) {
        $in = implode(',', array_fill(0, count($stepIds), '?'));
        $pdo->prepare("DELETE FROM step_attachments WHERE step_id IN ($in)")->execute($stepIds);
    }
    $pdo->prepare("DELETE FROM inquiry_steps       WHERE inquiry_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM stage_history       WHERE inquiry_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM inquiries           WHERE id=?")->execute([$id]);
}

/**
 * Mark an inquiry closed so it leaves overdue lists (same signal as Closure in the app).
 * Writes a stage_history row when possible.
 */
function clear_inquiry_overdue(PDO $pdo, string $id, string $byUser = 'Admin'): void {
    // Bind closed_at from PHP so MySQL and SQLite test stubs both work.
    $now = date('Y-m-d H:i:s');
    try {
        $pdo->prepare(
            "UPDATE inquiries SET stage='Closure', outcome='Inquiry Closed', project_status='Closed',
             closed_at=COALESCE(closed_at, ?) WHERE id=?"
        )->execute([$now, $id]);
    } catch (Throwable $e) {
        $pdo->prepare(
            "UPDATE inquiries SET stage='Closure', outcome='Inquiry Closed',
             closed_at=COALESCE(closed_at, ?) WHERE id=?"
        )->execute([$now, $id]);
    }
    try {
        $pdo->prepare(
            "INSERT INTO stage_history (inquiry_id,stage,outcome,by_user,date,remark)
             VALUES (?,?,?,?,?,?)"
        )->execute([
            $id, 'Closure', 'Inquiry Closed', $byUser,
            date('d M Y · H:i'), 'Cleared overdue via admin tools',
        ]);
    } catch (Throwable $e) {
        /* history table optional mid-migrate */
    }
}

/**
 * Validate one entry of a multi-file $_FILES upload. Returns the sanitised
 * filename to save as, or null if the file should be skipped.
 * Shared by api/upload.php (inquiry/step attachments) and api/resources.php.
 */
function sp_upload_ok(array $files, int $i, array $allowed, int $maxBytes): ?string {
    $tmp  = $files['tmp_name'][$i] ?? '';
    $name = $files['name'][$i] ?? '';
    $err  = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
    $size = (int)($files['size'][$i] ?? 0);
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) return null;
    if ($size <= 0 || $size > $maxBytes) return null;
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;
    // MIME sniff when available — reject obvious mismatch for common types
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? finfo_file($fi, $tmp) : '';
        if ($fi) finfo_close($fi);
        $bad = ['text/html', 'application/x-httpd-php', 'application/x-php', 'text/x-php'];
        if ($mime && in_array($mime, $bad, true)) return null;
    }
    $stem = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo(basename($name), PATHINFO_FILENAME));
    return $stem.'.'.$ext;
}


/**
 * php.ini shorthand ("40M", "512K", "2G") → bytes.
 * Used to tell the user the real attachment limit instead of letting PHP
 * silently drop an oversized request.
 */
function sp_ini_bytes(string $key): int {
    $raw = trim((string)ini_get($key));
    if ($raw === '') return PHP_INT_MAX;          // unset/unlimited
    $n = (int)$raw;
    if ($n <= 0) return PHP_INT_MAX;              // "-1" = unlimited
    switch (strtolower(substr($raw, -1))) {
        case 'g': return $n * 1024 * 1024 * 1024;
        case 'm': return $n * 1024 * 1024;
        case 'k': return $n * 1024;
        default:  return $n;
    }
}
