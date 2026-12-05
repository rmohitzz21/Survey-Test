<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\UploadService;
use App\Support\ServiceResult;
use PDO;

final class UploadController
{
    private UploadService $service;

    public function __construct(UploadService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self(UploadService::make($pdo, $root));
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,mixed> $files
     */
    public function upload(array $user, array $post, array $files): ServiceResult
    {
        return $this->service->handle($user, $post, $files);
    }
}
