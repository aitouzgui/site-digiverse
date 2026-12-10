@extends('legal.layout')

@section('title', 'Sécurité')
@section('badge', 'Légal')
@section('meta_description', 'Les principes de sécurité appliqués par Digiverse à son site et à ses produits.')
@section('updated_at', '10 décembre 2026')

@section('content')

<h2>1. Nos principes</h2>
<p>La sécurité est posée dès la conception de nos produits : chiffrement des échanges, pare-feu, niveaux de permission par rôle et sauvegardes régulières.</p>

<h2>2. Vote électronique</h2>
<p>Nos scrutins reposent sur le chiffrement de bout en bout des bulletins, la vérifiabilité individuelle et des systèmes conçus pour un audit indépendant.</p>

<h2>3. Données de nos clients</h2>
<p>Les données confiées à nos logiciels restent la propriété de nos clients. Les accès sont journalisés et limités aux personnes habilitées.</p>

<h2>4. Signaler une vulnérabilité</h2>
<p>Si vous découvrez une faille de sécurité, merci de nous la signaler de manière responsable à <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>, sans l’exploiter ni la divulguer avant correction.</p>

@endsection
