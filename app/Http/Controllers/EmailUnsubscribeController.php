<?php

namespace App\Http\Controllers;

use App\Models\ScrapedEmail;
use Inertia\Inertia;
use Inertia\Response;

class EmailUnsubscribeController extends Controller
{
    public function show(string $token): Response
    {
        $exists = ScrapedEmail::query()->where('unsubscribe_token', $token)->exists();

        return Inertia::render('email-unsubscribe', ['token' => $token, 'validToken' => $exists]);
    }

    public function unsubscribe(string $token): Response
    {
        $email = ScrapedEmail::query()->where('unsubscribe_token', $token)->firstOrFail();
        $email->update([
            'unsubscribed_at' => $email->unsubscribed_at ?? now(),
            'campaign_eligible' => false,
        ]);

        $email->campaignRecipients()
            ->where(fn ($query) => $query->whereIn('contact_status', ['pending', 'queued'])->orWhereIn('followup_status', ['pending', 'queued']))
            ->get()->each(function ($recipient): void {
                $recipient->update([
                    'contact_status' => in_array($recipient->contact_status, ['pending', 'queued'], true) ? 'suppressed' : $recipient->contact_status,
                    'followup_status' => in_array($recipient->followup_status, ['pending', 'queued'], true) ? 'suppressed' : $recipient->followup_status,
                ]);
            });

        return Inertia::render('email-unsubscribe', ['token' => $token, 'validToken' => true, 'unsubscribed' => true]);
    }
}
