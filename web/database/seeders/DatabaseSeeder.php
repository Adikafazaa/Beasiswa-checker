<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ScholarshipSeeder::class);

        $admin = User::updateOrCreate(
            ['email' => 'admin@beasiswa.test'],
            [
                'name' => 'Admin Beasiswa',
                'password' => 'password',
            ]
        );
        $admin->forceFill([
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        $demo = User::updateOrCreate(
            ['email' => 'adika@beasiswa.test'],
            [
                'name' => 'Adika',
                'password' => 'password',
            ]
        );
        $demo->forceFill([
            'role' => 'user',
            'email_verified_at' => now(),
        ])->save();

        UserProfile::updateOrCreate(
            ['user_id' => $demo->id],
            [
                'age' => 24,
                'target_degree' => 'S2',
                'gpa' => 3.65,
                'major_field' => 'Computer Science',
                'ielts_score' => 6.5,
                'toefl_ibt_score' => 85,
                'toefl_itp_score' => null,
                'duolingo_score' => null,
                'toeic_score' => null,
                'work_exp_years' => 2.0,
                'publications_count' => 1,
                'leadership_roles_count' => 1,
                'has_community_service' => true,
                'target_countries' => ['UK', 'Europe', 'Australia'],
            ]
        );
    }
}
