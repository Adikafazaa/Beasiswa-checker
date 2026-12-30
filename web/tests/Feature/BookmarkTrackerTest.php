<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserScholarshipFlag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTrackerTest extends TestCase
{
    use RefreshDatabase;

    private function createScholarship(): Scholarship
    {
        return Scholarship::create([
            'slug' => 'lpdp-bookmark-test',
            'source_url' => 'https://lpdp.kemenkeu.go.id',
            'name' => 'Beasiswa LPDP Test',
            'provider' => 'Kemenkeu RI',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['Indonesia'],
            'min_gpa' => 3.00,
            'min_work_exp_years' => 0,
        ]);
    }

    public function test_toggle_reactivates_unmarked_flag_to_saved(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship();

        UserScholarshipFlag::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => false,
            'priority_level' => 'MEDIUM',
            'application_status' => 'UNMARKED',
        ]);

        $this->actingAs($user)
            ->post("/bookmarks/{$scholarship->id}/toggle")
            ->assertRedirect();

        $flag = UserScholarshipFlag::where('user_id', $user->id)
            ->where('scholarship_id', $scholarship->id)
            ->first();

        $this->assertTrue((bool) $flag->is_bookmarked);
        $this->assertSame('SAVED', $flag->application_status);
    }

    public function test_bookmark_update_validates_notes_length_into_card_error_bag(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship();

        UserScholarshipFlag::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => true,
            'priority_level' => 'MEDIUM',
            'application_status' => 'SAVED',
        ]);

        $this->actingAs($user)
            ->from('/bookmarks')
            ->patch("/bookmarks/{$scholarship->id}", [
                'priority_level' => 'HIGH',
                'application_status' => 'DRAFTING',
                'personal_notes' => str_repeat('a', 1005),
            ])
            ->assertSessionHasErrors('personal_notes', null, "bookmark_{$scholarship->id}");
    }

    public function test_user_b_cannot_view_update_or_delete_user_a_bookmark(): void
    {
        $this->withoutVite();
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $scholarship = $this->createScholarship();

        UserScholarshipFlag::create([
            'user_id' => $userA->id,
            'scholarship_id' => $scholarship->id,
            'is_bookmarked' => true,
            'priority_level' => 'HIGH',
            'application_status' => 'DRAFTING',
            'personal_notes' => 'Catatan rahasia User A',
        ]);

        $this->actingAs($userB)
            ->get('/bookmarks')
            ->assertOk()
            ->assertDontSee('Catatan rahasia User A');

        $this->actingAs($userB)
            ->patch("/bookmarks/{$scholarship->id}", [
                'priority_level' => 'LOW',
                'application_status' => 'REJECTED',
                'personal_notes' => 'Hacked',
            ])
            ->assertNotFound();

        $this->actingAs($userB)
            ->delete("/bookmarks/{$scholarship->id}")
            ->assertRedirect('/bookmarks');

        $this->assertDatabaseHas('user_scholarship_flags', [
            'user_id' => $userA->id,
            'scholarship_id' => $scholarship->id,
            'personal_notes' => 'Catatan rahasia User A',
        ]);
    }

    public function test_repeated_requests_preserve_the_intended_state_and_notes(): void
    {
        $this->actingAs(User::factory()->create());
        $url = '/bookmarks/'.$this->createScholarship()->id.'/toggle';
        $this->post($url, ['is_bookmarked' => 0])->assertRedirect();
        $this->assertDatabaseCount('user_scholarship_flags', 0);
        $this->post($url, ['is_bookmarked' => 1])->assertRedirect();
        UserScholarshipFlag::sole()->update(['personal_notes' => 'Draf', 'application_status' => 'DRAFTING']);
        foreach ([1, 0, 0, 1, 1] as $desired) {
            $this->post($url, ['is_bookmarked' => $desired])->assertSessionHasNoErrors();
            $this->assertDatabaseCount('user_scholarship_flags', 1);
            $this->assertDatabaseHas('user_scholarship_flags', [
                'is_bookmarked' => $desired, 'personal_notes' => 'Draf', 'application_status' => 'DRAFTING',
            ]);
        }
    }
}
