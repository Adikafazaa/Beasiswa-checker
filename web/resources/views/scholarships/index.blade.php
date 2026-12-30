@extends('layouts.app')

@section('title', 'Katalog Beasiswa | Beasiswa Checker')

@section('content')
@php
    $fundingLabels = [
        'FULLY_FUNDED' => 'Fully Funded',
        'PARTIAL' => 'Partial',
        'TUITION_ONLY' => 'Tuition Only',
    ];
    $hasActiveFilters = $filters['search'] !== '' || $filters['degree'] !== '' || $filters['funding'] !== '' || $filters['country'] !== '' || $filters['openOnly'];
@endphp

<section aria-labelledby="h-catalog" class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 id="h-catalog" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Katalog Beasiswa</h1>
            <p class="text-sm text-slate-600 mt-1.5">Buka detail program untuk memeriksa syarat bahasa, kriteria khusus, dan situs resmi.</p>
        </div>
        <a href="{{ route('scholarships.index') }}" class="min-h-[44px] px-3.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center shrink-0">
            Reset Filter
        </a>
    </div>

    @if (! $profile && Route::has('profile.academic.edit'))
        <div class="bg-amber-50 border border-amber-300 rounded-xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-amber-950">Profil akademik belum dilengkapi</h2>
                <p class="text-xs sm:text-sm text-amber-900 mt-0.5">Isi data akademik dan skor bahasa agar status kecocokan syarat tampil di katalog.</p>
            </div>
            <a href="{{ route('profile.academic.edit', ['onboarding' => 1]) }}" class="min-h-[44px] px-4 rounded-lg bg-accent hover:bg-accent-hover text-white text-sm font-semibold inline-flex items-center justify-center shrink-0 transition-colors">
                Isi Profil
            </a>
        </div>
    @endif

    <form method="GET" action="{{ route('scholarships.index') }}" class="space-y-4">
        @if ($filters['search'] !== '')
            <input type="hidden" name="q" value="{{ $filters['search'] }}">
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="min-w-0">
                <label for="f-degree" class="block text-xs font-bold text-slate-700 mb-1.5">Jenjang</label>
                <select id="f-degree" name="degree" onchange="this.form.submit()" class="w-full min-h-[44px] px-3 rounded-lg border border-slate-300 bg-white text-sm">
                    <option value="">Semua Jenjang</option>
                    @foreach (['S1', 'S2', 'S3', 'NON_DEGREE'] as $deg)
                        <option value="{{ $deg }}" @selected($filters['degree'] === $deg)>{{ $deg === 'NON_DEGREE' ? 'Non-Degree' : $deg }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="f-funding" class="block text-xs font-bold text-slate-700 mb-1.5">Pendanaan</label>
                <select id="f-funding" name="funding" onchange="this.form.submit()" class="w-full min-h-[44px] px-3 rounded-lg border border-slate-300 bg-white text-sm">
                    <option value="">Semua Pendanaan</option>
                    @foreach ($fundingLabels as $code => $lbl)
                        <option value="{{ $code }}" @selected($filters['funding'] === $code)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="f-country" class="block text-xs font-bold text-slate-700 mb-1.5">Negara Tujuan</label>
                <select id="f-country" name="country" onchange="this.form.submit()" class="w-full min-h-[44px] px-3 rounded-lg border border-slate-300 bg-white text-sm">
                    <option value="">Semua Negara</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country }}" @selected($filters['country'] === $country)>{{ $country }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 min-h-[44px] text-sm font-medium text-slate-800 cursor-pointer">
                <input type="checkbox" name="open_only" value="1" @checked($filters['openOnly']) onchange="this.form.submit()" class="h-5 w-5 rounded border-slate-300 text-accent">
                <span>Hanya yang masih dibuka</span>
            </label>
            <p class="text-xs font-medium text-slate-500 tabular-nums">
                @if ($scholarships->total() > 0)
                    {{ $scholarships->firstItem() }}-{{ $scholarships->lastItem() }} dari {{ $scholarships->total() }} program
                @else
                    0 program
                @endif
            </p>
        </div>
    </form>

    @if ($hasActiveFilters)
        <div class="flex flex-wrap items-center gap-2">
            @if ($filters['search'] !== '')
                <a href="{{ route('scholarships.index', request()->except(['q', 'page'])) }}" class="min-h-[44px] px-3.5 rounded-lg bg-white border border-slate-300 hover:border-accent text-xs font-semibold text-slate-800 inline-flex items-center gap-2">
                    <span>Cari: "{{ $filters['search'] }}"</span>
                    <span aria-hidden="true" class="text-accent font-bold">&times;</span>
                </a>
            @endif
            @if ($filters['degree'] !== '')
                <a href="{{ route('scholarships.index', request()->except(['degree', 'page'])) }}" class="min-h-[44px] px-3.5 rounded-lg bg-white border border-slate-300 hover:border-accent text-xs font-semibold text-slate-800 inline-flex items-center gap-2">
                    <span>Jenjang: {{ $filters['degree'] }}</span>
                    <span aria-hidden="true" class="text-accent font-bold">&times;</span>
                </a>
            @endif
            @if ($filters['funding'] !== '')
                <a href="{{ route('scholarships.index', request()->except(['funding', 'page'])) }}" class="min-h-[44px] px-3.5 rounded-lg bg-white border border-slate-300 hover:border-accent text-xs font-semibold text-slate-800 inline-flex items-center gap-2">
                    <span>Pendanaan: {{ $fundingLabels[$filters['funding']] ?? $filters['funding'] }}</span>
                    <span aria-hidden="true" class="text-accent font-bold">&times;</span>
                </a>
            @endif
            @if ($filters['country'] !== '')
                <a href="{{ route('scholarships.index', request()->except(['country', 'page'])) }}" class="min-h-[44px] px-3.5 rounded-lg bg-white border border-slate-300 hover:border-accent text-xs font-semibold text-slate-800 inline-flex items-center gap-2">
                    <span>Negara: {{ $filters['country'] }}</span>
                    <span aria-hidden="true" class="text-accent font-bold">&times;</span>
                </a>
            @endif
            @if ($filters['openOnly'])
                <a href="{{ route('scholarships.index', request()->except(['open_only', 'page'])) }}" class="min-h-[44px] px-3.5 rounded-lg bg-white border border-slate-300 hover:border-accent text-xs font-semibold text-slate-800 inline-flex items-center gap-2">
                    <span>Hanya Dibuka</span>
                    <span aria-hidden="true" class="text-accent font-bold">&times;</span>
                </a>
            @endif
        </div>
    @endif

    @if ($scholarships->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 sm:p-10 text-center">
            <h2 class="font-display text-xl font-bold text-slate-900">Tidak ditemukan program yang sesuai</h2>
            <p class="text-sm text-slate-600 mt-1.5">Hapus kata kunci atau kembalikan filter ke semua pilihan.</p>
            <a href="{{ route('scholarships.index') }}" class="mt-5 min-h-[44px] px-5 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover inline-flex items-center transition-colors">
                Reset Semua Filter
            </a>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($scholarships as $s)
                @php
                    $isOpen = $s->deadline_date === null || ! $s->deadline_date->endOfDay()->isPast();
                    $daysLeft = $s->deadline_date ? now()->startOfDay()->diffInDays($s->deadline_date->startOfDay(), false) : null;
                    $saved = in_array($s->id, $bookmarkedIds, true);
                    $elig = $eligibilityMap[$s->id] ?? ['hasProfile' => false, 'eligible' => false, 'gaps' => []];
                @endphp
                <article class="bg-white rounded-xl border overflow-hidden flex flex-col sm:flex-row transition-colors {{ $isOpen ? 'border-slate-200 hover:border-accent/40' : 'border-slate-200 bg-slate-50/70' }}">
                    <div class="relative w-full aspect-[16/9] sm:aspect-auto sm:w-44 sm:min-h-[156px] bg-slate-100 border-b sm:border-b-0 sm:border-r border-slate-200 shrink-0 overflow-hidden">
                        @include('scholarships._thumb', ['alt' => $s->name, 'width' => 320, 'height' => 210, 'class' => 'sm:absolute sm:inset-0'])
                    </div>
                    <div class="flex-1 min-w-0 p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex-1 min-w-0 space-y-2.5">
                            <div>
                                <h2 class="font-display text-lg sm:text-xl font-bold text-slate-900 break-words">{{ $s->name }}</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $s->provider }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs tabular-nums">
                                <span class="font-semibold text-slate-800">{{ $fundingLabels[$s->funding_type] ?? $s->funding_type }}</span>
                                <span class="{{ $isOpen ? 'text-slate-600 font-medium' : 'text-red-700 font-semibold' }}">
                                    Batas: {{ $s->deadline_date ? $s->deadline_date->translatedFormat('j F Y') : 'Jadwal belum ditentukan' }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($isOpen)
                                    <span class="inline-flex items-center font-semibold px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        {{ $daysLeft !== null && $daysLeft <= 14 ? "Dibuka ({$daysLeft} hari lagi)" : 'Dibuka' }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center font-semibold px-2.5 py-0.5 rounded bg-red-50 text-red-800 border border-red-200">Ditutup</span>
                                @endif

                                @if (! $elig['hasProfile'])
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">Isi profil dulu</span>
                                @elseif ($elig['eligible'])
                                    <span class="inline-flex items-center font-semibold px-2.5 py-0.5 rounded bg-slate-100 text-slate-800">Lolos Syarat</span>
                                @else
                                    <span class="inline-flex items-center font-bold px-2.5 py-0.5 rounded bg-amber-50 text-amber-900 border border-amber-300">{{ count($elig['gaps']) }} Gap</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-wrap sm:flex-col gap-2 shrink-0">
                            <a href="{{ route('scholarships.show', $s->slug) }}" class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition-colors inline-flex items-center justify-center">
                                Detail
                            </a>
                            @if (Route::has('bookmarks.toggle'))
                                <form method="POST" action="{{ route('bookmarks.toggle', $s) }}" class="flex-1 sm:flex-none" x-data="{ saving: false }" @submit="saving = true">
                                    @csrf
                                    <input type="hidden" name="is_bookmarked" value="{{ $saved ? 0 : 1 }}">
                                    <button type="submit" :disabled="saving" class="w-full min-h-[44px] px-4 rounded-lg border text-sm font-semibold transition-colors inline-flex items-center justify-center {{ $saved ? 'border-accent/35 bg-accent-soft text-accent' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                                        {{ $saved ? 'Tersimpan' : 'Simpan' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pt-4 border-t border-slate-200">
            {{ $scholarships->links() }}
        </div>
    @endif
</section>
@endsection

@section('right-rail')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6">
        <h2 class="font-display text-base font-bold text-slate-900">Batas Pendaftaran Terdekat</h2>
        <p class="text-xs text-slate-600 mt-1">Hanya menampilkan program yang masih dibuka.</p>
        <div class="mt-4 space-y-3">
            @forelse ($upcomingDeadlines as $up)
                <a href="{{ route('scholarships.show', $up->slug) }}" class="w-full min-h-[44px] p-3 rounded-xl border border-slate-200 hover:border-accent/50 bg-canvas/70 transition-colors flex items-center gap-3">
                    <div class="w-11 h-11 rounded-lg border border-slate-200 overflow-hidden bg-slate-100 shrink-0">
                        @include('scholarships._thumb', ['alt' => $up->name, 'width' => 44, 'height' => 44])
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-sm font-bold text-slate-900 truncate">{{ $up->name }}</p>
                        <p class="tabular-nums text-xs font-medium text-slate-600 mt-0.5">{{ $up->deadline_date->translatedFormat('j F Y') }}</p>
                    </div>
                </a>
            @empty
                <p class="text-xs text-slate-500">Belum ada batas pendaftaran terdekat.</p>
            @endforelse
        </div>
    </div>

    @if (Route::has('profile.academic.edit'))
        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-base font-bold text-slate-900">Profil Aktif</h2>
                <a href="{{ route('profile.academic.edit') }}" class="text-xs font-bold text-accent hover:underline min-h-[44px] px-2.5 -mr-2.5 inline-flex items-center">Ubah</a>
            </div>
            @if (! $profile)
                <p class="text-xs text-slate-600 leading-relaxed">Profil belum diisi.</p>
                <a href="{{ route('profile.academic.edit', ['onboarding' => 1]) }}" class="w-full min-h-[44px] rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-semibold inline-flex items-center justify-center transition-colors">Isi Profil Sekarang</a>
            @else
                <dl class="grid grid-cols-2 gap-3 text-xs tabular-nums">
                    <div class="p-3 rounded-lg bg-canvas"><dt class="text-slate-600">Jenjang</dt><dd class="font-bold text-slate-900 mt-0.5 text-sm">{{ $profile->target_degree }}</dd></div>
                    <div class="p-3 rounded-lg bg-canvas"><dt class="text-slate-600">IPK</dt><dd class="font-bold text-slate-900 mt-0.5 text-sm">{{ number_format((float) $profile->gpa, 2) }}</dd></div>
                    <div class="p-3 rounded-lg bg-canvas"><dt class="text-slate-600">IELTS</dt><dd class="font-bold text-slate-900 mt-0.5 text-sm">{{ $profile->ielts_score ?? '-' }}</dd></div>
                    <div class="p-3 rounded-lg bg-canvas"><dt class="text-slate-600">Kerja</dt><dd class="font-bold text-slate-900 mt-0.5 text-sm">{{ $profile->work_exp_years }} th</dd></div>
                </dl>
            @endif
        </div>
    @endif
</div>
@endsection
