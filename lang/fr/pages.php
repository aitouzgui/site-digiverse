<?php

/*
 * Contenu des pages produit (référencement) et des cartes produit de l'accueil.
 * Les faits reprennent ceux du site digiverse.ma : ne pas y ajouter de chiffres,
 * de références clients ou de témoignages non vérifiés.
 *
 * Structure : title (balise <title>, ~60 car.), description (~155 car.), menu (libellé court),
 * badge, tagline (accroche des cartes), points[] (puces des cartes), h1, intro,
 * sections[] (title, text[], list[]), faq[] (q, a), external (facultatif : [url, libellé]).
 */

return [

    'avocatique-x' => [
        'title'       => 'Avocatique X — logiciel pour cabinet d’avocats',
        'description' => 'Avocatique X gère dossiers, audiences, délais, facturation et comptabilité du cabinet, synchronisé avec Mahakim.ma. Interface arabe / français.',
        'menu'        => 'Avocatique X',
        'badge'       => 'Plateforme phare · LegalTech',
        'tagline'     => 'La gestion complète du cabinet d’avocats, connectée à Mahakim.ma.',
        'points'      => ['Dossiers & procédures', 'Connexion Mahakim.ma', 'Facturation TVA / IR', 'Bilingue AR / FR'],
        'h1'          => 'Avocatique X, le logiciel qui tient votre cabinet d’avocats',
        'intro'       => 'Dossiers, audiences, délais, contentieux, conseil, facturation et comptabilité du cabinet : Avocatique X réunit le quotidien d’un cabinet marocain dans un seul instrument, synchronisé avec Mahakim.ma.',
        'external'    => ['config:site.avocatique_url', 'Site officiel Avocatique X'],
        'sections'    => [
            [
                'title' => 'Trois piliers, un instrument',
                'list'  => [
                    'Dossiers intelligents : classement automatique et suivi de l’avancement de chaque affaire',
                    'Synchronisation judiciaire : audiences et délais actifs remontés de Mahakim.ma, avec alertes à J-3',
                    'Factures conformes à la fiscalité marocaine : TVA 20 % et retenue à la source IR 10 %',
                ],
            ],
            [
                'title' => 'Tout le cabinet au même endroit',
                'list'  => [
                    'Dossiers & procédures, modules contentieux et conseil',
                    'Audiences, délais et diligences confiées aux agents',
                    'Correspondances automatiques et gestion électronique des documents (GED)',
                    'Comptabilité du cabinet',
                ],
            ],
            [
                'title' => 'Sécurité et reprise de vos données',
                'text'  => [
                    'Les données sont chiffrées, protégées par pare-feu et sauvegardées ; chaque collaborateur dispose d’un niveau de permission adapté à son rôle.',
                    'Vos données existantes sont reprises depuis votre ancienne base ou depuis des fichiers Excel : vous ne repartez pas de zéro.',
                ],
            ],
            [
                'title' => 'Bilingue, accompagné, ancré au Maroc',
                'text'  => [
                    'L’interface est disponible en arabe et en français. Avocatique X est utilisé au quotidien par des cabinets des barreaux de Casablanca, Marrakech, Agadir et El Jadida, en droit des affaires, bancaire, des assurances, pénal et civil.',
                    'Assistance par téléphone, prise en main à distance ou intervention sur site, et formation de vos équipes à la mise en service.',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Avocatique X fonctionne-t-il avec Mahakim.ma ?', 'a' => 'Oui. Les audiences et les délais actifs sont remontés depuis Mahakim.ma, avec des alertes à J-3 pour ne rien laisser passer.'],
            ['q' => 'Pouvez-vous reprendre les données de notre ancien logiciel ?', 'a' => 'Oui. Nous importons vos données depuis votre ancienne base ou depuis des fichiers Excel, puis nous vérifions la reprise avec vous.'],
            ['q' => 'Les factures sont-elles conformes ?', 'a' => 'Les factures intègrent la TVA à 20 % et la retenue à la source IR à 10 %, conformément à la fiscalité marocaine.'],
        ],
    ],

    'vote' => [
        'title'       => 'Vote électronique sécurisé et vérifiable au Maroc',
        'description' => 'Élections professionnelles, associatives et institutionnelles : chiffrement de bout en bout, vérifiabilité individuelle et audit indépendant.',
        'menu'        => 'Vote électronique',
        'badge'       => 'Élections',
        'tagline'     => 'Des scrutins vérifiables, sécurisés et simples à organiser.',
        'points'      => ['Chiffrement de bout en bout', 'Vérifiabilité individuelle', 'Audit indépendant', 'Résultats en temps réel'],
        'h1'          => 'Le vote électronique, fait sérieusement',
        'intro'       => 'Ordres professionnels, associations, fédérations, entreprises et institutions au Maroc et en Afrique : nous organisons des scrutins en ligne rigoureux, vérifiables et simples pour les électeurs.',
        'sections'    => [
            [
                'title' => 'Quatre garanties',
                'list'  => [
                    'Chiffrement de bout en bout : chaque bulletin est chiffré dès son dépôt',
                    'Vérifiabilité individuelle : l’électeur peut confirmer que son vote a été compté, sans que son choix soit révélé',
                    'Audit indépendant : des systèmes conçus pour être audités par un tiers',
                    'Une expérience sans accroc pour l’électeur comme pour l’organisateur',
                ],
            ],
            [
                'title' => 'Pour quels scrutins ?',
                'list'  => [
                    'Ordres professionnels',
                    'Associations et fédérations : assemblées générales, élection des bureaux, motions',
                    'Entreprises : comités, actionnaires, conseils d’administration',
                    'Institutions et organisations professionnelles : élections syndicales et représentatives',
                    'Assemblées générales à distance : procurations et quorum en temps réel',
                ],
            ],
            [
                'title' => 'Au-delà du vote',
                'text'  => [
                    'Nous accompagnons l’organisation de bout en bout : étude des besoins, conception et paramétrage, intégration de vos listes électorales, formation des organisateurs et assistance le jour du scrutin.',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Le secret du vote est-il préservé ?', 'a' => 'Oui. Chaque bulletin est chiffré dès son dépôt ; l’électeur peut vérifier que son vote a été pris en compte sans que son choix soit révélé.'],
            ['q' => 'Peut-on voter à distance lors d’une assemblée générale ?', 'a' => 'Oui : vote à distance, procurations et suivi du quorum en temps réel.'],
            ['q' => 'Les résultats peuvent-ils être audités ?', 'a' => 'Nos systèmes sont conçus pour permettre un audit indépendant par un tiers.'],
        ],
    ],

    'hotel-os' => [
        'title'       => 'Hotel OS — logiciel hôtelier et expérience client',
        'description' => 'Hotel OS : PMS, channel manager, housekeeping, expérience client par QR et WhatsApp, facture de séjour unifiée et IA pour l’hôtellerie.',
        'menu'        => 'Hotel OS',
        'badge'       => 'Hôtellerie',
        'tagline'     => 'Le système d’exploitation numérique de l’hôtel.',
        'points'      => ['PMS & channel manager', 'QR chambre & WhatsApp', 'Housekeeping', 'IA concierge & revenue'],
        'h1'          => 'Digiverse Hotel OS : l’hôtel piloté comme un écosystème',
        'intro'       => 'Un PMS central, une expérience client sans application à installer, la coordination des équipes en temps réel et une couche d’intelligence artificielle : Hotel OS relie tout ce qui fait tourner un hôtel.',
        'sections'    => [
            [
                'title' => 'Le socle opérationnel',
                'list'  => [
                    'Channel manager et réservation directe',
                    'Réception, chambres et facturation',
                    'Housekeeping et maintenance coordonnés en temps réel',
                    'Facture de séjour unifiée PMS + POS',
                ],
            ],
            [
                'title' => 'L’expérience client, sans application',
                'text'  => [
                    'Le client accède aux services de l’hôtel par un QR code en chambre et par WhatsApp : demandes, services additionnels, informations pratiques. Rien à installer.',
                ],
            ],
            [
                'title' => 'Pilotage et intelligence artificielle',
                'list'  => [
                    'Tableau de bord propriétaire en temps réel',
                    'Concierge IA et assistant de direction',
                    'Analyse des avis clients',
                    'Recommandations de prix et alertes intelligentes',
                ],
            ],
            [
                'title' => 'Activez les modules à votre rythme',
                'list'  => [
                    'Essential : réservation, PMS, réception, chambres, facturation, reporting de base',
                    'Smart Hotel : housekeeping, maintenance, POS, QR chambre, WhatsApp, CRM, services additionnels',
                    'AI Hotel : assistant de direction, concierge IA, analyse des avis, recommandations de prix, alertes intelligentes',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Peut-on activer Hotel OS progressivement ?', 'a' => 'Oui. Trois niveaux se succèdent (Essential, Smart Hotel, AI Hotel) : vous activez les modules à votre rythme.'],
            ['q' => 'Les clients doivent-ils installer une application ?', 'a' => 'Non. L’expérience client passe par un QR code en chambre et par WhatsApp.'],
            ['q' => 'Comment se déroule le déploiement ?', 'a' => 'En quatre étapes : diagnostic, socle opérationnel, expérience client, puis pilotage et IA.'],
        ],
    ],

    'ia' => [
        'title'       => 'Intelligence artificielle : conseil et intégration',
        'description' => 'Agents IA, automatisations, modèles sur-mesure et IA intégrée à vos outils existants, dans le respect de la confidentialité de vos données.',
        'menu'        => 'Intelligence artificielle',
        'badge'       => 'Intelligence artificielle',
        'tagline'     => 'Des agents et des modèles qui travaillent dans vos outils.',
        'points'      => ['Agents & automatisations', 'Modèles sur-mesure', 'IA intégrée', 'Confidentialité'],
        'h1'          => 'L’intelligence artificielle, intégrée à votre façon de travailler',
        'intro'       => 'Nous concevons des agents, des automatisations et des modèles adaptés à votre métier, et nous les branchons sur les outils que vos équipes utilisent déjà.',
        'sections'    => [
            [
                'title' => 'Ce que nous construisons',
                'list'  => [
                    'Agents IA qui prennent en charge des tâches répétitives de bout en bout',
                    'Automatisations entre vos logiciels, vos documents et vos messageries',
                    'Modèles sur-mesure entraînés ou paramétrés pour votre domaine',
                    'IA embarquée dans nos produits : Avocatique X, Hotel OS',
                ],
            ],
            [
                'title' => 'Vos données restent les vôtres',
                'text'  => [
                    'La confidentialité est posée dès la conception : choix des modèles et de l’hébergement, cloisonnement des données, journalisation et droits d’accès définis avec vous.',
                ],
            ],
            [
                'title' => 'Une démarche concrète',
                'text'  => [
                    'Nous partons d’un cas d’usage mesurable, livrons un premier résultat rapidement, puis étendons ce qui fonctionne. Pas de démonstration sans lendemain : l’objectif est un outil que vos équipes utilisent tous les jours.',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Faut-il changer nos outils pour utiliser l’IA ?', 'a' => 'Non. Nous intégrons l’IA à vos outils existants plutôt que de vous imposer une nouvelle plateforme.'],
            ['q' => 'Nos données sont-elles envoyées à des tiers ?', 'a' => 'Le choix des modèles et de l’hébergement se fait avec vous, en fonction de la sensibilité des données traitées.'],
        ],
    ],

    'sur-mesure' => [
        'title'       => 'Applications sur-mesure pour les organisations',
        'description' => 'Une application conçue pour votre organisme : étude des besoins, architecture évolutive, livraisons itératives et maintenance long terme.',
        'menu'        => 'Applications sur-mesure',
        'badge'       => 'Sur-mesure',
        'tagline'     => 'Une application qui épouse vos procédures, pas l’inverse.',
        'points'      => ['Étude des besoins', 'Architecture évolutive', 'Livraisons itératives', 'Maintenance'],
        'h1'          => 'Une application construite pour votre organisme',
        'intro'       => 'Quand aucun logiciel du marché ne colle à vos procédures, nous construisons celui qui le fait, de l’étude des besoins à la maintenance sur la durée.',
        'sections'    => [
            [
                'title' => 'De l’étude à la maintenance',
                'list'  => [
                    'Étude des besoins : vos procédures, vos utilisateurs, vos objectifs',
                    'Architecture évolutive, pensée pour durer dix ans',
                    'Livraisons itératives, validées avec vos équipes',
                    'Intégration à vos outils et reprise de l’existant',
                    'Formation, assistance et maintenance long terme',
                ],
            ],
            [
                'title' => 'Nos principes',
                'text'  => [
                    'Rigueur : un logiciel doit pouvoir durer dix ans. Sobriété : rien qui ne serve pas. Proximité : petites équipes, décisions rapides, dialogue direct.',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Combien de temps dure un projet ?', 'a' => 'Cela dépend du périmètre. Les livraisons sont itératives : vous utilisez une première version rapidement, puis l’application s’enrichit.'],
            ['q' => 'Assurez-vous la maintenance ?', 'a' => 'Oui, la maintenance long terme fait partie de notre accompagnement.'],
        ],
    ],

    'avocatique-web' => [
        'title'       => 'Avocatique Web — sites web pour cabinets d’avocats',
        'description' => 'Des sites de cabinets d’avocats rapides et soignés : design éditorial, performance native, référencement juridique et gestion de contenu sur-mesure.',
        'menu'        => 'Avocatique Web',
        'badge'       => 'Présence digitale',
        'tagline'     => 'Des sites de cabinets rapides, sobres et bien référencés.',
        'points'      => ['Design éditorial', 'Performance native', 'SEO juridique', 'CMS sur-mesure'],
        'h1'          => 'Avocatique Web, la présence en ligne de votre cabinet',
        'intro'       => 'Un site qui présente votre cabinet avec la sobriété qu’exige la profession, rapide à charger, bien référencé et simple à tenir à jour.',
        'sections'    => [
            [
                'title' => 'Ce que comprend votre site',
                'list'  => [
                    'Design éditorial, sobre et lisible',
                    'Performance native : des pages rapides, même sur mobile',
                    'Référencement pensé pour les recherches juridiques',
                    'CMS sur-mesure pour publier vos actualités sans dépendre d’un prestataire',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Le site peut-il être bilingue ?', 'a' => 'Oui, le site peut être proposé en français et en arabe.'],
            ['q' => 'Pourrons-nous modifier le contenu nous-mêmes ?', 'a' => 'Oui, grâce au CMS livré avec le site.'],
        ],
    ],

    'digiveille' => [
        'title'       => 'Digiveille — veille et suivi judiciaire',
        'description' => 'Digiveille centralise le suivi de vos dossiers judiciaires : alertes intelligentes, recherche juridique et tableau de bord unifié.',
        'menu'        => 'Digiveille',
        'badge'       => 'Veille judiciaire',
        'tagline'     => 'Le suivi judiciaire, sans rien laisser passer.',
        'points'      => ['Suivi de dossiers', 'Alertes intelligentes', 'Recherche juridique', 'Tableau de bord'],
        'h1'          => 'Digiveille, votre veille judiciaire centralisée',
        'intro'       => 'Suivre l’évolution de dossiers judiciaires, recevoir l’alerte au bon moment et retrouver l’information sans chercher : Digiveille réunit tout dans un tableau de bord unique.',
        'sections'    => [
            [
                'title' => 'Fonctionnalités',
                'list'  => [
                    'Suivi de dossiers et de leur évolution',
                    'Alertes intelligentes',
                    'Recherche juridique',
                    'Tableau de bord unifié',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Digiveille s’adresse-t-il seulement aux avocats ?', 'a' => 'Il s’adresse à toute organisation qui suit des dossiers judiciaires : cabinets, directions juridiques, entreprises.'],
        ],
    ],

    'rad' => [
        'title'       => 'Solutions RAD — audiences et délais',
        'description' => 'Solutions RAD : planification des audiences, gestion des délais, suivi des procédures et rappels automatisés.',
        'menu'        => 'Solutions RAD',
        'badge'       => 'Audiences & délais',
        'tagline'     => 'Planifier les audiences, tenir les délais.',
        'points'      => ['Audiences', 'Délais', 'Procédures', 'Rappels automatisés'],
        'h1'          => 'Solutions RAD, les audiences et les délais sous contrôle',
        'intro'       => 'Un outil dédié à la planification des audiences et à la tenue des délais de procédure, avec des rappels automatiques.',
        'sections'    => [
            [
                'title' => 'Fonctionnalités',
                'list'  => [
                    'Planification des audiences',
                    'Gestion des délais',
                    'Suivi des procédures',
                    'Rappels automatisés',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Quelle différence avec Avocatique X ?', 'a' => 'Solutions RAD se concentre sur les audiences et les délais ; Avocatique X couvre toute la gestion du cabinet, y compris la facturation et la comptabilité.'],
        ],
    ],

    'boutique' => [
        'title'       => 'Boutique — registres et papeterie d’avocats',
        'description' => 'Registres réglementaires, agendas, carnets et fournitures pour avocats et cabinets, livrés au cabinet.',
        'menu'        => 'Boutique',
        'badge'       => 'Papeterie professionnelle',
        'tagline'     => 'Registres et fournitures pour les cabinets.',
        'points'      => ['Registres réglementaires', 'Agendas & carnets', 'Fournitures', 'Livraison'],
        'h1'          => 'Digiverse Boutique, la papeterie des cabinets d’avocats',
        'external'    => ['config:site.boutique_url', 'Visiter la boutique en ligne'],
        'intro'       => 'Registres réglementaires, agendas, carnets et fournitures de cabinet, livrés directement à votre bureau.',
        'sections'    => [
            [
                'title' => 'Le catalogue',
                'list'  => [
                    'Registres réglementaires',
                    'Agendas et carnets',
                    'Fournitures de cabinet',
                    'Livraison professionnelle',
                ],
            ],
        ],
        'faq' => [
            ['q' => 'Comment passer commande ?', 'a' => 'Contactez-nous via le formulaire en précisant les articles et les quantités souhaités.'],
        ],
    ],

];
