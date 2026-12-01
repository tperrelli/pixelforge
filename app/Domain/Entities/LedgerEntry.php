<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Money;

class LedgerEntry
{
    public function __construct(
        private int $userId,
        private string $type, // 'credit' or 'debit'
        private Money $amount,
        private string $description,
        private ?string $generationId = null,
        private ?int $id = null,
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getType(): string { return $this->type; }
    public function getAmount(): Money { return $this->amount; }
    public function getDescription(): string { return $this->description; }
    public function getGenerationId(): ?string { return $this->generationId; }
}
