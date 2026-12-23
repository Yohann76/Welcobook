<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCampaignRecipient extends Model
{
    protected $fillable = [
        'email_campaign_id', 'scraped_email_id', 'contact_status', 'contact_sent_at',
        'followup_status', 'followup_sent_at', 'last_error',
    ];

    protected function casts(): array
    {
        return ['contact_sent_at' => 'datetime', 'followup_sent_at' => 'datetime'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    public function scrapedEmail(): BelongsTo
    {
        return $this->belongsTo(ScrapedEmail::class);
    }
}
