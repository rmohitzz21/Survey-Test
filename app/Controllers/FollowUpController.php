<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\FollowUpService;
use App\Support\ServiceResult;
use PDO;

/**
 * HTTP adapter for follow-up / reminder APIs.
 */
final class FollowUpController
{
    private FollowUpService $service;

    public function __construct(FollowUpService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(FollowUpService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
