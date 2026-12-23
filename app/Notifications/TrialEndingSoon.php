<?php

namespace App\Notifications;

use App\Support\HostAccess;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialEndingSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly CarbonInterface $trialEndsAt) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre essai Welcobook se termine bientôt')
            ->greeting('Bonjour,')
            ->line('Votre essai gratuit se termine le '.HostAccess::formatDate($this->trialEndsAt).'.')
            ->line('Sans abonnement, vos livrets seront suspendus '.config()->integer('billing.grace_days').' jours après cette date.')
            ->action('Choisir ma formule', route('billing.show'))
            ->salutation('L’équipe Welcobook');
    }
}
