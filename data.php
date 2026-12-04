<?php
const AUJOURDHUI = 2026;
const DEBUT = 2006;
const FIN = 2046;

const EPOQUES = [
    ['de' => 2006, 'a' => 2016, 'nom' => 'Le monde dans la poche'],
    ['de' => 2016, 'a' => 2026, 'nom' => 'Les machines apprennent'],
    ['de' => 2026, 'a' => 2036, 'nom' => 'Les années de bascule'],
    ['de' => 2036, 'a' => 2046, 'nom' => 'Réparer et repartir'],
];

const SALLES = [
    [
        'id' => 'ia', 'nom' => "Salle de l'IA et du numérique", 'court' => 'IA et numérique', 'icone' => '🧠', 'couleur' => '#7fb4ff', 'em' => 'Intelligence',
        'intro' => "De l'écran tactile à l'IA qui parle toutes les langues, sans épuiser la planète.",
        'pieces' => [
            ['annee' => 2007, 'titre' => 'Le smartphone moderne', 'qui' => 'Apple, Cupertino',
             'desc' => "Internet, cartes et appareil photo tiennent désormais dans une poche. En quinze ans, des milliards de personnes se connectent pour la première fois grâce à un téléphone."],
            ['annee' => 2012, 'titre' => "L'apprentissage profond décolle", 'qui' => 'A. Krizhevsky, I. Sutskever, G. Hinton, Université de Toronto',
             'desc' => "Le réseau de neurones AlexNet écrase la compétition de reconnaissance d'images ImageNet. C'est le point de départ de l'IA moderne."],
            ['annee' => 2016, 'titre' => 'AlphaGo bat Lee Sedol', 'qui' => 'DeepMind, Séoul',
             'desc' => "Une IA bat l'un des meilleurs joueurs de go au monde, 4 parties à 1. Beaucoup pensaient cet exploit impossible avant plusieurs décennies."],
            ['annee' => 2022, 'titre' => "L'IA conversationnelle pour tous", 'qui' => 'OpenAI, San Francisco',
             'desc' => "ChatGPT est ouvert au public et devient l'une des applications les plus vite adoptées de l'histoire. Discuter avec une IA devient un geste ordinaire."],
            ['annee' => 2031, 'titre' => 'Assistant universel', 'qui' => 'Projet ouvert Babel, 140 pays',
             'desc' => "Une IA qui traduit toutes les langues en temps réel, y compris les langues signées. Les barrières de langue tombent dans les écoles et les hôpitaux."],
            ['annee' => 2038, 'titre' => 'IA frugale', 'qui' => 'Laboratoires publics européens et africains',
             'desc' => "Un modèle qui consomme 1000 fois moins d'énergie tourne sur un simple téléphone, sans connexion. L'IA cesse d'être réservée aux grands centres de données."],
        ],
    ],
    [
        'id' => 'climat', 'nom' => "Salle du climat et de l'énergie", 'court' => 'Climat et énergie', 'icone' => '🌍', 'couleur' => '#6fe0b0', 'em' => 'Planète',
        'intro' => "Comment l'Humanité a commencé à réparer ce qu'elle avait abîmé.",
        'pieces' => [
            ['annee' => 2015, 'titre' => "L'Accord de Paris", 'qui' => 'COP21, Le Bourget',
             'desc' => "Près de 200 pays s'engagent ensemble à limiter le réchauffement bien en dessous de 2 °C. Pour la première fois, presque toute la planète signe le même plan."],
            ['annee' => 2020, 'titre' => 'Le solaire devient imbattable', 'qui' => 'Industrie solaire mondiale',
             'desc' => "Le prix des panneaux solaires a chuté d'environ 90 % en dix ans. L'Agence internationale de l'énergie parle de l'électricité la moins chère de l'histoire."],
            ['annee' => 2022, 'titre' => 'Première ignition de fusion', 'qui' => 'National Ignition Facility, Californie',
             'desc' => "Une réaction de fusion nucléaire produit, pour la première fois, plus d'énergie que celle apportée par les lasers. L'énergie des étoiles devient un objectif réaliste."],
            ['annee' => 2029, 'titre' => 'Capture du carbone', 'qui' => 'Réseau de forêts artificielles, Kenya et Islande',
             'desc' => "Des forêts artificielles absorbent le CO2 de l'air et le stockent dans la roche. Elles complètent les vraies forêts, sans les remplacer."],
            ['annee' => 2034, 'titre' => "Le pacte mondial de l'eau", 'qui' => 'Nations unies, après la grande sécheresse de 2033',
             'desc' => "Après une sécheresse historique, les pays décident de partager l'eau et les usines de dessalement solaires. Une crise terrible devient un modèle de coopération."],
            ['annee' => 2042, 'titre' => 'Énergie solaire spatiale', 'qui' => 'Agences spatiales associées',
             'desc' => "Des panneaux en orbite captent le soleil jour et nuit et alimentent des villes entières par faisceaux sans fil."],
            ['annee' => 2045, 'titre' => "La courbe s'inverse", 'qui' => 'Observatoire du Mauna Loa, Hawaï',
             'desc' => "Pour la première fois depuis la révolution industrielle, la quantité de CO2 dans l'atmosphère baisse d'une année sur l'autre."],
        ],
    ],
    [
        'id' => 'sante', 'nom' => 'Salle de la santé', 'court' => 'Santé', 'icone' => '💊', 'couleur' => '#ff8fa8', 'em' => 'Vie',
        'intro' => 'Soigner plus de monde, plus tôt, partout.',
        'pieces' => [
            ['annee' => 2012, 'titre' => 'Les ciseaux génétiques CRISPR', 'qui' => 'Emmanuelle Charpentier et Jennifer Doudna',
             'desc' => "Un outil simple permet de modifier l'ADN avec précision. Ses deux inventrices reçoivent le prix Nobel de chimie en 2020."],
            ['annee' => 2020, 'titre' => 'Les vaccins à ARN messager', 'qui' => 'Katalin Karikó, Drew Weissman et de nombreuses équipes',
             'desc' => "Moins d'un an après l'apparition du Covid-19, les premiers vaccins à ARN messager sont autorisés. Des décennies de recherche discrète sauvent des millions de vies."],
            ['annee' => 2020, 'titre' => 'AlphaFold résout le repliement des protéines', 'qui' => 'DeepMind, Londres',
             'desc' => "Une IA prédit la forme 3D des protéines presque aussi bien que les expériences de laboratoire. Un problème vieux de 50 ans, récompensé par le Nobel de chimie 2024."],
            ['annee' => 2023, 'titre' => 'Première thérapie CRISPR autorisée', 'qui' => 'Royaume-Uni, puis États-Unis',
             'desc' => "Une thérapie qui corrige les cellules du patient est autorisée contre la drépanocytose. CRISPR passe du laboratoire à l'hôpital."],
            ['annee' => 2035, 'titre' => 'Vaccin universel', 'qui' => 'Consortium mondial de santé publique',
             'desc' => "Un seul vaccin protège contre toutes les grippes, y compris celles qui n'existent pas encore. Produit localement sur chaque continent."],
            ['annee' => 2039, 'titre' => 'La parole retrouvée', 'qui' => 'Hôpitaux universitaires de Lausanne et São Paulo',
             'desc' => "Des implants cérébraux rendent la parole à des personnes paralysées, en temps réel et avec leur propre voix."],
        ],
    ],
    [
        'id' => 'univers', 'nom' => "Salle de l'Univers", 'court' => 'Univers', 'icone' => '🔭', 'couleur' => '#c9a7ff', 'em' => 'Cosmos',
        'intro' => 'Mieux comprendre le cosmos, puis apprendre à y vivre.',
        'pieces' => [
            ['annee' => 2006, 'titre' => 'Pluton devient planète naine', 'qui' => 'Union astronomique internationale, Prague',
             'desc' => "Les astronomes redéfinissent ce qu'est une planète. Le système solaire passe à huit planètes : la science sait aussi changer d'avis."],
            ['annee' => 2012, 'titre' => 'Le boson de Higgs', 'qui' => 'CERN, Genève',
             'desc' => "La particule qui explique pourquoi la matière a une masse est enfin observée, presque 50 ans après avoir été imaginée."],
            ['annee' => 2015, 'titre' => 'La fusée qui revient se poser', 'qui' => 'SpaceX, Cap Canaveral',
             'desc' => "Le premier étage d'une fusée orbitale revient se poser à la verticale. Réutiliser les fusées fait chuter le prix de l'accès à l'espace."],
            ['annee' => 2019, 'titre' => "La première image d'un trou noir", 'qui' => 'Event Horizon Telescope, 8 observatoires',
             'desc' => "Des télescopes répartis sur toute la Terre photographient l'ombre du trou noir géant de la galaxie M87."],
            ['annee' => 2021, 'titre' => 'Le télescope James Webb', 'qui' => 'NASA, ESA et ASC, lancé depuis Kourou',
             'desc' => "Lancé un jour de Noël par une fusée Ariane 5, il observe les premières galaxies de l'Univers."],
            ['annee' => 2022, 'titre' => 'DART dévie un astéroïde', 'qui' => 'NASA, mission DART',
             'desc' => "Une sonde percute volontairement l'astéroïde Dimorphos et modifie son orbite. Pour la première fois, l'Humanité sait se défendre contre un astéroïde."],
            ['annee' => 2033, 'titre' => 'Base lunaire permanente', 'qui' => 'Coalition internationale',
             'desc' => "Des équipes de plusieurs pays vivent toute l'année au pôle sud de la Lune et en extraient de l'eau glacée."],
            ['annee' => 2041, 'titre' => 'Premiers pas sur Mars', 'qui' => "Équipage international de six astronautes",
             'desc' => "Après sept mois de voyage, un équipage pose le pied sur Mars. Des milliards de personnes regardent ensemble."],
        ],
    ],
    [
        'id' => 'societe', 'nom' => 'Salle du partage', 'court' => 'Partage', 'icone' => '🤝', 'couleur' => '#ffc38a', 'em' => 'Partage',
        'intro' => "Les idées qui ont rendu le savoir accessible à toutes et tous.",
        'pieces' => [
            ['annee' => 2007, 'titre' => "La première Nuit de l'Info", 'qui' => 'Étudiantes et étudiants de France',
             'desc' => "Une nuit, des équipes, un défi informatique au service d'une cause. Vingt éditions plus tard, vous êtes en train d'y participer."],
            ['annee' => 2008, 'titre' => "L'école gratuite en ligne", 'qui' => 'Khan Academy, puis des milliers d\'initiatives',
             'desc' => "Des cours gratuits pour tous, à son rythme. Apprendre ne dépend plus seulement de l'endroit où l'on est né."],
            ['annee' => 2036, 'titre' => 'Internet pour tous', 'qui' => 'Réseaux communautaires et satellites',
             'desc' => "Les derniers villages sans connexion sont reliés. Toute l'Humanité peut désormais apprendre, soigner et partager en ligne."],
            ['annee' => 2046, 'titre' => 'Le musée des réussites', 'qui' => 'Vous, Nuitudiantes et Nuitudiants de 2026',
             'desc' => "Le musée que vous visitez ouvre ses portes, pour que personne n'oublie comment ce futur a été construit."],
        ],
    ],
];

const VOIX = [
    'fr'    => 'France',
    'fr-CA' => 'Québec',
];
