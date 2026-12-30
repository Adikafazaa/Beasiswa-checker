<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'age',
        'target_degree',
        'gpa',
        'major_field',
        'ielts_score',
        'toefl_ibt_score',
        'toefl_itp_score',
        'duolingo_score',
        'toeic_score',
        'work_exp_years',
        'publications_count',
        'leadership_roles_count',
        'has_community_service',
        'target_countries',
        'last_ai_analysis',
    ];

    protected function casts(): array
    {
        return [
            'gpa' => 'float',
            'ielts_score' => 'float',
            'work_exp_years' => 'float',
            'has_community_service' => 'boolean',
            'target_countries' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
