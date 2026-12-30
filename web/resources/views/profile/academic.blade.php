@extends('layouts.app')

@section('title', $isOnboarding ? 'Lengkapi Profil Akademik | Beasiswa Checker' : 'Profil Akademik | Beasiswa Checker')

@section('content')
@php
    $inpCls = 'w-full min-h-[44px] px-3.5 rounded-lg border bg-white text-sm text-slate-900 placeholder:text-slate-500';
    $selectedCountries = old('target_countries', $profile?->target_countries ?? []);
    if (! is_array($selectedCountries)) {
        $selectedCountries = [];
    }
    $majorValue = (string) old('major_field', $profile?->major_field ?? '');
@endphp

<section aria-labelledby="h-profile" class="{{ $isOnboarding ? 'max-w-2xl mx-auto py-2 sm:py-4' : '' }} space-y-6">
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 id="h-profile" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    {{ $isOnboarding ? 'Lengkapi Profil Akademikmu' : 'Profil Akademik' }}
                </h1>
                <p class="text-sm text-slate-600 mt-1.5">
                    {{ $isOnboarding
                        ? 'Data awal ini dipakai untuk memeriksa kesesuaian IPK, skor bahasa, dan negara tujuan beasiswa.'
                        : 'Lengkapi data akademik dan skor bahasamu untuk mengecek syarat beasiswa.' }}
                </p>
            </div>
            @if ($isOnboarding)
                <a href="{{ route(Route::has('scholarships.index') ? 'scholarships.index' : 'dashboard') }}" class="min-h-[44px] px-4 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-slate-700 inline-flex items-center transition-colors shrink-0">
                    Lewati dulu
                </a>
            @endif
        </div>

        <div class="{{ $isOnboarding ? '' : 'max-w-md' }} bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between text-xs font-bold mb-2 tabular-nums">
                <span class="text-slate-800">{{ $isOnboarding ? 'Kelengkapan Profil Awal' : 'Kelengkapan Profil Inti' }}</span>
                <span class="text-accent">{{ $completion['percent'] }}% ({{ $completion['filled'] }}/{{ $completion['total'] }} data inti)</span>
            </div>
            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                <div class="h-full bg-accent rounded-full transition-[width] duration-300" style="width: {{ $completion['percent'] }}%"></div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.academic.update', $isOnboarding ? ['onboarding' => 1] : []) }}" novalidate class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 space-y-5">
            <h2 class="font-display text-base font-bold text-navy">1. Data Akademik Wajib</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="age" class="block text-sm font-semibold text-slate-800 mb-1.5">Usia (15-80 tahun)</label>
                    <input id="age" name="age" type="number" inputmode="numeric" min="15" max="80" step="1" required
                        value="{{ old('age', $profile?->age) }}"
                        aria-invalid="{{ $errors->has('age') ? 'true' : 'false' }}"
                        aria-describedby="err-age"
                        placeholder="Contoh: 23"
                        class="{{ $inpCls }} tabular-nums {{ $errors->has('age') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('age')
                        <p id="err-age" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="target_degree" class="block text-sm font-semibold text-slate-800 mb-1.5">Jenjang Target</label>
                    <select id="target_degree" name="target_degree"
                        aria-invalid="{{ $errors->has('target_degree') ? 'true' : 'false' }}"
                        aria-describedby="err-target_degree"
                        class="{{ $inpCls }} {{ $errors->has('target_degree') ? 'border-red-600' : 'border-slate-300' }}">
                        @foreach (['S1', 'S2', 'S3', 'NON_DEGREE'] as $deg)
                            <option value="{{ $deg }}" @selected(old('target_degree', $profile?->target_degree ?? 'S2') === $deg)>{{ $deg === 'NON_DEGREE' ? 'Non-Degree' : $deg }}</option>
                        @endforeach
                    </select>
                    @error('target_degree')
                        <p id="err-target_degree" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="gpa" class="block text-sm font-semibold text-slate-800 mb-1.5">IPK (0.00 - 4.00)</label>
                    <input id="gpa" name="gpa" type="text" inputmode="decimal" maxlength="6" required
                        value="{{ old('gpa', $profile?->gpa) }}"
                        aria-invalid="{{ $errors->has('gpa') ? 'true' : 'false' }}"
                        aria-describedby="err-gpa"
                        placeholder="3.55 atau 3,55"
                        class="{{ $inpCls }} tabular-nums {{ $errors->has('gpa') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('gpa')
                        <p id="err-gpa" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="major_field" class="text-sm font-semibold text-slate-800">Bidang / Jurusan</label>
                        <span id="major-cnt" class="text-[11px] text-slate-500 tabular-nums">{{ mb_strlen($majorValue) }}/100</span>
                    </div>
                    <input id="major_field" name="major_field" type="text" maxlength="100" required autocomplete="off"
                        value="{{ $majorValue }}"
                        oninput="document.getElementById('major-cnt').textContent=this.value.length+'/100'"
                        aria-invalid="{{ $errors->has('major_field') ? 'true' : 'false' }}"
                        aria-describedby="err-major_field"
                        placeholder="Contoh: Teknik Informatika"
                        class="{{ $inpCls }} {{ $errors->has('major_field') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('major_field')
                        <p id="err-major_field" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 space-y-5">
            <div>
                <h2 class="font-display text-base font-bold text-navy">2. Skor Bahasa (Opsional)</h2>
                <p class="text-xs text-slate-600 mt-0.5">Isi minimal satu skor tes bahasa yang kamu miliki.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                @foreach ([
                    ['ielts_score', 'IELTS (0-9)', 'text', 'decimal', '6.5 atau 6,5', null, null],
                    ['toefl_ibt_score', 'TOEFL iBT', 'number', 'numeric', '0-120', 0, 120],
                    ['toefl_itp_score', 'TOEFL ITP', 'number', 'numeric', '310-677', 310, 677],
                    ['duolingo_score', 'Duolingo (DET)', 'number', 'numeric', '10-160', 10, 160],
                    ['toeic_score', 'TOEIC', 'number', 'numeric', '10-990', 10, 990],
                ] as [$field, $label, $type, $mode, $ph, $min, $max])
                    <div>
                        <label for="{{ $field }}" class="block text-sm font-semibold text-slate-800 mb-1.5">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" inputmode="{{ $mode }}"
                            @if ($min !== null) min="{{ $min }}" @endif
                            @if ($max !== null) max="{{ $max }}" @endif
                            value="{{ old($field, $profile?->{$field}) }}"
                            aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}"
                            aria-describedby="err-{{ $field }}"
                            placeholder="{{ $ph }}"
                            class="{{ $inpCls }} tabular-nums {{ $errors->has($field) ? 'border-red-600' : 'border-slate-300' }}">
                        @error($field)
                            <p id="err-{{ $field }}" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 space-y-5">
            <h2 class="font-display text-base font-bold text-navy">3. Pengalaman &amp; Negara Target</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label for="work_exp_years" class="block text-sm font-semibold text-slate-800 mb-1.5">Kerja (tahun)</label>
                    <input id="work_exp_years" name="work_exp_years" type="number" step="0.5" min="0" max="40"
                        value="{{ old('work_exp_years', $profile?->work_exp_years ?? 0) }}"
                        aria-invalid="{{ $errors->has('work_exp_years') ? 'true' : 'false' }}"
                        aria-describedby="err-work_exp_years"
                        class="{{ $inpCls }} tabular-nums {{ $errors->has('work_exp_years') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('work_exp_years')
                        <p id="err-work_exp_years" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="publications_count" class="block text-sm font-semibold text-slate-800 mb-1.5">Publikasi</label>
                    <input id="publications_count" name="publications_count" type="number" min="0" max="200" step="1"
                        value="{{ old('publications_count', $profile?->publications_count ?? 0) }}"
                        aria-invalid="{{ $errors->has('publications_count') ? 'true' : 'false' }}"
                        aria-describedby="err-publications_count"
                        class="{{ $inpCls }} tabular-nums {{ $errors->has('publications_count') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('publications_count')
                        <p id="err-publications_count" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="leadership_roles_count" class="block text-sm font-semibold text-slate-800 mb-1.5">Leadership</label>
                    <input id="leadership_roles_count" name="leadership_roles_count" type="number" min="0" max="50" step="1"
                        value="{{ old('leadership_roles_count', $profile?->leadership_roles_count ?? 0) }}"
                        aria-invalid="{{ $errors->has('leadership_roles_count') ? 'true' : 'false' }}"
                        aria-describedby="err-leadership_roles_count"
                        class="{{ $inpCls }} tabular-nums {{ $errors->has('leadership_roles_count') ? 'border-red-600' : 'border-slate-300' }}">
                    @error('leadership_roles_count')
                        <p id="err-leadership_roles_count" role="alert" class="text-xs font-medium text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <input id="has_community_service" name="has_community_service" type="checkbox" value="1"
                    @checked(old('has_community_service', $profile?->has_community_service))
                    class="h-5 w-5 rounded border-slate-300 text-accent">
                <label for="has_community_service" class="text-sm text-slate-800 min-h-[44px] inline-flex items-center cursor-pointer">
                    Aktif dalam pengabdian masyarakat
                </label>
            </div>

            <div>
                <p class="text-sm font-semibold text-slate-800 mb-2.5">Negara Target (opsional)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                    @foreach ($countries as $country)
                        <label class="flex items-center gap-2.5 min-h-[44px] px-3 rounded-lg border border-slate-200 hover:bg-canvas text-sm cursor-pointer">
                            <input type="checkbox" name="target_countries[]" value="{{ $country }}"
                                @checked(in_array($country, $selectedCountries, true))
                                class="h-4 w-4 rounded border-slate-300 text-accent">
                            <span>{{ $country }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-600">Kosongkan jika kamu terbuka untuk semua negara.</p>
                @error('target_countries.*')
                    <p role="alert" class="text-xs font-medium text-red-700 mt-1.5">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
            @if ($isOnboarding)
                <a href="{{ route(Route::has('scholarships.index') ? 'scholarships.index' : 'dashboard') }}" class="min-h-[44px] px-5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 inline-flex items-center justify-center transition-colors">
                    Lewati untuk sekarang
                </a>
            @endif
            <button type="submit" class="min-h-[44px] px-6 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition-colors">
                {{ $isOnboarding && Route::has('scholarships.index') ? 'Simpan & Jelajahi Katalog' : 'Simpan Profil' }}
            </button>
        </div>
    </form>
</section>
@endsection
