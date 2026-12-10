@extends('legal.layout')

@section('title', 'Mentions légales')
@section('badge', 'Légal')
@section('meta_description', 'Mentions légales du site Digiverse : éditeur, hébergement et propriété intellectuelle.')
@section('updated_at', '10 décembre 2026')

@section('content')

<h2>1. Éditeur du site</h2>
<p>Le site <strong>digiverse.ma</strong> est édité par :</p>
<ul>
    <li><strong>Raison sociale :</strong> Digiverse</li>
    <li><strong>Siège :</strong> {{ config('site.address') }}</li>
    <li><strong>Email :</strong> <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></li>
    @if (config('site.phone'))<li><strong>Téléphone :</strong> {{ config('site.phone') }}</li>@endif
    {{-- À compléter avant la mise en ligne : forme juridique, capital, RC, ICE, IF. --}}
</ul>

<h2>2. Directeur de la publication</h2>
<p>Le directeur de la publication est le représentant légal de Digiverse.</p>

<h2>3. Hébergement</h2>
<p>Le site est hébergé sur des serveurs sécurisés. Les coordonnées de l’hébergeur sont communiquées sur simple demande.</p>

<h2>4. Propriété intellectuelle</h2>
<p>L’ensemble du contenu du site — textes, graphismes, logos, icônes et logiciels — est la propriété de Digiverse ou de ses partenaires. Avocatique X, Avocatique Web, Digiveille et Digiverse Hotel OS sont des produits de Digiverse. Toute reproduction ou adaptation sans autorisation écrite préalable est interdite.</p>

<h2>5. Liens externes</h2>
<p>Le site peut contenir des liens vers des sites tiers, dont {{ \App\Support\SiteSettings::avocatiqueHost() ?? 'avocatiquex.com' }}. Digiverse n’exerce aucun contrôle sur les sites qu’elle n’édite pas et décline toute responsabilité quant à leur contenu.</p>

<h2>6. Contact</h2>
<p>Pour toute question : <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

@endsection
