@extends('marketing.layout')

@section('title', 'Blog des hôtes')

@section('metadata')
    <meta name="description" content="Les informations essentielles à inclure dans le livret d’accueil de votre gîte ou location saisonnière.">
@endsection

@section('content')
    <main id="contenu" class="site-shell information">
        <h1>Blog des hôtes</h1>
        <article>
            <h2>Que mettre dans le livret d’accueil de votre gîte ?</h2>
            <p>Commencez par les questions que vos voyageurs posent avant d’arriver. Indiquez où se garer, à partir de quelle heure ils peuvent entrer et comment récupérer les clés.</p>
            <p>Sur place, donnez le nom du réseau Wi-Fi et expliquez les équipements qui ne sont pas évidents à utiliser. Précisez aussi les consignes de tri et l’heure de départ.</p>
            <p>Terminez par quelques adresses que vous recommanderiez à des amis. Pour chacune, donnez une raison d’y aller ou une information pratique, comme le jour du marché.</p>
            <p><a href="{{ route('demo') }}">Voir un livret d’accueil complet</a></p>
        </article>
    </main>
@endsection
