<?php

return [
    'appTitle'    => 'FOOTBALL BULLETIN',
    'appSubtitle' => 'Suivi & évaluation',

    'gopaasBaseUrl' => 'https://playerz-qualif.gopaas.net/bulletin_foot',

    // Vues LISTE → GET /api/list/{id}/  (identifiant de la vue GoPaaS)
    'listViews' => [
        'joueur'      => '820',
        'observation' => '822',
        'match'       => '738',
        'bilan'       => '800',
    ],

    // Vues liste de repli si la vue principale échoue
    'listViewsFallback' => [
        'bilan' => '804',
        'match' => ['821', '823', '739'],
    ],

    // Ne pas utiliser GET /api/item/{table}/ (inexistant pour match → 404 trompeur)
    'skipTableFallback' => ['match'],

    // Repli webservice/view/list-item.php (viewName = clé de vue GoPaaS)
    'webserviceListViews' => [
        'match' => [
            ['table' => 'matchs', 'view' => '738'],
            ['table' => 'matchs', 'view' => 'match'],
            ['table' => 'match', 'view' => '738'],
            ['table' => 'match', 'view' => 'match'],
            ['table' => 'match', 'view' => 'liste'],
        ],
    ],

    // Vue fiche (référence studio) — api/item/match/740/
    'itemViews' => [
        'match' => '740',
    ],

    // Vues liées → GET /api/items/{table}/ (header idview + filter_value)
    'linkedViews' => [
        'joueur'      => '804',
        'observation' => '805',
    ],
    // Table utilisée dans l'URL /api/items/{table}/ (ex. joueur → api/items/joueur/)
    'linkedItemTables' => [
        'joueur'      => 'joueur',
        'observation' => 'observation',
    ],
    'linkedFilters' => [
        'joueur'      => ['joueur', 'joueur_id'],
        'observation' => ['observation', 'observation_id'],
    ],
    // Module enfant affiché dans la section liée (liens fiche / bulletin)
    'linkedChildModules' => [
        'joueur'      => 'bilan',
        'observation' => 'bilan',
    ],

    // Noms de table alternatifs si l'API ne répond pas (hors modules skipTableFallback)
    'tableAliases' => [
        'observation' => ['observation'],
        'bilan'       => ['bilan'],
        'joueur'      => ['joueur'],
    ],

    // Clé primaire utilisée dans les liens et GET /api/item/{table}/{id}/
    'primaryKeys' => [
        'joueur'      => 'idjoueur',
        'observation' => 'cle',
        'match'       => 'cle',
        'bilan'       => 'cle',
    ],

    'tables' => [
        'joueur'      => 'joueur',
        'observation' => 'observation',
        'match'       => 'match',
        'bilan'       => 'bilan',
    ],

    // Catégories joueurs (filtres liste)
    'joueurCategories' => [
        'U12', 'U13', 'U14', 'U15', 'U16', 'U17', 'U18', 'U19', 'U20', 'U21', 'U23', 'Senior',
    ],

    // Champs HTML injectés tels quels dans le modèle bulletin
    'bulletinHtmlFields' => [
        'moyenne_technique',
        'moyenne_physique',
        'moyenne_mental',
        'moyenne_tactique',
    ],
];
