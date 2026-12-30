<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Services\MatchingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly MatchingEngineService $matchingEngine,
    ) {}

    public function json(Request $request): Response|JsonResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return response()->json([
                'message' => 'Profil akademik belum dilengkapi.',
            ], 422);
        }

        $scholarships = Scholarship::query()->orderBy('name')->get();
        $results = $this->matchingEngine->matchAll($profile, $scholarships);

        $payload = [
            'generated_at' => Carbon::now()->toIso8601String(),
            'user' => [
                'name' => $request->user()->name,
                'target_degree' => $profile->target_degree,
                'major_field' => $profile->major_field,
                'gpa' => $profile->gpa,
                'target_countries' => $profile->target_countries ?? [],
            ],
            'ai_analysis' => $profile->last_ai_analysis,
            'results' => $results,
        ];

        $filename = 'beasiswa-match-report-'.Carbon::now()->format('Ymd-His').'.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    public function markdown(Request $request): Response|RedirectResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return redirect()->back()->with('error', 'Profil akademik belum dilengkapi.');
        }

        $scholarships = Scholarship::query()->orderBy('name')->get();
        $results = $this->matchingEngine->matchAll($profile, $scholarships);

        $lines = [
            '# Laporan Pencocokan Beasiswa',
            '',
            '- **Nama:** '.$request->user()->name,
            '- **Tanggal:** '.Carbon::now()->format('Y-m-d H:i'),
            "- **Jenjang Target:** {$profile->target_degree}",
            "- **Jurusan:** {$profile->major_field}",
            '- **IPK:** '.number_format((float) $profile->gpa, 2),
            '- **Negara Target:** '.implode(', ', $profile->target_countries ?? []),
            '',
            '## Matriks Kecocokan',
            '',
            '| Beasiswa | Kuadran | Skor | Akademik | Bahasa | Pengalaman | Portofolio |',
            '| :--- | :--- | :---: | :---: | :---: | :---: | :---: |',
        ];

        foreach ($results as $row) {
            $name = str_replace('|', '\\|', (string) $row['name']);
            $lines[] = sprintf(
                '| %s | %s | %.1f%% | %.1f | %.1f | %.1f | %.1f |',
                $name,
                $row['quadrant'],
                $row['overall_fit_score'],
                $row['academic_score'],
                $row['language_score'],
                $row['experience_score'],
                $row['portfolio_score']
            );
        }

        if ($profile->last_ai_analysis) {
            $lines[] = '';
            $lines[] = '## Analisis AI Gap Advisor';
            $lines[] = '';
            $lines[] = $profile->last_ai_analysis;
        }

        $lines[] = '';
        $lines[] = '## Ringkasan Gap per Beasiswa';
        $lines[] = '';
        foreach (array_slice($results, 0, 10) as $row) {
            $gaps = $row['gaps'] ?? [];
            $lines[] = "### {$row['name']} ({$row['quadrant']} — {$row['overall_fit_score']}%)";
            if (empty($gaps)) {
                $lines[] = '- Semua kriteria utama sudah terpenuhi.';
            } else {
                foreach ($gaps as $gap) {
                    $lines[] = "- {$gap}";
                }
            }
            $lines[] = '';
        }

        $filename = 'beasiswa-match-report-'.Carbon::now()->format('Ymd-His').'.md';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
