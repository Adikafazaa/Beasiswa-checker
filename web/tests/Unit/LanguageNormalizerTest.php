<?php

namespace Tests\Unit;

use App\Models\Scholarship;
use App\Models\UserProfile;
use App\Services\LanguageNormalizer;
use PHPUnit\Framework\TestCase;

class LanguageNormalizerTest extends TestCase
{
    private LanguageNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new LanguageNormalizer();
    }

    public function test_converts_null_and_zero_scores_safely(): void
    {
        $this->assertSame(0.0, $this->normalizer->toeflIbtToIelts(null));
        $this->assertSame(0.0, $this->normalizer->toeflIbtToIelts(0));
        $this->assertSame(0.0, $this->normalizer->toeflItpToIelts(null));
        $this->assertSame(0.0, $this->normalizer->duolingoToIelts(null));
        $this->assertSame(0.0, $this->normalizer->toeicToIelts(null));
    }

    public function test_converts_cefr_thresholds_to_ielts_equivalent(): void
    {
        $this->assertSame(9.0, $this->normalizer->toeflIbtToIelts(120));
        $this->assertSame(7.0, $this->normalizer->toeflIbtToIelts(94));
        $this->assertSame(6.5, $this->normalizer->toeflIbtToIelts(79));
        $this->assertSame(6.0, $this->normalizer->toeflIbtToIelts(60));

        $this->assertSame(9.0, $this->normalizer->toeflItpToIelts(677));
        $this->assertSame(6.5, $this->normalizer->toeflItpToIelts(550));
        $this->assertSame(5.0, $this->normalizer->toeflItpToIelts(440));

        $this->assertSame(9.0, $this->normalizer->duolingoToIelts(160));
        $this->assertSame(7.5, $this->normalizer->duolingoToIelts(125));
        $this->assertSame(6.5, $this->normalizer->duolingoToIelts(105));

        $this->assertSame(9.0, $this->normalizer->toeicToIelts(980));
        $this->assertSame(7.0, $this->normalizer->toeicToIelts(785));
        $this->assertSame(6.5, $this->normalizer->toeicToIelts(700));
    }

    public function test_picks_best_user_ielts_equivalent_across_tests(): void
    {
        $profile = new UserProfile([
            'ielts_score' => 6.0,
            'toefl_ibt_score' => 102, // 7.5 IELTS eq
            'toefl_itp_score' => 550, // 6.5 IELTS eq
            'duolingo_score' => null,
            'toeic_score' => 700,     // 6.5 IELTS eq
        ]);

        $this->assertSame(7.5, $this->normalizer->getBestIeltsEquivalent($profile));

        $empty = new UserProfile([
            'ielts_score' => null,
            'toefl_ibt_score' => null,
            'toefl_itp_score' => null,
            'duolingo_score' => null,
            'toeic_score' => null,
        ]);

        $this->assertSame(0.0, $this->normalizer->getBestIeltsEquivalent($empty));
    }

    public function test_returns_lowest_required_ielts_or_zero_when_none(): void
    {
        $noReq = new Scholarship([
            'min_ielts' => null,
            'min_toefl_ibt' => null,
            'min_toefl_itp' => null,
            'min_duolingo' => null,
            'min_toeic' => null,
        ]);

        $this->assertSame(0.0, $this->normalizer->getScholarshipMinIelts($noReq));
        $this->assertFalse($this->normalizer->hasAnyLanguageRequirement($noReq));

        $multiReq = new Scholarship([
            'min_ielts' => 6.5,
            'min_toefl_ibt' => 60, // 6.0 IELTS eq
            'min_toeic' => 785,    // 7.0 IELTS eq
        ]);

        $this->assertSame(6.0, $this->normalizer->getScholarshipMinIelts($multiReq));
        $this->assertTrue($this->normalizer->hasAnyLanguageRequirement($multiReq));
    }
}
