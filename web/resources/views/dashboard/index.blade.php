@extends('layouts.app')
@section('title', 'Dashboard Analytics')
@section('content')
@php
    $panel = 'rounded-xl border border-slate-200 bg-white p-5 sm:p-6';
    $button = 'min-h-[44px] inline-flex justify-center items-center rounded-lg px-4 text-sm font-semibold transition active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-accent disabled:opacity-45 disabled:cursor-not-allowed';
    $primary = $button.' bg-accent text-white hover:bg-accent-hover';
    $secondary = $button.' bg-white border border-slate-300 text-slate-800 hover:bg-slate-50';
    $funding = ['FULLY_FUNDED' => 'Penuh', 'PARTIAL' => 'Sebagian', 'TUITION_ONLY' => 'Biaya kuliah'];
    $colors = ['SAFETY' => 'bg-emerald-50 text-emerald-800', 'TARGET' => 'bg-indigo-50 text-indigo-800', 'REACH' => 'bg-amber-50 text-amber-900', 'INELIGIBLE' => 'bg-red-50 text-red-800'];
    $descriptions = ['SAFETY' => 'Skor ≥ 80', 'TARGET' => 'Skor 60 hingga < 80', 'REACH' => 'Skor < 60', 'INELIGIBLE' => 'Syarat belum terpenuhi'];
