<?php
declare(strict_types=1);

namespace App\Services;

use App\Policies\AuthPolicy;
use App\Repositories\AuthRepository;
use App\Support\ServiceResult;
use PDO;

/**
 * Login / signup / logout (Phase 14).
 * Rate-limit state lives in $_SESSION (same as legacy login.php).
 */
final class AuthService
{
    private AuthPolicy $policy;
    private AuthRepository $repo;

    public function __construct(PDO $pdo, ?AuthPolicy $policy = null, ?AuthRepository $repo = null)
    {
        $this->policy = $policy ?? new AuthPolicy();
        $this->repo   = $repo ?? new AuthRepository($pdo);
    }

    public static function make(PDO $pdo): self
    {
        return new self($pdo);
    }

    /** @param array<string,mixed> $body */
    public function login(array $body): ServiceResult
    {
        if (!$this->policy->canAttemptLogin()) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        $email    = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            return ServiceResult::fail('Email and password are required.');
        }

        $rk = 'login_fail_' . md5($email);
        $_SESSION[$rk] = $_SESSION[$rk] ?? ['count' => 0, 'until' => 0];
        if (($_SESSION[$rk]['until'] ?? 0) > time()) {
            $wait = (int)$_SESSION[$rk]['until'] - time();
            return ServiceResult::fail("Too many failed attempts. Try again in {$wait}s.", 429);
        }

        $user = $this->repo->findByEmail($email);
        if (!$user) {
            $this->bumpFail($rk);
            return ServiceResult::fail('No account found with this email.');
        }

        $blocked = $this->policy->accountMaySignIn($user);
        if ($blocked !== null) {
            return ServiceResult::fail($blocked);
        }

        if (!password_verify($password, (string)$user['password_hash'])) {
            $this->bumpFail($rk);
            return ServiceResult::fail('Incorrect password.');
        }

        if (defined('SP_DB_FROZEN') && sp_access_paused() && $user['role'] !== 'Master Admin') {
            return ServiceResult::fail('Portal temporarily unavailable.', 503);
        }
        unset($_SESSION[$rk], $_SESSION['master_unlock'], $_SESSION['master_failures']);
        $attendance = new AttendanceService($this->repo->pdo());
        if (isset($_SESSION['user'])) $attendance->record('logout');
        session_regenerate_id(true);

        $_SESSION['login_at'] = time();
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        $attendance->record('login');
        if (!defined('SP_DB_FROZEN')) $this->repo->touchLastSeen((int)$user['id']);

        return ServiceResult::successFlat([
            'name' => $user['name'],
            'role' => $user['role'],
            'csrf' => csrf_token(),
        ]);
    }

    /** @param array<string,mixed> $body */
    public function signup(array $body): ServiceResult
    {
        if (!$this->policy->canSignup()) {
            return ServiceResult::fail('Unauthorised.', 401);
        }

        $name  = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $pass  = (string)($body['password'] ?? '');

        if ($name === '') {
            return ServiceResult::fail('Full name is required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ServiceResult::fail('Enter a valid email address.');
        }
        if (strlen($pass) < 6) {
            return ServiceResult::fail('Password must be at least 6 characters.');
        }
        if ($this->repo->emailExists($email)) {
            return ServiceResult::fail('An account with this email already exists.');
        }

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $this->repo->insertPendingMember($name, $email, $hash);

        foreach ($this->repo->approvedMasterAdminNames() as $masterName) {
            notify_user(
                $this->repo->pdo(),
                $masterName,
                'New registration request',
                $name . ' (' . $email . ') has requested access. Please review in Approvals.',
                null
            );
        }

        return ServiceResult::success(
            null,
            'Request submitted! A Master Admin will review your account before you can sign in.'
        );
    }

    /** Clears session user; caller redirects to login page. */
    public function logout(): void
    {
        if (!defined('SP_DB_FROZEN') && !empty($_SESSION['user']['id'])) {
            (new AttendanceService($this->repo->pdo()))->record('logout');
            $this->repo->clearLastSeen((int)$_SESSION['user']['id']);
        }
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    private function bumpFail(string $rk): void
    {
        $_SESSION[$rk]['count'] = (int)($_SESSION[$rk]['count'] ?? 0) + 1;
        if ($_SESSION[$rk]['count'] >= 5) {
            $_SESSION[$rk]['until'] = time() + 300;
            $_SESSION[$rk]['count'] = 0;
        }
    }
}
