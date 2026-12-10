@extends('legal.layout')

@section('title', 'Politique de confidentialité')
@section('badge', 'Légal')
@section('meta_description', 'Comment Digiverse collecte et protège les données personnelles transmises via son site.')
@section('updated_at', '10 décembre 2026')

@section('content')

<h2>1. Responsable du traitement</h2>
<p>Les données collectées sur ce site sont traitées par <strong>Digiverse</strong>, {{ config('site.address') }}.</p>

<h2>2. Données collectées</h2>
<ul>
    <li><strong>Formulaire « Parler à un expert » :</strong> nom, email, téléphone (facultatif), organisation, produit concerné et message</li>
    <li><strong>Formulaire de contact :</strong> nom, email, téléphone (facultatif), sujet et message</li>
    <li><strong>Mesure d’audience :</strong> uniquement si vous l’acceptez via le bandeau cookies</li>
</ul>

<h2>3. Finalités</h2>
<p>Ces données servent exclusivement à répondre à votre demande, à vous présenter nos produits et à établir une proposition. Elles ne sont ni vendues ni cédées.</p>

<h2>4. Durée de conservation</h2>
<p>Les demandes sont conservées le temps nécessaire à leur traitement puis au suivi de la relation commerciale, et au plus trois ans après le dernier contact.</p>

<h2>5. Destinataires</h2>
<p>Seules les équipes habilitées de Digiverse accèdent à vos données.</p>

<h2>6. Vos droits</h2>
<p>Conformément à la loi marocaine n° 09-08 relative à la protection des personnes physiques à l’égard du traitement des données à caractère personnel, vous disposez d’un droit d’accès, de rectification et d’opposition.</p>
<p>Pour toute question : <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

@endsection
