<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapeLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'source_name',
        'source_url',
        'items_found',
        'items_inserted',
        'items_updated',
        'items_failed',
        'status',
        'error_message',
        'scraped_at',
    ];

    protected function casts(): array
    {
        return [
            'scraped_at' => 'datetime',
        ];
    }
}
