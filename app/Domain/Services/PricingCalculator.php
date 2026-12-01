<?php

namespace App\Domain\Services;

use App\Domain\ValueObjects\Money;

class PricingCalculator
{
    // Pricing per 1M tokens in USD
    private const PRICE_INPUT_TEXT_1M = 5.00;
    private const PRICE_INPUT_IMAGE_1M = 10.00;
    private const PRICE_OUTPUT_1M = 40.00;
    private const PRICE_REASONING_1M = 12.50;
    
    // Output tokens table: [size][quality]
    private const OUTPUT_TOKENS = [
        '1024x1024' => [
            'low' => 280,
            'medium' => 1100,
            'high' => 4300,
        ],
        '1536x1024' => [
            'low' => 420,
            'medium' => 1650,
            'high' => 6450,
        ],
        '1024x1536' => [
            'low' => 420,
            'medium' => 1650,
            'high' => 6450,
        ],
    ];

    public function estimateCost(string $prompt, string $size, string $quality, array $referenceImages = []): Money
    {
        // 1. Estimate Input Text Tokens (~4 chars per token)
        $inputTextTokens = (int) ceil(strlen($prompt) / 4);
        $inputTextCostUsd = ($inputTextTokens / 1_000_000) * self::PRICE_INPUT_TEXT_1M;

        // 2. Estimate Output Tokens based on size and quality
        // Default to 1024x1024 medium if missing/invalid
        $sizeKey = array_key_exists($size, self::OUTPUT_TOKENS) ? $size : '1024x1024';
        $qualityKey = array_key_exists($quality, self::OUTPUT_TOKENS[$sizeKey]) ? $quality : 'medium';
        
        $outputTokens = self::OUTPUT_TOKENS[$sizeKey][$qualityKey];
        $outputCostUsd = ($outputTokens / 1_000_000) * self::PRICE_OUTPUT_1M;

        // 3. Estimate Reference Images (assume fixed tokens per image, e.g., 250)
        $inputImageTokens = count($referenceImages) * 250;
        $inputImageCostUsd = ($inputImageTokens / 1_000_000) * self::PRICE_INPUT_IMAGE_1M;
        
        // Sum up base provider cost
        $totalProviderUsd = $inputTextCostUsd + $outputCostUsd + $inputImageCostUsd;
        $providerCost = Money::fromUsd($totalProviderUsd);
        
        // Apply 25% markup for user price
        return $providerCost->applyMarkup(25);
    }

    public function calculateActualCost(float $inputTextTokens, float $inputImageTokens, float $outputTokens, float $reasoningTokens): Money
    {
        $inputTextCost = ($inputTextTokens / 1_000_000) * self::PRICE_INPUT_TEXT_1M;
        $inputImageCost = ($inputImageTokens / 1_000_000) * self::PRICE_INPUT_IMAGE_1M;
        $outputCost = ($outputTokens / 1_000_000) * self::PRICE_OUTPUT_1M;
        $reasoningCost = ($reasoningTokens / 1_000_000) * self::PRICE_REASONING_1M;
        
        $totalProviderUsd = $inputTextCost + $inputImageCost + $outputCost + $reasoningCost;
        
        return Money::fromUsd($totalProviderUsd)->applyMarkup(25);
    }
}
