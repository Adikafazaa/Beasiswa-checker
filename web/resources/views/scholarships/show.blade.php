@extends('layouts.app')

@section('title', $scholarship->name . ' | Beasiswa Checker')

@section('content')
@php
    $isOpen = $scholarship->deadline_date === null || ! $scholarship->deadline_date->endOfDay()->isPast();
    $fundingLabels = [
        'FULLY_FUNDED' => 'Fully Funded',
        'PARTIAL' => 'Partial',
        'TUITION_ONLY' => 'Tuition Only',
    ];
    $langList = array_filter([
        $scholarship->min_ielts ? "IELTS {$scholarship->min_ielts}" : null,
        $scholarship->min_toefl_ibt ? "TOEFL iBT {$scholarship->min_toefl_ibt}" : null,
        $scholarship->min_toefl_itp ? "TOEFL ITP {$scholarship->min_toefl_itp}" : null,
        $scholarship->min_duolingo ? "Duolingo {$scholarship->min_duolingo}" : null,
        $scholarship->min_toeic ? "TOEIC {$scholarship->min_toeic}" : null,
    ]);
    $countries = is_array($scholarship->eligible_countries) ? $scholarship->eligible_countries : [];
    $fields = is_array($scholarship->priority_fields) ? $scholarship->priority_fields : [];
    $degrees = is_array($scholarship->target_degrees) ? $scholarship->target_degrees : [];
@endphp

<section aria-labelledby="d-title" class="space-y-5">
    <a href="{{ route('scholarships.index') }}" class="min-h-[44px] px-3.5 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-800 hover:bg-slate-50 inline-flex items-center gap-2">
        <span>Kembali ke Katalog</span>
    </a>

    <article class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="w-full aspect-[21/7] bg-slate-100 border-b border-slate-200 overflow-hidden">
            @include('scholarships._thumb', ['alt' => $scholarship->name, 'width' => 840, 'height' => 280])
        </div>

        <div class="p-5 sm:p-7 space-y-5 text-sm">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-slate-200">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-600">{{ $scholarship->provider }}</p>
                    <h1 id="d-title" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 mt-1 break-words">{{ $scholarship->name }}</h1>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    @if (Route::has('bookmarks.toggle'))
                        <form method="POST" action="{{ route('bookmarks.toggle', $scholarship) }}" x-data="{ saving: false }" @submit="saving = true">
                            @csrf
                            <input type="hidden" name="is_bookmarked" value="{{ $isBookmarked ? 0 : 1 }}">
                            <button type="submit" :disabled="saving" class="min-h-[44px] px-4 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition-colors">
                                {{ $isBookmarked ? 'Hapus Bookmark' : 'Simpan' }}
                            </button>
                        </form>
                    @endif
                    @if ($safeSourceUrl)
                        <a href="{{ $safeSourceUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold hover:border-accent hover:text-accent transition-colors inline-flex items-center">
                            Situs Resmi
                        </a>
                    @endif
                </div>
            </div>

            @if ($isOpen)
                <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs sm:text-sm font-medium">
                    <strong>Status: Dibuka.</strong>
                    {{ $scholarship->deadline_date ? 'Pendaftaran dibuka hingga ' . $scholarship->deadline_date->translatedFormat('j F Y') . '.' : 'Periksa situs resmi untuk jadwal terbaru.' }}
                </div>
            @else
                <div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-900 text-xs sm:text-sm font-medium">
                    <strong>Status: Pendaftaran Ditutup.</strong>
                    Batas pendaftaran berakhir pada {{ $scholarship->deadline_date->translatedFormat('j F Y') }}.
                </div>
            @endif

            <p class="text-slate-700 leading-relaxed">{{ $scholarship->description }}</p>

            <div class="space-y-1.5 text-xs text-slate-600">
                <p>Negara: <strong class="text-slate-900">{{ $countries !== [] ? implode(', ', $countries) : '-' }}</strong></p>
                <p>Bidang prioritas: <strong class="text-slate-900">{{ $fields !== [] ? implode(', ', $fields) : 'Semua Bidang' }}</strong></p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 bg-canvas p-4 sm:p-5 rounded-xl tabular-nums text-xs">
                <div><span class="text-slate-500 block">Pendanaan</span><strong class="text-sm text-slate-900">{{ $fundingLabels[$scholarship->funding_type] ?? $scholarship->funding_type }}</strong></div>
                <div><span class="text-slate-500 block">Jenjang</span><strong class="text-sm text-slate-900">{{ $degrees !== [] ? implode(', ', $degrees) : '-' }}</strong></div>
                <div><span class="text-slate-500 block">Batas Daftar</span><strong class="text-sm {{ $isOpen ? 'text-slate-900' : 'text-red-700' }}">{{ $scholarship->deadline_date ? $scholarship->deadline_date->translatedFormat('j F Y') : 'Fleksibel' }}</strong></div>
                <div><span class="text-slate-500 block">Min. IPK</span><strong class="text-sm text-slate-900">{{ $scholarship->min_gpa !== null ? number_format((float) $scholarship->min_gpa, 2) : '-' }}</strong></div>
                <div class="col-span-2"><span class="text-slate-500 block">Syarat Bahasa (salah satu)</span><strong class="text-sm text-slate-900">{{ $langList !== [] ? implode(' / ', $langList) : 'Tidak mensyaratkan skor bahasa' }}</strong></div>
            </div>

            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-2">Syarat Khusus</h2>
                <ul class="list-disc pl-5 space-y-1 text-slate-700">
                    <li>{{ $scholarship->max_age ? "Usia maksimal {$scholarship->max_age} tahun" : 'Tidak ada batas usia' }}</li>
                    <li>{{ (float) $scholarship->min_work_exp_years > 0 ? "Pengalaman kerja minimal {$scholarship->min_work_exp_years} tahun" : 'Tanpa syarat pengalaman kerja minimal' }}</li>
                    @if ($scholarship->requires_leadership)
                        <li>Mensyaratkan rekam jejak kepemimpinan</li>
                    @endif
                    @if ($scholarship->requires_publications)
                        <li>Mensyaratkan publikasi ilmiah atau rencana riset</li>
                    @endif
                </ul>
                <p class="text-xs text-slate-500 mt-2">Daftar berkas administratif lengkap mengikuti pengumuman resmi penyelenggara.</p>
            </div>

            @if (! $eligibility['hasProfile'])
                @if (Route::has('profile.academic.edit'))
                    <div class="p-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span>Isi profil akademik untuk mengecek kecocokan syarat.</span>
                        <a href="{{ route('profile.academic.edit', ['onboarding' => 1]) }}" class="min-h-[44px] px-4 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-semibold inline-flex items-center justify-center shrink-0 transition-colors">Isi Profil</a>
                    </div>
                @endif
            @elseif ($eligibility['eligible'])
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900">
                    Profilmu memenuhi seluruh syarat minimum program ini.
                </div>
            @endif
            @if ($eligibility['gaps'])
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-950">
                    <strong>{{ $eligibility['eligible'] ? 'Saran untuk memperkuat profil' : 'Syarat dan selisih profil' }}</strong>
                    <ul class="list-disc pl-5 mt-1 space-y-1">
                        @foreach ($eligibility['gaps'] as $gap)
                            <li>{{ $gap }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </article>
</section>
@endsection
