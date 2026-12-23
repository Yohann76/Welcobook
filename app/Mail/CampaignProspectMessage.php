<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CampaignProspectMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $messageSubject,
        public string $messageBody,
        public string $unsubscribeUrl,
        public string $campaignName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->messageSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.campaign-prospect-message',
            with: [
                'messageBody' => str_replace('{{unsubscribe_url}}', $this->unsubscribeUrl, $this->messageBody),
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'campaignName' => $this->campaignName,
            ],
        );
    }
}
