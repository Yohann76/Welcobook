<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class BlogController extends Controller
{
    /** Display the article index and its crawlable links. */
    public function index(): Response
    {
        return response()->view('marketing.blog.index', [
            'articles' => self::articles(),
        ]);
    }

    /** Display one article selected from the local editorial catalogue. */
    public function show(string $slug): Response
    {
        $article = collect(self::articles())->firstWhere('slug', $slug);
        abort_if($article === null, 404);

        return response()->view('marketing.blog.show', [
            'article' => $article,
            'relatedArticles' => array_values(array_filter(
                self::articles(),
                static fn (array $candidate): bool => $candidate['slug'] !== $slug,
            )),
        ]);
    }

    /** @return list<array{slug: string, title: string, description: string, excerpt: string, category: string, image: string, imageAlt: string, readingTime: string, view: string}> */
    public static function articles(): array
    {
        return [
            [
                'slug' => 'livret-accueil-gite-checklist',
                'title' => 'Que mettre dans le livret d’accueil d’un gîte ? La checklist complète',
                'description' => 'Découvrez les informations à inclure dans un livret d’accueil de gîte : arrivée, équipements, règles, urgences, départ et bonnes adresses.',
                'excerpt' => 'La liste des informations vraiment utiles, de la préparation de l’arrivée jusqu’aux dernières consignes avant le départ.',
                'category' => 'Checklist pratique',
                'image' => 'images/blog-checklist.webp',
                'imageAlt' => 'Livret ouvert, clés et carte locale sur la table d’un gîte lumineux',
                'readingTime' => '8 min de lecture',
                'view' => 'marketing.blog.articles.livret-accueil-gite-checklist',
            ],
            [
                'slug' => 'livret-accueil-numerique-avantages',
                'title' => 'Livret d’accueil numérique : quels avantages pour votre location ?',
                'description' => 'Comprenez les avantages d’un livret d’accueil numérique pour vos voyageurs et votre gîte, ses limites et les bonnes pratiques pour bien le préparer.',
                'excerpt' => 'Un accès simple sur téléphone, des informations faciles à mettre à jour et moins de questions répétées : voici ce que le numérique change vraiment.',
                'category' => 'Accueil numérique',
                'image' => 'images/blog-numerique.webp',
                'imageAlt' => 'Téléphone affichant un livret numérique près des clés d’une location de vacances',
                'readingTime' => '7 min de lecture',
                'view' => 'marketing.blog.articles.livret-accueil-numerique-avantages',
            ],
            [
                'slug' => 'consignes-equipements-location-saisonniere',
                'title' => 'Comment expliquer les équipements d’une location saisonnière ?',
                'description' => 'Apprenez à rédiger des modes d’emploi courts et utiles pour les équipements d’un gîte, et à partager les informations pratiques sans surcharger le livret.',
                'excerpt' => 'Machine à café, chauffage, lave-vaisselle ou barbecue : une méthode simple pour écrire des consignes faciles à suivre.',
                'category' => 'Conseils aux hôtes',
                'image' => 'images/blog-equipements.webp',
                'imageAlt' => 'Cuisine de gîte avec machine à café, four et livret d’accueil ouvert',
                'readingTime' => '7 min de lecture',
                'view' => 'marketing.blog.articles.consignes-equipements-location-saisonniere',
            ],
        ];
    }

    /** @return list<string> */
    public static function articleUrls(): array
    {
        return array_map(
            static fn (array $article): string => route('blog.show', $article['slug']),
            self::articles(),
        );
    }
}
