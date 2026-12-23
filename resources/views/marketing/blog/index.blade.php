@extends('marketing.layout')

@section('title', 'Conseils pour votre livret d’accueil')

@section('metadata')
    <meta name="description" content="Conseils pratiques pour créer un livret d’accueil de gîte utile : checklist, accueil numérique, équipements et informations voyageurs.">
    <link rel="canonical" href="{{ route('blog') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Conseils pour votre livret d’accueil — Welcobook">
    <meta property="og:description" content="Des conseils concrets pour mieux accueillir vos voyageurs et préparer un livret d’accueil vraiment utile.">
    <meta property="og:url" content="{{ route('blog') }}">
    <meta property="og:image" content="{{ asset($articles[0]['image']) }}">
@endsection

@section('content')
    <main id="contenu" class="blog-index site-shell">
        <header class="blog-index-heading">
            <p class="eyebrow">Le journal des hôtes</p>
            <h1>Un accueil clair commence par les bonnes informations.</h1>
            <p>Des idées concrètes pour préparer le séjour, guider vos voyageurs et créer un livret d’accueil qui leur sert vraiment.</p>
        </header>

        <section class="blog-grid" aria-label="Articles du blog">
            @foreach ($articles as $article)
                <article class="blog-card">
                    <a class="blog-card-image" href="{{ route('blog.show', $article['slug']) }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ asset($article['image']) }}" alt="" loading="lazy" width="1440" height="810">
                    </a>
                    <div class="blog-card-body">
                        <div class="blog-card-meta">
                            <span>{{ $article['category'] }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $article['readingTime'] }}</span>
                        </div>
                        <h2><a href="{{ route('blog.show', $article['slug']) }}">{{ $article['title'] }}</a></h2>
                        <p>{{ $article['excerpt'] }}</p>
                        <a class="blog-read-link" href="{{ route('blog.show', $article['slug']) }}">
                            Lire l’article <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </section>

        <aside class="blog-callout">
            <div>
                <p class="eyebrow">Passer à la pratique</p>
                <h2>Voyez comment ces conseils prennent forme dans un livret.</h2>
            </div>
            <a class="button button-primary" href="{{ route('demo') }}">Ouvrir la démo <span aria-hidden="true">↗</span></a>
        </aside>
    </main>
@endsection
