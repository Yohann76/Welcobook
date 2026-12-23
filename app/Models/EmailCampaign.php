<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaign extends Model
{
    protected $fillable = [
        'name', 'status', 'contact_subject', 'contact_body', 'followup_subject',
        'followup_body', 'interval_minutes', 'daily_limit', 'followup_delay_days',
        'next_send_at', 'started_at', 'paused_at', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'next_send_at' => 'datetime',
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(EmailCampaignRecipient::class);
    }
}
