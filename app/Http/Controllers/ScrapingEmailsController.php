<?php

namespace App\Http\Controllers;

use App\Jobs\VerifyScrapedEmails;
use App\Models\ScrapedEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ScrapingEmailsController extends Controller
{
    public function index(): Response
    {
        $counts = ScrapedEmail::query()
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when validated = true then 1 else 0 end) as validated')
            ->selectRaw("sum(case when validation_status = 'pending' then 1 else 0 end) as pending")
            ->selectRaw("sum(case when validation_status = 'checking' then 1 else 0 end) as checking")
            ->selectRaw("sum(case when validation_status = 'invalid' then 1 else 0 end) as invalid")
            ->first();

        return Inertia::render('admin/scraping', [
            'stats' => [
                'total' => (int) ($counts->total ?? 0),
                'validated' => (int) ($counts->validated ?? 0),
                'pending' => (int) ($counts->pending ?? 0),
                'checking' => (int) ($counts->checking ?? 0),
                'invalid' => (int) ($counts->invalid ?? 0),
            ],
            'byStrategy' => ScrapedEmail::query()
                ->select('strategy')
                ->selectRaw('count(*) as total')
                ->selectRaw('sum(case when validated = true then 1 else 0 end) as validated')
                ->groupBy('strategy')->orderByDesc('total')->get(),
            'emails' => ScrapedEmail::query()->latest('id')->limit(50)->get([
                'id', 'email', 'strategy', 'validated', 'validation_status',
                'validation_message', 'created_at',
            ]),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'strategy' => ['required', 'string', 'min:2', 'max:160'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($data['file']->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'Impossible de lire ce fichier CSV.']);
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return back()->withErrors(['file' => 'Le fichier CSV est vide.']);
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $headers = array_map(
            fn ($value) => mb_strtolower(trim(ltrim((string) $value, "\xEF\xBB\xBF"))),
            str_getcsv(trim($firstLine), $delimiter),
        );
        $emailColumn = array_search('email', $headers, true);
        if ($emailColumn === false) {
            fclose($handle);

            return back()->withErrors(['file' => 'Le CSV doit contenir une colonne « email ».']);
        }
        $strategyColumn = array_search('strategy', $headers, true);
        if ($strategyColumn === false) {
            $strategyColumn = array_search('strategie', $headers, true);
        }
        $validatedColumn = array_search('validated', $headers, true);
        if ($validatedColumn === false) {
            $validatedColumn = array_search('validé', $headers, true);
        }
        if ($validatedColumn === false) {
            $validatedColumn = array_search('valide', $headers, true);
        }

        $strategyFallback = trim($data['strategy']);
        $records = [];
        $invalid = 0;
        $duplicateInFile = 0;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $email = mb_strtolower(trim((string) ($row[$emailColumn] ?? '')));
            if ($email === '') {
                continue;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid++;

                continue;
            }
            if (isset($records[$email])) {
                $duplicateInFile++;

                continue;
            }

            $strategy = $strategyColumn === false
                ? $strategyFallback
                : trim((string) ($row[$strategyColumn] ?? ''));
            if ($strategy === '') {
                $strategy = $strategyFallback;
            }
            $strategy = mb_substr($strategy, 0, 160);
            $validatedValue = $validatedColumn === false
                ? ''
                : mb_strtolower(trim((string) ($row[$validatedColumn] ?? '')));
            $validated = in_array($validatedValue, ['1', 'true', 'yes', 'oui', 'valid', 'validated', 'vrai'], true);

            $records[$email] = [
                'email' => $email,
                'strategy' => $strategy,
                'validated' => $validated,
                'validation_status' => $validated ? 'valid' : 'pending',
                'validation_message' => $validated ? 'Validé dans le fichier importé.' : null,
                'validated_at' => $validated ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        fclose($handle);

        $added = 0;
        DB::transaction(function () use ($records, &$added): void {
            foreach (array_chunk(array_values($records), 250) as $chunk) {
                $added += DB::table('scraped_emails')->insertOrIgnore($chunk);
            }
        });

        $duplicates = $duplicateInFile + max(0, count($records) - $added);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Import terminé : {$added} e-mail(s) ajouté(s), {$duplicates} doublon(s) ignoré(s), {$invalid} ligne(s) invalide(s).",
        ]);

        return back();
    }

    public function verify(): RedirectResponse
    {
        $count = ScrapedEmail::query()->where('validation_status', 'pending')->count();
        if ($count === 0) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Aucune adresse en attente de vérification.']);

            return back();
        }

        ScrapedEmail::query()
            ->where('validation_status', 'pending')
            ->update(['validation_status' => 'checking', 'updated_at' => now()]);

        VerifyScrapedEmails::dispatch();
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Vérification lancée sur {$count} adresse(s). Les résultats s’afficheront automatiquement.",
        ]);

        return back();
    }
}
