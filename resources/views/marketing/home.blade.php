@extends('marketing.layout')

@section('title', 'Livret d’accueil numérique pour gîtes et locations saisonnières')

@section('metadata')
    <meta name="description" content="Créez un livret d’accueil numérique pour votre gîte ou location saisonnière. Vos voyageurs retrouvent le Wi-Fi, les consignes et les bonnes adresses en scannant un QR code.">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="Welcobook">
    <meta property="og:title" content="Welcobook — Le livret d’accueil de votre location">
    <meta property="og:description" content="Les consignes essentielles de votre logement, à portée de téléphone.">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ rtrim($canonical, '/') }}/images/gite-provence.webp">
    <meta property="og:image:alt" content="Entrée en pierre d’un gîte provençal">
@endsection

@section('navigation')
    <nav class="site-navigation" aria-label="Navigation principale">
        <a href="#fonctionnement">Fonctionnement</a>
        <a href="{{ route('demo') }}">Démo</a>
        <a href="#tarifs">Tarifs</a>
    </nav>
@endsection

@section('content')
    @php($startUrl = auth()->check() ? route('dashboard') : route('register'))
    <main id="contenu">
        <section class="site-shell hero" aria-labelledby="titre">
            <div class="hero-copy">
                <p class="eyebrow"><span aria-hidden="true"></span> Pour gîtes et locations saisonnières</p>
                <h1 id="titre">Un accueil soigné,<br> <em>même à distance.</em></h1>
                <p class="hero-description">
                    Créez le livret d’accueil numérique de votre logement. Vos voyageurs retrouvent les consignes d’arrivée, le Wi-Fi et vos bonnes adresses en scannant un QR code.
                </p>
                <div class="button-row">
                    <a class="button button-primary" href="{{ $startUrl }}">Créer mon livret <span aria-hidden="true">↗</span></a>
                    <a class="button button-outlined" href="{{ route('demo') }}">Voir un livret exemple <span aria-hidden="true">→</span></a>
                </div>
                <p class="hero-note"><span aria-hidden="true">✓</span> Sans application ni compte pour les voyageurs.</p>
            </div>

            <div class="hero-visual">
                <img class="hero-image" src="{{ asset('images/gite-provence.webp') }}" srcset="{{ asset('images/gite-provence-640.webp') }} 640w, {{ asset('images/gite-provence.webp') }} 1200w" sizes="(max-width: 820px) calc(100vw - 44px), 580px" width="1200" height="675" alt="Entrée en pierre d’un gîte provençal, ouverte sur une cour ensoleillée" fetchpriority="high">
                <a class="sample-card" href="{{ route('demo') }}" aria-label="Voir le livret de démonstration du Clos des Oliviers">
                    <span class="sample-preview">
                        <span class="sample-top">Livret d’accueil</span>
                        <strong>Le Clos des Oliviers</strong>
                        <span class="sample-links"><span>Arrivée</span><span>Wi-Fi</span><span>Bonnes adresses</span></span>
                    </span>
                    <span class="sample-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </section>

        <section id="fonctionnement" class="how">
            <div class="site-shell">
                <div class="section-heading">
                    <p class="eyebrow">Comment ça marche</p>
                    <h2>De la première consigne au QR code.</h2>
                </div>
                <div class="steps">
                    <article class="step">
                        <span class="step-icon" aria-hidden="true">✦</span>
                        <h3>Renseignez l’essentiel</h3>
                        <p>Un questionnaire vous guide pour ajouter vos horaires, les équipements du gîte et les informations pratiques.</p>
                    </article>
                    <article class="step">
                        <span class="step-icon" aria-hidden="true">▤</span>
                        <h3>Composez votre livret</h3>
                        <p>Choisissez un thème, réorganisez les rubriques et ajoutez vos photos. Vérifiez le résultat sur mobile avant publication.</p>
                    </article>
                    <article class="step">
                        <span class="step-icon" aria-hidden="true">↗</span>
                        <h3>Partagez par QR code</h3>
                        <p>Imprimez le QR code en A4 ou A5 pour le laisser dans le logement, ou envoyez le lien avant l’arrivée.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="site-shell real-use">
            <div class="feature">
                <div class="feature-copy">
                    <h2>Moins de messages avant l’arrivée.</h2>
                    <p>Indiquez où se garer, quand récupérer les clés et comment se connecter au Wi-Fi. Si une consigne change, modifiez le livret. Le QR code reste le même.</p>
                    <a class="button button-light" href="{{ route('demo') }}">Ouvrir le livret de démonstration <span aria-hidden="true">↗</span></a>
                </div>
                <div class="arrival-card" aria-hidden="true">
                    <span class="arrival-kicker">Arrivée et départ</span>
                    <strong>Bienvenue au Clos.</strong>
                    <dl>
                        <div><dt>Arrivée</dt><dd>À partir de 16 h</dd></div>
                        <div><dt>Stationnement</dt><dd>Dans la cour du gîte</dd></div>
                        <div><dt>Départ</dt><dd>Avant 10 h</dd></div>
                    </dl>
                </div>
            </div>
        </section>

        <section id="tarifs" class="site-shell pricing">
            <div class="section-heading">
                <p class="eyebrow">Tarifs envisagés</p>
                <h2>Un livret pour chaque logement.</h2>
                <p>La facturation n’est pas encore ouverte. Vous pouvez déjà créer votre livret.</p>
            </div>
            <div class="plans">
                @foreach ([1 => '9,99', 2 => '15,99', 3 => '19,99'] as $homes => $price)
                    <article class="plan">
                        <h3>{{ $homes }} {{ $homes === 1 ? 'logement' : 'logements' }}</h3>
                        <p>{{ $price }} <small>€</small></p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="closing">
            <div class="site-shell closing-inner">
                <h2>Préparez votre prochain accueil.</h2>
                <a class="button button-primary" href="{{ $startUrl }}">Créer mon livret <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    </main>
@endsection
