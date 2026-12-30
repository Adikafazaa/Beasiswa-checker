<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserMatchHistory;
use App\Services\MatchingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MatchingController extends Controller
{
    public function __construct(
        private readonly MatchingEngineService $matchingEngine
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return response()->json([
                'message' => 'Profil akademik belum dilengkapi. Silakan lengkapi profil terlebih dahulu.',
                'results' => [],
            ], 422);
        }

        $scholarships = Scholarship::query()->orderBy('name')->get();
        $results = $this->matchingEngine->matchAll($profile, $scholarships);

        return response()->json([
            'summary' => $this->buildSummary($results),
            'results' => $results,
        ]);
    }

    public function run(Request $request): JsonResponse|RedirectResponse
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
        $savedCount = $this->matchingEngine->saveSnapshot($profile, $results);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Kalkulasi matching selesai. {$savedCount} snapshot tersimpan.",
                'saved_count' => $savedCount,
                'summary' => $this->buildSummary($results),
                'results' => $results,
            ]);
        }

        return redirect()->back()->with('status', "Kalkulasi matching selesai ({$savedCount} beasiswa diperbarui).");
    }

    public function history(Request $request): JsonResponse
    {
        $history = UserMatchHistory::query()
            ->with('scholarship:id,slug,name,provider,funding_type,deadline_date')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('calculated_at')
            ->limit(100)
            ->get();

        return response()->json([
            'history' => $history,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     * @return array<string, int>
     */
    private function buildSummary(array $results): array
    {
        $summary = [
            'total' => count($results),
            'SAFETY' => 0,
            'TARGET' => 0,
            'REACH' => 0,
            'INELIGIBLE' => 0,
        ];

        foreach ($results as $item) {
            $quadrant = $item['quadrant'] ?? 'INELIGIBLE';
            if (array_key_exists($quadrant, $summary)) {
                $summary[$quadrant]++;
            }
        }

        return $summary;
    }
}
