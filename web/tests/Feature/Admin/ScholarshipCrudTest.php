<?php

namespace Tests\Feature\Admin;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipCrudTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin->fresh();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Beasiswa Demo Indonesia',
            'slug' => '',
            'source_url' => 'https://example.org/demo-scholarship',
            'provider' => 'Yayasan Demo',
            'funding_type' => 'FULLY_FUNDED',
            'target_degrees' => ['S2'],
            'eligible_countries' => ['Indonesia', 'UK'],
            'max_age' => 35,
            'min_gpa' => '3,25',
            'min_ielts' => '6.5',
            'min_toefl_ibt' => 80,
            'min_work_exp_years' => 1,
            'requires_leadership' => '1',
            'priority_fields' => 'STEM, Public Policy, ',
            'deadline_date' => '2026-11-30',
            'description' => 'Deskripsi beasiswa demo.',
        ], $overrides);
    }

    private function createScholarship(array $overrides = []): Scholarship
    {
        return Scholarship::create(array_merge([
            'slug' => 'existing_demo',
            'source_url' => 'https://example.org/existing',
            'name' => 'Existing Scholarship',
            'provider' => 'Existing Org',
            'funding_type' => 'PARTIAL',
            'target_degrees' => ['S1'],
            'eligible_countries' => ['Indonesia'],
            'min_gpa' => 3.0,
            'min_work_exp_years' => 0,
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/scholarships')->assertRedirect('/login');
    }

    public function test_non_admin_user_receives_403_on_all_crud_routes(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship();

        $this->actingAs($user)->get(route('admin.scholarships.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.scholarships.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.scholarships.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($user)->get(route('admin.scholarships.edit', $scholarship))->assertForbidden();
        $this->actingAs($user)->put(route('admin.scholarships.update', $scholarship), $this->validPayload())->assertForbidden();
        $this->actingAs($user)->delete(route('admin.scholarships.destroy', $scholarship))->assertForbidden();
    }

    public function test_admin_can_list_search_filter_create_update_and_delete_scholarship(): void
    {
        $admin = $this->createAdmin();
        $existing = $this->createScholarship();

        // List with search & funding filter
        $this->actingAs($admin)
            ->get(route('admin.scholarships.index', ['q' => 'Existing', 'funding' => 'PARTIAL']))
            ->assertOk()
            ->assertSee('Existing Scholarship');

        // Create with auto-slug, comma decimal, and comma-separated priority_fields
        $this->actingAs($admin)
            ->post(route('admin.scholarships.store'), $this->validPayload())
            ->assertRedirect(route('admin.scholarships.index'))
            ->assertSessionHas('status');

        $created = Scholarship::where('slug', 'beasiswa_demo_indonesia')->firstOrFail();
        $this->assertSame(3.25, $created->min_gpa);
        $this->assertSame(['STEM', 'Public Policy'], $created->priority_fields);
        $this->assertTrue($created->requires_leadership);
        $this->assertFalse($created->requires_publications);

        // Update keeping the same slug & source_url (no false unique collision)
        $this->actingAs($admin)
            ->put(route('admin.scholarships.update', $created), $this->validPayload([
                'name' => 'Beasiswa Demo Updated',
                'slug' => $created->slug,
                'source_url' => $created->source_url,
            ]))
            ->assertRedirect(route('admin.scholarships.index'))
            ->assertSessionHas('status');

        $this->assertSame('Beasiswa Demo Updated', $created->fresh()->name);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.scholarships.destroy', $existing))
            ->assertRedirect(route('admin.scholarships.index'));

        $this->assertDatabaseMissing('scholarships', ['id' => $existing->id]);
    }

    public function test_validation_rejects_invalid_payloads(): void
    {
        $admin = $this->createAdmin();
        $this->createScholarship(['slug' => 'dup_slug']);

        $this->actingAs($admin)
            ->post(route('admin.scholarships.store'), $this->validPayload([
                'slug' => 'dup_slug',
                'min_gpa' => 4.5,
                'funding_type' => 'FREE_MONEY',
                'target_degrees' => [],
                'source_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors([
                'slug',
                'min_gpa',
                'funding_type',
                'target_degrees',
                'source_url',
            ]);
    }
}
