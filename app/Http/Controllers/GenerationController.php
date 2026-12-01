<?php

namespace App\Http\Controllers;

use App\Application\Queries\GetUserGenerationsQuery;
use App\Application\UseCases\RequestImageGeneration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use App\Domain\ValueObjects\Money;

class GenerationController extends Controller
{
    public function __construct(
        private readonly RequestImageGeneration $requestGeneration,
        private readonly GetUserGenerationsQuery $getGenerationsQuery
    ) {}

    public function index(Request $request): Response
    {
        $generations = $this->getGenerationsQuery->execute($request->user()->id);

        return Inertia::render('generations/Index', [
            'generations' => $generations,
            'balance' => Money::fromNano($request->user()->balance_nano)->getUsdFormatted(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('generations/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:4000',
            'size' => 'required|in:1024x1024,1536x1024,1024x1536',
            'quality' => 'required|in:low,medium,high',
            'reference_images' => 'nullable|array|max:4',
            'reference_images.*' => 'url',
        ]);

        try {
            $this->requestGeneration->execute(
                $request->user()->id,
                $validated['prompt'],
                $validated['size'],
                $validated['quality'],
                $validated['reference_images'] ?? []
            );

            return redirect()->route('generations.index')
                ->with('success', 'Image generation requested successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
