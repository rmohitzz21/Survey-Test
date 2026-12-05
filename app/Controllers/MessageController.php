<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\MessageService;
use App\Support\ServiceResult;
use PDO;

final class MessageController
{
    private MessageService $service;

    public function __construct(MessageService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo, ?string $root = null): self
    {
        return new self(MessageService::make($pdo, $root));
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed>|null $files
     */
    public function action(array $user, string $action, array $body, ?array $files = null): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body, $files);
    }
}
