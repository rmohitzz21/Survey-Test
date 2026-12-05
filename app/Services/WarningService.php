<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\WarningPolicy;
use App\Repositories\WarningRepository;
use App\Support\ServiceResult;
use PDO;
use Throwable;

final class WarningService
{
    public const STRIKE = 3;
    public const AMOUNT = 500;

    private WarningPolicy $policy;
    private WarningRepository $repo;

    public function __construct(PDO $pdo, ?WarningPolicy $policy = null, ?WarningRepository $repo = null)
    {
        $this->policy = $policy ?? new WarningPolicy();
        $this->repo   = $repo ?? new WarningRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    public static function deduction(int $count): int
    {
        return intdiv($count, self::STRIKE) * self::AMOUNT;
    }

    /** @param array<string,mixed> $body */
    public function handleAction(array $user, string $action, array $body): ServiceResult
    {
        try {
            switch ($action) {
                case 'list':
                    return $this->list($user);
                case 'issue':
                    return $this->issue($user, $body);
                case 'revoke':
                    return $this->revoke($user, (int)($body['id'] ?? 0));
                default:
                    return ServiceResult::fail('Unknown action', 400);
            }
        } catch (Throwable $e) {
            return ServiceResult::fail('Server error: ' . $e->getMessage(), 500);
        }
    }

    public function list(array $user): ServiceResult
    {
        if (!$this->policy->canList($user)) {
            return ServiceResult::fail('Unauthorised.', 401);
        }
        $this->repo->ensureSchema();
        $uid = (int)$user['id'];
        $rows = $this->policy->canListAll($user)
            ? $this->repo->listAll()
            : $this->repo->listForAccount($uid);
        $myCount = $this->repo->countForAccount($uid);
        return ServiceResult::successFlat([
            'data'        => $rows,
            'myCount'     => $myCount,
            'myDeduction' => self::deduction($myCount),
            'strike'      => self::STRIKE,
            'amount'      => self::AMOUNT,
        ]);
    }

    /** @param array<string,mixed> $body */
    public function issue(array $user, array $body): ServiceResult
    {
        if (!$this->policy->canIssue($user)) {
            return ServiceResult::fail('Only an Admin can issue a warning.', 403);
        }
        $id     = (int)($body['accountId'] ?? 0);
        $reason = trim((string)($body['reason'] ?? ''));
        if ($reason === '') {
            return ServiceResult::fail('Please write the reason for this warning.', 400);
        }

        $this->repo->ensureSchema();
        $target = $this->repo->findAccount($id);
        if (!$target) {
            return ServiceResult::fail('Please pick a user to warn.', 400);
        }
        if ($id === (int)$user['id']) {
            return ServiceResult::fail('You cannot warn yourself.', 400);
        }

        $this->repo->insert($id, mb_substr($reason, 0, 1000), (string)$user['name']);
        $count = $this->repo->countForAccount($id);

        $step = (($count - 1) % self::STRIKE) + 1;
        $level = 'Warning ' . $step . ' of ' . self::STRIKE;
        $nbody = $level . ' — ' . $reason;
        if ($count % self::STRIKE === 0) {
            $nbody .= ' This completes a full set, so ₹' . self::AMOUNT . ' will be deducted from your salary.';
        } else {
            $left = self::STRIKE - $step;
            $nbody .= ' ' . $left . ' more until the next ₹' . self::AMOUNT . ' deduction.';
        }
        notify_user($this->repo->pdo(), $target['name'], 'You received a warning', $nbody);

        return ServiceResult::successFlat([
            'count'     => $count,
            'deduction' => self::deduction($count),
        ]);
    }

    public function revoke(array $user, int $id): ServiceResult
    {
        if (!$this->policy->canRevoke($user)) {
            return ServiceResult::fail('Only an Admin can revoke a warning.', 403);
        }
        $this->repo->ensureSchema();
        $row = $this->repo->findWithName($id);
        if (!$row) {
            return ServiceResult::fail('Warning not found.', 404);
        }
        $this->repo->delete($id);
        notify_user(
            $this->repo->pdo(),
            $row['name'],
            'Warning withdrawn',
            'A warning on your record was withdrawn by ' . $user['name'] . '.'
        );
        return ServiceResult::success();
    }
}
