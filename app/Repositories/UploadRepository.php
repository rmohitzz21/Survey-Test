<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UploadRepository
{
    private PDO $pdo;
    private string $root;

    public function __construct(PDO $pdo, string $root)
    {
        $this->pdo  = $pdo;
        $this->root = $root;
    }

    public function findInquiryCreator(string $inquiryId): ?array
    {
        $chk = $this->pdo->prepare('SELECT created_by FROM inquiries WHERE id=?');
        $chk->execute([$inquiryId]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function userOnInquirySteps(string $inquiryId, string $name): bool
    {
        $sc = $this->pdo->prepare(
            'SELECT COUNT(*) FROM inquiry_steps WHERE inquiry_id=? AND (assigned_to=? OR assigned_by=?)'
        );
        $sc->execute([$inquiryId, $name, $name]);
        return (int)$sc->fetchColumn() > 0;
    }

    public function insertInquiryAttachment(string $inquiryId, string $filename, string $uploadedBy): void
    {
        $this->pdo->prepare(
            'INSERT INTO inquiry_attachments (inquiry_id,filename,uploaded_by) VALUES (?,?,?)'
        )->execute([$inquiryId, $filename, $uploadedBy]);
    }

    public function findStepParties(int $stepId): ?array
    {
        $check = $this->pdo->prepare(
            'SELECT s.assigned_to, s.assigned_by, i.created_by
             FROM inquiry_steps s JOIN inquiries i ON i.id=s.inquiry_id WHERE s.id=?'
        );
        $check->execute([$stepId]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function insertStepAttachment(int $stepId, string $filename): void
    {
        $this->pdo->prepare('INSERT INTO step_attachments (step_id,filename) VALUES (?,?)')
            ->execute([$stepId, $filename]);
    }

    /** @return list<array<string,mixed>> */
    public function loadInquiries(?array $user): array
    {
        return load_inquiries($this->pdo, $user);
    }

    public function inquiryDir(string $inquiryId): string
    {
        return $this->root . '/uploads/inq/' . $inquiryId . '/';
    }

    public function stepDir(int $stepId): string
    {
        return $this->root . '/uploads/' . $stepId . '/';
    }
}
