<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\WebhookRepositoryInterface;
use App\Models\ProcessedWebhook as EloquentProcessedWebhook;

class EloquentWebhookRepository implements WebhookRepositoryInterface
{
    public function isProcessed(string $externalEventId): bool
    {
        // lockForUpdate to prevent race conditions during idempotency check
        return EloquentProcessedWebhook::where('external_event_id', $externalEventId)
            ->lockForUpdate()
            ->exists();
    }

    public function markAsProcessed(string $externalEventId): void
    {
        EloquentProcessedWebhook::create([
            'external_event_id' => $externalEventId,
            'processed_at' => now(),
        ]);
    }
}
