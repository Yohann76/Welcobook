<!doctype html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="referrer" content="no-referrer">
        <title>{{ $guide['property']['name'] }} — Livret d’accueil</title>
        <link rel="icon" type="image/png" href="{{ asset('images/welcobook-icon.png') }}">
        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/guide-visitor.tsx'])
    </head>
    <body class="antialiased">
        @if ($isDemo ?? false)
            <header class="demo-header border-b bg-white px-4 py-3 text-[#1c3025] sm:px-8">
                <nav class="demo-navigation" aria-label="Démonstration">
                    <a href="{{ route('home') }}" class="font-medium underline-offset-4 hover:underline">← Welcobook</a>
                    <span>Exemple fictif</span>
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="rounded-md bg-[#214536] px-3 py-1.5 font-semibold text-white">Créer mon livret</a>
                </nav>
                <div class="demo-themes" aria-label="Thématiques du livret">
                    <span>Découvrir les ambiances :</span>
                    @foreach ($demoThemes as $theme => $label)
                        <a href="{{ route('demo', ['theme' => $theme]) }}" @if ($guide['layout']['theme']['palette'] === $theme) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </header>
        @endif
        <div id="visitor-guide"></div>
        <script id="visitor-guide-data" type="application/json">{!! \Illuminate\Support\Js::encode($guide) !!}</script>
        <noscript>Activez JavaScript dans votre navigateur pour consulter le livret d’accueil.</noscript>
    </body>
</html>
