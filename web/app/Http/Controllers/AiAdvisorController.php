<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Services\AiAdvisorService;
use App\Services\MatchingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiAdvisorController extends Controller
{
    public function __construct(
        private readonly MatchingEngineService $matchingEngine,
        private readonly AiAdvisorService $aiAdvisor,
    ) {}

    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Profil akademik belum dilengkapi. Silakan lengkapi profil terlebih dahulu.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Profil akademik belum dilengkapi.');
        }

        $scholarships = Scholarship::query()->orderBy('name')->get();
        $results = $this->matchingEngine->matchAll($profile, $scholarships);
        $analysis = $this->aiAdvisor->generateAdvice($profile, $results);

        if ($request->expectsJson()) {
            return response()->json([
                'source' => $analysis['source'],
                'advice' => $analysis['advice'],
            ]);
        }

        return redirect()->back()->with('status', 'Analisis AI Gap Advisor berhasil diperbarui.');
    }
}
