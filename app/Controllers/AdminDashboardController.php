<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminDashboardService;
use App\Support\ServiceResult;
use PDO;

final class AdminDashboardController
{
    private AdminDashboardService $service;

    public function __construct(AdminDashboardService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(AdminDashboardService::make($pdo));
    }

    public function snapshot(array $user): ServiceResult
    {
        return $this->service->snapshot($user);
    }
}
