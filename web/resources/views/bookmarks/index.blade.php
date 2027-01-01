@extends('layouts.app')

@section('title', 'Bookmark & Tracker | Beasiswa Checker')

@section('content')
<section aria-labelledby="h-bookmarks" class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 id="h-bookmarks" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Bookmark &amp; Tracker</h1>
            <p class="text-sm text-slate-600 mt-1.5">Atur prioritas, status dokumen, dan catatan, lalu klik Simpan Perubahan.</p>
        </div>
        @if (Route::has('scholarships.index'))
            <a href="{{ route('scholarships.index') }}" class="min-h-[44px] px-4 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover inline-flex items-center transition-colors shrink-0">
                Tambah dari Katalog
            </a>
        @endif
    </div>

    @if ($flags->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-8 sm:p-10 text-center">
            <h2 class="font-display text-xl font-bold text-slate-900">Daftar bookmark masih kosong</h2>
            @if (Route::has('scholarships.index'))
                <p class="text-sm text-slate-600 mt-1.5">Tandai beasiswa dari katalog untuk mulai melacak progres pendaftaranmu.</p>
                <a href="{{ route('scholarships.index') }}" class="mt-5 min-h-[44px] px-5 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover inline-flex items-center transition-colors">
                    Buka Katalog
                </a>
            @endif
        </div>
    @else
        <div class="space-y-5">
            @foreach ($flags as $flag)
                @php
                    $s = $flag->scholarship;
                    $cardBag = $errors->getBag("bookmark_{$s->id}");
                    $hasCardError = $cardBag->any();
                    $prioVal = $hasCardError ? old('priority_level', $flag->priority_level) : $flag->priority_level;
                    $statusVal = $hasCardError ? old('application_status', $flag->application_status) : $flag->application_status;
                    $notesVal = (string) ($hasCardError ? old('personal_notes', $flag->personal_notes ?? '') : ($flag->personal_notes ?? ''));
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 space-y-5">
                    @if ($cardBag->any())
                        <div role="alert" class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-900 text-xs sm:text-sm">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($cardBag->all() as $errMsg)
                                    <li>{{ $errMsg }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0 flex-1">
                            <div class="w-14 h-14 rounded-xl border border-slate-200 overflow-hidden bg-slate-100 shrink-0">
                                @include('scholarships._thumb', ['alt' => $s->name, 'width' => 56, 'height' => 56])
                            </div>
                            <div class="min-w-0 flex-1">
                                @if (Route::has('scholarships.show'))
                                    <a href="{{ route('scholarships.show', $s->slug) }}" class="font-display text-base sm:text-lg font-bold text-slate-900 hover:underline truncate block max-w-full min-h-[44px] leading-[44px]">
                                        {{ $s->name }}
                                    </a>
                                @else
                                    <span class="font-display text-base font-bold text-slate-900">{{ $s->name }}</span>
                                @endif
                                <p class="text-xs tabular-nums text-slate-600 -mt-1">
                                    {{ $s->provider }} &middot; Batas: {{ $s->deadline_date ? $s->deadline_date->translatedFormat('j F Y') : 'Fleksibel' }}
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('bookmarks.destroy', $s) }}" onsubmit="return confirm('Hapus bookmark beserta catatan pribadi?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-[44px] px-3.5 rounded-lg border border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50 transition-colors shrink-0">
                                Hapus
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('bookmarks.update', $s) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                            <div>
                                <label for="priority-{{ $s->id }}" class="block text-xs font-bold text-slate-700 mb-1.5">Prioritas</label>
                                <select id="priority-{{ $s->id }}" name="priority_level" class="w-full min-h-[44px] px-3 rounded-lg border border-slate-300 bg-white text-sm">
                                    @foreach (['HIGH', 'MEDIUM', 'LOW'] as $prio)
                                        <option value="{{ $prio }}" @selected($prioVal === $prio)>{{ $prio }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="status-{{ $s->id }}" class="block text-xs font-bold text-slate-700 mb-1.5">Status Lamaran</label>
                                <select id="status-{{ $s->id }}" name="application_status" class="w-full min-h-[44px] px-3 rounded-lg border border-slate-300 bg-white text-sm">
                                    @foreach (['SAVED', 'DRAFTING', 'APPLIED', 'ACCEPTED', 'REJECTED'] as $st)
                                        <option value="{{ $st }}" @selected($statusVal === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="notes-{{ $s->id }}" class="text-xs font-bold text-slate-700">Catatan Pribadi</label>
                                <span id="cnt-{{ $s->id }}" class="text-[11px] text-slate-500 tabular-nums">{{ mb_strlen($notesVal) }}/1000</span>
                            </div>
                            <textarea id="notes-{{ $s->id }}" name="personal_notes" rows="2" maxlength="1000"
                                oninput="document.getElementById('cnt-{{ $s->id }}').textContent=this.value.length+'/1000'"
                                class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm">{{ $notesVal }}</textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="min-h-[44px] px-5 rounded-lg bg-accent text-white text-xs sm:text-sm font-semibold hover:bg-accent-hover transition-colors">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
