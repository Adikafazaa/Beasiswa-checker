<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserScholarshipFlag;
use App\Services\AiAdvisorService;
use App\Services\ScholarshipImporterService;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScraperImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_from_url_updates_master_without_overwriting_user_flags(): void
    {
        $this->seed(ScholarshipSeeder::class);

        $user = User::factory()->create();
        $lpdp = Scholarship::where('slug', 'lpdp_reguler')->firstOrFail();

        UserScholarshipFlag::create([
            'user_id' => $user->id,
            'scholarship_id' => $lpdp->id,
            'is_bookmarked' => true,
            'priority_level' => 'HIGH',
            'application_status' => 'DRAFTING',
            'personal_notes' => 'Esai kontribusi sudah 80%.',
        ]);

        Http::fake([
            '*/scrape' => Http::response([
                'status' => 'SUCCESS',
                'source_name' => 'https://example.org/scholarships',
                'items' => [
                    [
                        'slug' => 'lpdp_reguler',
                        'source_url' => 'https://lpdp.kemenkeu.go.id',
                        'name' => 'LPDP Reguler Updated 2026',
                        'provider' => 'Kementerian Keuangan RI',
                        'funding_type' => 'FULLY_FUNDED',
                        'target_degrees' => ['S2', 'S3'],
                        'eligible_countries' => ['UK', 'USA', 'Indonesia'],
                        'max_age' => 35,
                        'min_gpa' => 3.0,
                        'min_ielts' => 6.5,
                        'min_work_exp_years' => 0,
                        'requires_leadership' => true,
                        'requires_publications' => false,
                        'priority_fields' => ['STEM'],
                        'deadline_date' => '2026-07-15',
                        'description' => 'Updated description.',
                    ],
                    [
                        'slug' => 'daad-epos-2026-abcd1234',
                        'source_url' => 'https://www2.daad.de/epos',
                        'name' => 'DAAD EPOS 2026',
                        'provider' => 'DAAD',
                        'funding_type' => 'FULLY_FUNDED',
                        'target_degrees' => ['S2'],
                        'eligible_countries' => ['Germany'],
                        'max_age' => 36,
                        'min_gpa' => 3.0,
                        'min_ielts' => 6.5,
                        'min_work_exp_years' => 2,
                        'requires_leadership' => true,
                        'requires_publications' => false,
                        'priority_fields' => [],
                        'deadline_date' => '2026-10-15',
                        'description' => 'Germany fully funded scholarship.',
                    ],
                ],
                'error' => null,
            ], 200),
        ]);

        $importer = app(ScholarshipImporterService::class);
        $log = $importer->importFromUrl('https://example.org/scholarships');

        $this->assertSame('SUCCESS', $log->status);
        $this->assertSame(2, $log->items_found);
        $this->assertSame(1, $log->items_inserted);
        $this->assertSame(1, $log->items_updated);
        $this->assertSame(0, $log->items_failed);

        $this->assertDatabaseHas('scholarships', [
            'slug' => 'lpdp_reguler',
            'name' => 'LPDP Reguler Updated 2026',
        ]);
        $this->assertDatabaseHas('scholarships', [
            'slug' => 'daad-epos-2026-abcd1234',
            'name' => 'DAAD EPOS 2026',
        ]);

        // Critical invariant: bookmark & personal notes MUST remain intact
        $this->assertDatabaseHas('user_scholarship_flags', [
            'user_id' => $user->id,
            'scholarship_id' => $lpdp->id,
            'is_bookmarked' => true,
            'priority_level' => 'HIGH',
            'application_status' => 'DRAFTING',
            'personal_notes' => 'Esai kontribusi sudah 80%.',
        ]);

        $this->assertDatabaseHas('scrape_logs', [
            'id' => $log->id,
            'status' => 'SUCCESS',
            'items_updated' => 1,
        ]);
    }

    public function test_import_from_text_logs_failure_when_scraper_returns_failed(): void
    {
        Http::fake([
            '*/extract' => Http::response([
                'status' => 'FAILED',
                'source_name' => 'manual_paste',
                'items' => [],
                'error' => 'Scraper error simulated.',
            ], 200),
        ]);

        $log = app(ScholarshipImporterService::class)->importFromText('Teks tidak valid', 'manual_paste');

        $this->assertSame('FAILED', $log->status);
        $this->assertSame('Scraper error simulated.', $log->error_message);
        $this->assertDatabaseCount('scrape_logs', 1);
    }

    public function test_ai_advisor_falls_back_to_rule_based_without_api_keys(): void
    {
        config()->set('services.gemini.key', null);
        config()->set('services.deepseek.key', null);

        $user = User::factory()->create();
        $profile = UserProfile::create([
            'user_id' => $user->id,
            'age' => 23,
            'target_degree' => 'S2',
            'gpa' => 3.50,
            'major_field' => 'CS',
            'ielts_score' => 6.0,
            'publications_count' => 0,
            'leadership_roles_count' => 0,
            'target_countries' => ['UK'],
        ]);

        $result = app(AiAdvisorService::class)->generateAdvice($profile, [
            [
                'name' => 'Chevening UK',
                'overall_fit_score' => 72.5,
                'quadrant' => 'TARGET',
                'academic_score' => 85.0,
                'language_score' => 70.0,
                'experience_score' => 60.0,
                'portfolio_score' => 40.0,
                'gaps' => ['Skor bahasa kurang +0.5 IELTS equivalent.'],
            ],
        ]);

        $this->assertSame('rule_based', $result['source']);
        $this->assertStringContainsString('Chevening UK', $result['advice']);
        $this->assertSame($result['advice'], $profile->fresh()->last_ai_analysis);
    }

    public function test_import_rejects_non_http_source_url(): void
    {
        $log = app(ScholarshipImporterService::class)->importFromArray([
            [
                'slug' => 'xss-url-test',
                'source_url' => 'javascript:alert(1)',
                'name' => 'Unsafe URL Scholarship',
                'provider' => 'Bad Actor',
                'funding_type' => 'FULLY_FUNDED',
                'target_degrees' => ['S2'],
                'eligible_countries' => ['Global'],
                'min_gpa' => 3.0,
                'min_work_exp_years' => 0,
            ],
        ], 'untrusted_upload.json');

        $this->assertSame('FAILED', $log->status);
        $this->assertSame(1, $log->items_failed);
        $this->assertDatabaseMissing('scholarships', ['slug' => 'xss-url-test']);
    }
}
