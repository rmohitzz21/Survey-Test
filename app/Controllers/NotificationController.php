<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\NotificationService;
use App\Support\ServiceResult;
use PDO;

final class NotificationController
{
    private NotificationService $service;

    public function __construct(NotificationService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(NotificationService::make($pdo));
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
