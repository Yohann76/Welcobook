<?php

namespace App\Http\Controllers;

use App\Models\EmailCampaign;
use App\Models\ScrapedEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminCampaignsController extends Controller
{
    public function index(): Response
    {
        $ready = ScrapedEmail::query()
            ->where('validated', true)
            ->where('campaign_eligible', true)
            ->whereNull('unsubscribed_at')
            ->count();

        return Inertia::render('admin/campaigns', [
            'stats' => [
                'validEmails' => ScrapedEmail::query()->where('validated', true)->count(),
                'eligibleProspects' => $ready,
                'contactSent' => DB::table('email_campaign_recipients')->where('contact_status', 'sent')->count(),
                'followupsSent' => DB::table('email_campaign_recipients')->where('followup_status', 'sent')->count(),
                'sending' => EmailCampaign::query()->where('status', 'running')->count(),
            ],
            'campaigns' => EmailCampaign::query()
                ->withCount([
                    'recipients as prospect_count',
                    'recipients as contact_sent_count' => fn ($query) => $query->where('contact_status', 'sent'),
                    'recipients as followup_sent_count' => fn ($query) => $query->where('followup_status', 'sent'),
                    'recipients as failed_count' => fn ($query) => $query->where(fn ($nested) => $nested->where('contact_status', 'failed')->orWhere('followup_status', 'failed')),
                ])
                ->latest()->limit(20)->get(),
            'contacts' => ScrapedEmail::query()
                ->where('validated', true)
                ->latest('id')->limit(60)
                ->get(['id', 'email', 'strategy', 'campaign_eligible', 'outreach_basis', 'unsubscribed_at']),
            'campaignLimits' => [
                'globalIntervalMinutes' => max(1, (int) config('campaigns.global_interval_minutes', 5)),
                'globalDailyLimit' => max(1, (int) config('campaigns.global_daily_limit', 100)),
            ],
            'smtp' => [
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'sender' => config('mail.from.address'),
                'configured' => filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')),
            ],
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'contact_subject' => ['required', 'string', 'max:255'],
            'contact_body' => ['required', 'string', 'min:30', 'max:12000'],
            'followup_subject' => ['nullable', 'string', 'max:255'],
            'followup_body' => ['nullable', 'string', 'max:12000', 'required_with:followup_subject'],
            'interval_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'daily_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'followup_delay_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        EmailCampaign::create($data + [
            'status' => 'draft',
            'created_by' => $request->user()?->id,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Campagne enregistrée en brouillon.']);

        return back();
    }

    public function setEligibility(Request $request, ScrapedEmail $email): RedirectResponse
    {
        $data = $request->validate([
            'eligible' => ['required', 'boolean'],
            'basis' => ['nullable', 'in:consentement,interet_legitime_b2b'],
            'notice_confirmed' => ['required', 'boolean'],
        ]);

        if ($data['eligible'] && ! $email->validated) {
            return back()->withErrors(['eligibility' => 'Seuls les e-mails validés peuvent être sélectionnés.']);
        }
        if ($data['eligible'] && $email->unsubscribed_at) {
            return back()->withErrors(['eligibility' => 'Cette adresse est désinscrite et ne peut pas être réactivée ici.']);
        }
        if ($data['eligible'] && (! $data['notice_confirmed'] || ! $data['basis'])) {
            return back()->withErrors(['eligibility' => 'Confirme le cadre de prospection et choisis sa base avant activation.']);
        }

        $email->update([
            'campaign_eligible' => (bool) $data['eligible'],
            'outreach_basis' => $data['eligible'] ? $data['basis'] : null,
            'prospection_informed_at' => $data['eligible'] ? now() : null,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['eligible'] ? 'Prospect activé pour les campagnes.' : 'Prospect retiré des prochaines campagnes.',
        ]);

        return back();
    }

    public function start(EmailCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'running') {
            return back();
        }
        $smtpConfigured = filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password'));
        $localMailpit = config('mail.mailers.smtp.host') === 'mailpit';
        if (! $smtpConfigured && ! $localMailpit) {
            return back()->withErrors(['campaign' => 'Configure les identifiants SMTP OVH avant de démarrer une campagne.']);
        }
        if ($campaign->status === 'completed') {
            return back()->withErrors(['campaign' => 'Cette campagne est terminée. Crée un nouveau brouillon pour repartir.']);
        }

        $eligible = ScrapedEmail::query()
            ->where('validated', true)
            ->where('campaign_eligible', true)
            ->whereNull('unsubscribed_at')
            ->get();
        if ($eligible->isEmpty()) {
            return back()->withErrors(['campaign' => 'Aucun prospect validé et activé. Sélectionne d’abord les contacts éligibles.']);
        }

        DB::transaction(function () use ($campaign, $eligible): void {
            foreach ($eligible as $email) {
                if (! $email->unsubscribe_token) {
                    $email->update(['unsubscribe_token' => Str::random(48)]);
                }
                $campaign->recipients()->firstOrCreate(
                    ['scraped_email_id' => $email->id],
                    ['contact_status' => 'pending', 'followup_status' => filled($campaign->followup_body) ? 'pending' : 'skipped'],
                );
            }
            $campaign->update([
                'status' => 'running',
                'started_at' => $campaign->started_at ?? now(),
                'paused_at' => null,
                'next_send_at' => now(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Campagne démarrée. Les messages partiront progressivement selon le rythme défini.']);

        return back();
    }

    public function pause(EmailCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'running') {
            $campaign->update(['status' => 'paused', 'paused_at' => now()]);
        }

        Inertia::flash('toast', ['type' => 'info', 'message' => 'Campagne mise en pause.']);

        return back();
    }

    public function resume(EmailCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'paused') {
            $campaign->update(['status' => 'running', 'paused_at' => null, 'next_send_at' => now()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Campagne reprise.']);

        return back();
    }
}
