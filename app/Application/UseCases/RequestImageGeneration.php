<?php

namespace App\Application\UseCases;

use App\Domain\Entities\Generation;
use App\Domain\Enums\GenerationStatus;
use App\Domain\Repositories\GenerationRepositoryInterface;
use App\Domain\Repositories\TransactionManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Services\PricingCalculator;
use App\Infrastructure\Pixelforge\PixelforgeClient;
use Exception;

class RequestImageGeneration
{
    public function __construct(
        private readonly PricingCalculator $pricingCalculator,
        private readonly PixelforgeClient $pixelforgeClient,
        private readonly UserRepositoryInterface $userRepository,
        private readonly GenerationRepositoryInterface $generationRepository,
        private readonly TransactionManagerInterface $transactionManager
    ) {}

    public function execute(int $userId, string $prompt, string $size, string $quality, array $referenceImages = []): Generation
    {
        // 1. Estimate Cost
        $estimatedUserCost = $this->pricingCalculator->estimateCost($prompt, $size, $quality, $referenceImages);

        return $this->transactionManager->execute(function () use ($userId, $prompt, $size, $quality, $referenceImages, $estimatedUserCost) {
            
            // 2. Validate Balance
            $user = $this->userRepository->findById($userId);
            if (!$user) {
                throw new Exception("User not found.");
            }

            if ($estimatedUserCost->isGreaterThan($user->getBalance())) {
                throw new Exception("Insufficient credits. Estimated cost: " . $estimatedUserCost->getUsdFormatted());
            }

            // 3. Create Generation record in 'queued' state
            $generation = new Generation(
                id: $this->generationRepository->nextIdentity(),
                userId: $user->getId(),
                prompt: $prompt,
                size: $size,
                quality: $quality,
                referenceImages: $referenceImages,
                status: GenerationStatus::Queued,
                estimatedCost: $estimatedUserCost
            );

            // 4. Send request to Pixelforge API
            $apiResponse = $this->pixelforgeClient->requestGeneration($prompt, $size, $quality, $referenceImages);

            // 5. Update generation with External ID and Save
            if (isset($apiResponse['id'])) {
                $generation->setExternalId($apiResponse['id']);
            }
            
            $this->generationRepository->save($generation);

            return $generation;
        });
    }
}
