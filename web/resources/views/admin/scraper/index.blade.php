@extends('layouts.app')
@section('title', 'Portal Instansi Beasiswa')
@section('content')
@php
    $itemErrors = static function ($log) {
        $message = trim((string) $log->error_message);
        if ($message === '') {
            return [];
        }
        if (preg_match('/SQLSTATE|Stack trace|Gagal menghubungi scraper service|Scraper HTTP error|cURL error/i', $message)) {
            return ['Impor terhenti. Periksa layanan scraper dan format data sebelum mencoba lagi.'];
        }

        return explode(' | ', $message);
    };
    $action = 'inline-flex items-center justify-center rounded-lg px-4 min-h-[44px] font-semibold text-sm transition active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-accent disabled:opacity-45 disabled:cursor-not-allowed';
    $primary = $action.' bg-accent hover:bg-accent-hover text-white';
    $outline = $action.' border border-slate-300 bg-white hover:bg-slate-50 text-slate-800';
    $input = 'w-full min-h-[44px] rounded-lg border-slate-300 text-sm focus:ring-accent focus:border-accent';
    $colors = ['SUCCESS' => 'bg-emerald-50 text-emerald-800', 'PARTIAL_SUCCESS' => 'bg-amber-50 text-amber-900', 'FAILED' => 'bg-red-50 text-red-800', 'EMPTY' => 'bg-slate-100 text-slate-700'];
    $labels = ['SUCCESS' => 'Berhasil', 'PARTIAL_SUCCESS' => 'Sebagian berhasil', 'FAILED' => 'Gagal', 'EMPTY' => 'Tidak ada data'];
