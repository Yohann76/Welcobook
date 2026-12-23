<?php

namespace App\Http\Controllers;

use App\Support\GuideLayout;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PublicSiteController extends Controller
{
    /** Display the public offer independently from the authenticated application. */
    public function home(Request $request): Response
    {
        if ($request->headers->has('X-Inertia')) {
            return Inertia::location(route('home'));
        }

        return response()->view('marketing.home', ['canonical' => $this->url('home')]);
    }

    /** Reuse the visitor renderer with an entirely fictional guide. */
    public function demo(Request $request): Response
    {
        $palette = $request->query('theme');
        $palette = is_string($palette) && in_array($palette, GuideLayout::PALETTES, true)
            ? $palette
            : 'sage';

        return response()->view('guide-visitor', [
            'isDemo' => true,
            'demoThemes' => [
                'sage' => 'Provence',
                'mountain' => 'Chalet',
                'snow' => 'Neige',
                'countryside' => 'Campagne',
                'farm' => 'Ferme',
                'city' => 'Ville',
                'lake' => 'Lac',
                'sea' => 'Bord de mer',
            ],
            'guide' => [
                'property' => ['name' => 'Le Clos des Oliviers', 'city' => 'Provence'],
                'layout' => [
                    'theme' => ['palette' => $palette, 'font' => GuideLayout::DEFAULT_THEME['font']],
                    'blocks' => [
                        ['type' => 'image', 'props' => ['id' => 'demo-gite', 'image' => 1, 'alt' => 'Entrée en pierre du gîte']],
                        ['type' => 'welcome', 'props' => ['id' => 'welcome']],
                        ['type' => 'arrival', 'props' => ['id' => 'arrival']],
                        ['type' => 'wifi', 'props' => ['id' => 'wifi']],
                        ['type' => 'amenities', 'props' => ['id' => 'amenities']],
                        ['type' => 'rules', 'props' => ['id' => 'rules']],
                        ['type' => 'recommendations', 'props' => ['id' => 'recommendations']],
                    ],
                ],
                'sections' => [
                    ['id' => 'welcome', 'title' => 'Bienvenue', 'answers' => [
                        ['label' => 'Mot de bienvenue', 'value' => 'Posez vos valises et prenez le temps de profiter de la terrasse. Nous vous souhaitons un très beau séjour au Clos.'],
                    ]],
                    ['id' => 'arrival', 'title' => 'Arrivée et départ', 'answers' => [
                        ['label' => 'Arrivée après 16 h', 'value' => 'Garez-vous dans la cour, puis rejoignez le gîte par la porte aux volets verts.'],
                        ['label' => 'Départ avant 10 h', 'value' => 'Laissez les clés sur la table de l’entrée en quittant le gîte.'],
                    ]],
                    ['id' => 'wifi', 'title' => 'Wi-Fi', 'answers' => [
                        ['label' => 'Nom du réseau', 'value' => 'Clos-des-Oliviers-Invites'],
                    ]],
                    ['id' => 'amenities', 'title' => 'Équipements', 'answers' => [], 'equipment' => [
                        ['name' => 'Machine à café', 'manual' => 'Remplissez le réservoir avec de l’eau fraîche. Placez une capsule, puis appuyez sur le bouton avec la grande tasse. Les capsules sont dans le tiroir sous le plan de travail.'],
                        ['name' => 'Lave-vaisselle', 'manual' => 'Les pastilles sont sous l’évier. Le programme Éco se lance avec le bouton situé à gauche, puis Start. Vous pouvez le laisser tourner en quittant le logement.'],
                        ['name' => 'Climatisation', 'manual' => 'La télécommande est posée sur la console. Réglez une température autour de 25 °C et pensez à fermer les fenêtres pendant son utilisation.'],
                    ]],
                    ['id' => 'rules', 'title' => 'Règlement intérieur', 'answers' => [
                        ['label' => 'Voisinage', 'value' => 'Merci de limiter le bruit à l’extérieur après 22 h.'],
                    ]],
                    ['id' => 'recommendations', 'title' => 'Bonnes adresses', 'answers' => [
                        ['label' => 'Une balade', 'value' => 'Au coucher du soleil, suivez le chemin des oliviers jusqu’au belvédère. Pensez à prendre de l’eau.'],
                        ['label' => 'Les courses du séjour', 'value' => 'Le marché du village a lieu le samedi matin sur la place de la fontaine.'],
                    ]],
                ],
                'images' => [1 => asset('images/gite-provence.webp')],
            ],
        ]);
    }

    public function privacy(): Response
    {
        return response()->view('marketing.privacy');
    }

    public function sitemap(): Response
    {
        return response()->view('marketing.sitemap', [
            'homepage' => $this->url('home'),
            'blog' => $this->url('blog'),
            'articles' => BlogController::articleUrls(),
        ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\nSitemap: ".$this->url('sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function url(string $name): string
    {
        return rtrim(config()->string('app.url'), '/').route($name, absolute: false);
    }
}
