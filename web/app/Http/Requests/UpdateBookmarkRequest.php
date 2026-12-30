<?php

namespace App\Http\Requests;

use App\Models\Scholarship;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class UpdateBookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $notes = $this->input('personal_notes');
        if (is_string($notes)) {
            $notes = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $notes) ?? '';
            $this->merge(['personal_notes' => trim($notes)]);
        }
    }

    public function rules(): array
    {
        return [
            'priority_level' => ['required', 'string', 'in:HIGH,MEDIUM,LOW'],
            'application_status' => ['required', 'string', 'in:SAVED,DRAFTING,APPLIED,ACCEPTED,REJECTED'],
            'personal_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $scholarship = $this->route('scholarship');
        $bag = $scholarship instanceof Scholarship
            ? "bookmark_{$scholarship->id}"
            : 'default';

        throw (new ValidationException($validator))
            ->errorBag($bag)
            ->redirectTo($this->getRedirectUrl());
    }

    public function messages(): array
    {
        return [
            'priority_level.required' => 'Prioritas wajib dipilih.',
            'priority_level.in' => 'Prioritas harus HIGH, MEDIUM, atau LOW.',
            'application_status.required' => 'Status lamaran wajib dipilih.',
            'application_status.in' => 'Status lamaran tidak valid.',
            'personal_notes.max' => 'Catatan pribadi maksimal 1000 karakter.',
        ];
    }
}
