@extends('marketing.layout')

@section('title', 'Données personnelles')

@section('metadata')
    <meta name="robots" content="noindex, follow">
@endsection

@section('content')
    <main id="contenu" class="site-shell information">
        <h1>Données personnelles</h1>
        <p>Welcobook permet de créer un livret d’accueil numérique et de le partager avec les voyageurs.</p>

        <h2>Compte et livrets</h2>
        <p>L’application utilise votre nom, votre adresse e-mail et vos données de connexion pour gérer votre compte. Elle conserve les informations sur les logements et les contenus que vous ajoutez pour créer et mettre à jour vos livrets.</p>

        <h2>Partage et connexion</h2>
        <p>Les voyageurs peuvent ouvrir un livret partagé sans créer de compte. Toute personne qui possède le lien peut consulter le contenu publié. Les codes saisis dans les champs dédiés restent exclus de la page voyageur.</p>
        <p>L’espace hôte utilise notamment des cookies pour maintenir la session de connexion, protéger les formulaires et mémoriser les préférences d’affichage.</p>

        <h2 id="droits">Modifier ou supprimer votre compte</h2>
        <p>Vous pouvez corriger vos informations ou supprimer votre compte depuis les <a href="{{ route('profile.edit') }}">paramètres du profil</a>. La suppression du compte retire aussi les logements et leurs livrets de la base active.</p>
    </main>
@endsection
