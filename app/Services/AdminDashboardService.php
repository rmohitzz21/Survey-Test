<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\AdminDashboardPolicy;
use App\Repositories\AdminDashboardRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

final class AdminDashboardService
{
    private AdminDashboardPolicy $policy;
    private AdminDashboardRepository $repo;

    public function __construct(PDO $pdo, ?AdminDashboardPolicy $policy = null, ?AdminDashboardRepository $repo = null)
    {
        $this->policy = $policy ?? new AdminDashboardPolicy();
        $this->repo   = $repo ?? new AdminDashboardRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    public function snapshot(array $user): ServiceResult
    {
        if (!$this->policy->canView($user)) {
            return ServiceResult::fail('Access denied', 403);
        }

        try {
            $all = $this->repo->allInquiriesLite();
        } catch (Throwable $e) {
            return ServiceResult::fail('Could not load dashboard', 500);
        }

        $openCount = 0;
        $overdueCount = 0;
        $closedCount = 0;
        $overdueList = [];
        $byOwner = [];
        $recentList = array_slice($all, 0, 12);

        foreach ($all as $r) {
            $owner = trim((string)($r['current_owner'] ?? '')) ?: 'Unassigned';
            if (!isset($byOwner[$owner])) {
                $byOwner[$owner] = ['open' => 0, 'overdue' => 0, 'closed' => 0];
            }
            if (is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? '', $r['project_status'] ?? null)) {
                $closedCount++;
                $byOwner[$owner]['closed']++;
                continue;
            }
            $openCount++;
            $byOwner[$owner]['open']++;
            $dueTs = due_ts($r['due_date'] ?? null, $r['due_time'] ?? null);
            if ($dueTs !== null && $dueTs < time()) {
                $overdueCount++;
                $byOwner[$owner]['overdue']++;
                $overdueList[] = [
                    'id' => $r['id'],
                    'short' => short_inquiry_id($r['id']),
                    'client' => $r['client'] ?? '',
                    'company' => $r['company'] ?? '',
                    'due_date' => $r['due_date'] ?? '',
                    'due_time' => $r['due_time'] ?? '',
                    'current_owner' => $r['current_owner'] ?? '',
                    'email_subject' => $r['email_subject'] ?? '',
                    'due_ts' => $dueTs,
                ];
            }
        }
        usort($overdueList, static fn($a, $b) => ($a['due_ts'] ?? 0) <=> ($b['due_ts'] ?? 0));
        $overdueList = array_slice($overdueList, 0, 15);

        $grantsMap = $this->repo->viewGrantsMap();
        $grantViewers = count(array_filter($grantsMap, static fn($s) => !empty($s)));
        $staffCount = $this->repo->approvedStaffCount();

        $ownerRows = [];
        foreach ($byOwner as $name => $c) {
            $ownerRows[] = [
                'name' => $name,
                'open' => $c['open'],
                'overdue' => $c['overdue'],
                'closed' => $c['closed'],
                'total' => $c['open'] + $c['closed'],
            ];
        }
        usort($ownerRows, static fn($a, $b) => $b['overdue'] <=> $a['overdue'] ?: $b['open'] <=> $a['open']);

        $recentOut = array_map(static function ($r) {
            return [
                'id' => $r['id'],
                'short' => short_inquiry_id($r['id']),
                'client' => $r['client'] ?? '',
                'stage' => $r['stage'] ?? '',
                'outcome' => $r['outcome'] ?? '',
                'email_subject' => $r['email_subject'] ?? '',
                'created_at' => $r['created_at'] ?? '',
                'project_status' => normalize_project_status($r['project_status'] ?? null),
                'closed' => is_closed_inquiry($r['stage'] ?? '', $r['outcome'] ?? '', $r['project_status'] ?? null),
            ];
        }, $recentList);

        return ServiceResult::success([
            'open' => $openCount,
            'overdue' => $overdueCount,
            'closed' => $closedCount,
            'total' => $openCount + $closedCount,
            'staff' => $staffCount,
            'grant_viewers' => $grantViewers,
            'overdue_list' => $overdueList,
            'recent' => $recentOut,
            'by_owner' => array_slice($ownerRows, 0, 10),
            'generated_at' => date('c'),
            'server_time' => date('Y-m-d H:i:s'),
        ]);
    }
}
