<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function seedScholarships(): array
    {
        $uk = Scholarship::create([
            'slug' => 'chevening-uk-test',
            'source_url' => 'https://www.chevening.org',
            'name' => 'Chevening UK Test',
            'provider' => 'FCDO',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['UK'],
            'min_gpa' => 3.00,
            'min_work_exp_years' => 2,
            'deadline_date' => now()->toDateString(),
        ]);

        $global = Scholarship::create([
            'slug' => 'global-fellowship-test',
            'source_url' => 'https://example.org/global',
            'name' => 'Global Fellowship',
            'provider' => 'Global Org',
            'funding_type' => 'PARTIAL',
            'target_degrees' => ['S1', 'NON_DEGREE'],
            'eligible_countries' => ['Global'],
            'min_gpa' => 2.50,
            'min_work_exp_years' => 0,
            'deadline_date' => now()->subDays(5)->toDateString(),
        ]);

        return [$uk, $global];
    }

    public function test_catalog_filters_by_country_including_global_and_marks_today_deadline_open(): void
    {
        $this->withoutVite();
        [$uk, $global] = $this->seedScholarships();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/scholarships?country=UK')
            ->assertOk()
            ->assertSee($uk->name)
            ->assertSee($global->name)
            ->assertSee('Dibuka');
    }

    public function test_catalog_search_and_open_only_filter(): void
    {
        $this->withoutVite();
        [$uk, $global] = $this->seedScholarships();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/scholarships?open_only=1&q=Chevening')
            ->assertOk()
            ->assertSee($uk->name)
            ->assertDontSee($global->name);
    }

    public function test_detail_and_portals_pages_render_for_authenticated_user(): void
    {
        $this->withoutVite();
        [$uk] = $this->seedScholarships();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get("/scholarships/{$uk->slug}")
            ->assertOk()
            ->assertSee('Situs Resmi')
            ->assertSee('Dibuka');

        $this->actingAs($user)
            ->get('/portals')
            ->assertOk()
            ->assertSee('Portal Instansi Beasiswa')
            ->assertSee('Buka Portal');
    }

    public function test_open_filter_includes_flexible_deadlines_but_excludes_expired_programs(): void
    {
        $this->withoutVite();
        [$uk] = $this->seedScholarships();
        $uk->update(['deadline_date' => null]);
        $this->actingAs(User::factory()->create())->get('/scholarships?open_only=1')
            ->assertOk()->assertViewHas('scholarships', fn ($rows) => $rows->pluck('id')->all() === [$uk->id]);
    }

    public function test_search_treats_wildcards_and_escape_characters_as_literal_text(): void
    {
        $this->withoutVite();
        [$uk] = $this->seedScholarships();
        $uk->update(['name' => '100% Full_Award', 'provider' => 'UK!Test\\2026']);
        $this->actingAs(User::factory()->create());
        foreach (['%', '_', '!', '\\', '100%', 'Test\\2'] as $search) {
            $this->get('/scholarships?'.http_build_query(['q' => $search]))
                ->assertOk()->assertViewHas('scholarships', fn ($rows) => $rows->pluck('id')->all() === [$uk->id]);
        }
    }
}
