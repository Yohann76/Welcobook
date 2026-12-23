<!doctype html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8f6ef">
        <title>@yield('title') — Welcobook</title>
        @yield('metadata')
        <link rel="icon" type="image/png" href="{{ asset('images/welcobook-icon.png') }}">
        @fonts
        @vite('resources/css/marketing.css')
    </head>
    <body class="marketing">
        <a class="skip-link" href="#contenu">Aller au contenu</a>
        <header class="site-header">
            <div class="site-shell site-header-inner">
                <a class="brand" href="{{ route('home') }}" aria-label="Welcobook, accueil">
                    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span>welcobook<span class="brand-dot">.</span></span>
                </a>
                @yield('navigation')
                <div class="header-actions">
                    @auth
                        <a class="button button-primary button-small" href="{{ route('dashboard') }}">Mon espace <span aria-hidden="true">↗</span></a>
                    @else
                        <a class="login-link" href="{{ route('login') }}">Connexion</a>
                        <a class="button button-primary button-small header-signup" href="{{ route('register') }}">Créer mon livret <span aria-hidden="true">↗</span></a>
                    @endauth
                </div>
            </div>
        </header>
        @yield('content')
        <footer class="site-footer">
            <div class="site-shell footer-inner">
                <a class="brand" href="{{ route('home') }}" aria-label="Welcobook, accueil">
                    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span>welcobook<span class="brand-dot">.</span></span>
                </a>
                <nav class="footer-columns" aria-label="Pied de page">
                    <div class="footer-column">
                        <h2>Produit</h2>
                        <a href="{{ route('home') }}#fonctionnement">Fonctionnement</a>
                        <a href="{{ route('demo') }}">Livret de démonstration</a>
                        <a href="{{ route('home') }}#tarifs">Tarifs</a>
                    </div>
                    <div class="footer-column">
                        <h2>Ressources</h2>
                        <a href="{{ route('blog') }}">Blog</a>
                    </div>
                    <div class="footer-column">
                        <h2>Confidentialité</h2>
                        <a href="{{ route('privacy') }}">Données personnelles</a>
                        <a href="{{ route('privacy') }}#droits">Exercer mes droits (RGPD)</a>
                    </div>
                    <div class="footer-column">
                        <h2>Espace hôte</h2>
                        @auth
                            <a href="{{ route('dashboard') }}">Mes logements</a>
                            @can(\App\Support\AdminAccess::ABILITY)
                                <a href="{{ route('admin.stats') }}">Administration</a>
                            @endcan
                        @else
                            <a href="{{ route('login') }}">Connexion</a>
                            <a href="{{ route('register') }}">Créer mon compte</a>
                        @endauth
                    </div>
                </nav>
            </div>
        </footer>
    </body>
</html>
