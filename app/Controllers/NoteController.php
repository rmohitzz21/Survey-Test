<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\NoteService;
use App\Support\ServiceResult;
use PDO;

final class NoteController
{
    private NoteService $service;

    public function __construct(NoteService $service)
    {
        $this->service = $service;
    }

    public static function make(PDO $pdo): self
    {
        return new self(NoteService::make($pdo));
    }

    /** @param array<string,mixed> $body */
    public function action(array $user, string $action, array $body): ServiceResult
    {
        return $this->service->handleAction($user, $action, $body);
    }
}
