<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\SalesInquiryService;
use App\Support\ServiceResult;
use PDO;

final class SalesInquiryController
{
    private SalesInquiryService $service;

    public function __construct(SalesInquiryService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self(SalesInquiryService::make($pdo, $root));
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
