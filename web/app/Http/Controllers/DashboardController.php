<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserScholarshipFlag;
use App\Services\AiAdvisorService;
use App\Services\MatchingEngineService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, MatchingEngineService $engine, AiAdvisorService $advisor): View
    {
        $profile = $request->user()->profile;
        $results = [];
        if ($profile) {
            $programs = Scholarship::orderBy('name')->orderBy('id')->get();
            // Timestamps alone miss edits made in the same second.
            $version = hash('sha256', serialize([
                $profile->except(['last_ai_analysis', 'updated_at']),
                $programs->map->getAttributes()->all(),
            ]));
            $results = Cache::remember(
                "dashboard:v1:{$profile->user_id}:{$version}",
                now()->addMinutes(5),
                fn () => $engine->matchAll($profile, $programs)
            );
        }
        $counts = array_replace(
            array_fill_keys(['SAFETY', 'TARGET', 'REACH', 'INELIGIBLE'], 0),
            array_count_values(array_column($results, 'quadrant'))
        );

        $bookmarks = $profile
            ? UserScholarshipFlag::where('user_id', $request->user()->id)
                ->where('is_bookmarked', true)->pluck('scholarship_id')->flip()
            : collect();
        $savedAdvice = filled($profile?->last_ai_analysis);
        $advice = $savedAdvice ? $profile->last_ai_analysis : null;
        if (! $savedAdvice && $profile && $results) {
            $advice = $advisor->buildRuleBasedAdvice($profile, $results);
        }

        $top = array_slice($results, 0, 8);
        $chart = [
            'labels' => array_column($top, 'name'),
            'scores' => array_column($top, 'overall_fit_score'),
            'pillars' => [],
        ];
        foreach (['academic', 'language', 'experience', 'portfolio'] as $pillar) {
            $chart['pillars'][] = round(array_sum(array_column($results, $pillar.'_score')) / max(count($results), 1), 1);
        }

        $filter = $request->query('quadrant');
        $filter = is_string($filter) && isset($counts[$filter]) ? $filter : '';
        $rows = collect($results)->when($filter, fn ($rows) => $rows->where('quadrant', $filter));
        $perPage = 10;
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($rows->count() / $perPage)));
        $matrix = new LengthAwarePaginator($rows->forPage($page, $perPage), $rows->count(), $perPage, $page, [
            'path' => route('dashboard'),
            'query' => array_filter(['quadrant' => $filter]),
            'fragment' => 'matrix',
        ]);

        return view('dashboard.index', compact(
            'profile', 'counts', 'chart', 'filter', 'matrix', 'bookmarks', 'advice', 'savedAdvice'
        ));
    }
}
