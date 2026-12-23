<?php

namespace App\Console\Commands;

use App\Jobs\SendCampaignEmail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class DispatchCampaignEmails extends Command
{
    protected $signature = 'campaigns:dispatch';

    protected $description = 'Planifie les e-mails de campagne en respectant les limites configurées.';

    public function handle(): int
    {
        $now = now();
        $globalLimit = max(1, (int) config('campaigns.global_daily_limit', 100));
        $globalInterval = max(1, (int) config('campaigns.global_interval_minutes', 5));

        if ($this->sentToday() >= $globalLimit) {
            return self::SUCCESS;
        }
        if ($this->lastSentAt()?->addMinutes($globalInterval)->isAfter($now)) {
            return self::SUCCESS;
        }

        $campaigns = EmailCampaign::query()
            ->where('status', 'running')
            ->where(fn ($query) => $query->whereNull('next_send_at')->orWhere('next_send_at', '<=', $now))
            ->orderBy('next_send_at')
            ->get();

        foreach ($campaigns as $campaign) {
            if ($this->sentToday($campaign) >= $campaign->daily_limit) {
                continue;
            }

            $type = null;
            $recipient = DB::transaction(function () use ($campaign, $now, &$type, $globalInterval) {
                $lockedCampaign = EmailCampaign::query()->lockForUpdate()->find($campaign->id);
                if (! $lockedCampaign || $lockedCampaign->status !== 'running') {
                    return null;
                }
                if ($lockedCampaign->next_send_at && $lockedCampaign->next_send_at->isAfter($now)) {
                    return null;
                }

                $recipient = EmailCampaignRecipient::query()
                    ->where('email_campaign_id', $lockedCampaign->id)
                    ->where('contact_status', 'pending')
                    ->orderBy('id')->lockForUpdate()->first();
                if ($recipient) {
                    $type = 'contact';
                    $recipient->update(['contact_status' => 'queued']);
                } elseif (filled($lockedCampaign->followup_body)) {
                    $recipient = EmailCampaignRecipient::query()
                        ->where('email_campaign_id', $lockedCampaign->id)
                        ->where('contact_status', 'sent')
                        ->where('followup_status', 'pending')
                        ->where('contact_sent_at', '<=', $now->copy()->subDays($lockedCampaign->followup_delay_days))
                        ->orderBy('contact_sent_at')->lockForUpdate()->first();
                    if ($recipient) {
                        $type = 'followup';
                        $recipient->update(['followup_status' => 'queued']);
                    }
                }

                $pending = EmailCampaignRecipient::query()
                    ->where('email_campaign_id', $lockedCampaign->id)
                    ->where(fn ($query) => $query->where('contact_status', 'pending')->orWhere('followup_status', 'pending'))
                    ->exists();
                $queued = EmailCampaignRecipient::query()
                    ->where('email_campaign_id', $lockedCampaign->id)
                    ->where(fn ($query) => $query->where('contact_status', 'queued')->orWhere('followup_status', 'queued'))
                    ->exists();
                if (! $recipient && ! $pending && ! $queued) {
                    $lockedCampaign->update(['status' => 'completed', 'completed_at' => now()]);

                    return null;
                }
                if ($recipient) {
                    $lockedCampaign->update([
                        'next_send_at' => now()->addMinutes(max($globalInterval, $lockedCampaign->interval_minutes)),
                    ]);
                }

                return $recipient;
            });

            if ($recipient && $type) {
                try {
                    SendCampaignEmail::dispatch($campaign->id, $recipient->id, $type);
                } catch (Throwable $exception) {
                    $recipient->update([
                        $type === 'contact' ? 'contact_status' : 'followup_status' => 'pending',
                        'last_error' => mb_substr($exception->getMessage(), 0, 2000),
                    ]);
                }

                break;
            }
        }

        return self::SUCCESS;
    }

    private function sentToday(?EmailCampaign $campaign = null): int
    {
        $query = EmailCampaignRecipient::query()
            ->where(fn ($nested) => $nested->whereDate('contact_sent_at', today())->orWhereDate('followup_sent_at', today()));
        if ($campaign) {
            $query->where('email_campaign_id', $campaign->id);
        }

        return $query->count();
    }

    private function lastSentAt(): ?CarbonImmutable
    {
        $contact = EmailCampaignRecipient::query()->whereNotNull('contact_sent_at')->max('contact_sent_at');
        $followup = EmailCampaignRecipient::query()->whereNotNull('followup_sent_at')->max('followup_sent_at');
        $latest = collect([$contact, $followup])->filter()->max();

        return $latest ? CarbonImmutable::parse($latest) : null;
    }
}
