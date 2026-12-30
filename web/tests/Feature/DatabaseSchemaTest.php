<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\ScrapeLog;
use App\Models\User;
use App\Models\UserMatchHistory;
use App\Models\UserProfile;
use App\Models\UserScholarshipFlag;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_scholarship_seeder_is_idempotent_with_twelve_items(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $this->assertDatabaseCount('scholarships', 12);
        $this->assertDatabaseHas('scholarships', ['slug' => 'lpdp_reguler']);

        $this->seed(ScholarshipSeeder::class);
        $this->assertDatabaseCount('scholarships', 12);
    }

    public function test_user_relations_and_role_mass_assignment_protection(): void
    {
        $this->seed(ScholarshipSeeder::class);

        $user = User::create([
            'name' => 'Test Applicant',
            'email' => 'applicant@example.test',
            'password' => 'secret123',
            'role' => 'admin', // Must be ignored (not fillable)
        ])->fresh();

        $this->assertSame('user', $user->role);
        $this->assertFalse($user->isAdmin());

        $user->forceFill(['role' => 'admin'])->save();
        $this->assertTrue($user->fresh()->isAdmin());

        $profile = UserProfile::create([
            'user_id' => $user->id,
            'age' => 23,
            'target_degree' => 'S2',
            'gpa' => 3.70,
            'major_field' => 'Informatics',
            'target_countries' => ['UK', 'Germany'],
        ]);

        $scholarship = Scholarship::where('slug', 'lpdp_reguler')->firstOrFail();

        UserScholarshipFlag::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => true,
            'priority_level' => 'HIGH',
            'application_status' => 'SAVED',
            'personal_notes' => 'Siapkan esai kontribusi.',
        ]);

        UserMatchHistory::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'overall_fit_score' => 84.50,
            'quadrant' => 'SAFETY',
            'academic_score' => 90.0,
            'language_score' => 85.0,
            'experience_score' => 80.0,
            'portfolio_score' => 75.0,
            'is_eligible' => true,
        ]);

        $this->assertTrue($user->profile->is($profile));
        $this->assertSame(['UK', 'Germany'], $user->profile->target_countries);
        $this->assertCount(1, $user->scholarshipFlags);
        $this->assertCount(1, $user->matchHistories);
        $this->assertCount(1, $scholarship->flags);
        $this->assertCount(1, $scholarship->matchHistories);
    }

    public function test_user_scholarship_flags_unique_and_cascade_delete(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $user = User::factory()->create();
        $scholarship = Scholarship::where('slug', 'chevening_uk')->firstOrFail();

        UserScholarshipFlag::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => true,
        ]);

        $duplicateFailed = false;
        try {
            UserScholarshipFlag::create([
                'user_id' => $user->id,
                'scholarship_id' => $scholarship->id,
                'is_bookmarked' => false,
            ]);
        } catch (QueryException) {
            $duplicateFailed = true;
        }
        $this->assertTrue($duplicateFailed, 'Duplicate (user_id, scholarship_id) flag must be rejected.');

        $user->delete();
        $this->assertDatabaseCount('user_scholarship_flags', 0);
    }

    public function test_scrape_log_can_be_recorded(): void
    {
        $log = ScrapeLog::create([
            'source_name' => 'sample_output.json',
            'source_url' => null,
            'items_found' => 3,
            'items_inserted' => 2,
            'items_updated' => 1,
            'items_failed' => 0,
            'status' => 'SUCCESS',
        ]);

        $this->assertDatabaseHas('scrape_logs', [
            'id' => $log->id,
            'source_name' => 'sample_output.json',
            'items_updated' => 1,
        ]);
    }
}
