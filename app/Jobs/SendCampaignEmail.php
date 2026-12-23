<?php

namespace App\Jobs;

use App\Mail\CampaignProspectMessage;
use App\Models\EmailCampaignRecipient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendCampaignEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public int $campaignId,
        public int $recipientId,
        public string $type,
    ) {}

    public function handle(): void
    {
        $recipient = EmailCampaignRecipient::query()->with(['campaign', 'scrapedEmail'])->find($this->recipientId);
        if (! $recipient || ! in_array($this->type, ['contact', 'followup'], true)) {
            return;
        }
        $campaign = $recipient->campaign;
        $email = $recipient->scrapedEmail;
        $statusColumn = $this->type === 'contact' ? 'contact_status' : 'followup_status';

        if (! $campaign || $campaign->id !== $this->campaignId || $campaign->status !== 'running') {
            if ($recipient->{$statusColumn} === 'queued') {
                $recipient->update([$statusColumn => 'pending']);
            }

            return;
        }
        if ($recipient->{$statusColumn} !== 'queued') {
            return;
        }
        if (! $email || ! $email->validated || ! $email->campaign_eligible || $email->unsubscribed_at) {
            $recipient->update([
                $statusColumn => 'suppressed',
                ...($this->type === 'contact' ? ['followup_status' => 'suppressed'] : []),
                'last_error' => 'Adresse invalide, non éligible ou désinscrite.',
            ]);

            return;
        }

        $subject = $this->type === 'contact' ? $campaign->contact_subject : (string) $campaign->followup_subject;
        $body = $this->type === 'contact' ? $campaign->contact_body : (string) $campaign->followup_body;
        $unsubscribeUrl = route('email.unsubscribe.show', ['token' => $email->unsubscribe_token]);
        $replace = [
            '{{email}}' => $email->email,
            '{{strategy}}' => $email->strategy,
            '{{unsubscribe_url}}' => $unsubscribeUrl,
            '{{app_name}}' => config('app.name'),
        ];

        try {
            Mail::to($email->email)->send(new CampaignProspectMessage(
                strtr($subject, $replace),
                strtr($body, $replace),
                $unsubscribeUrl,
                $campaign->name,
            ));

            $sentAt = now();
            $recipient->update([
                $statusColumn => 'sent',
                $this->type === 'contact' ? 'contact_sent_at' : 'followup_sent_at' => $sentAt,
                'last_error' => null,
                'followup_status' => $this->type === 'contact' && filled($campaign->followup_body) ? 'pending' : $recipient->followup_status,
            ]);
            $campaign->update([
                'next_send_at' => $sentAt->copy()->addMinutes(max(
                    (int) config('campaigns.global_interval_minutes', 5),
                    $campaign->interval_minutes,
                )),
            ]);
        } catch (Throwable $exception) {
            $recipient->update([
                $statusColumn => 'failed',
                ...($this->type === 'contact' ? ['followup_status' => 'skipped'] : []),
                'last_error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
            $campaign->update([
                'next_send_at' => now()->addMinutes(max(
                    (int) config('campaigns.global_interval_minutes', 5),
                    $campaign->interval_minutes,
                )),
            ]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        EmailCampaignRecipient::query()
            ->whereKey($this->recipientId)
            ->where($this->type === 'contact' ? 'contact_status' : 'followup_status', 'queued')
            ->update([
                $this->type === 'contact' ? 'contact_status' : 'followup_status' => 'failed',
                ...($this->type === 'contact' ? ['followup_status' => 'skipped'] : []),
                'last_error' => mb_substr($exception?->getMessage() ?? 'Échec du job d’envoi.', 0, 2000),
                'updated_at' => now(),
            ]);
    }
}
