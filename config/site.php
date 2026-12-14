<?php

/*
 * Coordonnées et identité affichées sur le site public (en-tête, pied de page,
 * formulaires, pages légales, données structurées). Une valeur vide masque l'élément :
 * renseigner DIGIVERSE_PHONE fait apparaître le téléphone et le bouton WhatsApp partout.
 *
 * Valeurs PAR DÉFAUT : elles sont modifiables dans le back office (Paramètres ›
 * Coordonnées du site). Une fois cette section enregistrée, la base fait foi
 * (App\Support\SiteSettings) et ces valeurs ne servent plus.
 */

return [
    'name'     => 'Digiverse',
    'tagline'  => 'Intelligence appliquée',
    'since'    => 1995,
    'email'    => env('DIGIVERSE_EMAIL', 'contact@digiverse.ma'),
    'phone'    => env('DIGIVERSE_PHONE'),          // ex. « +212 5 22 00 00 00 »
    'whatsapp' => env('DIGIVERSE_WHATSAPP'),       // ex. « 212600000000 » (format wa.me)
    'city'     => 'Casablanca',
    'address'  => env('DIGIVERSE_ADDRESS', 'Casablanca, Maroc'),
    'address_ar' => null,                          // adresse en arabe (sinon : traduction de « address »)
    'social'   => array_filter([
        'linkedin'  => env('DIGIVERSE_LINKEDIN'),
        'facebook'  => env('DIGIVERSE_FACEBOOK'),
        'instagram' => env('DIGIVERSE_INSTAGRAM'),
    ]),
    'avocatique_url' => 'https://avocatiquex.com/',
    'boutique_url'   => 'https://digiverseboutique.com/', // boutique en ligne (fournitures de bureau pour avocats)

    // Vidéo du guide de l'électeur (« Comment voter ») : masquée pour l'instant.
    // Passer à true réaffiche la vidéo sur sa page et les cartes qui y mènent (accueil, page Vote).
    'vote_guide_video' => false,

    // Premier compte du back office, créé par `php artisan db:seed --class=AdminSeeder`.
    // Sans mot de passe fourni, le seeder en génère un et l'affiche une seule fois.
    'admin' => [
        'name'     => env('ADMIN_NAME', 'Administrateur Digiverse'),
        'email'    => env('ADMIN_EMAIL', 'contact@digiverse.ma'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
