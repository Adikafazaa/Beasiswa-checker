<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scholarship extends Model
{
    protected $fillable = [
        'slug',
        'source_url',
        'name',
        'provider',
        'funding_type',
        'target_degrees',
        'eligible_countries',
        'max_age',
        'min_gpa',
        'min_ielts',
        'min_toefl_ibt',
        'min_toefl_itp',
        'min_duolingo',
        'min_toeic',
        'min_work_exp_years',
        'requires_leadership',
        'requires_publications',
        'priority_fields',
        'deadline_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'target_degrees' => 'array',
            'eligible_countries' => 'array',
            'priority_fields' => 'array',
            'min_gpa' => 'float',
            'min_ielts' => 'float',
            'min_work_exp_years' => 'float',
            'requires_leadership' => 'boolean',
            'requires_publications' => 'boolean',
            'deadline_date' => 'date',
        ];
    }

    public function flags(): HasMany
    {
        return $this->hasMany(UserScholarshipFlag::class);
    }

    public function matchHistories(): HasMany
    {
        return $this->hasMany(UserMatchHistory::class);
    }
}
