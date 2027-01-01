<?php

namespace App\Services;

use App\Models\Scholarship;
use App\Models\UserMatchHistory;
use App\Models\UserProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MatchingEngineService
{
    public const WEIGHT_ACADEMIC = 0.35;
    public const WEIGHT_LANGUAGE = 0.25;
    public const WEIGHT_EXPERIENCE = 0.20;
    public const WEIGHT_PORTFOLIO = 0.20;

    public function __construct(
        private readonly LanguageNormalizer $normalizer = new LanguageNormalizer()
    ) {}

    /**
     * @return array{is_eligible: bool, passed_criteria: array<int, string>, failed_reasons: array<int, string>}
     */
    public function evaluateEligibility(UserProfile $profile, Scholarship $scholarship): array
    {
        $passed = [];
        $failed = [];

        // 1. Target degree
        $allowedDegrees = array_map(
            static fn ($degree) => strtoupper(trim((string) $degree)),
            $scholarship->target_degrees ?? []
        );
        $userDegree = strtoupper(trim((string) $profile->target_degree));

        if (empty($allowedDegrees) || in_array($userDegree, $allowedDegrees, true)) {
            $passed[] = "Jenjang sesuai: {$userDegree}";
        } else {
            $failed[] = "Jenjang target ({$userDegree}) tidak dibuka (tersedia: ".implode(', ', $allowedDegrees).')';
        }

        // 2. Maximum age
        if ($scholarship->max_age !== null) {
            if ((int) $profile->age <= (int) $scholarship->max_age) {
                $passed[] = "Usia memenuhi syarat ({$profile->age} <= {$scholarship->max_age} th)";
            } else {
                $failed[] = "Usia ({$profile->age} th) melebihi batas maksimal ({$scholarship->max_age} th)";
            }
        } else {
            $passed[] = 'Tidak ada batasan usia maksimal';
        }

        // 3. Minimum GPA
        $minGpa = (float) ($scholarship->min_gpa ?? 0.0);
        $userGpa = (float) $profile->gpa;
        if ($minGpa <= 0.0 || $userGpa >= $minGpa) {
            $passed[] = $minGpa <= 0.0
                ? 'Tidak ada batas IPK minimum'
                : sprintf('IPK memenuhi syarat (%.2f >= %.2f)', $userGpa, $minGpa);
        } else {
            $failed[] = sprintf('IPK (%.2f) di bawah batas minimum (%.2f)', $userGpa, $minGpa);
        }

        // 4. Language check (null-safe)
        if (! $this->normalizer->hasAnyLanguageRequirement($scholarship)) {
            $passed[] = 'Tidak ada syarat sertifikat bahasa wajib';
        } else {
            $langPassed = $this->passesLanguageRequirement($profile, $scholarship);
            if ($langPassed) {
                $passed[] = 'Sertifikat bahasa memenuhi kriteria';
            } else {
                $failed[] = 'Skor sertifikat bahasa belum memenuhi syarat minimum';
            }
        }

        // 5. Country overlap
        $scholarshipCountries = array_map(
            static fn ($country) => strtolower(trim((string) $country)),
            $scholarship->eligible_countries ?? []
        );
        $userCountries = array_map(
            static fn ($country) => strtolower(trim((string) $country)),
            $profile->target_countries ?? []
        );

        $isGlobal = empty($scholarshipCountries)
            || empty($userCountries)
            || in_array('global', $scholarshipCountries, true)
            || in_array('global', $userCountries, true);
        $hasOverlap = ! empty(array_intersect($userCountries, $scholarshipCountries));

        if ($isGlobal || $hasOverlap) {
            $passed[] = 'Negara target sesuai cakupan beasiswa';
        } else {
            $failed[] = 'Negara target di luar cakupan beasiswa ('.implode(', ', $scholarship->eligible_countries ?? []).')';
        }

        return [
            'is_eligible' => empty($failed),
            'passed_criteria' => $passed,
            'failed_reasons' => $failed,
        ];
    }

    /**
     * @return array{academic_score: float, language_score: float, experience_score: float, portfolio_score: float, overall_fit_score: float}
     */
    public function calculateDimensions(UserProfile $profile, Scholarship $scholarship): array
    {
        // 1. Academic score (35%) — strict piecewise GPA + separate penalty below min_gpa
        $gpa = max(0.0, min(4.0, (float) $profile->gpa));
        $minGpa = max(0.0, (float) ($scholarship->min_gpa ?? 0.0));

        if ($gpa >= 3.85) {
            $academic = 100.0;
        } elseif ($gpa >= 3.50) {
            $academic = 85.0 + (($gpa - 3.50) / 0.35) * 15.0;
        } elseif ($gpa >= 3.00) {
            $academic = 70.0 + (($gpa - 3.00) / 0.50) * 15.0;
        } elseif ($gpa >= 2.50) {
            $academic = 55.0 + (($gpa - 2.50) / 0.50) * 15.0;
        } else {
            $academic = max(0.0, ($gpa / 2.50) * 55.0);
        }

        if ($minGpa > 0.0 && $gpa < $minGpa) {
            $penalty = max(0.3, $gpa / $minGpa);
            $academic *= $penalty;
        }

        // 2. Language score (25%) — 100 when no language requirement
        $userIelts = $this->normalizer->getBestIeltsEquivalent($profile);
        $reqIelts = $this->normalizer->getScholarshipMinIelts($scholarship);

        if ($reqIelts <= 0.0) {
            $language = 100.0;
        } else {
            $surplus = $userIelts - $reqIelts;
            if ($surplus >= 1.0) {
                $language = 100.0;
            } elseif ($surplus >= 0.0) {
                $language = 85.0 + ($surplus * 15.0);
            } else {
                $language = max(0.0, 70.0 - (abs($surplus) * 25.0));
            }
        }

        // 3. Work experience score (20%) — neutral 85 when no minimum requirement
        $minExp = max(0.0, (float) ($scholarship->min_work_exp_years ?? 0.0));
        $exp = max(0.0, (float) ($profile->work_exp_years ?? 0.0));

        if ($minExp <= 0.0) {
            if ($exp >= 4.0) {
                $experience = 100.0;
            } elseif ($exp >= 2.0) {
                $experience = 90.0;
            } elseif ($exp > 0.0) {
                $experience = 80.0 + min(10.0, $exp * 10.0);
            } else {
                $experience = 85.0;
            }
        } else {
            if ($exp < $minExp) {
                $experience = ($exp / max(1.0, $minExp)) * 60.0;
            } elseif ($exp >= ($minExp + 2.0) || $exp >= 4.0) {
                $experience = 100.0;
            } else {
                $experience = 80.0 + min(20.0, ($exp - $minExp) * 10.0);
            }
        }

        // 4. Portfolio & contribution score (20%)
        $publications = max(0, (int) ($profile->publications_count ?? 0));
        $leadership = max(0, (int) ($profile->leadership_roles_count ?? 0));
        $communityBonus = $profile->has_community_service ? 20.0 : 0.0;

        $portfolio = ($publications * 20.0) + ($leadership * 15.0) + $communityBonus;

        $academic = $this->clampScore($academic);
        $language = $this->clampScore($language);
        $experience = $this->clampScore($experience);
        $portfolio = $this->clampScore($portfolio);

        $overall = $this->clampScore(
            (self::WEIGHT_ACADEMIC * $academic)
            + (self::WEIGHT_LANGUAGE * $language)
            + (self::WEIGHT_EXPERIENCE * $experience)
            + (self::WEIGHT_PORTFOLIO * $portfolio)
        );

        return [
            'academic_score' => $academic,
            'language_score' => $language,
            'experience_score' => $experience,
            'portfolio_score' => $portfolio,
            'overall_fit_score' => $overall,
        ];
    }

    public function classifyQuadrant(float $overallFitScore, bool $isEligible): string
    {
        if (! $isEligible) {
            return 'INELIGIBLE';
        }

        return match (true) {
            $overallFitScore >= 80.0 => 'SAFETY',
            $overallFitScore >= 60.0 => 'TARGET',
            default => 'REACH',
        };
    }

    /**
     * @return array<int, string>
     */
    public function generateGaps(UserProfile $profile, Scholarship $scholarship): array
    {
        $gaps = [];

        $minGpa = (float) ($scholarship->min_gpa ?? 0.0);
        if ($minGpa > 0.0 && (float) $profile->gpa < $minGpa) {
            $deficit = $minGpa - (float) $profile->gpa;
            $gaps[] = sprintf('IPK kurang +%.2f untuk memenuhi batas minimum (%.2f).', $deficit, $minGpa);
        }

        $reqIelts = $this->normalizer->getScholarshipMinIelts($scholarship);
        $userIelts = $this->normalizer->getBestIeltsEquivalent($profile);
        if ($reqIelts > 0.0 && $userIelts < $reqIelts) {
            $deficit = $reqIelts - $userIelts;
            $gaps[] = sprintf('Skor bahasa kurang +%.1f IELTS equivalent untuk mencapai batas aman (%.1f).', $deficit, $reqIelts);
        }

        $minExp = (float) ($scholarship->min_work_exp_years ?? 0.0);
        if ($minExp > 0.0 && (float) ($profile->work_exp_years ?? 0.0) < $minExp) {
            $deficit = $minExp - (float) ($profile->work_exp_years ?? 0.0);
            $gaps[] = sprintf('Pengalaman kerja kurang %.1f tahun dari rekomendasi (%.1f th).', $deficit, $minExp);
        }

        if ($scholarship->requires_publications && (int) ($profile->publications_count ?? 0) < 1) {
            $gaps[] = 'Beasiswa ini memprioritaskan rekam jejak riset (siapkan minimal 1 draf publikasi).';
        }

        if ($scholarship->requires_leadership && (int) ($profile->leadership_roles_count ?? 0) < 1) {
            $gaps[] = 'Beasiswa ini menekankan kepemimpinan (tambahkan bukti peran leadership atau organisasi).';
        }

        return $gaps;
    }

    /**
     * @return array<string, mixed>
     */
    public function matchScholarship(UserProfile $profile, Scholarship $scholarship): array
    {
        $eligibility = $this->evaluateEligibility($profile, $scholarship);
        $scores = $this->calculateDimensions($profile, $scholarship);
        $quadrant = $this->classifyQuadrant($scores['overall_fit_score'], $eligibility['is_eligible']);
        $gaps = $this->generateGaps($profile, $scholarship);

        return [
            'scholarship_id' => $scholarship->id,
            'slug' => $scholarship->slug,
            'name' => $scholarship->name,
            'provider' => $scholarship->provider,
            'funding_type' => $scholarship->funding_type,
            'deadline_date' => $scholarship->deadline_date?->toDateString(),
            'is_eligible' => $eligibility['is_eligible'],
            'passed_criteria' => $eligibility['passed_criteria'],
            'failed_reasons' => $eligibility['failed_reasons'],
            'overall_fit_score' => $scores['overall_fit_score'],
            'quadrant' => $quadrant,
            'academic_score' => $scores['academic_score'],
            'language_score' => $scores['language_score'],
            'experience_score' => $scores['experience_score'],
            'portfolio_score' => $scores['portfolio_score'],
            'gaps' => $gaps,
        ];
    }

    /**
     * @param  iterable<int, Scholarship>  $scholarships
     * @return array<int, array<string, mixed>>
     */
    public function matchAll(UserProfile $profile, iterable $scholarships): array
    {
        $results = [];
        foreach ($scholarships as $scholarship) {
            $results[] = $this->matchScholarship($profile, $scholarship);
        }

        usort($results, static function (array $a, array $b): int {
            if ($a['is_eligible'] !== $b['is_eligible']) {
                return $b['is_eligible'] <=> $a['is_eligible'];
            }

            return $b['overall_fit_score'] <=> $a['overall_fit_score'];
        });

        return $results;
    }

    /**
     * Persist a matching snapshot to user_match_history scoped strictly to the profile owner.
     *
     * @param  array<int, array<string, mixed>>  $results
     */
    public function saveSnapshot(UserProfile $profile, array $results): int
    {
        if (empty($results)) {
            return 0;
        }

        $now = Carbon::now();
        $rows = array_map(static fn (array $result): array => [
            'user_id' => $profile->user_id,
            'scholarship_id' => $result['scholarship_id'],
            'overall_fit_score' => $result['overall_fit_score'],
            'quadrant' => $result['quadrant'],
            'academic_score' => $result['academic_score'],
            'language_score' => $result['language_score'],
            'experience_score' => $result['experience_score'],
            'portfolio_score' => $result['portfolio_score'],
            'is_eligible' => $result['is_eligible'],
            'calculated_at' => $now,
        ], $results);

        DB::transaction(static function () use ($rows): void {
            UserMatchHistory::query()->insert($rows);
        });

        return count($rows);
    }

    private function passesLanguageRequirement(UserProfile $profile, Scholarship $scholarship): bool
    {
        $directChecks = [];

        if ($scholarship->min_ielts !== null && (float) $scholarship->min_ielts > 0.0) {
            $directChecks[] = $profile->ielts_score !== null && (float) $profile->ielts_score >= (float) $scholarship->min_ielts;
        }
        if ($scholarship->min_toefl_ibt !== null && (int) $scholarship->min_toefl_ibt > 0) {
            $directChecks[] = $profile->toefl_ibt_score !== null && (int) $profile->toefl_ibt_score >= (int) $scholarship->min_toefl_ibt;
        }
        if ($scholarship->min_toefl_itp !== null && (int) $scholarship->min_toefl_itp > 0) {
            $directChecks[] = $profile->toefl_itp_score !== null && (int) $profile->toefl_itp_score >= (int) $scholarship->min_toefl_itp;
        }
        if ($scholarship->min_duolingo !== null && (int) $scholarship->min_duolingo > 0) {
            $directChecks[] = $profile->duolingo_score !== null && (int) $profile->duolingo_score >= (int) $scholarship->min_duolingo;
        }
        if ($scholarship->min_toeic !== null && (int) $scholarship->min_toeic > 0) {
            $directChecks[] = $profile->toeic_score !== null && (int) $profile->toeic_score >= (int) $scholarship->min_toeic;
        }

        if (in_array(true, $directChecks, true)) {
            return true;
        }

        $bestUser = $this->normalizer->getBestIeltsEquivalent($profile);
        $minReq = $this->normalizer->getScholarshipMinIelts($scholarship);

        return $bestUser > 0.0 && $bestUser >= $minReq;
    }

    private function clampScore(float $score): float
    {
        return round(max(0.0, min(100.0, $score)), 2);
    }
}
