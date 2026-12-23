<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrapedEmail extends Model
{
    protected $fillable = [
        'email', 'strategy', 'validated', 'campaign_eligible', 'outreach_basis',
        'prospection_informed_at', 'unsubscribed_at', 'unsubscribe_token', 'validation_status',
        'validation_message', 'validated_at',
    ];

    public function campaignRecipients(): HasMany
    {
        return $this->hasMany(EmailCampaignRecipient::class);
    }

    protected function casts(): array
    {
        return [
            'validated' => 'boolean',
            'campaign_eligible' => 'boolean',
            'prospection_informed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }
}
