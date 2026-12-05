<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountService;
use App\Support\ServiceResult;
use PDO;

/**
 * HTTP adapter for accounts / approvals / view-grants APIs.
 */
final class AccountController
{
    private AccountService $service;

    public function __construct(AccountService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(AccountService::make($pdo));
    }

    public function list(array $user): ServiceResult
    {
        return $this->service->list($user);
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
