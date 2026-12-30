<?php

namespace App\Services;

use App\Models\UserProfile;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiAdvisorService
{
    public function __construct(
        private readonly LanguageNormalizer $normalizer = new LanguageNormalizer()
    ) {}

    /**
     * Generate on-demand AI gap analysis, cache it in `user_profiles.last_ai_analysis`,
     * and fall back to rule-based advice (0 token) if no API key is configured or call fails.
     *
     * @param  array<int, array<string, mixed>>  $matchResults
     * @return array{source: string, advice: string}
     */
    public function generateAdvice(UserProfile $profile, array $matchResults): array
    {
        $prompt = $this->buildPrompt($profile, $matchResults);

        $advice = $this->callGemini($prompt);
        $source = 'gemini';

        if ($advice === null) {
            $advice = $this->callDeepSeek($prompt);
            $source = 'deepseek';
        }

        if ($advice === null) {
            $advice = $this->buildRuleBasedAdvice($profile, $matchResults);
            $source = 'rule_based';
        }

        $profile->forceFill([
            'last_ai_analysis' => $advice,
        ])->save();

        return [
            'source' => $source,
            'advice' => $advice,
        ];
    }

    /**
     * Pure rule-based fallback advice (0 token).
     *
     * @param  array<int, array<string, mixed>>  $matchResults
     */
    public function buildRuleBasedAdvice(UserProfile $profile, array $matchResults): string
    {
        if (empty($matchResults)) {
            return 'Belum ada data beasiswa untuk dianalisis. Tambahkan atau impor data beasiswa terlebih dahulu.';
        }

        $lines = [];
        $top = $matchResults[0];
        $lines[] = sprintf(
            '1. Target Utama: %s (%.1f%% — Kuadran %s).',
            $top['name'],
            $top['overall_fit_score'],
            $top['quadrant']
        );

        $safetyCount = count(array_filter($matchResults, fn ($r) => ($r['quadrant'] ?? '') === 'SAFETY'));
        $targetCount = count(array_filter($matchResults, fn ($r) => ($r['quadrant'] ?? '') === 'TARGET'));
        $reachCount = count(array_filter($matchResults, fn ($r) => ($r['quadrant'] ?? '') === 'REACH'));
        $lines[] = "2. Peta Peluang: {$safetyCount} Safety, {$targetCount} Target, dan {$reachCount} Reach.";

        if ($this->normalizer->getBestIeltsEquivalent($profile) < 7.0) {
            $lines[] = '3. Bahasa: Pertimbangkan meningkatkan skor IELTS ke 7.0+ (atau tes ekuivalen) untuk memperlebar peluang ke beasiswa internasional.';
        }

        if ((int) ($profile->publications_count ?? 0) === 0) {
            $lines[] = '4. Riset & Portofolio: Tambahkan minimal 1 draf publikasi, artikel ilmiah, atau proyek berdampak untuk memperkuat pilar portofolio.';
        }

        if ((int) ($profile->leadership_roles_count ?? 0) === 0) {
            $lines[] = '5. Kepemimpinan: Dokumentasikan peran kepemimpinan organisasi atau kegiatan pengabdian masyarakat untuk mendukung esai kontribusi.';
        }

        $topGaps = array_slice($top['gaps'] ?? [], 0, 2);
        if (! empty($topGaps)) {
            $lines[] = '6. Prioritas Gap Teratas: '.implode(' ', $topGaps);
        }

        return implode("\n", $lines);
    }

    private function callGemini(string $prompt): ?string
    {
        $apiKey = trim((string) config('services.gemini.key', ''));
        if ($apiKey === '' || $apiKey === 'your_google_gemini_api_key_here') {
            return null;
        }

        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash')) ?: 'gemini-2.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(15)->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
            ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function callDeepSeek(string $prompt): ?string
    {
        $apiKey = trim((string) config('services.deepseek.key', ''));
        if ($apiKey === '' || $apiKey === 'your_deepseek_api_key_here') {
            return null;
        }

        $baseUrl = rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com'), '/');
        $model = trim((string) config('services.deepseek.model', 'deepseek-chat')) ?: 'deepseek-chat';

        try {
            $response = Http::timeout(15)
                ->withToken($apiKey)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Kamu adalah konsultan beasiswa internasional yang ringkas dan konkret dalam Bahasa Indonesia.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.4,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('choices.0.message.content');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $matchResults
     */
    private function buildPrompt(UserProfile $profile, array $matchResults): string
    {
        $top3 = array_map(static fn (array $r): string => sprintf(
            '- %s (%s): skor %.1f%%, akademik %.1f, bahasa %.1f, pengalaman %.1f, portofolio %.1f, gap: %s',
            $r['name'],
            $r['quadrant'],
            $r['overall_fit_score'],
            $r['academic_score'],
            $r['language_score'],
            $r['experience_score'],
            $r['portfolio_score'],
            empty($r['gaps']) ? 'tidak ada' : implode('; ', $r['gaps'])
        ), array_slice($matchResults, 0, 3));

        $countries = implode(', ', $profile->target_countries ?? []);

        return "Profil pendaftar:\n"
            ."- Jenjang target: {$profile->target_degree}\n"
            ."- Jurusan: {$profile->major_field}\n"
            ."- Usia: {$profile->age}\n"
            ."- IPK: {$profile->gpa}\n"
            ."- IELTS: ".($profile->ielts_score ?? '-').", TOEFL iBT: ".($profile->toefl_ibt_score ?? '-').", TOEFL ITP: ".($profile->toefl_itp_score ?? '-')."\n"
            ."- Pengalaman kerja: {$profile->work_exp_years} tahun\n"
            ."- Publikasi: {$profile->publications_count}, Leadership: {$profile->leadership_roles_count}, Pengabdian: ".($profile->has_community_service ? 'Ya' : 'Tidak')."\n"
            ."- Negara target: {$countries}\n\n"
            ."Top 3 hasil pencocokan beasiswa:\n".implode("\n", $top3)."\n\n"
            ."Berikan 4-5 poin singkat dan konkret dalam Bahasa Indonesia (teks polos, tanpa HTML) berisi evaluasi peluang dan langkah peningkatan profil.";
    }
}
