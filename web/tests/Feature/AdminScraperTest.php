<?php

namespace Tests\Feature;

use App\Models\ScrapeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminScraperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_only_admin_can_open_or_run_imports(): void
    {
        $this->get('/admin/scraper')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/scraper')->assertForbidden();
        $this->post('/admin/scraper')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/scraper')->assertOk()->assertSee('Sinkronkan')->assertSee('Belum ada impor');
    }

    public function test_rejects_nonpublic_sources_and_invalid_payloads_before_import(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['file:///tmp/example', 'https://localhost', 'http://127.0.0.1', 'https://[::1]', 'https://10.1.2.3', 'https://user@8.8.8.8'] as $url) {
            $this->post('/admin/scraper', ['mode' => 'url', 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->post('/admin/scraper', ['mode' => 'text', 'text' => str_repeat('a', 20001)])->assertSessionHasErrors('text');
        foreach ([
            UploadedFile::fake()->create('large.json', 2049),
            UploadedFile::fake()->createWithContent('bad.json', '{'),
            UploadedFile::fake()->createWithContent('bad.txt', '[{"slug":"bad"}]'),
        ] as $file) {
            $this->post('/admin/scraper', ['mode' => 'json', 'json_file' => $file])->assertSessionHasErrors('json_file');
        }
        Http::assertNothingSent();
        $this->assertDatabaseCount('scrape_logs', 0);
    }

    public function test_json_accepts_both_formats_and_updates_an_existing_program(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $items = [['slug' => 'demo', 'name' => 'Program Demo', 'target_degrees' => ['S2']]];
        foreach ([$items, ['items' => $items]] as $data) {
            $file = UploadedFile::fake()->createWithContent('data.json', json_encode($data));
            $this->post('/admin/scraper', ['mode' => 'json', 'json_file' => $file])
                ->assertSessionHasNoErrors()->assertRedirect('/admin/scraper');
            $this->get('/admin/scraper')->assertOk()->assertSee('1 ditemukan');
        }
        $this->assertDatabaseCount('scholarships', 1);
        $this->assertDatabaseHas('scrape_logs', ['items_updated' => 1]);
        Http::assertNothingSent();
    }

    public function test_url_and_text_use_the_sidecar_and_display_paginated_logs(): void
    {
        Http::fake(['*/scrape' => Http::response(['status' => 'EMPTY', 'items' => []]),
            '*/extract' => Http::response(['status' => 'FAILED', 'error' => 'Tidak terbaca'])]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/scraper', ['mode' => 'url', 'url' => 'https://8.8.8.8/'])->assertSessionHasNoErrors();
        $this->post('/admin/scraper', ['mode' => 'text', 'text' => str_repeat('a', 20000)])->assertSessionHasNoErrors();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('scrape_logs', ['status' => 'FAILED']);
        foreach (range(1, 10) as $n) {
            ScrapeLog::first()->replicate()->save();
        }
        $this->get('/admin/scraper?page=2')->assertOk()->assertViewHas('logs', fn ($logs) => $logs->count() === 2);
    }

    public function test_import_errors_are_numbered_and_do_not_expose_raw_messages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        ScrapeLog::create([
            'source_name' => 'upload_json', 'status' => 'PARTIAL_SUCCESS', 'scraped_at' => now(),
            'items_found' => 3, 'items_inserted' => 1, 'items_updated' => 0, 'items_failed' => 2,
            'error_message' => 'Item #2: kolom min_gpa tidak valid. | Item #3: kolom source_url tidak valid.',
        ]);
        $this->get('/admin/scraper')->assertOk()->assertSee('Item #2: kolom min_gpa tidak valid.')
            ->assertSee('Item #3: kolom source_url tidak valid.');
        ScrapeLog::sole()->update(['error_message' => 'SQLSTATE private details']);
        $this->get('/admin/scraper')->assertOk()->assertDontSee('SQLSTATE private details');

        $bad = UploadedFile::fake()->createWithContent('sample.json', '[{"target_degrees":"S2"}]');
        $this->post('/admin/scraper', ['mode' => 'json', 'json_file' => $bad])
            ->assertSessionHasErrors(['json_file' => 'Item #1: Kolom target_degrees harus berupa daftar teks.']);
    }
}
