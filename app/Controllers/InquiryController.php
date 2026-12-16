<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\InquiryService;
use App\Support\ServiceResult;
use PDO;

/**
 * HTTP adapter for inquiry APIs — no business rules here.
 */
final class InquiryController
{
    private InquiryService $service;

    public function __construct(InquiryService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self(InquiryService::make($pdo, $root));
    }

    public function list(array $user): ServiceResult
    {
        return $this->service->listFor($user);
    }

    /** @param array<string,mixed> $body */
    public function create(array $user, array $body): ServiceResult
    {
        return $this->service->create($user, $body);
    }

    /** @param array<string,mixed> $body */
    public function update(array $user, array $body): ServiceResult
    {
        return $this->service->update($user, $body);
    }

    /** Launch Project from a sales inquiry (Phase 6). */
    /** @param array<string,mixed> $body */
    public function launch(array $user, array $body): ServiceResult
    {
        return $this->service->launchFromSales($user, $body);
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
