<?php

namespace App\Services;

use App\Models\Scholarship;
use App\Models\ScrapeLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ScholarshipImporterService
{
    public const VALID_FUNDING_TYPES = ['FULLY_FUNDED', 'PARTIAL', 'TUITION_ONLY'];

    public function importFromUrl(string $url): ScrapeLog
    {
        $endpoint = rtrim((string) config('services.scraper.url', 'http://scraper:8001'), '/').'/scrape';

        try {
            $response = Http::timeout(45)->post($endpoint, ['url' => $url]);
        } catch (Throwable $e) {
            return $this->recordLog(
                sourceName: $url,
                sourceUrl: $url,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: 'Gagal menghubungi scraper service: '.$e->getMessage(),
            );
        }

        if (! $response->successful()) {
            return $this->recordLog(
                sourceName: $url,
                sourceUrl: $url,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: 'Scraper HTTP error '.$response->status().': '.Str::limit($response->body(), 300),
            );
        }

        $payload = $response->json();
        $remoteStatus = strtoupper((string) ($payload['status'] ?? 'FAILED'));
        $sourceName = (string) ($payload['source_name'] ?? $url);
        $error = $payload['error'] ?? null;

        if ($remoteStatus === 'FAILED') {
            return $this->recordLog(
                sourceName: $sourceName,
                sourceUrl: $url,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: $error ?: 'Scraper mengembalikan status FAILED.',
            );
        }

        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        return $this->importFromArray($items, $sourceName, $url, $error);
    }

    public function importFromText(string $text, string $sourceName = 'manual_paste'): ScrapeLog
    {
        $endpoint = rtrim((string) config('services.scraper.url', 'http://scraper:8001'), '/').'/extract';

        try {
            $response = Http::timeout(45)->post($endpoint, [
                'text' => $text,
                'source_name' => $sourceName,
            ]);
        } catch (Throwable $e) {
            return $this->recordLog(
                sourceName: $sourceName,
                sourceUrl: null,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: 'Gagal menghubungi scraper service: '.$e->getMessage(),
            );
        }

        if (! $response->successful()) {
            return $this->recordLog(
                sourceName: $sourceName,
                sourceUrl: null,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: 'Scraper HTTP error '.$response->status().': '.Str::limit($response->body(), 300),
            );
        }

        $payload = $response->json();
        $remoteStatus = strtoupper((string) ($payload['status'] ?? 'FAILED'));
        $error = $payload['error'] ?? null;

        if ($remoteStatus === 'FAILED') {
            return $this->recordLog(
                sourceName: $sourceName,
                sourceUrl: null,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'FAILED',
                errorMessage: $error ?: 'Ekstraksi teks gagal.',
            );
        }

        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        return $this->importFromArray($items, (string) ($payload['source_name'] ?? $sourceName), null, $error);
    }

    /**
     * Idempotent upsert into `scholarships` without touching `user_scholarship_flags`.
     *
     * @param  array<int, mixed>  $items
     */
    public function importFromArray(
        array $items,
        string $sourceName,
        ?string $sourceUrl = null,
        ?string $fallbackError = null,
    ): ScrapeLog {
        $found = count($items);
        $inserted = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        if ($found === 0) {
            return $this->recordLog(
                sourceName: $sourceName,
                sourceUrl: $sourceUrl,
                found: 0,
                inserted: 0,
                updated: 0,
                failed: 0,
                status: 'EMPTY',
                errorMessage: $fallbackError ?: 'Tidak ada data beasiswa untuk diimpor.',
            );
        }

        foreach ($items as $index => $rawItem) {
            if (! is_array($rawItem)) {
                $failed++;
                $errors[] = "Item #{$index}: format bukan array/object.";
                continue;
            }

            $normalized = $this->normalizeRawItem($rawItem);
            $validator = Validator::make($normalized, [
                'slug' => ['required', 'string', 'max:120'],
                'source_url' => ['nullable', 'url:http,https', 'max:500'],
                'name' => ['required', 'string', 'max:200'],
                'provider' => ['required', 'string', 'max:200'],
                'funding_type' => ['required', Rule::in(self::VALID_FUNDING_TYPES)],
                'target_degrees' => ['required', 'array', 'min:1'],
                'target_degrees.*' => ['string', 'max:20'],
                'eligible_countries' => ['required', 'array', 'min:1'],
                'eligible_countries.*' => ['string', 'max:100'],
                'max_age' => ['nullable', 'integer', 'min:15', 'max:99'],
                'min_gpa' => ['required', 'numeric', 'min:0', 'max:4'],
                'min_ielts' => ['nullable', 'numeric', 'min:0', 'max:9'],
                'min_toefl_ibt' => ['nullable', 'integer', 'min:0', 'max:120'],
                'min_toefl_itp' => ['nullable', 'integer', 'min:310', 'max:677'],
                'min_duolingo' => ['nullable', 'integer', 'min:10', 'max:160'],
                'min_toeic' => ['nullable', 'integer', 'min:10', 'max:990'],
                'min_work_exp_years' => ['required', 'numeric', 'min:0', 'max:50'],
                'requires_leadership' => ['required', 'boolean'],
                'requires_publications' => ['required', 'boolean'],
                'priority_fields' => ['nullable', 'array'],
                'deadline_date' => ['nullable', 'date_format:Y-m-d'],
                'description' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $failed++;
                $errors[] = "Item #{$index} ({$normalized['slug']}): ".$validator->errors()->first();
                continue;
            }

            $data = $validator->validated();

            try {
                $existing = Scholarship::query()
                    ->where('slug', $data['slug'])
                    ->when(! empty($data['source_url']), fn ($q) => $q->orWhere('source_url', $data['source_url']))
                    ->first();

                if ($existing) {
                    // Keep canonical slug if matched by source_url; never touch user_scholarship_flags.
                    $updateData = $data;
                    unset($updateData['slug']);
                    $existing->fill($updateData);
                    $existing->save();
                    $updated++;
                } else {
                    Scholarship::query()->create($data);
                    $inserted++;
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[] = "Item #{$index} ({$data['slug']}): ".$e->getMessage();
            }
        }

        $status = match (true) {
            $failed === 0 => 'SUCCESS',
            ($inserted + $updated) > 0 => 'PARTIAL_SUCCESS',
            default => 'FAILED',
        };

        $errorMessage = empty($errors) ? null : Str::limit(implode(' | ', $errors), 2000);

        return $this->recordLog(
            sourceName: $sourceName,
            sourceUrl: $sourceUrl,
            found: $found,
            inserted: $inserted,
            updated: $updated,
            failed: $failed,
            status: $status,
            errorMessage: $errorMessage,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function normalizeRawItem(array $raw): array
    {
        $fundingRaw = strtoupper(str_replace(' ', '_', trim((string) ($raw['funding_type'] ?? 'FULLY_FUNDED'))));
        $funding = in_array($fundingRaw, self::VALID_FUNDING_TYPES, true) ? $fundingRaw : match (true) {
            str_contains($fundingRaw, 'TUITION') => 'TUITION_ONLY',
            str_contains($fundingRaw, 'PARTIAL') => 'PARTIAL',
            default => 'FULLY_FUNDED',
        };

        $targetDegrees = is_array($raw['target_degrees'] ?? null) && ! empty($raw['target_degrees'])
            ? array_values(array_filter(array_map(fn ($v) => strtoupper(trim((string) $v)), $raw['target_degrees'])))
            : ['S2'];

        $countriesRaw = $raw['eligible_countries'] ?? $raw['target_countries'] ?? ['Global'];
        $eligibleCountries = is_array($countriesRaw) && ! empty($countriesRaw)
            ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $countriesRaw)))
            : ['Global'];

        $deadline = $raw['deadline_date'] ?? null;
        if ($deadline !== null && $deadline !== '') {
            $deadline = trim((string) $deadline);
        } else {
            $deadline = null;
        }

        $sourceUrl = isset($raw['source_url']) && trim((string) $raw['source_url']) !== ''
            ? trim((string) $raw['source_url'])
            : null;

        return [
            'slug' => trim((string) ($raw['slug'] ?? '')),
            'source_url' => $sourceUrl,
            'name' => trim((string) ($raw['name'] ?? '')),
            'provider' => trim((string) ($raw['provider'] ?? 'Penyelenggara Tidak Diketahui')),
            'funding_type' => $funding,
            'target_degrees' => $targetDegrees,
            'eligible_countries' => $eligibleCountries,
            'max_age' => isset($raw['max_age']) && $raw['max_age'] !== '' ? $raw['max_age'] : null,
            'min_gpa' => isset($raw['min_gpa']) && $raw['min_gpa'] !== '' ? $raw['min_gpa'] : 0,
            'min_ielts' => isset($raw['min_ielts']) && $raw['min_ielts'] !== '' ? $raw['min_ielts'] : null,
            'min_toefl_ibt' => isset($raw['min_toefl_ibt']) && $raw['min_toefl_ibt'] !== '' ? $raw['min_toefl_ibt'] : null,
            'min_toefl_itp' => isset($raw['min_toefl_itp']) && $raw['min_toefl_itp'] !== '' ? $raw['min_toefl_itp'] : null,
            'min_duolingo' => isset($raw['min_duolingo']) && $raw['min_duolingo'] !== '' ? $raw['min_duolingo'] : null,
            'min_toeic' => isset($raw['min_toeic']) && $raw['min_toeic'] !== '' ? $raw['min_toeic'] : null,
            'min_work_exp_years' => isset($raw['min_work_exp_years']) && $raw['min_work_exp_years'] !== '' ? $raw['min_work_exp_years'] : 0,
            'requires_leadership' => (bool) ($raw['requires_leadership'] ?? false),
            'requires_publications' => (bool) ($raw['requires_publications'] ?? false),
            'priority_fields' => is_array($raw['priority_fields'] ?? null) ? array_values($raw['priority_fields']) : [],
            'deadline_date' => $deadline,
            'description' => isset($raw['description']) ? trim((string) $raw['description']) : null,
        ];
    }

    private function recordLog(
        string $sourceName,
        ?string $sourceUrl,
        int $found,
        int $inserted,
        int $updated,
        int $failed,
        string $status,
        ?string $errorMessage,
    ): ScrapeLog {
        return ScrapeLog::query()->create([
            'source_name' => Str::limit($sourceName, 200, ''),
            'source_url' => $sourceUrl !== null ? Str::limit($sourceUrl, 500, '') : null,
            'items_found' => $found,
            'items_inserted' => $inserted,
            'items_updated' => $updated,
            'items_failed' => $failed,
            'status' => $status,
            'error_message' => $errorMessage,
            'scraped_at' => Carbon::now(),
        ]);
    }
}
