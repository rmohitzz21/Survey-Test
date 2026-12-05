<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\CategoryService;
use App\Support\ServiceResult;
use PDO;

final class CategoryController
{
    private CategoryService $service;

    public function __construct(CategoryService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(CategoryService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
