@extends('layouts.app')

@section('title', 'Kelola Beasiswa | Beasiswa Checker')

@section('content')
@php
    $fundingLabels = [
        'FULLY_FUNDED' => 'Fully Funded',
        'PARTIAL' => 'Partial',
        'TUITION_ONLY' => 'Tuition Only',
    ];
@endphp

<section aria-labelledby="h-admin-scholarships" class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 id="h-admin-scholarships" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Kelola Beasiswa</h1>
            <p class="text-sm text-slate-600 mt-1.5">Tambah, ubah, atau hapus katalog master beasiswa.</p>
        </div>
        <a href="{{ route('admin.scholarships.create') }}" class="min-h-[44px] px-4 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover inline-flex items-center transition-colors shrink-0">
            + Tambah Beasiswa
        </a>
    </div>

    <form method="GET" action="{{ route('admin.scholarships.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label for="admin-q" class="block text-xs font-semibold text-slate-700 mb-1">Cari</label>
            <input
                id="admin-q"
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Nama, penyelenggara, atau slug..."
                class="w-full h-10 px-3 rounded-lg border-slate-300 text-sm focus:border-accent focus:ring-accent"
            >
        </div>

        <div class="w-full sm:w-48">
            <label for="admin-funding" class="block text-xs font-semibold text-slate-700 mb-1">Pendanaan</label>
            <select
                id="admin-funding"
                name="funding"
                class="w-full h-10 px-3 rounded-lg border-slate-300 text-sm focus:border-accent focus:ring-accent"
            >
                <option value="">Semua</option>
                @foreach ($fundingTypes as $type)
                    <option value="{{ $type }}" @selected($filters['funding'] === $type)>{{ $fundingLabels[$type] ?? $type }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="h-10 px-4 rounded-lg bg-navy text-white text-sm font-semibold hover:opacity-90 transition-opacity">
                Filter
            </button>
            @if ($filters['q'] !== '' || $filters['funding'] !== '')
                <a href="{{ route('admin.scholarships.index') }}" class="h-10 px-3 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 inline-flex items-center">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        @if ($scholarships->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada data beasiswa yang cocok.</p>
                <a href="{{ route('admin.scholarships.create') }}" class="inline-flex mt-3 text-sm font-semibold text-accent hover:text-accent-hover">
                    Tambah beasiswa pertama &rarr;
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-canvas text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Beasiswa</th>
                            <th class="px-4 py-3">Pendanaan</th>
                            <th class="px-4 py-3">Jenjang</th>
                            <th class="px-4 py-3">Min IPK</th>
                            <th class="px-4 py-3">Deadline</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($scholarships as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $item->provider }} &middot; <code>{{ $item->slug }}</code></p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->funding_type === 'FULLY_FUNDED' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-accent-soft text-accent border border-accent/20' }}">
                                        {{ $fundingLabels[$item->funding_type] ?? $item->funding_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700">
                                    {{ implode(', ', $item->target_degrees ?? []) }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700">
                                    {{ number_format((float) $item->min_gpa, 2) }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700">
                                    {{ $item->deadline_date?->format('Y-m-d') ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.scholarships.edit', $item) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-accent-soft hover:text-accent hover:border-accent/30">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.scholarships.destroy', $item) }}" onsubmit="return confirm('Hapus beasiswa ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($scholarships->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">
                    {{ $scholarships->links() }}
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
