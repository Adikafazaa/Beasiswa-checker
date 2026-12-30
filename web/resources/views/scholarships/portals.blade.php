@extends('layouts.app')

@section('title', 'Portal Instansi Beasiswa | Beasiswa Checker')

@section('content')
<section aria-labelledby="h-portals" class="space-y-6">
    <div>
        <h1 id="h-portals" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Portal Instansi Beasiswa</h1>
        <p class="text-sm text-slate-600 mt-1.5">Pilih instansi penyelenggara di bawah untuk langsung menuju portal login pendaftaran resmi.</p>
    </div>

    @if ($items->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 sm:p-10 text-center">
            <h2 class="font-display text-xl font-bold text-slate-900">Belum ada portal instansi tersedia</h2>
            <p class="text-sm text-slate-600 mt-1.5">Data program beasiswa belum dimasukkan ke sistem.</p>
            <a href="{{ route('scholarships.index') }}" class="mt-5 min-h-[44px] px-5 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover inline-flex items-center transition-colors">
                Kembali ke Katalog
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($items as $entry)
                @php
                    $s = $entry['scholarship'];
                    $safeUrl = $entry['safeUrl'];
                    $countries = is_array($s->eligible_countries) ? implode(', ', array_slice($s->eligible_countries, 0, 3)) : '-';
                @endphp
                <article class="bg-white rounded-xl border border-slate-200 hover:border-accent/40 p-5 flex flex-col justify-between gap-4 transition-colors">
                    <div class="flex items-start gap-3.5">
                        <div class="w-14 h-14 rounded-xl border border-slate-200 overflow-hidden bg-slate-100 shrink-0">
                            @include('scholarships._thumb', ['alt' => $s->provider, 'width' => 56, 'height' => 56])
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-display text-base font-bold text-slate-900 leading-snug">{{ $s->provider }}</h2>
                            <p class="text-xs text-slate-600 mt-0.5 truncate">{{ $s->name }}</p>
                            <p class="text-[11px] text-slate-500 mt-1 truncate">{{ $countries }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                        @if ($safeUrl)
                            <a href="{{ $safeUrl }}" target="_blank" rel="noopener noreferrer" class="flex-1 min-h-[44px] px-3.5 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-semibold inline-flex items-center justify-center transition-colors">
                                Buka Portal
                            </a>
                        @endif
                        <a href="{{ route('scholarships.show', $s->slug) }}" class="min-h-[44px] px-3.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-slate-800 inline-flex items-center justify-center transition-colors">
                            Cek Syarat
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
