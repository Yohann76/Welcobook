<?php

namespace App\Jobs;

use App\Models\ScrapedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class VerifyScrapedEmails implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function handle(): void
    {
        ScrapedEmail::query()
            ->where('validation_status', 'checking')
            ->orderBy('id')
            ->chunkById(100, function ($emails): void {
                foreach ($emails as $record) {
                    $email = strtolower(trim($record->email));
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $record->update([
                            'validated' => false,
                            'validation_status' => 'invalid',
                            'validation_message' => 'Format d’adresse e-mail invalide.',
                            'validated_at' => now(),
                        ]);

                        continue;
                    }

                    $domain = substr(strrchr($email, '@') ?: '', 1);
                    $hasMailRoute = $domain !== '' && (
                        checkdnsrr($domain, 'MX')
                        || checkdnsrr($domain, 'A')
                        || checkdnsrr($domain, 'AAAA')
                    );

                    $record->update([
                        'validated' => $hasMailRoute,
                        'validation_status' => $hasMailRoute ? 'valid' : 'invalid',
                        'validation_message' => $hasMailRoute
                            ? 'Format correct et domaine avec une route DNS de messagerie.'
                            : 'Aucune route DNS de messagerie trouvée pour ce domaine.',
                        'validated_at' => now(),
                    ]);
                }
            });
    }

    public function failed(?Throwable $exception): void
    {
        ScrapedEmail::query()
            ->where('validation_status', 'checking')
            ->update([
                'validation_status' => 'pending',
                'validation_message' => 'Vérification interrompue ; à relancer.',
                'updated_at' => now(),
            ]);
    }
}
