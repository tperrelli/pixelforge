<?php

namespace App\Console\Commands;

use App\Domain\Entities\LedgerEntry;
use App\Domain\Enums\GenerationStatus;
use App\Domain\Repositories\GenerationRepositoryInterface;
use App\Domain\Repositories\LedgerRepositoryInterface;
use App\Domain\Repositories\TransactionManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Services\PricingCalculator;
use App\Infrastructure\Pixelforge\PixelforgeClient;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncPixelforgeGenerations extends Command
{
    protected $signature = 'pixelforge:sync';
    protected $description = 'Sync queued generations with Pixelforge API (useful if webhooks are not reaching localhost)';

    public function handle(
        PixelforgeClient $client,
        GenerationRepositoryInterface $generationRepository,
        UserRepositoryInterface $userRepository,
        LedgerRepositoryInterface $ledgerRepository,
        PricingCalculator $pricingCalculator,
        TransactionManagerInterface $transactionManager
    ) {
        // Find all generations in terminal states (or just queued/processing)
        // Let's look for anything that is not succeeded or failed in our local DB
        $queuedModels = \App\Models\Generation::whereNotIn('status', [
            GenerationStatus::Succeeded->value,
            GenerationStatus::Failed->value
        ])->get();

        if ($queuedModels->isEmpty()) {
            $this->info('No pending generations to sync.');
            return;
        }

        foreach ($queuedModels as $model) {
            if (!$model->external_id) {
                continue;
            }

            $this->info("Syncing generation: {$model->external_id}...");

            try {
                $data = $client->getGenerationStatus($model->external_id);
                $newStatus = GenerationStatus::tryFrom($data['status']);

                if (!$newStatus || $newStatus->value === $model->status->value) {
                    $this->line(" - No change (Status: {$data['status']})");
                    continue;
                }

                // Process update logic (mimic what ProcessWebhook does but without signature check)
                $transactionManager->execute(function () use ($model, $data, $newStatus, $generationRepository, $userRepository, $ledgerRepository, $pricingCalculator) {
                    
                    $generation = $generationRepository->findById($model->id);
                    if (!$generation) return;

                    if ($newStatus === GenerationStatus::Succeeded && isset($data['usage'])) {
                        $inText = $data['usage']['input_text_tokens'] ?? 0;
                        $inImage = $data['usage']['input_image_tokens'] ?? 0;
                        $outTokens = $data['usage']['output_tokens'] ?? 0;
                        $reasonTokens = $data['usage']['reasoning_tokens'] ?? 0;

                        $actualUserCost = $pricingCalculator->calculateActualCost($inText, $inImage, $outTokens, $reasonTokens);
                        $providerCostNano = (int) round($actualUserCost->getNano() / 1.25);
                        $providerCost = \App\Domain\ValueObjects\Money::fromNano($providerCostNano);

                        $expiresAt = isset($data['image_url_expires_at']) ? new DateTimeImmutable($data['image_url_expires_at']) : null;
                        $generation->markAsSucceeded($data['image_url'] ?? '', $expiresAt, $actualUserCost, $providerCost);

                        // Financials
                        $user = $userRepository->findById($generation->getUserId());
                        if ($user) {
                            $user->deductBalance($actualUserCost);
                            $userRepository->save($user);

                            $ledgerRepository->save(new LedgerEntry(
                                userId: $user->getId(),
                                type: 'debit',
                                amount: $actualUserCost,
                                description: 'Image Generation (Synced via Command)',
                                generationId: $generation->getId()
                            ));
                        }
                    } elseif ($newStatus === GenerationStatus::Failed) {
                        $generation->markAsFailed($data['error'] ?? 'Unknown error');
                    } else {
                        $generation->updateStatus($newStatus);
                    }

                    $generationRepository->save($generation);
                    $this->info(" - Updated to: {$newStatus->value}");
                });

            } catch (\Exception $e) {
                $this->error(" - Error syncing {$model->external_id}: " . $e->getMessage());
            }
        }

        $this->info('Sync completed.');
    }
}
