<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TeamRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function ensureSchema(): void
    {
        \App\Support\SchemaGuard::once(self::class, $this->pdo, function (): void {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS teams (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                name        VARCHAR(100) NOT NULL,
                description TEXT         NULL,
                lead_id     INT          NOT NULL,
                created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (lead_id) REFERENCES accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS team_members (
                team_id    INT NOT NULL,
                account_id INT NOT NULL,
                PRIMARY KEY (team_id, account_id),
                FOREIGN KEY (team_id)    REFERENCES teams(id)    ON DELETE CASCADE,
                FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS team_tasks (
                id           INT AUTO_INCREMENT PRIMARY KEY,
                team_id      INT          NOT NULL,
                assigned_to  INT          NOT NULL,
                assigned_by  VARCHAR(100) NOT NULL,
                title        VARCHAR(200) NOT NULL,
                requirement  TEXT         NULL,
                status       VARCHAR(30)  NOT NULL DEFAULT 'Pending',
                remark       TEXT         NULL,
                due          VARCHAR(32)  NOT NULL DEFAULT 'TBD',
                completed_at TIMESTAMP    NULL,
                created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (team_id)     REFERENCES teams(id)    ON DELETE CASCADE,
                FOREIGN KEY (assigned_to) REFERENCES accounts(id) ON DELETE CASCADE,
                INDEX idx_tt_assignee (assigned_to, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        });
    }

    public function findTeamWithLead(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, a.name AS lead_name FROM teams t JOIN accounts a ON a.id = t.lead_id WHERE t.id = ?'
        );
        $stmt->execute([$id]);
        $team = $stmt->fetch(PDO::FETCH_ASSOC);
        return $team ?: null;
    }

    public function isMember(int $teamId, int $accountId): bool
    {
        $m = $this->pdo->prepare('SELECT 1 FROM team_members WHERE team_id=? AND account_id=?');
        $m->execute([$teamId, $accountId]);
        return (bool)$m->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public function listAllTeams(): array
    {
        return $this->pdo->query(
            'SELECT t.*, a.name AS lead_name FROM teams t JOIN accounts a ON a.id = t.lead_id ORDER BY t.name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function listTeamsForUser(int $uid): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, a.name AS lead_name FROM teams t
             JOIN accounts a ON a.id = t.lead_id
             LEFT JOIN team_members m ON m.team_id = t.id AND m.account_id = ?
             WHERE t.lead_id = ? OR m.account_id IS NOT NULL
             GROUP BY t.id ORDER BY t.name'
        );
        $stmt->execute([$uid, $uid]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<array<string,mixed>>>
     */
    public function membersByTeamIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $ms = $this->pdo->prepare(
            "SELECT m.team_id, m.account_id, a.name, a.role FROM team_members m
             JOIN accounts a ON a.id = m.account_id WHERE m.team_id IN ($in) ORDER BY a.name"
        );
        $ms->execute($ids);
        $members = [];
        foreach ($ms->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $members[(int)$row['team_id']][] = $row;
        }
        return $members;
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<array<string,mixed>>>
     */
    public function tasksByTeamIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $ts = $this->pdo->prepare(
            "SELECT k.*, a.name AS assignee FROM team_tasks k
             JOIN accounts a ON a.id = k.assigned_to WHERE k.team_id IN ($in)
             ORDER BY k.created_at DESC, k.id DESC"
        );
        $ts->execute($ids);
        $tasks = [];
        foreach ($ts->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['due_ts']      = due_ts($row['due']);
            $row['is_late']     = is_late($row['completed_at'], $row['due_ts']);
            $row['assigned_to'] = (int)$row['assigned_to'];
            $tasks[(int)$row['team_id']][] = $row;
        }
        return $tasks;
    }

    public function createTeam(string $name, string $desc, int $leadId): int
    {
        $this->pdo->prepare('INSERT INTO teams (name,description,lead_id) VALUES (?,?,?)')
            ->execute([$name, $desc, $leadId]);
        $id = (int)$this->pdo->lastInsertId();
        $this->pdo->prepare('INSERT INTO team_members (team_id,account_id) VALUES (?,?)')->execute([$id, $leadId]);
        return $id;
    }

    public function updateTeam(int $id, string $name, string $desc): void
    {
        $this->pdo->prepare('UPDATE teams SET name=?, description=? WHERE id=?')
            ->execute([$name, $desc, $id]);
    }

    public function deleteTeam(int $id): void
    {
        $this->pdo->prepare('DELETE FROM teams WHERE id=?')->execute([$id]);
    }

    /** @return list<int> */
    public function filterApprovedStaffIds(array $wanted): array
    {
        if (!$wanted) {
            return [];
        }
        $in = implode(',', array_fill(0, count($wanted), '?'));
        $ok = $this->pdo->prepare(
            "SELECT id FROM accounts WHERE id IN ($in) AND status='approved' AND role<>'Client'"
        );
        $ok->execute($wanted);
        return array_map('intval', $ok->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<int> */
    public function memberIds(int $teamId): array
    {
        $before = $this->pdo->prepare('SELECT account_id FROM team_members WHERE team_id=?');
        $before->execute([$teamId]);
        return array_map('intval', $before->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @param list<int> $accountIds */
    public function countOpenTasksForAssignees(int $teamId, array $accountIds): int
    {
        if (!$accountIds) {
            return 0;
        }
        $in = implode(',', array_fill(0, count($accountIds), '?'));
        $open = $this->pdo->prepare(
            "SELECT COUNT(*) FROM team_tasks WHERE team_id=? AND status<>'Done' AND assigned_to IN ($in)"
        );
        $open->execute(array_merge([$teamId], array_values($accountIds)));
        return (int)$open->fetchColumn();
    }

    /** @param list<int> $keep */
    public function replaceMembers(int $teamId, array $keep): void
    {
        $this->pdo->beginTransaction();
        $this->pdo->prepare('DELETE FROM team_members WHERE team_id=?')->execute([$teamId]);
        $add = $this->pdo->prepare('INSERT INTO team_members (team_id,account_id) VALUES (?,?)');
        foreach ($keep as $accountId) {
            $add->execute([$teamId, $accountId]);
        }
        $this->pdo->commit();
    }

    public function rollBackQuiet(): void
    {
        try {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        } catch (\Throwable $ignored) {
        }
    }

    public function nameOf(int $accountId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT name FROM accounts WHERE id=?');
        $stmt->execute([$accountId]);
        $n = $stmt->fetchColumn();
        return $n ? (string)$n : null;
    }

    public function insertTask(
        int $teamId,
        int $to,
        string $by,
        string $title,
        string $requirement,
        string $due
    ): int {
        $this->pdo->prepare(
            "INSERT INTO team_tasks (team_id,assigned_to,assigned_by,title,requirement,status,due)
             VALUES (?,?,?,?,?,'Pending',?)"
        )->execute([$teamId, $to, $by, $title, $requirement, $due]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findTask(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM team_tasks WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateTask(int $id, string $status, $remark, ?string $completedAt): void
    {
        $this->pdo->prepare('UPDATE team_tasks SET status=?, remark=?, completed_at=? WHERE id=?')
            ->execute([$status, $remark, $completedAt, $id]);
    }

    public function deleteTask(int $id): void
    {
        $this->pdo->prepare('DELETE FROM team_tasks WHERE id=?')->execute([$id]);
    }
}
