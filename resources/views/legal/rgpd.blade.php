@extends('legal.layout')

@section('title', 'Données personnelles')
@section('badge', 'Légal')
@section('meta_description', 'Protection des données personnelles chez Digiverse : loi 09-08 et RGPD.')
@section('updated_at', '10 décembre 2026')

@section('content')

<h2>1. Cadre applicable</h2>
<p>Digiverse traite les données personnelles dans le respect de la loi marocaine n° 09-08 et, pour les personnes situées dans l’Union européenne, du Règlement général sur la protection des données (RGPD).</p>

<h2>2. Principes</h2>
<ul>
    <li>Minimisation : seules les données utiles à votre demande sont collectées</li>
    <li>Finalité : elles servent uniquement à vous répondre et à suivre la relation commerciale</li>
    <li>Sécurité : accès restreint aux équipes habilitées</li>
    <li>Transparence : voir notre <a href="{{ Locales::route('legal.privacy') }}">politique de confidentialité</a></li>
</ul>

<h2>3. Exercer vos droits</h2>
<p>Vous pouvez demander l’accès, la rectification, l’effacement ou la limitation du traitement de vos données, ainsi que vous opposer à leur traitement.</p>
<p>Pour toute question : <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

@endsection