@endphp
<div class="space-y-6 text-slate-900">
    <header>
        <h1 class="font-display text-2xl sm:text-3xl font-bold">Portal Instansi Beasiswa</h1>
        <p class="text-sm text-slate-600 mt-2">Buka situs resmi atau sinkronkan program ke katalog. Untuk sumber lain, gunakan opsi impor lanjutan.</p>
        <p class="text-sm text-slate-600 mt-2">Sinkronisasi, impor URL, dan tempel teks memerlukan container scraper aktif (<code>--profile scraper</code>). Unggah JSON bisa dilakukan offline.</p>
    </header>
    @if ($result)
        <div role="status" class="rounded-xl p-5 {{ $colors[$result->status] }}">
            <strong class="break-all">{{ $labels[$result->status] }} · {{ $result->source_name }}</strong>
            <p class="mt-1 tabular-nums">{{ $result->items_found }} ditemukan · {{ $result->items_inserted }} baru · {{ $result->items_updated }} diperbarui · {{ $result->items_failed }} gagal</p>
            @if ($result->status !== 'SUCCESS')
                @foreach ($itemErrors($result) as $reason)
                    <p class="mt-2 text-sm">{{ $reason }}</p>
                @endforeach
                <p class="mt-2">Periksa sumber dan format data. Jika situs memerlukan login, tempel teks pengumumannya.</p>
                <a class="{{ $outline }} mt-3" href="#impor">Coba Lagi</a>
            @endif
        </div>
    @endif
    <section aria-label="Portal instansi" class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
        @foreach ($portals as [$name, $region, $url])
            <article class="rounded-xl border border-slate-200 bg-white p-5 flex flex-col gap-5">
                <div class="flex items-center gap-4 flex-1">
                    <svg aria-hidden="true" width="56" height="56" viewBox="0 0 56 56" class="rounded-xl bg-indigo-50 shrink-0">
                        <circle cx="39" cy="15" r="6" fill="#fbbf24"/>
                        <path d="M0 44 19 19 35 38 44 27 56 41V56H0Z" fill="#93a8df"/>
                        <path d="M0 53 26 34 56 50V56H0Z" fill="#2541b2"/>
                    </svg>
                    <div><h2 class="font-display text-base font-bold">{{ $name }}</h2><p class="text-sm text-slate-600">{{ $region }}</p></div>
                </div>
                <form method="POST" action="{{ route('admin.scraper.run') }}" class="flex flex-wrap gap-3" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <input type="hidden" name="mode" value="url">
                    <input type="hidden" name="url" value="{{ $url }}">
                    <a href="{{ $url }}" rel="noopener noreferrer" target="_blank" class="{{ $primary }} grow">Buka Portal ↗</a>
                    <button class="{{ $outline }} grow" :disabled="busy" x-text="busy ? 'Menyinkronkan…' : 'Sinkronkan'">Sinkronkan</button>
                </form>
            </article>
        @endforeach
    </section>
    <details id="impor" @if ($errors->any()) open @endif class="bg-white border border-slate-200 rounded-xl p-5">
        <summary class="min-h-[44px] cursor-pointer font-display font-bold leading-[44px]">Opsi Impor Lanjutan</summary>
        <form method="POST" action="{{ route('admin.scraper.run') }}" enctype="multipart/form-data" class="mt-4 space-y-4"
              x-data="{ mode: @js(in_array(old('mode'), ['url', 'text', 'json'], true) ? old('mode') : 'url'), busy: false }" @submit="busy = true">
            @csrf
            <fieldset class="flex flex-wrap gap-4">
                <legend class="sr-only">Cara impor</legend>
                @foreach (['url' => 'URL', 'text' => 'Tempel teks', 'json' => 'Unggah JSON'] as $key => $label)
                    <label class="min-h-[44px] flex items-center gap-2 text-sm font-semibold">
                        <input type="radio" name="mode" value="{{ $key }}" x-model="mode" @checked(old('mode', 'url') === $key)>{{ $label }}
                    </label>
                @endforeach
            </fieldset>
            @error('mode') <p role="alert" class="text-red-800">{{ $message }}</p> @enderror
            @foreach (['url' => 'URL pengumuman', 'text' => 'Teks beasiswa (maks. 20.000 karakter)', 'json_file' => 'JSON dalam berkas .json atau .txt (maks. 2 MB)'] as $field => $label)
                <div x-show="mode === '{{ $field === 'json_file' ? 'json' : $field }}'" class="space-y-2">
                    <label class="block text-sm font-semibold" for="scr-{{ $field }}">{{ $label }}</label>
                    @if ($field === 'text')
                        <textarea name="text" id="scr-text" rows="6" maxlength="20000" class="{{ $input }}" aria-invalid="{{ $errors->has('text') ? 'true' : 'false' }}" aria-describedby="error-text" :disabled="mode !== 'text'">{{ old('text') }}</textarea>
                        <p id="error-text" role="alert" class="text-sm text-red-800">{{ $errors->first('text') }}</p>
                        <label class="block text-sm font-semibold" for="scr-source">Nama sumber (opsional)</label>
                        <input name="source_name" id="scr-source" maxlength="200" class="{{ $input }}" value="{{ old('source_name') }}" :disabled="mode !== 'text'" aria-invalid="{{ $errors->has('source_name') ? 'true' : 'false' }}" aria-describedby="error-source">
                        <p id="error-source" role="alert" class="text-sm text-red-800">{{ $errors->first('source_name') }}</p>
                    @elseif ($field === 'url')
                        <input type="url" name="url" id="scr-url" maxlength="2048" class="{{ $input }}" value="{{ old('url') }}" placeholder="https://lpdp.kemenkeu.go.id" aria-invalid="{{ $errors->has('url') ? 'true' : 'false' }}" aria-describedby="error-url" :disabled="mode !== 'url'">
                    @else
                        <input type="file" name="json_file" id="scr-json_file" accept=".json,.txt,application/json,text/plain" class="{{ $input }}" aria-invalid="{{ $errors->has('json_file') ? 'true' : 'false' }}" aria-describedby="error-json_file" :disabled="mode !== 'json'">
                    @endif
                    @if ($field !== 'text')
                        <p role="alert" id="error-{{ $field }}" class="text-sm text-red-800">{{ $errors->first($field) }}</p>
                    @endif
                </div>
            @endforeach
            <button class="{{ $primary }}" :disabled="busy" x-text="busy ? 'Mengimpor…' : 'Mulai Impor'">Mulai Impor</button>
        </form>
    </details>
    <section class="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <h2 class="font-display font-bold text-lg p-5">Riwayat impor</h2>
        @if ($logs->isEmpty())
            <p class="px-5 pb-5 text-slate-600">Belum ada impor. Pilih Sinkronkan di salah satu portal.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left tabular-nums">
                    <thead class="bg-slate-50 text-slate-700"><tr>
                        @foreach (['Waktu', 'Sumber', 'Status', 'Ditemukan', 'Baru', 'Diperbarui', 'Gagal'] as $heading)
                            <th scope="col" class="p-3">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="p-3 whitespace-nowrap">{{ $log->scraped_at->format('d/m/Y H:i') }}</td>
                                <td class="p-3 break-all min-w-36">{{ $log->source_name }}</td>
                                <td class="p-3"><span class="rounded-md px-2 py-1 whitespace-nowrap {{ $colors[$log->status] }}">{{ $labels[$log->status] }}</span>
                                    @if ($itemErrors($log))
                                        <details class="min-w-48">
                                            <summary class="cursor-pointer min-h-[44px] leading-[44px]">Detail kegagalan</summary>
                                            @foreach ($itemErrors($log) as $reason)
                                                <p class="mb-2">{{ $reason }}</p>
                                            @endforeach
                                        </details>
                                    @endif
                                </td>
                                @foreach ([$log->items_found, $log->items_inserted, $log->items_updated, $log->items_failed] as $count)
                                    <td class="p-3">{{ $count }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages()) <div class="p-5">{{ $logs->links() }}</div> @endif
        @endif
    </section>
</div>
@endsection
