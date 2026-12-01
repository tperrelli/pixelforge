<?php

namespace App\Http\Controllers;

use App\Application\UseCases\BuyCredits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Exception;

class BalanceController extends Controller
{
    public function __construct(
        private readonly BuyCredits $buyCreditsUseCase
    ) {}

    public function add(Request $request): RedirectResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        try {
            $this->buyCreditsUseCase->execute($request->user()->id, (float) $request->amount);
            return back()->with('success', 'Credits purchased successfully.');
        } catch (Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