@endphp
<div class="space-y-6 text-slate-900">
    <header class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold">Dashboard Analytics</h1>
            <p class="mt-2 text-sm text-slate-600">Bandingkan kecocokan profilmu dengan persyaratan setiap program.</p>
        </div>
        @if ($profile && array_sum($counts))
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('matching.run') }}" x-data="{ saving: false }" @submit="saving = true">
                    @csrf
                    <button class="{{ $primary }}" :disabled="saving" x-text="saving ? 'Menyimpan…' : 'Simpan Snapshot'">Simpan Snapshot</button>
                </form>
                <a class="{{ $secondary }}" href="{{ route('reports.export.markdown') }}">Ekspor .md</a>
                <a class="{{ $secondary }}" href="{{ route('reports.export.json') }}">Ekspor .json</a>
            </div>
        @endif
    </header>
    @if (! $profile)
        <section class="{{ $panel }} text-center">
            <h2 class="font-display font-bold text-xl">Lengkapi Profil Akademikmu</h2>
            <p class="text-slate-600 my-4">Isi IPK, jenjang target, dan skor bahasa agar kami bisa menghitung kecocokan program.</p>
            @if (Route::has('profile.academic.edit'))
                <a class="{{ $primary }}" href="{{ route('profile.academic.edit', ['onboarding' => 1]) }}">Isi Profil Akademik</a>
            @else
                <a class="{{ $secondary }}" href="{{ route('scholarships.index') }}">Jelajahi Katalog</a>
            @endif
        </section>
    @elseif (! array_sum($counts))
        <section class="{{ $panel }}">
            <h2 class="font-display text-lg font-bold">Belum ada program untuk dibandingkan</h2>
            <p class="my-3 text-sm text-slate-600">Katalog masih kosong. Periksa kembali setelah program ditambahkan.</p>
            <a class="{{ $secondary }}" href="{{ route('dashboard') }}">Muat Ulang</a>
        </section>
    @else
        <section aria-label="Ringkasan kuadran" class="grid grid-cols-2 xl:grid-cols-5 gap-4">
            @foreach ($counts as $key => $count)
                <a href="{{ route('dashboard', ['quadrant' => $key]) }}#matrix" class="rounded-xl border border-slate-200 hover:border-accent bg-white p-3 sm:p-5 focus-visible:outline-accent">
                    <span class="inline-block px-2 py-1 rounded-md text-xs font-bold {{ $colors[$key] }}">{{ $key }}</span>
                    <strong class="block font-display text-3xl tabular-nums mt-3">{{ $count }}</strong>
                    <span class="text-xs text-slate-600">{{ $descriptions[$key] }}</span>
                </a>
            @endforeach
            <a href="{{ route('bookmarks.index') }}" class="col-span-2 xl:col-span-1 rounded-xl border border-slate-200 hover:border-accent bg-white p-3 sm:p-5 focus-visible:outline-accent">
                <span class="inline-block px-2 py-1 rounded-md text-xs font-bold bg-slate-100 text-navy">Bookmarked</span>
                <strong class="block font-display text-3xl tabular-nums mt-3">{{ $bookmarks->count() }}</strong>
                <span class="text-xs text-slate-600">Lihat bookmark</span>
            </a>
        </section>
        <div class="grid lg:grid-cols-5 gap-5">
            <section class="{{ $panel }} lg:col-span-3 min-w-0">
                <h2 class="font-display font-bold text-lg">Program dengan kecocokan tertinggi</h2>
                <p class="text-sm text-slate-600">Program yang memenuhi syarat ditampilkan lebih dulu.</p>
                <div class="relative h-64 mt-4"><canvas id="chart-top" role="img" aria-label="Skor delapan program teratas"></canvas></div>
            </section>
            <section class="{{ $panel }} lg:col-span-2 min-w-0">
                <h2 class="font-display font-bold text-lg">Rata-rata empat pilar</h2>
                <p class="text-sm text-slate-600">Dihitung dari seluruh program.</p>
                <div class="relative h-64 mt-4"><canvas id="chart-pillars" role="img" aria-label="Skor akademik, bahasa, pengalaman dan portofolio"></canvas></div>
                <ul class="sr-only">
                    @foreach (['Akademik', 'Bahasa', 'Pengalaman', 'Portofolio'] as $i => $label)
                        <li>{{ $label }} {{ $chart['pillars'][$i] }}</li>
                    @endforeach
                </ul>
            </section>
        </div>
        <div id="chart-error" hidden role="alert" class="text-red-800">Grafik gagal dimuat. Skor tersedia di matriks. <a class="{{ $secondary }}" href="{{ request()->fullUrl() }}">Coba Lagi</a></div>
        <section class="{{ $panel }}" x-data="{ busy: false, failed: false, errorMessage: '', advice: @js($advice), saved: @js($savedAdvice), source: '' }">
            <div class="flex flex-wrap gap-4 justify-between items-center">
                <div>
                    <h2 class="font-display font-bold text-lg">Saran AI</h2>
                    <p class="text-sm text-slate-600" x-text="source || (saved ? 'Saran tersimpan' : 'Pratinjau berdasarkan aturan program, tanpa panggilan AI.')">{{ $savedAdvice ? 'Saran tersimpan' : 'Pratinjau berdasarkan aturan program, tanpa panggilan AI.' }}</p>
                </div>
                <form method="POST" action="{{ route('ai-advisor.generate') }}" @submit.prevent="generateAdvice($el, $data)">
                    @csrf
                    <button class="{{ $primary }}" :disabled="busy" x-text="busy ? 'Menganalisis…' : (failed ? 'Coba Lagi' : (saved ? 'Perbarui Saran' : 'Buat Saran AI'))">Buat Saran AI</button>
                </form>
            </div>
            <div x-show="busy" style="display:none" role="status" class="mt-4 space-y-2">
                <p class="text-sm">Menganalisis profil dan program…</p>
                <div class="h-3 rounded bg-slate-100 animate-pulse"></div><div class="h-3 w-2/3 rounded bg-slate-100 animate-pulse"></div>
            </div>
            <p x-show="failed" style="display:none" role="alert" class="mt-4 text-red-800" x-text="errorMessage"></p>
            <p aria-live="polite" class="whitespace-pre-line break-words text-sm leading-6 mt-3" x-text="advice">{{ $advice }}</p>
        </section>
        <section id="matrix" class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="flex items-center justify-between flex-wrap gap-4 p-5">
                <div>
                    <h2 class="font-display text-lg font-bold">Matriks Kecocokan Program</h2>
                    <p class="text-sm text-slate-600 tabular-nums">{{ $matrix->total() }} program</p>
                </div>
                <form action="{{ route('dashboard') }}#matrix" class="flex flex-wrap gap-2">
                    <label for="quadrant" class="sr-only">Saring berdasarkan kuadran</label>
                    <select name="quadrant" id="quadrant" class="min-h-[44px] rounded-lg border-slate-300 text-sm">
                        <option value="">Semua Kuadran</option>
                        @foreach ($counts as $key => $count)
                            <option value="{{ $key }}" @selected($filter === $key)>{{ $key }}</option>
                        @endforeach
                    </select>
                    <button class="{{ $secondary }}">Terapkan</button>
                </form>
            </div>
            @if ($matrix->isEmpty())
                <p class="px-5 pb-5">Tidak ada program di kuadran ini. <a class="{{ $secondary }}" href="{{ route('dashboard') }}#matrix">Lihat Semua</a></p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm tabular-nums">
                        <thead class="bg-slate-50 text-slate-700"><tr>
                            @foreach (['Program dan penyelenggara', 'Pendanaan', 'Kuadran', 'Skor', 'Syarat', 'Bookmark'] as $title)
                                <th class="p-3" scope="col">{{ $title }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($matrix as $row)
                                <tr>
                                    <td class="p-3 min-w-56">
                                        <a class="min-h-[44px] inline-flex items-center text-accent font-semibold hover:underline" href="{{ route('scholarships.show', $row['slug']) }}">{{ $row['name'] }}</a>
                                        <p class="text-xs text-slate-600">{{ $row['provider'] }}</p>
                                        @if ($row['failed_reasons'] || $row['gaps'])
                                            <details>
                                                <summary class="cursor-pointer text-slate-600 min-h-[44px] leading-[44px]">Lihat selisih</summary>
                                                <ul class="list-disc pl-4 text-xs space-y-1">
                                                    @foreach (array_unique(array_merge($row['failed_reasons'], $row['gaps'])) as $reason)
                                                        <li>{{ $reason }}</li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="p-3">{{ $funding[$row['funding_type']] ?? $row['funding_type'] }}</td>
                                    <td class="p-3"><span class="px-2 py-1 rounded-md text-xs font-bold {{ $colors[$row['quadrant']] }}">{{ $row['quadrant'] }}</span></td>
                                    <td class="p-3 font-bold">
                                        <details>
                                            <summary class="min-h-[44px] leading-[44px] whitespace-nowrap cursor-pointer text-accent">{{ number_format($row['overall_fit_score'], 1, ',', '.') }}%</summary>
                                            <dl class="text-xs font-normal space-y-1">
                                                @foreach (['academic' => 'Akademik', 'language' => 'Bahasa', 'experience' => 'Pengalaman', 'portfolio' => 'Portofolio'] as $key => $label)
                                                    <div class="flex gap-2 justify-between"><dt>{{ $label }}</dt><dd>{{ number_format($row[$key.'_score'], 1, ',', '.') }}</dd></div>
                                                @endforeach
                                            </dl>
                                        </details>
                                    </td>
                                    <td class="p-3">{{ $row['is_eligible'] ? 'Memenuhi' : 'Belum memenuhi' }}</td>
                                    <td class="p-3">{{ $bookmarks->has($row['scholarship_id']) ? 'Tersimpan' : 'Belum disimpan' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($matrix->hasPages()) <div class="p-5">{{ $matrix->links() }}</div> @endif
            @endif
        </section>
    @endif
</div>
@endsection

@if ($profile && array_sum($counts))
    @push('scripts')
        <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            async function generateAdvice(form, state) {
                if (state.busy) return;
                state.busy = true;
                state.failed = false;
                state.errorMessage = 'Saran belum dapat diperbarui. Silakan coba lagi.';
                try {
                    const response = await fetch(form.action, {
                        method: 'POST', headers: {Accept: 'application/json'}, body: new FormData(form)
                    });
                    if (response.status === 429) {
                        state.errorMessage = 'Batas permintaan tercapai. Coba lagi dalam ' + (response.headers.get('Retry-After') || 60) + ' detik.';
                    } else if (response.status === 422) {
                        state.errorMessage = 'Profil berubah. Muat ulang dashboard dan coba lagi.';
                    }
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    state.advice = data.advice;
                    state.saved = true;
                    state.source = data.source === 'rule_based' ? 'Saran berdasarkan aturan program' : 'Saran AI tersimpan';
                } catch {
                    state.failed = true;
                } finally {
                    state.busy = false;
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                const chart = @js($chart);
                const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } };
                try {
                    new Chart(document.getElementById('chart-top'), {
                        type: 'bar',
                        data: { labels: chart.labels, datasets: [{ data: chart.scores, backgroundColor: '#2541B2', borderRadius: 5 }] },
                        options: { ...options, indexAxis: 'y', scales: {
                            x: { min: 0, max: 100 },
                            y: { ticks: { callback(value) {
                                const label = this.getLabelForValue(value);
                                return label.length > 18 ? label.slice(0, 17) + '…' : label;
                            } } }
                        } }
                    });
                    new Chart(document.getElementById('chart-pillars'), {
                        type: 'radar',
                        data: { labels: ['Akademik', 'Bahasa', 'Pengalaman', 'Portofolio'],
                            datasets: [{ data: chart.pillars, backgroundColor: 'rgba(37,65,178,.14)', borderColor: '#2541B2', pointBackgroundColor: '#2541B2' }] },
                        options: { ...options, scales: { r: { min: 0, max: 100, ticks: { stepSize: 25 } } } }
                    });
                } catch {
                    document.getElementById('chart-error').hidden = false;
                    document.querySelectorAll('#chart-top, #chart-pillars').forEach(canvas => canvas.parentElement.hidden = true);
                }
            });
        </script>
    @endpush
@endif
