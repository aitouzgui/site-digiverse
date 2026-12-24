<?php

// Page « Comment voter » (rattachée à la page Vote électronique). Même structure dans lang/ar.
return [
    'title'       => 'Comment voter à la borne électronique',
    'description' => 'Le vote en vidéo : carte de vote, choix sur la borne, bulletin imprimé et urne. Et les huit étapes du parcours, de l’accueil à la sortie.',
    'menu'        => 'Comment voter',
    'badge'       => 'Guide de l’électeur',
    'h1'          => 'Comment voter, étape par étape',
    'intro'       => 'Le jour du scrutin, le vote se fait sur une borne électronique, en quelques minutes. Voici le parcours complet, de l’accueil jusqu’à l’urne.',
    'video'       => [
        'title'   => 'Le vote en vidéo',
        'caption' => 'De la remise de la carte de vote à l’annonce des résultats. Vidéo en arabe, sous-titrée en arabe. Démonstration : les candidats et les matricules affichés sont fictifs.',
        'file'    => 'comment-voter-vote',
        'seconds' => 249,
        'lang'    => 'ar',
    ],
    'steps' => [
        ['title' => 'Présence', 'text' => 'Présentez votre carte professionnelle ou votre carte nationale. L’agent vérifie votre fiche et vous remet un ticket avec votre numéro et votre salle. Gardez-le.'],
        ['title' => 'Attente', 'text' => 'Patientez en salle d’attente et suivez l’écran : votre numéro s’affiche avec votre salle quand c’est à vous. Votre place est gardée cinq minutes.'],
        ['title' => 'Contrôle', 'text' => 'À l’entrée, l’agent scanne votre ticket : seuls les numéros appelés passent. Il vous indique ensuite votre salle.'],
        ['title' => 'Registre', 'text' => 'Trouvez votre nom sur la liste et signez en face. Le registre atteste votre présence, il ne dit rien de votre vote.'],
        ['title' => 'Entrée', 'text' => 'Dès qu’un isoloir se libère, l’agent de salle fait avancer le numéro suivant.'],
        ['title' => 'Carte de vote', 'text' => 'Le Bâtonnier reprend votre ticket et vous remet une carte de vote. Elle est anonyme et ne permet de voter qu’une seule fois.'],
        ['title' => 'Borne', 'text' => 'Seul dans l’isoloir, passez la carte devant le lecteur. Choisissez vos candidats dans chaque catégorie, vérifiez l’aperçu, cochez la confirmation et validez.'],
        ['title' => 'Urne', 'text' => 'La borne imprime votre feuille de vote. Pliez-la et déposez-la dans l’urne, puis mettez la carte dans la boîte des cartes. Sortez par la porte de sortie.'],
    ],
    'tips_title' => 'À retenir',
    'tips' => [
        'Touchez la fiche d’un candidat pour la choisir, touchez-la de nouveau pour la retirer.',
        'La borne indique le nombre de choix permis dans chaque catégorie et empêche de le dépasser.',
        'Avant de valider, l’aperçu récapitule votre bulletin : « Modifier » permet encore de corriger.',
        'Une fois validé, le vote ne peut plus être changé.',
        'La feuille ne sort pas ou est illisible ? Restez à la borne et appelez un responsable.',
    ],
    'faq' => [
        ['q' => 'Mon vote est-il secret ?', 'a' => 'Oui. Ni la carte de vote ni la feuille imprimée ne portent votre nom, et rien ne relie votre choix à votre personne.'],
        ['q' => 'Puis-je voter en arabe ou en français ?', 'a' => 'Oui : l’écran de la borne se lit dans les deux langues, au choix de l’électeur.'],
        ['q' => 'À quoi sert la feuille imprimée ?', 'a' => 'Elle reprend vos choix dans toutes les catégories, sans votre nom. Pliée et déposée dans l’urne, elle sert au contrôle du dépouillement.'],
        ['q' => 'Comment connaître ma salle ?', 'a' => 'Elle est fixée par le dernier chiffre de votre matricule. Elle figure sur votre ticket et s’affiche à l’écran avec votre numéro.'],
        ['q' => 'Et si je me trompe ?', 'a' => 'Tant que vous n’avez pas validé, vous pouvez retirer un choix ou revenir en arrière avec « Modifier ». Après validation, le vote est définitif.'],
    ],
];
