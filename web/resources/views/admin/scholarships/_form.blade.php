@php
    $isEdit = isset($scholarship);
    $fundingLabels = [
        'FULLY_FUNDED' => 'Fully Funded',
        'PARTIAL' => 'Partial',
        'TUITION_ONLY' => 'Tuition Only',
    ];
    $selectedDegrees = old('target_degrees', $isEdit ? ($scholarship->target_degrees ?? []) : []);
    $selectedCountries = old('eligible_countries', $isEdit ? ($scholarship->eligible_countries ?? []) : []);
    $priorityValue = old('priority_fields', $isEdit ? ($scholarship->priority_fields ?? []) : []);
    if (is_array($priorityValue)) {
        $priorityValue = implode(', ', $priorityValue);
    }
    $inputCls = 'w-full min-h-[42px] px-3 rounded-lg border-slate-300 text-sm text-slate-900 focus:border-accent focus:ring-accent';
@endphp

<div class="space-y-6">
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-semibold">Periksa kembali input berikut:</p>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Beasiswa <span class="text-red-500">*</span></label>
            <input id="name" name="name" type="text" required value="{{ old('name', $scholarship->name ?? '') }}" class="{{ $inputCls }}">
            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-slate-700 mb-1">Slug <span class="text-xs text-slate-500">(otomatis jika kosong)</span></label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $scholarship->slug ?? '') }}" placeholder="contoh: lpdp_reguler" class="{{ $inputCls }}">
            @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="provider" class="block text-sm font-medium text-slate-700 mb-1">Penyelenggara <span class="text-red-500">*</span></label>
            <input id="provider" name="provider" type="text" required value="{{ old('provider', $scholarship->provider ?? '') }}" class="{{ $inputCls }}">
            @error('provider') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="funding_type" class="block text-sm font-medium text-slate-700 mb-1">Jenis Pendanaan <span class="text-red-500">*</span></label>
            <select id="funding_type" name="funding_type" required class="{{ $inputCls }}">
                @foreach ($fundingTypes as $type)
                    <option value="{{ $type }}" @selected(old('funding_type', $scholarship->funding_type ?? 'FULLY_FUNDED') === $type)>
                        {{ $fundingLabels[$type] ?? $type }}
                    </option>
                @endforeach
            </select>
            @error('funding_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="source_url" class="block text-sm font-medium text-slate-700 mb-1">URL Resmi Sumber</label>
            <input id="source_url" name="source_url" type="url" value="{{ old('source_url', $scholarship->source_url ?? '') }}" placeholder="https://..." class="{{ $inputCls }}">
            @error('source_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="deadline_date" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Deadline</label>
            <input id="deadline_date" name="deadline_date" type="date" value="{{ old('deadline_date', isset($scholarship) ? $scholarship->deadline_date?->format('Y-m-d') : '') }}" class="{{ $inputCls }}">
            @error('deadline_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <fieldset>
        <legend class="text-sm font-medium text-slate-700 mb-2">Jenjang Target <span class="text-red-500">*</span></legend>
        <div class="flex flex-wrap gap-3">
            @foreach ($degrees as $degree)
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 cursor-pointer hover:border-accent">
                    <input type="checkbox" name="target_degrees[]" value="{{ $degree }}" @checked(in_array($degree, (array) $selectedDegrees, true)) class="rounded border-slate-300 text-accent focus:ring-accent">
                    <span>{{ $degree }}</span>
                </label>
            @endforeach
        </div>
        @error('target_degrees') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </fieldset>

    <fieldset>
        <legend class="text-sm font-medium text-slate-700 mb-2">Negara Tujuan <span class="text-red-500">*</span></legend>
        <div class="flex flex-wrap gap-2.5">
            @foreach ($countries as $country)
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm text-slate-700 cursor-pointer hover:border-accent">
                    <input type="checkbox" name="eligible_countries[]" value="{{ $country }}" @checked(in_array($country, (array) $selectedCountries, true)) class="rounded border-slate-300 text-accent focus:ring-accent">
                    <span>{{ $country }}</span>
                </label>
            @endforeach
        </div>
        @error('eligible_countries') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </fieldset>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div>
            <label for="min_gpa" class="block text-sm font-medium text-slate-700 mb-1">Min IPK (0-4)</label>
            <input id="min_gpa" name="min_gpa" type="number" step="0.01" min="0" max="4" value="{{ old('min_gpa', $scholarship->min_gpa ?? 0) }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="max_age" class="block text-sm font-medium text-slate-700 mb-1">Batas Usia Maks</label>
            <input id="max_age" name="max_age" type="number" min="15" max="100" value="{{ old('max_age', $scholarship->max_age ?? '') }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_work_exp_years" class="block text-sm font-medium text-slate-700 mb-1">Min Pengalaman (Th)</label>
            <input id="min_work_exp_years" name="min_work_exp_years" type="number" step="0.5" min="0" max="40" value="{{ old('min_work_exp_years', $scholarship->min_work_exp_years ?? 0) }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_ielts" class="block text-sm font-medium text-slate-700 mb-1">Min IELTS</label>
            <input id="min_ielts" name="min_ielts" type="number" step="0.5" min="0" max="9" value="{{ old('min_ielts', $scholarship->min_ielts ?? '') }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_toefl_ibt" class="block text-sm font-medium text-slate-700 mb-1">Min TOEFL iBT</label>
            <input id="min_toefl_ibt" name="min_toefl_ibt" type="number" min="0" max="120" value="{{ old('min_toefl_ibt', $scholarship->min_toefl_ibt ?? '') }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_toefl_itp" class="block text-sm font-medium text-slate-700 mb-1">Min TOEFL ITP</label>
            <input id="min_toefl_itp" name="min_toefl_itp" type="number" min="310" max="677" value="{{ old('min_toefl_itp', $scholarship->min_toefl_itp ?? '') }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_duolingo" class="block text-sm font-medium text-slate-700 mb-1">Min Duolingo</label>
            <input id="min_duolingo" name="min_duolingo" type="number" min="10" max="160" value="{{ old('min_duolingo', $scholarship->min_duolingo ?? '') }}" class="{{ $inputCls }}">
        </div>

        <div>
            <label for="min_toeic" class="block text-sm font-medium text-slate-700 mb-1">Min TOEIC</label>
            <input id="min_toeic" name="min_toeic" type="number" min="10" max="990" value="{{ old('min_toeic', $scholarship->min_toeic ?? '') }}" class="{{ $inputCls }}">
        </div>
    </div>

    <div class="flex flex-wrap gap-6">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="requires_leadership" value="1" @checked(old('requires_leadership', $scholarship->requires_leadership ?? false)) class="rounded border-slate-300 text-accent focus:ring-accent">
            <span>Mensyaratkan pengalaman kepemimpinan</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="requires_publications" value="1" @checked(old('requires_publications', $scholarship->requires_publications ?? false)) class="rounded border-slate-300 text-accent focus:ring-accent">
            <span>Mensyaratkan publikasi ilmiah</span>
        </label>
    </div>

    <div>
        <label for="priority_fields" class="block text-sm font-medium text-slate-700 mb-1">Bidang Prioritas <span class="text-xs text-slate-500">(pisahkan dengan koma)</span></label>
        <input id="priority_fields" name="priority_fields" type="text" value="{{ $priorityValue }}" placeholder="STEM, Public Policy, Engineering" class="{{ $inputCls }}">
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
        <textarea id="description" name="description" rows="4" class="w-full px-3 py-2 rounded-lg border-slate-300 text-sm text-slate-900 focus:border-accent focus:ring-accent">{{ old('description', $scholarship->description ?? '') }}</textarea>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-200">
        <a href="{{ route('admin.scholarships.index') }}" class="min-h-[42px] px-4 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 inline-flex items-center">
            Batal
        </a>
        <button type="submit" class="min-h-[42px] px-5 rounded-lg bg-accent text-white text-sm font-semibold hover:bg-accent-hover transition-colors">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Beasiswa' }}
        </button>
    </div>
</div>
