<!doctype html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="referrer" content="no-referrer">
        <title>{{ $guide['property']['name'] }} — Livret d’accueil</title>
        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/guide-visitor.tsx'])
    </head>
    <body class="antialiased">
        <div id="visitor-guide"></div>
        <script id="visitor-guide-data" type="application/json">{!! \Illuminate\Support\Js::encode($guide) !!}</script>
        <noscript>Activez JavaScript dans votre navigateur pour consulter le livret d’accueil.</noscript>
    </body>
</html>
