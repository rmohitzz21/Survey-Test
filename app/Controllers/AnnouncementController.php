<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AnnouncementService;
use App\Support\ServiceResult;
use PDO;

final class AnnouncementController
{
    private AnnouncementService $service;

    public function __construct(AnnouncementService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(AnnouncementService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
