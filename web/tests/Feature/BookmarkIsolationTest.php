<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserMatchHistory;
use App\Models\UserProfile;
use App\Models\UserScholarshipFlag;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookmark_flags_are_isolated_per_user(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $scholarship = Scholarship::where('slug', 'lpdp_reguler')->firstOrFail();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        UserScholarshipFlag::create([
            'user_id' => $userA->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => true,
            'priority_level' => 'HIGH',
            'application_status' => 'DRAFTING',
            'personal_notes' => 'Catatan rahasia User A',
        ]);

        UserScholarshipFlag::create([
            'user_id' => $userB->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => false,
            'priority_level' => 'LOW',
            'application_status' => 'SAVED',
            'personal_notes' => 'Catatan User B',
        ]);

        $flagsA = $userA->scholarshipFlags()->get();
        $flagsB = $userB->scholarshipFlags()->get();

        $this->assertCount(1, $flagsA);
        $this->assertCount(1, $flagsB);
        $this->assertSame('Catatan rahasia User A', $flagsA->first()->personal_notes);
        $this->assertSame('Catatan User B', $flagsB->first()->personal_notes);
        $this->assertTrue($flagsA->first()->is_bookmarked);
        $this->assertFalse($flagsB->first()->is_bookmarked);
    }

    public function test_matching_history_endpoint_is_scoped_to_authenticated_user(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $scholarship = Scholarship::where('slug', 'chevening_uk')->firstOrFail();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        UserProfile::create([
            'user_id' => $userA->id,
            'age' => 24,
            'target_degree' => 'S2',
            'gpa' => 3.60,
            'major_field' => 'CS',
            'ielts_score' => 7.0,
            'target_countries' => ['UK'],
        ]);

        UserMatchHistory::create([
            'user_id' => $userB->id,
            'scholarship_id' => $scholarship->id,
            'overall_fit_score' => 91.0,
            'quadrant' => 'SAFETY',
            'academic_score' => 90.0,
            'language_score' => 95.0,
            'experience_score' => 90.0,
            'portfolio_score' => 85.0,
            'is_eligible' => true,
        ]);

        $this->actingAs($userA)
            ->postJson(route('matching.run'))
            ->assertOk()
            ->assertJsonStructure(['message', 'saved_count', 'summary', 'results']);

        $response = $this->actingAs($userA)
            ->getJson(route('matching.history'))
            ->assertOk();

        $history = $response->json('history');
        $this->assertNotEmpty($history);
        foreach ($history as $row) {
            $this->assertSame($userA->id, $row['user_id']);
        }
    }
}
