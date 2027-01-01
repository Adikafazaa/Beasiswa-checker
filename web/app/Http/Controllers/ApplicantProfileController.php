<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateApplicantProfileRequest;
use App\Models\UserProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ApplicantProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = UserProfile::where('user_id', $request->user()->id)->first();
        $isOnboarding = $profile === null || $request->boolean('onboarding');
        $completion = $this->calculateCompletion($profile);

        return view('profile.academic', [
            'profile' => $profile,
            'isOnboarding' => $isOnboarding,
            'completion' => $completion,
            'countries' => UpdateApplicantProfileRequest::ALLOWED_COUNTRIES,
        ]);
    }

    public function update(UpdateApplicantProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['target_countries'] = array_values(array_unique($data['target_countries'] ?? []));

        DB::transaction(function () use ($request, $data) {
            $profile = UserProfile::query()->lockForUpdate()->firstOrNew([
                'user_id' => $request->user()->id,
            ]);
            $profile->fill($data);
            if ($profile->isDirty()) {
                $profile->last_ai_analysis = null;
                $profile->save();
            }
        });

        if ($request->boolean('onboarding') && Route::has('scholarships.index')) {
            return redirect()
                ->route('scholarships.index')
                ->with('status', 'Profil akademik awal tersimpan. Selamat menjelajahi katalog.');
        }

        return redirect()
            ->route('profile.academic.edit')
            ->with('status', 'Profil akademik berhasil diperbarui.');
    }

    private function calculateCompletion(?UserProfile $profile): array
    {
        if (! $profile) {
            return ['filled' => 0, 'total' => 7, 'percent' => 0];
        }

        $hasLanguage = collect([
            $profile->ielts_score,
            $profile->toefl_ibt_score,
            $profile->toefl_itp_score,
            $profile->duolingo_score,
            $profile->toeic_score,
        ])->contains(static fn ($score): bool => $score !== null && $score !== '');

        $checks = [
            $profile->age !== null,
            in_array($profile->target_degree, ['S1', 'S2', 'S3', 'NON_DEGREE'], true),
            $profile->gpa !== null,
            is_string($profile->major_field) && trim($profile->major_field) !== '',
            $hasLanguage,
            $profile->work_exp_years !== null,
            is_array($profile->target_countries) && count($profile->target_countries) > 0,
        ];

        $filled = count(array_filter($checks));
        $total = count($checks);

        return [
            'filled' => $filled,
            'total' => $total,
            'percent' => (int) round(($filled / $total) * 100),
        ];
    }
}
