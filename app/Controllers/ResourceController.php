<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ResourceService;
use App\Support\ServiceResult;
use PDO;

final class ResourceController
{
    private ResourceService $service;

    public function __construct(ResourceService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self(ResourceService::make($pdo, $root));
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed> $files
     * @param array<string,mixed> $post
     */
    public function action(array $user, string $action, array $body, array $files = [], array $post = []): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body, $files, $post);
    }
}
