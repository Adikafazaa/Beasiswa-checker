<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateApplicantProfileRequest extends FormRequest
{
    public const ALLOWED_COUNTRIES = [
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
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalizeDecimal = static function ($value): mixed {
            if (! is_string($value)) {
                return $value;
            }
            $trimmed = trim($value);
            return $trimmed === '' ? null : str_replace(',', '.', $trimmed);
        };

        $major = $this->input('major_field');
        if (is_string($major)) {
            $major = preg_replace('/[\x00-\x1F\x7F]/u', '', $major) ?? '';
            $major = trim(preg_replace('/\s+/u', ' ', $major) ?? '');
        }

        $this->merge([
            'gpa' => $normalizeDecimal($this->input('gpa')),
            'ielts_score' => $normalizeDecimal($this->input('ielts_score')),
            'major_field' => $major,
            'has_community_service' => $this->boolean('has_community_service'),
            'work_exp_years' => $this->input('work_exp_years') === '' ? 0 : $this->input('work_exp_years'),
            'publications_count' => $this->input('publications_count') === '' ? 0 : $this->input('publications_count'),
            'leadership_roles_count' => $this->input('leadership_roles_count') === '' ? 0 : $this->input('leadership_roles_count'),
        ]);
    }

    public function rules(): array
    {
        $countryList = implode(',', self::ALLOWED_COUNTRIES);

        return [
            'age' => ['required', 'integer', 'between:15,80'],
            'target_degree' => ['required', 'string', 'in:S1,S2,S3,NON_DEGREE'],
            'gpa' => ['required', 'numeric', 'between:0,4'],
            'major_field' => ['required', 'string', 'max:100', 'not_regex:/[<>]/'],
            'ielts_score' => ['nullable', 'numeric', 'between:0,9'],
            'toefl_ibt_score' => ['nullable', 'integer', 'between:0,120'],
            'toefl_itp_score' => ['nullable', 'integer', 'between:310,677'],
            'duolingo_score' => ['nullable', 'integer', 'between:10,160'],
            'toeic_score' => ['nullable', 'integer', 'between:10,990'],
            'work_exp_years' => ['required', 'numeric', 'between:0,40'],
            'publications_count' => ['required', 'integer', 'between:0,200'],
            'leadership_roles_count' => ['required', 'integer', 'between:0,50'],
            'has_community_service' => ['required', 'boolean'],
            'target_countries' => ['nullable', 'array', 'max:20'],
            'target_countries.*' => ['string', "in:{$countryList}"],
        ];
    }

    public function messages(): array
    {
        return [
            'age.required' => 'Usia wajib diisi.',
            'age.integer' => 'Usia harus berupa bilangan bulat.',
            'age.between' => 'Usia harus antara 15 sampai 80 tahun.',
            'target_degree.required' => 'Jenjang target wajib dipilih.',
            'target_degree.in' => 'Jenjang target harus S1, S2, S3, atau NON_DEGREE.',
            'gpa.required' => 'IPK wajib diisi.',
            'gpa.numeric' => 'IPK harus berupa angka (contoh: 3.55 atau 3,55).',
            'gpa.between' => 'IPK harus antara 0.00 sampai 4.00.',
            'major_field.required' => 'Bidang atau jurusan wajib diisi.',
            'major_field.max' => 'Bidang atau jurusan maksimal 100 karakter.',
            'major_field.not_regex' => 'Bidang atau jurusan tidak boleh mengandung karakter < atau >.',
            'ielts_score.numeric' => 'Skor IELTS harus berupa angka.',
            'ielts_score.between' => 'Skor IELTS harus antara 0 sampai 9.',
            'toefl_ibt_score.between' => 'Skor TOEFL iBT harus antara 0 sampai 120.',
            'toefl_itp_score.between' => 'Skor TOEFL ITP harus antara 310 sampai 677.',
            'duolingo_score.between' => 'Skor Duolingo harus antara 10 sampai 160.',
            'toeic_score.between' => 'Skor TOEIC harus antara 10 sampai 990.',
            'work_exp_years.between' => 'Pengalaman kerja harus antara 0 sampai 40 tahun.',
            'publications_count.between' => 'Jumlah publikasi harus antara 0 sampai 200.',
            'leadership_roles_count.between' => 'Jumlah peran kepemimpinan harus antara 0 sampai 50.',
            'target_countries.*.in' => 'Pilihan negara target tidak valid.',
        ];
    }
}
