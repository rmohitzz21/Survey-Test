<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\LeaveService;
use App\Support\ServiceResult;
use PDO;

/**
 * HTTP adapter for leave APIs.
 */
final class LeaveController
{
    private LeaveService $service;

    public function __construct(LeaveService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(LeaveService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
