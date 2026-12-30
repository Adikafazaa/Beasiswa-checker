<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Services\MatchingEngineService;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function applicant(): User
    {
        $user = User::factory()->create();
        $user->profile()->create([
            'age' => 23,
            'gpa' => 3.65,
            'target_degree' => 'S2',
            'major_field' => 'Informatika',
            'target_countries' => ['Japan'],
            'ielts_score' => 7,
        ]);

        return $user;
    }

    public function test_requires_login_and_handles_missing_profile_or_empty_catalog(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()->assertSee('Lengkapi Profil Akademikmu')->assertDontSee('chart-top');
        $this->actingAs($this->applicant())->get('/dashboard')
            ->assertOk()->assertSee('Belum ada program')->assertDontSee('chart-top');
    }

    public function test_matrix_and_charts_match_engine_and_filter_before_pagination(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $user = $this->applicant();
        $expected = app(MatchingEngineService::class)->matchAll($user->profile, Scholarship::orderBy('name')->get());
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('chart-top')->assertSee('chart-pillars')
            ->assertSee('SAFETY')->assertSee('TARGET')->assertSee('REACH')->assertSee('INELIGIBLE')
            ->assertViewHas('counts', fn ($counts) => array_sum($counts) === count($expected))
            ->assertViewHas('chart', fn ($chart) => $chart['scores'] === array_column(array_slice($expected, 0, 5), 'overall_fit_score'))
            ->assertViewHas('matrix', fn ($matrix) => $matrix->count() === 10);
        $this->get('/dashboard?page=2')->assertOk()
            ->assertViewHas('matrix', fn ($matrix) => $matrix->currentPage() === 2);
        $this->get('/dashboard?quadrant=INELIGIBLE')->assertOk()
            ->assertViewHas('matrix', fn ($matrix) => $matrix->isNotEmpty() && $matrix->every(fn ($row) => ! $row['is_eligible']));
        $program = Scholarship::first();
        $eligibility = app(MatchingEngineService::class)->evaluateEligibility($user->profile, $program);
        $this->get('/scholarships/'.$program->slug)->assertOk()
            ->assertViewHas('eligibility', fn ($data) => $data['gaps'] === $eligibility['failed_reasons']);
        Http::assertNothingSent();
    }

    public function test_advice_is_on_demand_cached_and_exports_are_scoped_to_signed_in_user(): void
    {
        config(['services.gemini.key' => '', 'services.deepseek.key' => '',
            'services.gemini.api_key' => '', 'services.deepseek.api_key' => '']);
        $this->seed(ScholarshipSeeder::class);
        $other = $this->applicant();
        $other->profile()->update(['last_ai_analysis' => 'Rahasia akun lain']);
        $user = $this->applicant();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('Rahasia akun lain');
        $this->assertNull($user->fresh()->profile->last_ai_analysis);
        $response = $this->postJson(route('ai-advisor.generate'))->assertOk()->assertJsonPath('source', 'rule_based');
        $this->assertSame($response->json('advice'), $user->fresh()->profile->last_ai_analysis);
        $this->get(route('reports.export.json'))->assertOk()->assertJsonPath('user.name', $user->name)
            ->assertJsonPath('ai_analysis', $response->json('advice'))->assertHeader('Content-Disposition');
        $this->get(route('reports.export.markdown'))->assertOk()->assertHeader('Content-Disposition')
            ->assertDontSee('Rahasia akun lain');
        Http::assertNothingSent();
    }

    public function test_cache_reuses_matches_for_filters_and_pages_but_tracks_input_changes(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $user = $this->applicant();
        $engine = app(MatchingEngineService::class);
        $this->mock(MatchingEngineService::class, function ($mock) use ($engine) {
            $mock->shouldReceive('matchAll')->times(4)->andReturnUsing([$engine, 'matchAll']);
        });
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->get('/dashboard?page=2')->assertOk();
        $this->get('/dashboard?quadrant=REACH')->assertOk();
        Scholarship::first()->update(['min_gpa' => 3.87]);
        $this->get('/dashboard')->assertOk();
        $user->profile->update(['gpa' => 3.92]);
        $this->get('/dashboard')->assertOk();
        $this->actingAs($this->applicant())->get('/dashboard')->assertOk();
    }
}
