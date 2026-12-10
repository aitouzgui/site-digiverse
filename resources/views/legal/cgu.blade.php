@extends('legal.layout')

@section('title', 'Conditions d’utilisation')
@section('badge', 'Légal')
@section('meta_description', 'Conditions générales d’utilisation du site Digiverse.')
@section('updated_at', '10 décembre 2026')

@section('content')

<h2>1. Objet</h2>
<p>Les présentes conditions encadrent l’utilisation du site <strong>digiverse.ma</strong>. En le consultant, vous les acceptez sans réserve.</p>

<h2>2. Accès au site</h2>
<p>Le site est accessible gratuitement. Digiverse peut en suspendre l’accès, notamment pour maintenance, sans que sa responsabilité puisse être engagée.</p>

<h2>3. Informations publiées</h2>
<p>Les informations présentées sur les produits et services sont données à titre indicatif. Les conditions applicables à un produit ou à une prestation sont celles du devis ou du contrat signé avec Digiverse.</p>

<h2>4. Formulaires</h2>
<p>Vous vous engagez à fournir des informations exactes dans les formulaires de contact et de demande de démonstration, et à ne pas les utiliser à des fins de prospection non sollicitée.</p>

<h2>5. Propriété intellectuelle</h2>
<p>Les contenus du site sont protégés. Voir les <a href="{{ Locales::route('legal.mentions') }}">mentions légales</a>.</p>

<h2>6. Droit applicable</h2>
<p>Les présentes conditions sont régies par le droit marocain. Tout litige relève des tribunaux compétents de Casablanca.</p>

<h2>7. Contact</h2>
<p>Pour toute question : <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

@endsection
