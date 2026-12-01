<?php

namespace App\Domain\Entities;

use App\Domain\Enums\GenerationStatus;
use App\Domain\ValueObjects\Money;
use DateTimeImmutable;

class Generation
{
    public function __construct(
        private string $id,
        private int $userId,
        private string $prompt,
        private string $size,
        private string $quality,
        private array $referenceImages,
        private GenerationStatus $status,
        private Money $estimatedCost,
        private ?string $externalId = null,
        private ?Money $actualCost = null,
        private ?Money $providerCost = null,
        private ?string $imageUrl = null,
        private ?DateTimeImmutable $imageUrlExpiresAt = null,
        private ?string $errorMessage = null,
    ) {}

    public function getId(): string { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getPrompt(): string { return $this->prompt; }
    public function getSize(): string { return $this->size; }
    public function getQuality(): string { return $this->quality; }
    public function getReferenceImages(): array { return $this->referenceImages; }
    public function getStatus(): GenerationStatus { return $this->status; }
    public function getEstimatedCost(): Money { return $this->estimatedCost; }
    
    public function getExternalId(): ?string { return $this->externalId; }
    public function getActualCost(): ?Money { return $this->actualCost; }
    public function getProviderCost(): ?Money { return $this->providerCost; }
    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function getImageUrlExpiresAt(): ?DateTimeImmutable { return $this->imageUrlExpiresAt; }
    public function getErrorMessage(): ?string { return $this->errorMessage; }

    public function setExternalId(string $externalId): void { $this->externalId = $externalId; }
    public function markAsSucceeded(string $imageUrl, ?DateTimeImmutable $expiresAt, Money $actualCost, Money $providerCost): void
    {
        $this->status = GenerationStatus::Succeeded;
        $this->imageUrl = $imageUrl;
        $this->imageUrlExpiresAt = $expiresAt;
        $this->actualCost = $actualCost;
        $this->providerCost = $providerCost;
    }
    public function markAsFailed(string $errorMessage): void
    {
        $this->status = GenerationStatus::Failed;
        $this->errorMessage = $errorMessage;
    }
    public function updateStatus(GenerationStatus $status): void
    {
        $this->status = $status;
    }
}
