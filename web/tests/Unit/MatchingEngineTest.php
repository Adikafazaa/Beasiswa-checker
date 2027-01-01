<?php

namespace Tests\Unit;

use App\Models\Scholarship;
use App\Models\UserProfile;
use App\Services\MatchingEngineService;
use PHPUnit\Framework\TestCase;

class MatchingEngineTest extends TestCase
{
    private MatchingEngineService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new MatchingEngineService();
    }

    public function test_strong_eligible_profile_classifies_as_safety(): void
    {
        $profile = new UserProfile([
            'age' => 24,
            'target_degree' => 'S2',
            'gpa' => 3.75,
            'ielts_score' => 7.5,
            'work_exp_years' => 3.0,
            'publications_count' => 1,
            'leadership_roles_count' => 2,
            'has_community_service' => true,
            'target_countries' => ['UK'],
        ]);

        $scholarship = new Scholarship([
            'id' => 1,
            'slug' => 'chevening_uk',
            'name' => 'Chevening UK',
            'provider' => 'FCDO',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['UK'],
            'max_age' => 35,
            'min_gpa' => 3.30,
            'min_ielts' => 6.5,
            'min_work_exp_years' => 2.0,
            'requires_leadership' => true,
            'requires_publications' => false,
        ]);

        $result = $this->engine->matchScholarship($profile, $scholarship);

        $this->assertTrue($result['is_eligible']);
        $this->assertSame('SAFETY', $result['quadrant']);
        $this->assertGreaterThanOrEqual(80.0, $result['overall_fit_score']);
        $this->assertLessThanOrEqual(100.0, $result['overall_fit_score']);
        $this->assertEmpty($result['gaps']);
    }

    public function test_handles_zero_requirements_without_division_by_zero(): void
    {
        $profile = new UserProfile([
            'age' => 21,
            'target_degree' => 'S1',
            'gpa' => 3.50,
            'ielts_score' => null,
            'work_exp_years' => 0.0,
            'publications_count' => 0,
            'leadership_roles_count' => 0,
            'has_community_service' => false,
            'target_countries' => ['Indonesia'],
        ]);

        $scholarship = new Scholarship([
            'id' => 2,
            'slug' => 'no_req',
            'name' => 'No Requirement Scholarship',
            'provider' => 'Gov',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S1'],
            'eligible_countries' => ['Indonesia'],
            'max_age' => null,
            'min_gpa' => 0.0,
            'min_ielts' => null,
            'min_work_exp_years' => 0.0,
        ]);

        $result = $this->engine->matchScholarship($profile, $scholarship);

        $this->assertTrue($result['is_eligible']);
        $this->assertSame(100.0, $result['language_score']);
        $this->assertSame(85.0, $result['experience_score']);
        $this->assertSame('TARGET', $result['quadrant']);
    }

    public function test_gatekeeper_failure_marks_scholarship_ineligible(): void
    {
        $profile = new UserProfile([
            'age' => 40,
            'target_degree' => 'S2',
            'gpa' => 2.75,
            'ielts_score' => null,
            'work_exp_years' => 0.0,
            'publications_count' => 0,
            'leadership_roles_count' => 0,
            'has_community_service' => false,
            'target_countries' => ['Japan'],
        ]);

        $scholarship = new Scholarship([
            'id' => 3,
            'slug' => 'strict_uk',
            'name' => 'Strict UK',
            'provider' => 'UK',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['UK'],
            'max_age' => 35,
            'min_gpa' => 3.20,
            'min_ielts' => 6.5,
            'min_work_exp_years' => 2.0,
            'requires_leadership' => true,
            'requires_publications' => true,
        ]);

        $result = $this->engine->matchScholarship($profile, $scholarship);

        $this->assertFalse($result['is_eligible']);
        $this->assertSame('INELIGIBLE', $result['quadrant']);
        $this->assertCount(4, $result['failed_reasons']);
        $this->assertCount(5, $result['gaps']);
    }

    public function test_global_country_and_sorting_prioritizes_eligible_scholarships(): void
    {
        $profile = new UserProfile([
            'age' => 23,
            'target_degree' => 'S2',
            'gpa' => 3.40,
            'ielts_score' => 6.5,
            'work_exp_years' => 1.0,
            'publications_count' => 0,
            'leadership_roles_count' => 1,
            'has_community_service' => false,
            'target_countries' => ['Germany'],
        ]);

        $ineligible = (new Scholarship([
            'slug' => 'age_locked',
            'name' => 'Age Locked',
            'provider' => 'A',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['Global'],
            'max_age' => 20,
            'min_gpa' => 2.50,
            'min_work_exp_years' => 0.0,
        ]))->forceFill(['id' => 10]);

        $eligible = (new Scholarship([
            'slug' => 'global_open',
            'name' => 'Global Open',
            'provider' => 'B',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['Global'],
            'max_age' => 35,
            'min_gpa' => 3.00,
            'min_ielts' => 6.5,
            'min_work_exp_years' => 0.0,
        ]))->forceFill(['id' => 11]);

        $sorted = $this->engine->matchAll($profile, [$ineligible, $eligible]);

        $this->assertSame(11, $sorted[0]['scholarship_id']);
        $this->assertTrue($sorted[0]['is_eligible']);
        $this->assertSame(10, $sorted[1]['scholarship_id']);
        $this->assertFalse($sorted[1]['is_eligible']);
    }

    public function test_empty_user_target_countries_matches_all_countries(): void
    {
        $profile = new UserProfile([
            'age' => 23,
            'target_degree' => 'S2',
            'gpa' => 3.50,
            'work_exp_years' => 0.0,
            'target_countries' => [],
        ]);

        $scholarship = new Scholarship([
            'slug' => 'japan_only',
            'name' => 'Japan Only',
            'provider' => 'JASSO',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['Japan'],
            'min_gpa' => 3.00,
            'min_work_exp_years' => 0.0,
        ]);

        $result = $this->engine->evaluateEligibility($profile, $scholarship);

        $this->assertTrue($result['is_eligible']);
    }
}
