<?php

// Page « Comment voter » (rattachée à la page Vote électronique). Même structure dans lang/ar.
return [
    'title'       => 'Comment voter à la borne électronique',
    'description' => 'Le parcours de l’électeur en vidéo : accueil, appel, isoloir, choix sur la borne, feuilles de vote et urne. Simple, rapide et secret.',
    'menu'        => 'Comment voter',
    'badge'       => 'Guide de l’électeur',
    'h1'          => 'Comment voter, étape par étape',
    'intro'       => 'Le jour du scrutin, le vote se fait sur une borne électronique, en quelques minutes. Voici le parcours complet, de l’accueil jusqu’à l’urne.',
    'video'       => [
        'title'   => 'Le parcours de l’électeur en vidéo',
        'caption' => 'Écrans réels de la plateforme, sur une élection de démonstration : noms et matricules sont fictifs.',
        'file'    => 'comment-voter-fr',
        'seconds' => 173,
    ],
    'steps' => [
        ['title' => 'Accueil', 'text' => 'Présentez-vous avec votre carte professionnelle. L’agent enregistre votre présence et vous remet un ticket qui indique votre salle. Gardez-le.'],
        ['title' => 'Attente', 'text' => 'Patientez dans le hall et regardez l’écran : quand un isoloir se libère dans votre salle, votre nom s’affiche parmi les appelés.'],
        ['title' => 'Entrée en salle', 'text' => 'À l’entrée, l’agent scanne votre ticket. Si c’est votre tour, la tablette affiche « Entrez » et vous recevez votre carte de vote.'],
        ['title' => 'Isoloir', 'text' => 'Passez la carte devant le lecteur de la borne. Choisissez vos candidats dans chaque catégorie, vérifiez l’aperçu, cochez la confirmation et validez.'],
        ['title' => 'Urne', 'text' => 'La borne imprime vos feuilles de vote, une par catégorie. Prenez-les toutes et déposez-les dans l’urne.'],
        ['title' => 'Sortie', 'text' => 'Sortez par le circuit indiqué. Votre place est rendue automatiquement et la personne suivante est appelée.'],
    ],
    'tips_title' => 'À retenir',
    'tips' => [
        'Touchez la fiche d’un candidat pour la choisir, touchez-la de nouveau pour la retirer.',
        'La borne indique le nombre de choix permis dans chaque catégorie et empêche de le dépasser.',
        'Avant de valider, l’aperçu récapitule votre bulletin : « Modifier » permet encore de corriger.',
        'Une fois validé, le vote ne peut plus être changé.',
        'Une feuille ne sort pas ou est illisible ? Restez à la borne et appelez un responsable.',
    ],
    'faq' => [
        ['q' => 'Mon vote est-il secret ?', 'a' => 'Oui. Ni la carte de vote ni les feuilles imprimées ne portent votre nom, et rien ne relie votre choix à votre personne.'],
        ['q' => 'Puis-je voter en arabe ou en français ?', 'a' => 'Oui : l’écran de la borne se lit dans les deux langues, au choix de l’électeur.'],
        ['q' => 'Pourquoi plusieurs feuilles de vote ?', 'a' => 'Lorsque le scrutin comporte plusieurs catégories, la borne imprime une feuille par catégorie. Toutes vont dans l’urne : elles servent au contrôle du dépouillement.'],
        ['q' => 'Et si je me trompe ?', 'a' => 'Tant que vous n’avez pas validé, vous pouvez retirer un choix ou revenir en arrière avec « Modifier ». Après validation, le vote est définitif.'],
    ],
];
