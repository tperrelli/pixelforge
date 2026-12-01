<?php

namespace App\Http\Controllers;

use App\Application\UseCases\ProcessWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Exception;

class WebhookController extends Controller
{
    public function __construct(
        private readonly ProcessWebhook $processWebhook
    ) {}

    public function handlePixelforge(Request $request): Response
    {
        $signature = $request->header('Pixelforge-Signature');
        $payload = $request->getContent();
        $secret = config('services.pixelforge.webhook_secret');

        if (!$signature || !$secret) {
            Log::warning('Pixelforge Webhook: Missing signature or secret.');
            return response('Unauthorized', 401);
        }

        try {
            $this->processWebhook->execute($signature, $payload, $secret);
            return response('OK', 200);
        } catch (Exception $e) {
            Log::error('Pixelforge Webhook Error: ' . $e->getMessage());
            // Returning 400 or 500 will make Pixelforge retry.
            // If signature is invalid, return 401. 
            // If invalid structure, return 400.
            return response($e->getMessage(), 400);
        }
    }
}
