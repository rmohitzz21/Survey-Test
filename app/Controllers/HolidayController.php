<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\HolidayService;
use App\Support\ServiceResult;
use PDO;

final class HolidayController
{
    private HolidayService $service;

    public function __construct(HolidayService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(HolidayService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body, ?int $yearFromGet = null): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body, $yearFromGet);
    }
}
