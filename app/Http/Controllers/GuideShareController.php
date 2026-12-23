<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\WelcomeGuide;
use App\Support\GuideQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class GuideShareController extends Controller
{
    public function show(Property $property): InertiaResponse
    {
        $guide = $property->welcomeGuide;

        return Inertia::render('guide/share', [
            'property' => $property->only(['id', 'name']),
            'published' => $guide?->published_layout !== null,
            'url' => $guide?->shareUrl(),
            'version' => $guide?->share_token_hash,
        ]);
    }

    /** The host explicitly enables public access to the published layout. */
    public function activate(Property $property): RedirectResponse
    {
        DB::transaction(function () use ($property): void {
            $guide = WelcomeGuide::lockedDraft($property);
            abort_if($guide->published_layout === null, 404);

            if ($guide->share_token_hash === null) {
                $guide->renewShareToken();
                $guide->save();
            }
        });

        return to_route('properties.guide.share', $property);
    }

    /** A repeated submission from a stale tab must not invalidate the newly issued link. */
    public function rotate(Request $request, Property $property): RedirectResponse
    {
        $request->validate(['version' => ['required', 'string', 'size:64']]);

        $changed = DB::transaction(function () use ($property, $request): bool {
            $guide = WelcomeGuide::lockedDraft($property);
            abort_if($guide->published_layout === null || $guide->share_token_hash === null, 404);

            if ($guide->share_token_hash !== $request->input('version')) {
                return false;
            }

            $guide->renewShareToken();
            $guide->save();

            return true;
        });

        if ($changed) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Nouveau lien créé. Réimprimez le QR code.']);
        }

        return to_route('properties.guide.share', $property);
    }

    public function qr(Property $property): Response
    {
        return response(GuideQr::png($this->publishedUrl($property)), Response::HTTP_OK, ['Content-Type' => 'image/png']);
    }

    public function pdf(Property $property, string $format): Response
    {
        abort_unless(in_array($format, GuideQr::FORMATS, true), 404);

        return response(GuideQr::pdf($this->publishedUrl($property), $property->name, $format), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="welcobook-'.strtoupper($format).'.pdf"',
        ]);
    }

    private function publishedUrl(Property $property): string
    {
        $guide = $property->welcomeGuide;
        $url = $guide?->shareUrl();
        abort_if($guide?->published_layout === null || $url === null, 404);

        return $url;
    }
}
