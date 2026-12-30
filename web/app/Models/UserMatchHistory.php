<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMatchHistory extends Model
{
    protected $table = 'user_match_history';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'scholarship_id',
        'overall_fit_score',
        'quadrant',
        'academic_score',
        'language_score',
        'experience_score',
        'portfolio_score',
        'is_eligible',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_fit_score' => 'float',
            'academic_score' => 'float',
            'language_score' => 'float',
            'experience_score' => 'float',
            'portfolio_score' => 'float',
            'is_eligible' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }
}
