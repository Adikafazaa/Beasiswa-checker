<?php

namespace App\Console\Commands;

use App\Services\ScholarshipImporterService;
use Illuminate\Console\Command;

class ImportScholarshipsCommand extends Command
{
    protected $signature = 'scholarships:import {path : Path file JSON hasil scraper (mis. ../scraper/sample_output.json)}';

    protected $description = 'Impor data beasiswa dari file JSON secara idempotent tanpa menyentuh bookmark user';

    public function handle(ScholarshipImporterService $importer): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $raw = file_get_contents($path);
        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            $this->error('Isi file bukan JSON valid.');

            return self::FAILURE;
        }

        // Support both full scraper envelope {"items": [...]} and raw JSON array [...]
        $items = array_is_list($decoded)
            ? $decoded
            : (is_array($decoded['items'] ?? null) ? $decoded['items'] : []);
        $sourceName = is_string($decoded['source_name'] ?? null)
            ? $decoded['source_name']
            : basename($path);

        $log = $importer->importFromArray($items, $sourceName);

        $this->table(
            ['Status', 'Source', 'Found', 'Inserted', 'Updated', 'Failed'],
            [[$log->status, $log->source_name, $log->items_found, $log->items_inserted, $log->items_updated, $log->items_failed]]
        );

        if ($log->error_message) {
            $this->warn("Catatan: {$log->error_message}");
        }

        return $log->status === 'FAILED' ? self::FAILURE : self::SUCCESS;
    }
}
