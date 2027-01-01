<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_academic_profile(): void
    {
        $this->get('/profile/academic')->assertRedirect('/login');
        $this->put('/profile/academic', [])->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_and_save_profile_with_comma_decimals(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile/academic')
            ->assertOk()
            ->assertSee('Lengkapi Profil Akademikmu');

        $response = $this->actingAs($user)
            ->put('/profile/academic', [
                'age' => 23,
                'target_degree' => 'S2',
                'gpa' => '3,65',
                'major_field' => '  Teknik   Informatika  ',
                'ielts_score' => '6,5',
                'work_exp_years' => 1.5,
                'publications_count' => 1,
                'leadership_roles_count' => 2,
                'has_community_service' => '1',
                'target_countries' => ['UK', 'Global'],
            ]);

        $response->assertRedirect(route('profile.academic.edit'));

        $profile = UserProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals(3.65, (float) $profile->gpa);
        $this->assertEquals(6.5, (float) $profile->ielts_score);
        $this->assertSame('Teknik Informatika', $profile->major_field);
        $this->assertSame(['UK', 'Global'], $profile->target_countries);
    }

    public function test_profile_rejects_xss_brackets_and_invalid_ranges(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from('/profile/academic')
            ->put('/profile/academic', [
                'age' => 90,
                'target_degree' => 'INVALID',
                'gpa' => '4.50',
                'major_field' => '<script>alert(1)</script>',
                'target_countries' => ['Mars'],
            ]);

        $response->assertSessionHasErrors([
            'age',
            'target_degree',
            'gpa',
            'major_field',
            'target_countries.0',
        ]);
    }

    public function test_only_changes_to_the_signed_in_users_profile_clear_saved_advice(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $data = [
            'age' => 23, 'target_degree' => 'S2', 'gpa' => 2.8, 'major_field' => 'Teknik',
            'work_exp_years' => 0, 'publications_count' => 0, 'leadership_roles_count' => 0,
            'has_community_service' => false, 'target_countries' => ['Japan'],
        ];
        foreach ([$user, $other] as $owner) {
            $owner->profile()->create($data + ['last_ai_analysis' => 'Saran sebelumnya']);
        }

        $this->actingAs($user)->put('/profile/academic', ['gpa' => '2,80'] + $data)
            ->assertSessionHasNoErrors();
        $this->assertSame('Saran sebelumnya', $user->fresh()->profile->last_ai_analysis);
        $this->put('/profile/academic', ['gpa' => 5] + $data)->assertSessionHasErrors('gpa');
        $this->assertSame('Saran sebelumnya', $user->fresh()->profile->last_ai_analysis);

        $this->put('/profile/academic', ['gpa' => '3,85'] + $data)->assertSessionHasNoErrors();
        $this->assertSame(3.85, $user->fresh()->profile->gpa);
        $this->assertNull($user->fresh()->profile->last_ai_analysis);
        $this->assertSame('Saran sebelumnya', $other->fresh()->profile->last_ai_analysis);
    }
}
