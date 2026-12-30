<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateScholarshipRequest extends StoreScholarshipRequest
{
    public function rules(): array
    {
        $id = $this->route('scholarship')?->id;
        $rules = parent::rules();

        $rules['slug'] = ['required', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/', Rule::unique('scholarships', 'slug')->ignore($id)];
        $rules['source_url'] = ['nullable', 'url:http,https', 'max:500', Rule::unique('scholarships', 'source_url')->ignore($id)];

        return $rules;
    }
}
