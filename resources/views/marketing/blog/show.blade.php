@extends('marketing.layout')

@php
    $articleUrl = route('blog.show', $article['slug']);
    $imageUrl = asset($article['image']);
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $article['title'],
        'description' => $article['description'],
        'articleSection' => $article['category'],
        'image' => $imageUrl,
        'inLanguage' => 'fr-FR',
        'mainEntityOfPage' => $articleUrl,
        'author' => ['@type' => 'Organization', 'name' => 'Welcobook'],
        'publisher' => ['@type' => 'Organization', 'name' => 'Welcobook'],
    ];
@endphp

@section('title', $article['title'])

@section('metadata')
    <meta name="description" content="{{ $article['description'] }}">
    <link rel="canonical" href="{{ $articleUrl }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $article['title'] }} — Welcobook">
    <meta property="og:description" content="{{ $article['description'] }}">
    <meta property="og:url" content="{{ $articleUrl }}">
    <meta property="og:image" content="{{ $imageUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($structuredData) !!}</script>
@endsection

@section('content')
    <main id="contenu" class="blog-article site-shell">
        <nav class="blog-breadcrumbs" aria-label="Fil d’Ariane">
            <a href="{{ route('home') }}">Accueil</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('blog') }}">Blog</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $article['category'] }}</span>
        </nav>

        <header class="blog-article-heading">
            <p class="eyebrow">{{ $article['category'] }} <span aria-hidden="true">·</span> {{ $article['readingTime'] }}</p>
            <h1>{{ $article['title'] }}</h1>
            <p>{{ $article['excerpt'] }}</p>
        </header>

        <figure class="blog-article-cover">
            <img src="{{ $imageUrl }}" alt="{{ $article['imageAlt'] }}" width="1440" height="810" fetchpriority="high">
        </figure>

        <div class="blog-article-layout">
            <article class="blog-article-content">
                @include($article['view'])
            </article>
            <aside class="blog-article-aside">
                <p class="eyebrow">À découvrir</p>
                <h2>Un exemple concret</h2>
                <p>Parcourez un livret fictif pensé pour guider les voyageurs du premier jour au départ.</p>
                <a class="button button-primary button-small" href="{{ route('demo') }}">Voir le livret exemple <span aria-hidden="true">↗</span></a>
            </aside>
        </div>

        <section class="blog-related" aria-labelledby="blog-related-title">
            <p class="eyebrow">Pour continuer</p>
            <h2 id="blog-related-title">À lire aussi</h2>
            <div class="blog-related-grid">
                @foreach ($relatedArticles as $related)
                    <article>
                        <p class="blog-card-meta">{{ $related['category'] }} <span aria-hidden="true">·</span> {{ $related['readingTime'] }}</p>
                        <h3><a href="{{ route('blog.show', $related['slug']) }}">{{ $related['title'] }}</a></h3>
                        <a class="blog-read-link" href="{{ route('blog.show', $related['slug']) }}">Lire l’article <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
        </section>
    </main>
@endsection
