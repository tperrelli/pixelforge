<?php

namespace App\Infrastructure\Pixelforge;

use Illuminate\Support\Facades\Http;
use Exception;

class PixelforgeClient
{
    private string $baseUrl = 'https://pixelforge.promptedit.dev';

    public function requestGeneration(string $prompt, string $size, string $quality, array $referenceImages = []): array
    {
        $payload = [
            'prompt' => $prompt,
            'size' => $size,
            'quality' => $quality,
        ];

        if (!empty($referenceImages)) {
            $payload['reference_images'] = $referenceImages;
        }

        $response = Http::withToken(config('services.pixelforge.key'))
            ->timeout(10)
            ->post("{$this->baseUrl}/v1/generations", $payload);

        if (!$response->successful()) {
            throw new Exception("Pixelforge API Error: " . $response->body());
        }

        return $response->json();
    }

    public function getGenerationStatus(string $externalId): array
    {
        $response = Http::withToken(config('services.pixelforge.key'))
            ->timeout(10)
            ->get("{$this->baseUrl}/v1/generations/{$externalId}");

        if (!$response->successful()) {
            throw new Exception("Pixelforge API Error: " . $response->body());
        }

        return $response->json();
    }
}
