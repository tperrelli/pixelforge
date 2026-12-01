<?php

namespace App\Application\Queries;

use Illuminate\Support\Facades\DB;
use App\Domain\ValueObjects\Money;
use App\Domain\Enums\GenerationStatus;

class GetAdminReportQuery
{
    public function execute(): array
    {
        // We only care about succeeded generations for costs
        $records = DB::table('generations')
            ->join('users', 'generations.user_id', '=', 'users.id')
            ->select(
                DB::raw('DATE(generations.created_at) as date'),
                'users.id as user_id',
                'users.name as user_name',
                'users.email as user_email',
                DB::raw('SUM(generations.actual_cost_nano) as total_charged_nano'),
                DB::raw('SUM(generations.provider_cost_nano) as total_provider_cost_nano')
            )
            ->where('generations.status', GenerationStatus::Succeeded->value)
            ->groupBy('date', 'users.id', 'users.name', 'users.email')
            ->orderBy('date', 'desc')
            ->get();

        return $records->map(function ($record) {
            $charged = Money::fromNano($record->total_charged_nano);
            $providerCost = Money::fromNano($record->total_provider_cost_nano);
            $profit = $charged->subtract($providerCost);

            return [
                'date' => $record->date,
                'user' => [
                    'id' => $record->user_id,
                    'name' => $record->user_name,
                    'email' => $record->user_email,
                ],
                'credit_spend' => $charged->getUsdFormatted(),
                'provider_cost' => $providerCost->getUsdFormatted(),
                'profit' => $profit->getUsdFormatted(),
            ];
        })->toArray();
    }
}
