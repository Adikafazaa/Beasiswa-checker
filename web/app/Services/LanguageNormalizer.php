<?php

namespace App\Services;

use App\Models\Scholarship;
use App\Models\UserProfile;

class LanguageNormalizer
{
    public function toeflIbtToIelts(?int $score): float
    {
        if ($score === null || $score <= 0) {
            return 0.0;
        }

        return match (true) {
            $score >= 118 => 9.0,
            $score >= 115 => 8.5,
            $score >= 110 => 8.0,
            $score >= 102 => 7.5,
            $score >= 94 => 7.0,
            $score >= 79 => 6.5,
            $score >= 60 => 6.0,
            $score >= 46 => 5.5,
            $score >= 35 => 5.0,
            default => max(0.0, round(($score / 35.0) * 4.5, 1)),
        };
    }

    public function toeflItpToIelts(?int $score): float
    {
        if ($score === null || $score <= 0) {
            return 0.0;
        }

        return match (true) {
            $score >= 677 => 9.0,
            $score >= 660 => 8.5,
            $score >= 640 => 8.0,
            $score >= 610 => 7.5,
            $score >= 580 => 7.0,
            $score >= 550 => 6.5,
            $score >= 500 => 6.0,
            $score >= 470 => 5.5,
            $score >= 440 => 5.0,
            default => max(0.0, round(($score / 440.0) * 4.5, 1)),
        };
    }

    public function duolingoToIelts(?int $score): float
    {
        if ($score === null || $score <= 0) {
            return 0.0;
        }

        return match (true) {
            $score >= 155 => 9.0,
            $score >= 145 => 8.5,
            $score >= 135 => 8.0,
            $score >= 125 => 7.5,
            $score >= 115 => 7.0,
            $score >= 105 => 6.5,
            $score >= 95 => 6.0,
            $score >= 85 => 5.5,
            $score >= 75 => 5.0,
            default => max(0.0, round(($score / 75.0) * 4.5, 1)),
        };
    }

    public function toeicToIelts(?int $score): float
    {
        if ($score === null || $score <= 0) {
            return 0.0;
        }

        return match (true) {
            $score >= 970 => 9.0,
            $score >= 945 => 8.5,
            $score >= 890 => 8.0,
            $score >= 830 => 7.5,
            $score >= 785 => 7.0,
            $score >= 700 => 6.5,
            $score >= 600 => 6.0,
            $score >= 500 => 5.5,
            $score >= 400 => 5.0,
            default => max(0.0, round(($score / 400.0) * 4.5, 1)),
        };
    }

    public function getBestIeltsEquivalent(UserProfile $profile): float
    {
        $scores = [
            $this->clampIelts((float) ($profile->ielts_score ?? 0.0)),
            $this->toeflIbtToIelts($profile->toefl_ibt_score !== null ? (int) $profile->toefl_ibt_score : null),
            $this->toeflItpToIelts($profile->toefl_itp_score !== null ? (int) $profile->toefl_itp_score : null),
            $this->duolingoToIelts($profile->duolingo_score !== null ? (int) $profile->duolingo_score : null),
            $this->toeicToIelts($profile->toeic_score !== null ? (int) $profile->toeic_score : null),
        ];

        return max($scores);
    }

    public function getScholarshipMinIelts(Scholarship $scholarship): float
    {
        $requirements = [];

        if ($scholarship->min_ielts !== null && (float) $scholarship->min_ielts > 0.0) {
            $requirements[] = $this->clampIelts((float) $scholarship->min_ielts);
        }
        if ($scholarship->min_toefl_ibt !== null && (int) $scholarship->min_toefl_ibt > 0) {
            $requirements[] = $this->toeflIbtToIelts((int) $scholarship->min_toefl_ibt);
        }
        if ($scholarship->min_toefl_itp !== null && (int) $scholarship->min_toefl_itp > 0) {
            $requirements[] = $this->toeflItpToIelts((int) $scholarship->min_toefl_itp);
        }
        if ($scholarship->min_duolingo !== null && (int) $scholarship->min_duolingo > 0) {
            $requirements[] = $this->duolingoToIelts((int) $scholarship->min_duolingo);
        }
        if ($scholarship->min_toeic !== null && (int) $scholarship->min_toeic > 0) {
            $requirements[] = $this->toeicToIelts((int) $scholarship->min_toeic);
        }

        return empty($requirements) ? 0.0 : min($requirements);
    }

    public function hasAnyLanguageRequirement(Scholarship $scholarship): bool
    {
        return $this->getScholarshipMinIelts($scholarship) > 0.0;
    }

    private function clampIelts(float $score): float
    {
        return max(0.0, min(9.0, round($score, 1)));
    }
}
