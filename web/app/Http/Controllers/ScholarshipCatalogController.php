<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserProfile;
use App\Models\UserScholarshipFlag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScholarshipCatalogController extends Controller
{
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
            $eligibilityMap[$item->id] = $this->evaluateBasicEligibility($item, $profile);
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

        $eligibility = $this->evaluateBasicEligibility($scholarship, $profile);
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

    // TODO(Fase 2): Ganti evaluateBasicEligibility() dengan MatchingEngineService milik Akhdan agar konsisten dengan Dashboard.
    private function evaluateBasicEligibility(Scholarship $s, ?UserProfile $profile): array
    {
        if (! $profile) {
            return [
                'hasProfile' => false,
                'eligible' => false,
                'gaps' => ['Lengkapi profil akademikmu terlebih dahulu untuk melihat kecocokan syarat.'],
            ];
        }

        $gaps = [];
        $degrees = is_array($s->target_degrees) ? $s->target_degrees : [];
        if ($degrees !== [] && ! in_array($profile->target_degree, $degrees, true)) {
            $gaps[] = "Jenjang target ({$profile->target_degree}) tidak termasuk " . implode('/', $degrees) . '.';
        }

        if ($s->max_age !== null && $profile->age > $s->max_age) {
            $gaps[] = "Usia ({$profile->age} th) melebihi batas maksimal {$s->max_age} tahun.";
        }

        if ($s->min_gpa !== null && (float) $profile->gpa < (float) $s->min_gpa) {
            $gaps[] = sprintf('IPK (%.2f) di bawah minimal %.2f.', $profile->gpa, $s->min_gpa);
        }

        $langRules = array_filter([
            ['req' => $s->min_ielts, 'val' => $profile->ielts_score, 'label' => "IELTS {$s->min_ielts}"],
            ['req' => $s->min_toefl_ibt, 'val' => $profile->toefl_ibt_score, 'label' => "TOEFL iBT {$s->min_toefl_ibt}"],
            ['req' => $s->min_toefl_itp, 'val' => $profile->toefl_itp_score, 'label' => "TOEFL ITP {$s->min_toefl_itp}"],
            ['req' => $s->min_duolingo, 'val' => $profile->duolingo_score, 'label' => "Duolingo {$s->min_duolingo}"],
            ['req' => $s->min_toeic, 'val' => $profile->toeic_score, 'label' => "TOEIC {$s->min_toeic}"],
        ], static fn (array $r): bool => $r['req'] !== null && (float) $r['req'] > 0);

        if ($langRules !== []) {
            $passedAny = false;
            foreach ($langRules as $r) {
                if ($r['val'] !== null && (float) $r['val'] >= (float) $r['req']) {
                    $passedAny = true;
                    break;
                }
            }
            if (! $passedAny) {
                $labels = implode(' / ', array_column($langRules, 'label'));
                $gaps[] = "Skor bahasa belum memenuhi salah satu syarat minimum ({$labels}).";
            }
        }

        if ($s->min_work_exp_years !== null && (float) $profile->work_exp_years < (float) $s->min_work_exp_years) {
            $gaps[] = "Pengalaman kerja ({$profile->work_exp_years} th) di bawah minimal {$s->min_work_exp_years} tahun.";
        }

        if ($s->requires_leadership && (int) $profile->leadership_roles_count < 1) {
            $gaps[] = 'Program mensyaratkan minimal 1 peran kepemimpinan.';
        }

        if ($s->requires_publications && (int) $profile->publications_count < 1) {
            $gaps[] = 'Program mensyaratkan minimal 1 publikasi ilmiah.';
        }

        return [
            'hasProfile' => true,
            'eligible' => $gaps === [],
            'gaps' => $gaps,
        ];
    }
}
