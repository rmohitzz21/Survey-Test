<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\LeavePolicy;
use App\Repositories\LeaveRepository;
use App\Support\ServiceResult;
use DateTime;
use PDO;
use Throwable;

/**
 * Leave application service (Phase 9).
 */
final class LeaveService
{
    public const ENTITLEMENT = 18;

    private LeavePolicy $policy;
    private LeaveRepository $repo;

    public function __construct(PDO $pdo, ?LeavePolicy $policy = null, ?LeaveRepository $repo = null)
    {
        $this->policy = $policy ?? new LeavePolicy();
        $this->repo   = $repo ?? new LeaveRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** Canonical leave types (kept here so a missing global const cannot blank the Leave page). */
    private const ADVANCE_TYPES = ['Casual Leave', 'WFH', 'Sick Leave'];
    private const SHORT_TYPES   = ['Emergency Leave'];
    private const ALL_TYPES     = ['Casual Leave', 'WFH', 'Sick Leave', 'Emergency Leave'];
    private const NOTICE_SECONDS = 12 * 3600;

    /** Filter / history list — includes legacy Half Day. */
    public static function filterTypes(): array
    {
        return array_values(array_unique(array_merge(self::ALL_TYPES, ['Half Day'])));
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            switch ($action) {
                case 'list':
                    return $this->list($user);
                case 'request':
                    return $this->request($user, $body);
                case 'decide':
                    return $this->decide($user, $body);
                case 'cancel':
                    return $this->cancel($user, (int)($body['id'] ?? 0));
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Throwable $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function list(array $user): ServiceResult
    {
        $this->repo->ensureSchema();
        $uid  = (int)($user['id'] ?? 0);
        $year = (int)date('Y');
        $summary = $this->repo->summaryFor($uid, $year, self::ENTITLEMENT);

        if ($this->policy->canListAll($user)) {
            $rows = $this->repo->listAll();
            $pendingCount = $this->repo->pendingCount();
        } else {
            $rows = $this->repo->listForAccount($uid);
            $pendingCount = 0;
        }

        return ServiceResult::successFlat([
            'summary'          => $summary,
            'data'             => $rows,
            'pendingCount'     => $pendingCount,
            'types'            => self::filterTypes(),
            'advanceTypes'     => self::ADVANCE_TYPES,
            'shortNoticeTypes' => self::SHORT_TYPES,
            'noticeHours'      => (int)(self::NOTICE_SECONDS / 3600),
        ]);
    }

    /** @param array<string,mixed> $body */
    public function request(array $user, array $body): ServiceResult
    {
        $blocked = $this->policy->clientBlockedMessage($user);
        if ($blocked !== null) {
            return ServiceResult::fail($blocked, 403);
        }
        if (!$this->policy->canRequest($user)) {
            return ServiceResult::fail('Unauthorised.', 403);
        }

        $uid    = (int)$user['id'];
        $type   = trim((string)($body['leaveType'] ?? 'Casual Leave'));
        $start  = (string)($body['startDate'] ?? '');
        $end    = (string)($body['endDate'] ?? '');
        $reason = trim((string)($body['reason'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return ServiceResult::fail('Start and end dates are required.', 400);
        }
        if ($reason === '') {
            return ServiceResult::fail('Please add a reason for this leave.', 400);
        }
        if ($start < date('Y-m-d')) {
            return ServiceResult::fail('Leave cannot start in the past.', 400);
        }
        if (!leave_type_allowed($type, $start)) {
            $allowed = leave_types_for_start($start);
            $hint = leave_has_notice($start)
                ? 'Casual Leave, WFH and Sick Leave need at least 12 hours notice.'
                : 'Less than 12 hours notice — only Emergency Leave can be requested.';
            return ServiceResult::fail($hint . ' Allowed: ' . implode(', ', $allowed) . '.', 400);
        }

        $days = $this->daysBetween($start, $end);
        if ($days < 1) {
            return ServiceResult::fail('End date cannot be before start date.', 400);
        }

        $this->repo->ensureSchema();

        if ($this->repo->hasOverlap($uid, $start, $end)) {
            return ServiceResult::fail('Those dates overlap an existing leave request.', 400);
        }

        $sum = $this->repo->summaryFor($uid, (int)substr($start, 0, 4), self::ENTITLEMENT);
        if ($days > $sum['remaining']) {
            $rem = $sum['remaining'];
            return ServiceResult::fail(
                'Not enough remaining leave (' . $rem . ' day' . ($rem == 1 ? '' : 's') . ' left).',
                400
            );
        }

        $leaveId = $this->repo->insert($uid, $type, $start, $end, (float)$days, $reason);

        $label = $start === $end
            ? date('d M Y', strtotime($start))
            : date('d M Y', strtotime($start)) . ' – ' . date('d M Y', strtotime($end));
        $dayTxt = $days . ' day' . ($days == 1 ? '' : 's');
        $pdo = $this->repo->pdo();
        foreach ($this->repo->approvedAdminNames((string)$user['name']) as $adminName) {
            notify_user($pdo, $adminName, 'Leave request — ' . $user['name'], $user['name'] . ' requested ' . $type . ' (' . $dayTxt . ', ' . $label . ').');
        }

        return ServiceResult::successFlat(['id' => $leaveId]);
    }

    /** @param array<string,mixed> $body */
    public function decide(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canDecide($user)) {
            return ServiceResult::fail('Only an Admin can approve leave.', 403);
        }
        $this->repo->ensureSchema();
        $id     = (int)($body['id'] ?? 0);
        $status = (string)($body['status'] ?? '');
        $note   = trim((string)($body['note'] ?? ''));
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return ServiceResult::fail('Invalid decision.', 400);
        }

        $row = $this->repo->findWithName($id);
        if (!$row) {
            return ServiceResult::fail('Request not found.', 404);
        }
        if ($row['status'] !== 'pending') {
            return ServiceResult::fail('This request is no longer pending.', 400);
        }

        $this->repo->decide($id, $status, (string)$user['name'], $note !== '' ? $note : null);

        $label = $row['start_date'] === $row['end_date']
            ? date('d M Y', strtotime($row['start_date']))
            : date('d M Y', strtotime($row['start_date'])) . ' – ' . date('d M Y', strtotime($row['end_date']));
        $title = $status === 'approved' ? 'Leave approved' : 'Leave declined';
        $nbody = $status === 'approved'
            ? 'Your leave for ' . $label . ' (' . $row['days'] . ' day' . ((int)$row['days'] === 1 ? '' : 's') . ') has been approved.'
            : 'Your leave for ' . $label . ' was not approved.' . ($note !== '' ? ' ' . $note : '');
        notify_user($this->repo->pdo(), $row['name'], $title, $nbody);

        return ServiceResult::success();
    }

    public function cancel(array $user, int $id): ServiceResult
    {
        $this->repo->ensureSchema();
        $row = $this->repo->findAccountStatus($id);
        if (!$row) {
            return ServiceResult::fail('Request not found.', 404);
        }
        if (!$this->policy->canCancel($user, $row)) {
            return ServiceResult::fail('You can only cancel your own request.', 403);
        }
        if ($row['status'] !== 'pending') {
            return ServiceResult::fail('Only pending requests can be cancelled.', 400);
        }
        $this->repo->cancel($id);
        return ServiceResult::success();
    }

    private function daysBetween(string $start, string $end): int
    {
        $a = new DateTime($start);
        $b = new DateTime($end);
        if ($b < $a) {
            return 0;
        }
        return (int)$a->diff($b)->days + 1;
    }
}
