<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreScholarshipRequest extends FormRequest
{
    public const FUNDING_TYPES = [
        'FULLY_FUNDED',
        'PARTIAL',
        'TUITION_ONLY',
    ];

    public const DEGREES = [
        'S1',
        'S2',
        'S3',
        'NON_DEGREE',
    ];

    public const COUNTRIES = [
        'UK',
        'USA',
        'Germany',
        'Europe',
        'Australia',
        'Asia',
        'Indonesia',
        'Hungary',
        'Japan',
        'Global',
    ];

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $nullIfBlank = static function (mixed $value): mixed {
            if (! is_string($value)) {
                return $value;
            }
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        };

        $normalizeDecimal = static function (mixed $value, mixed $default = null) use ($nullIfBlank): mixed {
            $cleaned = $nullIfBlank($value);
            if ($cleaned === null) {
                return $default;
            }

            return is_string($cleaned) ? str_replace(',', '.', $cleaned) : $cleaned;
        };

        $name = is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name');
        $rawSlug = $this->input('slug');
        $slug = is_string($rawSlug) && trim($rawSlug) !== ''
            ? strtolower(trim($rawSlug))
            : (is_string($name) && $name !== '' ? Str::slug($name, '_') : $rawSlug);

        $priority = $this->input('priority_fields');
        if (is_string($priority)) {
            $priority = array_values(array_filter(
                array_map('trim', explode(',', $priority)),
                static fn (string $item): bool => $item !== ''
            ));
        }

        $this->merge([
            'name' => $name,
            'slug' => $slug,
            'provider' => is_string($this->input('provider')) ? trim($this->input('provider')) : $this->input('provider'),
            'source_url' => $nullIfBlank($this->input('source_url')),
            'max_age' => $nullIfBlank($this->input('max_age')),
            'min_gpa' => $normalizeDecimal($this->input('min_gpa'), 0),
            'min_ielts' => $normalizeDecimal($this->input('min_ielts')),
            'min_toefl_ibt' => $nullIfBlank($this->input('min_toefl_ibt')),
            'min_toefl_itp' => $nullIfBlank($this->input('min_toefl_itp')),
            'min_duolingo' => $nullIfBlank($this->input('min_duolingo')),
            'min_toeic' => $nullIfBlank($this->input('min_toeic')),
            'min_work_exp_years' => $normalizeDecimal($this->input('min_work_exp_years'), 0),
            'requires_leadership' => $this->boolean('requires_leadership'),
            'requires_publications' => $this->boolean('requires_publications'),
            'priority_fields' => $priority,
            'deadline_date' => $nullIfBlank($this->input('deadline_date')),
            'description' => $nullIfBlank($this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/', Rule::unique('scholarships', 'slug')],
            'source_url' => ['nullable', 'url:http,https', 'max:500', Rule::unique('scholarships', 'source_url')],
            'provider' => ['required', 'string', 'max:200'],
            'funding_type' => ['required', 'string', Rule::in(self::FUNDING_TYPES)],
            'target_degrees' => ['required', 'array', 'min:1'],
            'target_degrees.*' => ['string', Rule::in(self::DEGREES)],
            'eligible_countries' => ['required', 'array', 'min:1'],
            'eligible_countries.*' => ['string', Rule::in(self::COUNTRIES)],
            'max_age' => ['nullable', 'integer', 'between:15,100'],
            'min_gpa' => ['required', 'numeric', 'between:0,4'],
            'min_ielts' => ['nullable', 'numeric', 'between:0,9'],
            'min_toefl_ibt' => ['nullable', 'integer', 'between:0,120'],
            'min_toefl_itp' => ['nullable', 'integer', 'between:310,677'],
            'min_duolingo' => ['nullable', 'integer', 'between:10,160'],
            'min_toeic' => ['nullable', 'integer', 'between:10,990'],
            'min_work_exp_years' => ['required', 'numeric', 'between:0,40'],
            'requires_leadership' => ['required', 'boolean'],
            'requires_publications' => ['required', 'boolean'],
            'priority_fields' => ['nullable', 'array', 'max:20'],
            'priority_fields.*' => ['string', 'max:80'],
            'deadline_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama beasiswa wajib diisi.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, tanda hubung (-), atau garis bawah (_).',
            'slug.unique' => 'Slug sudah dipakai beasiswa lain.',
            'source_url.url' => 'URL sumber harus diawali http:// atau https://.',
            'source_url.unique' => 'URL sumber sudah terdaftar.',
            'provider.required' => 'Penyelenggara wajib diisi.',
            'funding_type.in' => 'Jenis pendanaan tidak valid.',
            'target_degrees.required' => 'Pilih minimal satu jenjang target.',
            'target_degrees.min' => 'Pilih minimal satu jenjang target.',
            'target_degrees.*.in' => 'Pilihan jenjang tidak valid.',
            'eligible_countries.required' => 'Pilih minimal satu negara tujuan.',
            'eligible_countries.min' => 'Pilih minimal satu negara tujuan.',
            'eligible_countries.*.in' => 'Pilihan negara tidak valid.',
            'max_age.between' => 'Batas usia harus antara 15 sampai 100 tahun.',
            'min_gpa.between' => 'Minimal IPK harus antara 0.00 sampai 4.00.',
            'min_ielts.between' => 'Minimal IELTS harus antara 0 sampai 9.',
            'min_toefl_ibt.between' => 'Minimal TOEFL iBT harus antara 0 sampai 120.',
            'min_toefl_itp.between' => 'Minimal TOEFL ITP harus antara 310 sampai 677.',
            'min_duolingo.between' => 'Minimal Duolingo harus antara 10 sampai 160.',
            'min_toeic.between' => 'Minimal TOEIC harus antara 10 sampai 990.',
            'min_work_exp_years.between' => 'Minimal pengalaman kerja harus antara 0 sampai 40 tahun.',
            'deadline_date.date' => 'Format tanggal deadline tidak valid.',
        ];
    }
}
