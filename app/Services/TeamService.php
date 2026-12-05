<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\TeamPolicy;
use App\Repositories\TeamRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

final class TeamService
{
    public const STATUSES = ['Pending', 'In Progress', 'Done'];

    private TeamPolicy $policy;
    private TeamRepository $repo;

    public function __construct(PDO $pdo, ?TeamPolicy $policy = null, ?TeamRepository $repo = null)
    {
        $this->policy = $policy ?? new TeamPolicy();
        $this->repo   = $repo ?? new TeamRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            if (!$this->policy->canUse($user)) {
                return ServiceResult::fail('Teams are not available for client accounts.', 403);
            }

            switch ($action) {
                case 'list':
                    $this->repo->ensureSchema();
                    return $this->list($user);
                case 'save_team':
                    return $this->saveTeam($user, $body);
                case 'delete_team':
                    return $this->deleteTeam($user, (int)($body['id'] ?? 0));
                case 'set_members':
                    return $this->setMembers($user, $body);
                case 'assign_task':
                    return $this->assignTask($user, $body);
                case 'task_status':
                    return $this->taskStatus($user, $body);
                case 'delete_task':
                    return $this->deleteTask($user, (int)($body['id'] ?? 0));
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Throwable $e) {
            $this->repo->rollBackQuiet();
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    private function visibleTeam(int $id, array $user): ?array
    {
        $team = $this->repo->findTeamWithLead($id);
        if (!$team) {
            return null;
        }
        $uid = (int)$user['id'];
        if ($this->policy->isAdmin($user) || (int)$team['lead_id'] === $uid) {
            return $team;
        }
        return $this->repo->isMember($id, $uid) ? $team : null;
    }

    public function list(array $user): ServiceResult
    {
        $uid = (int)$user['id'];
        $teams = $this->policy->isAdmin($user)
            ? $this->repo->listAllTeams()
            : $this->repo->listTeamsForUser($uid);

        $ids = array_map('intval', array_column($teams, 'id'));
        $members = $this->repo->membersByTeamIds($ids);
        $tasks = $this->repo->tasksByTeamIds($ids);

        foreach ($teams as &$t) {
            $t['id']         = (int)$t['id'];
            $t['lead_id']    = (int)$t['lead_id'];
            $t['members']    = $members[$t['id']] ?? [];
            $t['tasks']      = $tasks[$t['id']] ?? [];
            $t['can_manage'] = $this->policy->isAdmin($user) || $t['lead_id'] === $uid;
        }
        unset($t);

        return ServiceResult::successFlat([
            'teams'    => $teams,
            'statuses' => self::STATUSES,
        ]);
    }

    /** @param array<string,mixed> $body */
    public function saveTeam(array $user, array $body): ServiceResult
    {
        $id   = (int)($body['id'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));
        $desc = trim((string)($body['description'] ?? ''));
        if ($name === '') {
            return ServiceResult::fail('Please give the team a name.', 400);
        }

        $this->repo->ensureSchema();

        if ($id === 0) {
            $newId = $this->repo->createTeam(
                mb_substr($name, 0, 100),
                mb_substr($desc, 0, 2000),
                (int)$user['id']
            );
            return ServiceResult::successFlat(['id' => $newId]);
        }

        $team = $this->visibleTeam($id, $user);
        if (!$this->policy->canManage($team, $user)) {
            return ServiceResult::fail('Only the team lead or an Admin can edit this team.', 403);
        }
        $this->repo->updateTeam($id, mb_substr($name, 0, 100), mb_substr($desc, 0, 2000));
        return ServiceResult::successFlat(['id' => $id]);
    }

    public function deleteTeam(array $user, int $id): ServiceResult
    {
        $this->repo->ensureSchema();
        $team = $this->visibleTeam($id, $user);
        if (!$this->policy->canManage($team, $user)) {
            return ServiceResult::fail('Only the team lead or an Admin can delete this team.', 403);
        }
        $this->repo->deleteTeam($id);
        return ServiceResult::success();
    }

    /** @param array<string,mixed> $body */
    public function setMembers(array $user, array $body): ServiceResult
    {
        $this->repo->ensureSchema();
        $id   = (int)($body['id'] ?? 0);
        $team = $this->visibleTeam($id, $user);
        if (!$this->policy->canManage($team, $user)) {
            return ServiceResult::fail('Only the team lead or an Admin can change the members.', 403);
        }

        $wanted = array_map('intval', (array)($body['members'] ?? []));
        $wanted[] = (int)$team['lead_id'];
        $wanted = array_values(array_unique(array_filter($wanted)));
        $keep = $this->repo->filterApprovedStaffIds($wanted);

        $had = $this->repo->memberIds($id);
        $dropped = array_diff($had, $keep);
        if ($dropped && $this->repo->countOpenTasksForAssignees($id, array_values($dropped)) > 0) {
            return ServiceResult::fail('That member still has open tasks. Finish or reassign them first.', 400);
        }

        $this->repo->replaceMembers($id, $keep);

        foreach (array_diff($keep, $had) as $accountId) {
            if ($name = $this->repo->nameOf($accountId)) {
                notify_user(
                    $this->repo->pdo(),
                    $name,
                    'Added to a team',
                    $user['name'] . ' added you to ' . $team['name'] . '.'
                );
            }
        }
        return ServiceResult::success();
    }

    /** @param array<string,mixed> $body */
    public function assignTask(array $user, array $body): ServiceResult
    {
        $teamId = (int)($body['teamId'] ?? 0);
        $to    = (int)($body['assignedTo'] ?? 0);
        $title = trim((string)($body['title'] ?? ''));
        if ($title === '') {
            return ServiceResult::fail('Please write what the task is.', 400);
        }

        $this->repo->ensureSchema();
        $team = $this->visibleTeam($teamId, $user);
        if (!$this->policy->canManage($team, $user)) {
            return ServiceResult::fail('Only the team lead or an Admin can assign tasks.', 403);
        }
        if (!$this->repo->isMember($teamId, $to)) {
            return ServiceResult::fail('Pick someone who is in this team.', 400);
        }

        $taskId = $this->repo->insertTask(
            $teamId,
            $to,
            (string)$user['name'],
            mb_substr($title, 0, 200),
            mb_substr(trim((string)($body['requirement'] ?? '')), 0, 4000),
            $this->dueText($body['due'] ?? '', $body['dueTime'] ?? '')
        );

        if ($name = $this->repo->nameOf($to)) {
            notify_user(
                $this->repo->pdo(),
                $name,
                'New team task — ' . $team['name'],
                $user['name'] . ' assigned: ' . $title
            );
        }
        return ServiceResult::successFlat(['id' => $taskId]);
    }

    /** @param array<string,mixed> $body */
    public function taskStatus(array $user, array $body): ServiceResult
    {
        $this->repo->ensureSchema();
        $task = $this->repo->findTask((int)($body['id'] ?? 0));
        if (!$task) {
            return ServiceResult::fail('Task not found.', 404);
        }
        $team = $this->visibleTeam((int)$task['team_id'], $user);
        if (!$this->policy->canUpdateTask($team, $task, $user)) {
            return ServiceResult::fail('This task is not yours to update.', 403);
        }

        $status = $body['status'] ?? $task['status'];
        if (!in_array($status, self::STATUSES, true)) {
            return ServiceResult::fail('Invalid status.', 400);
        }

        $done   = $status === 'Done';
        $remark = array_key_exists('remark', $body)
            ? mb_substr(trim((string)$body['remark']), 0, 4000)
            : $task['remark'];
        $stamp = $done ? ($task['completed_at'] ?: date('Y-m-d H:i:s')) : null;
        $this->repo->updateTask((int)$task['id'], $status, $remark, $stamp);

        if ($done && $task['status'] !== 'Done') {
            notify_user(
                $this->repo->pdo(),
                $task['assigned_by'],
                'Team task completed',
                $user['name'] . ' marked "' . $task['title'] . '" as done.'
            );
        }
        return ServiceResult::success();
    }

    public function deleteTask(array $user, int $id): ServiceResult
    {
        $this->repo->ensureSchema();
        $task = $this->repo->findTask($id);
        if (!$task) {
            return ServiceResult::fail('Task not found.', 404);
        }
        if (!$this->policy->canManage($this->visibleTeam((int)$task['team_id'], $user), $user)) {
            return ServiceResult::fail('Only the team lead or an Admin can remove a task.', 403);
        }
        $this->repo->deleteTask((int)$task['id']);
        return ServiceResult::success();
    }

    /** @param mixed $date @param mixed $time */
    private function dueText($date, $time): string
    {
        $date = trim((string)$date);
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return 'TBD';
        }
        $time = $time ? (string)$time : '';
        return date('d M Y', strtotime($date)) . ($time !== '' ? ' · ' . date('h:i A', strtotime($time)) : '');
    }
}
