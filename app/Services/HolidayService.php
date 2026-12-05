<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\HolidayPolicy;
use App\Repositories\HolidayRepository;
use App\Support\ServiceResult;
use PDO;
use PDOException;
use Throwable;

final class HolidayService
{
    public const TYPES = ['festival', 'leave', 'other'];
    public const DEFAULT_COLORS = [
        'festival' => '#F79009',
        'leave'    => '#7A5AF8',
        'other'    => '#667085',
    ];

    private HolidayPolicy $policy;
    private HolidayRepository $repo;

    public function __construct(PDO $pdo, ?HolidayPolicy $policy = null, ?HolidayRepository $repo = null)
    {
        $this->policy = $policy ?? new HolidayPolicy();
        $this->repo   = $repo ?? new HolidayRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body, ?int $yearFromGet = null): ServiceResult
    {
        try {
            switch ($action) {
                case 'list':
                    return $this->list($user, $body, $yearFromGet);
                case 'save':
                    return $this->save($user, $body);
                case 'delete':
                    return $this->delete($user, (int)($body['id'] ?? 0));
                default:
                    return ServiceResult::failError('Unknown action', 400);
            }
        } catch (Throwable $e) {
            return ServiceResult::failError($e->getMessage(), 500);
        }
    }

    /** @param array<string,mixed> $body */
    public function list(array $user, array $body, ?int $yearFromGet = null): ServiceResult
    {
        if (!$this->policy->canList($user)) {
            return ServiceResult::failError('Unauthorised', 401);
        }
        $this->repo->ensureSchema();
        $year = (int)($body['year'] ?? $yearFromGet ?? date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int)date('Y');
        }
        $rows = $this->repo->listForYear($year);
        foreach ($rows as &$r) {
            if (empty($r['color'])) {
                $r['color'] = self::DEFAULT_COLORS[$r['holiday_type']] ?? self::DEFAULT_COLORS['other'];
            }
        }
        unset($r);
        return ServiceResult::successFlat([
            'data'     => $rows,
            'year'     => $year,
            'types'    => self::TYPES,
            'defaults' => self::DEFAULT_COLORS,
        ]);
    }

    /** @param array<string,mixed> $body */
    public function save(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::failError('Admin only', 403);
        }
        $id    = (int)($body['id'] ?? 0);
        $date  = trim((string)($body['holiday_date'] ?? ''));
        $title = trim((string)($body['title'] ?? ''));
        $type  = trim((string)($body['holiday_type'] ?? 'leave'));
        $color = $this->normalizeColor($body['color'] ?? null);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ServiceResult::failError('Valid date required (YYYY-MM-DD)', 400);
        }
        if ($title === '' || mb_strlen($title) > 150) {
            return ServiceResult::failError('Title required (max 150 chars)', 400);
        }
        if (!in_array($type, self::TYPES, true)) {
            $type = 'leave';
        }

        $this->repo->ensureSchema();

        try {
            if ($id > 0) {
                if (!$this->repo->exists($id)) {
                    return ServiceResult::failError('Holiday not found', 404);
                }
                $this->repo->update($id, $date, $title, $type, $color);
            } else {
                $id = $this->repo->insert($date, $title, $type, $color, (string)$user['name']);
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                return ServiceResult::failError('A holiday with that title already exists on this date', 409);
            }
            throw $e;
        }

        $saved = $this->repo->find($id);
        if ($saved && empty($saved['color'])) {
            $saved['color'] = self::DEFAULT_COLORS[$saved['holiday_type']] ?? self::DEFAULT_COLORS['other'];
        }
        return ServiceResult::success($saved);
    }

    public function delete(array $user, int $id): ServiceResult
    {
        if (!$this->policy->canManage($user)) {
            return ServiceResult::failError('Admin only', 403);
        }
        if ($id <= 0) {
            return ServiceResult::failError('Invalid id', 400);
        }
        $this->repo->ensureSchema();
        $this->repo->delete($id);
        return ServiceResult::success();
    }

    /** @param mixed $c */
    private function normalizeColor($c): ?string
    {
        $c = trim((string)$c);
        if ($c === '') {
            return null;
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $c)) {
            return null;
        }
        return strtoupper($c);
    }
}
