<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RunScraperRequest;
use App\Models\ScrapeLog;
use App\Services\ScholarshipImporterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScraperController extends Controller
{
    public function index(): View
    {
        return view('admin.scraper.index', [
            'portals' => [
                ['LPDP Kemenkeu RI', 'Indonesia & Global', 'https://lpdp.kemenkeu.go.id'],
                ['Chevening FCDO', 'Inggris', 'https://www.chevening.org'],
                ['MEXT Pemerintah Jepang', 'Jepang', 'https://www.id.emb-japan.go.jp'],
                ['DAAD EPOS Jerman', 'Jerman & Eropa', 'https://www.daad.de'],
                ['Australia Awards DFAT', 'Australia', 'https://www.australiaawardsindonesia.org'],
                ['Stipendium Hungaricum', 'Hungaria & Eropa', 'https://stipendiumhungaricum.hu/apply/'],
            ],
            'logs' => ScrapeLog::latest('scraped_at')->orderByDesc('id')->paginate(10),
            'result' => session('scrape_id') ? ScrapeLog::find(session('scrape_id')) : null,
        ]);
    }

    public function run(RunScraperRequest $request, ScholarshipImporterService $importer): RedirectResponse
    {
        $data = $request->validated();
        $log = match ($data['mode']) {
            'url' => $importer->importFromUrl($data['url']),
            'text' => $importer->importFromText($data['text'], $data['source_name'] ?? 'manual_paste'),
            'json' => $importer->importFromArray($request->items(), 'upload_json'),
        };

        return to_route('admin.scraper.index')->with('scrape_id', $log->id);
    }
}
