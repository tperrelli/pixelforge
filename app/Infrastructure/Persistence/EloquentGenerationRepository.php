<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\Generation as DomainGeneration;
use App\Domain\Repositories\GenerationRepositoryInterface;
use App\Models\Generation as EloquentGeneration;
use App\Domain\ValueObjects\Money;
use App\Domain\Enums\GenerationStatus;
use DateTimeImmutable;
use Illuminate\Support\Str;

class EloquentGenerationRepository implements GenerationRepositoryInterface
{
    public function nextIdentity(): string
    {
        return (string) Str::uuid();
    }

    public function findById(string $id): ?DomainGeneration
    {
        $model = EloquentGeneration::find($id);
        if (!$model) {
            return null;
        }

        return $this->toDomain($model);
    }

    public function findByExternalId(string $externalId): ?DomainGeneration
    {
        $model = EloquentGeneration::where('external_id', $externalId)->lockForUpdate()->first();
        if (!$model) {
            return null;
        }

        return $this->toDomain($model);
    }

    public function save(DomainGeneration $domainEntity): void
    {
        $model = EloquentGeneration::find($domainEntity->getId());

        if (!$model) {
            $model = new EloquentGeneration();
            $model->id = $domainEntity->getId();
        }

        $model->user_id = $domainEntity->getUserId();
        $model->external_id = $domainEntity->getExternalId();
        $model->prompt = $domainEntity->getPrompt();
        $model->size = $domainEntity->getSize();
        $model->quality = $domainEntity->getQuality();
        $model->reference_images = $domainEntity->getReferenceImages();
        $model->status = $domainEntity->getStatus();
        $model->estimated_cost_nano = $domainEntity->getEstimatedCost()->getNano();
        
        if ($domainEntity->getActualCost()) {
            $model->actual_cost_nano = $domainEntity->getActualCost()->getNano();
        }
        
        if ($domainEntity->getProviderCost()) {
            $model->provider_cost_nano = $domainEntity->getProviderCost()->getNano();
        }
        
        $model->image_url = $domainEntity->getImageUrl();
        $model->image_url_expires_at = $domainEntity->getImageUrlExpiresAt();
        $model->error_message = $domainEntity->getErrorMessage();

        $model->save();
    }

    private function toDomain(EloquentGeneration $model): DomainGeneration
    {
        return new DomainGeneration(
            id: $model->id,
            userId: $model->user_id,
            prompt: $model->prompt,
            size: $model->size,
            quality: $model->quality,
            referenceImages: is_array($model->reference_images) ? $model->reference_images : [],
            status: $model->status instanceof GenerationStatus ? $model->status : GenerationStatus::from($model->status),
            estimatedCost: Money::fromNano($model->estimated_cost_nano),
            externalId: $model->external_id,
            actualCost: $model->actual_cost_nano ? Money::fromNano($model->actual_cost_nano) : null,
            providerCost: $model->provider_cost_nano ? Money::fromNano($model->provider_cost_nano) : null,
            imageUrl: $model->image_url,
            imageUrlExpiresAt: $model->image_url_expires_at ? new DateTimeImmutable($model->image_url_expires_at->toDateTimeString()) : null,
            errorMessage: $model->error_message,
        );
    }
}
