<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentFailed extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Le paiement de votre abonnement Welcobook a échoué')
            ->greeting('Bonjour,')
            ->line('Nous n’avons pas pu débiter votre moyen de paiement.')
            ->line('Mettez-le à jour pour que vos livrets restent en ligne.')
            ->action('Gérer mon abonnement', route('billing.show'))
            ->salutation('L’équipe Welcobook');
    }
}
