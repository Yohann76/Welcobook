<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapedEmail extends Model
{
    protected $fillable = [
        'email', 'strategy', 'validated', 'validation_status',
        'validation_message', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'validated' => 'boolean',
            'validated_at' => 'datetime',
        ];
    }
}
