<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserScholarshipFlag extends Model
{
    protected $fillable = [
        'user_id',
        'scholarship_id',
        'is_bookmarked',
        'priority_level',
        'application_status',
        'personal_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_bookmarked' => 'boolean',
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
