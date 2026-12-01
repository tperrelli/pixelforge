<?php

namespace App\Application\UseCases;

use App\Domain\Entities\LedgerEntry;
use App\Domain\Enums\GenerationStatus;
use App\Domain\Repositories\GenerationRepositoryInterface;
use App\Domain\Repositories\LedgerRepositoryInterface;
use App\Domain\Repositories\TransactionManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Repositories\WebhookRepositoryInterface;
use App\Domain\Services\PricingCalculator;
use App\Infrastructure\Pixelforge\WebhookVerifier;
use DateTimeImmutable;
use Exception;

class ProcessWebhook
{
    public function __construct(
        private readonly WebhookVerifier $verifier,
        private readonly PricingCalculator $pricingCalculator,
        private readonly WebhookRepositoryInterface $webhookRepository,
        private readonly GenerationRepositoryInterface $generationRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly LedgerRepositoryInterface $ledgerRepository,
        private readonly TransactionManagerInterface $transactionManager
    ) {}

    public function execute(string $signatureHeader, string $rawPayload, string $secret): void
    {
        // 1. Verify Signature
        if (!$this->verifier->verify($signatureHeader, $rawPayload, $secret)) {
            throw new Exception("Invalid webhook signature.");
        }

        $payload = json_decode($rawPayload, true);
        $eventId = $payload['id'] ?? null;
        $eventType = $payload['type'] ?? null;

        if (!$eventId || !$eventType) {
            throw new Exception("Invalid webhook payload structure: Missing event ID or type.");
        }

        // 2. Handle 'ping' event separately as it might not have a real generation object
        if ($eventType === 'ping') {
            return; // Ping is just for testing connectivity/signatures, we're good.
        }

        $data = $payload['data']['object'] ?? null;

        if (!$data || !isset($data['id'])) {
            throw new Exception("Invalid webhook payload structure: Missing data object or generation ID.");
        }

        // 3. Ensure Idempotency (prevent double processing)
        $this->transactionManager->execute(function () use ($eventId, $eventType, $data) {
            
            if ($this->webhookRepository->isProcessed($eventId)) {
                return; // Already processed, ignore
            }

            // Mark as processed
            $this->webhookRepository->markAsProcessed($eventId);

            // 3. Process Generation Update
            $generation = $this->generationRepository->findByExternalId($data['id']);
            
            if (!$generation) {
                // Unknown generation, might be from another environment, safely ignore or log
                return;
            }

            $newStatus = GenerationStatus::tryFrom($data['status']);
            if (!$newStatus) {
                return;
            }

            // 4. Handle Financials if succeeded
            if ($newStatus === GenerationStatus::Succeeded && isset($data['usage'])) {
                $inText = $data['usage']['input_text_tokens'] ?? 0;
                $inImage = $data['usage']['input_image_tokens'] ?? 0;
                $outTokens = $data['usage']['output_tokens'] ?? 0;
                $reasonTokens = $data['usage']['reasoning_tokens'] ?? 0;

                $actualUserCost = $this->pricingCalculator->calculateActualCost($inText, $inImage, $outTokens, $reasonTokens);
                
                // Assuming provider cost is actual User cost / 1.25
                $providerCostNano = (int) round($actualUserCost->getNano() / 1.25);
                $providerCost = \App\Domain\ValueObjects\Money::fromNano($providerCostNano);

                $expiresAt = isset($data['image_url_expires_at']) ? new DateTimeImmutable($data['image_url_expires_at']) : null;
                $generation->markAsSucceeded($data['image_url'] ?? '', $expiresAt, $actualUserCost, $providerCost);

                // Deduct from User Balance
                $user = $this->userRepository->findById($generation->getUserId());
                if ($user) {
                    $user->deductBalance($actualUserCost);
                    $this->userRepository->save($user);

                    // Record Ledger Entry
                    $ledgerEntry = new LedgerEntry(
                        userId: $user->getId(),
                        type: 'debit',
                        amount: $actualUserCost,
                        description: 'Image Generation (Succeeded)',
                        generationId: $generation->getId()
                    );
                    $this->ledgerRepository->save($ledgerEntry);
                }
            } elseif ($newStatus === GenerationStatus::Failed) {
                $generation->markAsFailed($data['error'] ?? 'Unknown error');
            } else {
                $generation->updateStatus($newStatus);
            }
            
            $this->generationRepository->save($generation);
        });
    }
}
