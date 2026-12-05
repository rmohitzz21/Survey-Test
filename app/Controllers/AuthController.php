<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Support\ServiceResult;
use PDO;

final class AuthController
{
    private AuthService $service;

    public function __construct(AuthService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(AuthService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function login(array $body): ServiceResult
    {
        return $this->service->login($body);
    }

    /** @param array<string,mixed> $body */
    public function signup(array $body): ServiceResult
    {
        return $this->service->signup($body);
    }

    public function logout(): void
    {
        $this->service->logout();
    }
}
