<?php

namespace App\Application\Queries;

use Illuminate\Support\Facades\DB;
use App\Domain\ValueObjects\Money;

class GetUserGenerationsQuery
{
    public function execute(int $userId): array
    {
        // By bypassing the Domain/Eloquent models for simple reads, 
        // we adhere to CQRS principles keeping the UI fast and controllers clean.
        return DB::table('generations')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($gen) {
                return [
                    'id' => $gen->id,
                    'prompt' => $gen->prompt,
                    'size' => $gen->size,
                    'quality' => $gen->quality,
                    'status' => $gen->status,
                    'estimated_cost' => Money::fromNano($gen->estimated_cost_nano)->getUsdFormatted(),
                    'actual_cost' => Money::fromNano($gen->actual_cost_nano)->getUsdFormatted(),
                    'image_url' => $gen->image_url,
                    'error_message' => $gen->error_message,
                    'created_at' => \Carbon\Carbon::parse($gen->created_at)->diffForHumans(),
                ];
            })->toArray();
    }
}
