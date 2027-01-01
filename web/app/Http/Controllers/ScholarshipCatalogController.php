<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserProfile;
use App\Models\UserScholarshipFlag;
use App\Services\MatchingEngineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScholarshipCatalogController extends Controller
{
    public function __construct(private readonly MatchingEngineService $engine) {}

    private const COUNTRIES = [
        'UK',
        'USA',
        'Germany',
        'Europe',
        'Australia',
        'Asia',
        'Indonesia',
        'Hungary',
        'Japan',
        'Global',
    ];

    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $profile = UserProfile::where('user_id', $userId)->first();

        $search = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $degree = in_array($request->query('degree'), ['S1', 'S2', 'S3', 'NON_DEGREE'], true)
            ? (string) $request->query('degree')
            : '';
        $funding = in_array($request->query('funding'), ['FULLY_FUNDED', 'PARTIAL', 'TUITION_ONLY'], true)
            ? (string) $request->query('funding')
            : '';
        $country = in_array($request->query('country'), self::COUNTRIES, true)
            ? (string) $request->query('country')
            : '';
        $openOnly = $request->boolean('open_only');

        $query = Scholarship::query();

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($sub) use ($pattern): void {
                $sub->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("provider LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($degree !== '') {
            $query->whereJsonContains('target_degrees', $degree);
        }

        if ($funding !== '') {
            $query->where('funding_type', $funding);
        }

        if ($country !== '') {
            $query->where(function ($sub) use ($country): void {
                $sub->whereJsonContains('eligible_countries', $country)
                    ->orWhereJsonContains('eligible_countries', 'Global');
            });
        }

        if ($openOnly) {
            $query->where(function ($sub): void {
                $sub->whereNull('deadline_date')
                    ->orWhereDate('deadline_date', '>=', now()->toDateString());
            });
        }

        $scholarships = $query
            ->orderByRaw('deadline_date IS NULL, deadline_date ASC')
            ->paginate(10)
            ->withQueryString();

        $bookmarkedIds = UserScholarshipFlag::where('user_id', $userId)
            ->where('is_bookmarked', true)
            ->pluck('scholarship_id')
            ->all();

        $upcomingDeadlines = Scholarship::whereNotNull('deadline_date')
            ->whereDate('deadline_date', '>=', now()->toDateString())
            ->orderBy('deadline_date')
            ->limit(4)
            ->get();

        $eligibilityMap = [];
        foreach ($scholarships as $item) {
            $eligibilityMap[$item->id] = $this->eligibility($item, $profile);
        }

        return view('scholarships.index', [
            'scholarships' => $scholarships,
            'profile' => $profile,
            'bookmarkedIds' => $bookmarkedIds,
            'upcomingDeadlines' => $upcomingDeadlines,
            'eligibilityMap' => $eligibilityMap,
            'countries' => self::COUNTRIES,
            'filters' => compact('search', 'degree', 'funding', 'country', 'openOnly'),
        ]);
    }

    public function show(Request $request, Scholarship $scholarship): View
    {
        $userId = $request->user()->id;
        $profile = UserProfile::where('user_id', $userId)->first();
        $isBookmarked = UserScholarshipFlag::where('user_id', $userId)
            ->where('scholarship_id', $scholarship->id)
            ->where('is_bookmarked', true)
            ->exists();

        $eligibility = $this->eligibility($scholarship, $profile);
        $safeSourceUrl = $this->safeHttpUrl($scholarship->source_url);

        return view('scholarships.show', [
            'scholarship' => $scholarship,
            'profile' => $profile,
            'isBookmarked' => $isBookmarked,
            'eligibility' => $eligibility,
            'safeSourceUrl' => $safeSourceUrl,
        ]);
    }

    public function portals(): View
    {
        $scholarships = Scholarship::orderBy('name')->get()->map(function (Scholarship $item): array {
            return [
                'scholarship' => $item,
                'safeUrl' => $this->safeHttpUrl($item->source_url),
            ];
        });

        return view('scholarships.portals', [
            'items' => $scholarships,
        ]);
    }

    private function safeHttpUrl(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }
        $trimmed = trim($url);
        return preg_match('/^https?:\/\//i', $trimmed) === 1 ? $trimmed : null;
    }

    private function eligibility(Scholarship $scholarship, ?UserProfile $profile): array
    {
        if (! $profile) {
            return ['hasProfile' => false, 'eligible' => false, 'gaps' => []];
        }

        $result = $this->engine->matchScholarship($profile, $scholarship);

        return [
            'hasProfile' => true,
            'eligible' => $result['is_eligible'],
            'gaps' => array_values(array_unique(array_merge($result['failed_reasons'], $result['gaps']))),
        ];
    }
}
