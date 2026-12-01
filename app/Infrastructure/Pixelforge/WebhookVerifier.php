<?php

namespace App\Infrastructure\Pixelforge;

class WebhookVerifier
{
    public function verify(string $signatureHeader, string $payload, string $secret): bool
    {
        // Header format: t=<timestamp>,v1=<signature>
        $parts = explode(',', $signatureHeader);
        $timestamp = null;
        $v1Signature = null;

        foreach ($parts as $part) {
            if (str_starts_with($part, 't=')) {
                $timestamp = substr($part, 2);
            } elseif (str_starts_with($part, 'v1=')) {
                $v1Signature = substr($part, 3);
            }
        }

        if (!$timestamp || !$v1Signature) {
            return false;
        }

        $signedPayload = $timestamp . '.' . $payload;
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expectedSignature, $v1Signature);
    }
}
