<?php

namespace App\Domain\Repositories;

interface WebhookRepositoryInterface
{
    public function isProcessed(string $externalEventId): bool;
    public function markAsProcessed(string $externalEventId): void;
}
