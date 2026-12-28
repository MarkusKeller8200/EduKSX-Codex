<?php

/*
 * Einstellungen für eduksx/core. Nicht genannte Abschnitte gelten wie im Core (Zusammenführung auf oberster Ebene).
 */
return [
    /*
    | Einstellungen der Administration (Betrieb). Was E-Mails verschickt oder löscht, ist ab Werk ausgeschaltet.
    */
    'settings' => ['definitions' => [
        'mcp.aktiv' => ['type' => 'bool', 'label' => 'MCP-Server für KI-Assistenten (nur lesen, öffentliche Daten)', 'default' => true, 'env' => 'CODEX_MCP'],
        'nachfuehrung.aktiv' => ['type' => 'bool', 'label' => 'Fedlex und ZH-Lex wöchentlich auf neue Fassungen prüfen', 'default' => true, 'env' => 'CODEX_NACHFUEHRUNG'],
        'mitteilungen.aktiv' => ['type' => 'bool', 'label' => 'Mitteilungen bei Rechtsänderungen verschicken', 'default' => false, 'env' => 'CODEX_MITTEILUNGEN'],
        'loeschfristen.aktiv' => ['type' => 'bool', 'label' => 'Löschfristen täglich anwenden', 'default' => false, 'env' => 'CODEX_LOESCHFRISTEN'],
        'loeschfristen.konten_monate' => ['type' => 'int', 'label' => 'Gesperrte Konten', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
        'loeschfristen.angaben_monate' => ['type' => 'int', 'label' => 'Korrekturen und Adressen aus «Angaben prüfen»', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
        'loeschfristen.importe_monate' => ['type' => 'int', 'label' => 'Inhalt alter Lieferungen', 'default' => 24, 'min' => 1, 'max' => 120, 'unit' => 'Monate'],
        'loeschfristen.verlauf_monate' => ['type' => 'int', 'label' => 'Namen im Verlauf', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
        'ki.aktiv' => ['type' => 'bool', 'label' => '«Fragen» mit eigenem Schlüssel bei einem KI-Anbieter', 'default' => true, 'env' => 'CODEX_KI'],
    ]],

    // Modulschlüssel aus dem Modulregister (EduKSX-Architektur docs/REGISTER-MODULE.md), nie geändert
    'module' => 'codex',
    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Codex',
        'operation_mode' => 'central',
        'api_versions' => ['v1'],
        'scopes_offered' => ['codex:content_imports.read', 'codex:content_imports.write', 'codex:change_review_items.read', 'codex:change_review_items.write', 'codex:mandatory_document_assessments.write'],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'confidential', // Konten, Einladungen und Empfänger; die Rechtssammlung selbst ist öffentlich
        'data_license' => 'CC-BY-4.0',
        'ui' => [
            'elements' => '/embed/v1/codex.js',
            'widgets' => [
                ['id' => 'legal-collection', 'title' => 'Rechtssammlung', 'element' => 'eduksx-codex', 'audience' => 'public'],
            ],
            'menu' => [['title' => 'Codex', 'url' => '/']],
            'search' => ['url' => '/api/v1/search?q={query}', 'audience' => 'public'],
        ],
        'urls' => [
            'openapi' => '/api/openapi.json',
            'docs' => '/api/docs',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Codex/security',
        ],
    ],

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],
    'routes' => ['manifest' => true, 'health' => true, 'metrics' => true],

    'problem_base_url' => env('EDUKSX_PROBLEM_BASE_URL', 'https://docs.eduksx.ch/problems'),
    'api_paths' => ['api/*'],
    'rate_limit' => ['api' => (int) env('EDUKSX_RATE_LIMIT_API', 120)],

    'auth' => [
        'local' => true,
        'login_path' => '/anmelden',
        'admin_paths' => ['admin', 'admin/*'],
        'step_up_minutes' => 10,
    ],

    // Rollen und Rechte (KONZEPT-ROLLEN RO1, RO2); durchgesetzt über die Gates im AppServiceProvider, immer mit zweitem Faktor.
    // Eine Zuteilung zu Herausgebern schränkt die Redaktion auf diese Sammlungen ein (User::mayEditPublisher).
    'access' => [
        'abilities' => [
            'collection.read' => ['scope_action' => 'read', 'label' => 'Rechtssammlung lesen (öffentlich)'],
            'content.edit' => ['scope_action' => 'write', 'label' => 'Redaktion öffnen'],
            'shared_content.edit' => ['scope_action' => 'write', 'label' => 'Gemeinsame Inhalte pflegen und veröffentlichen (Konten ohne Zuteilung)'],
            'publisher.edit' => ['scope_action' => 'write', 'label' => 'Sammlung eines Herausgebers pflegen und publizieren'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration: Konten, Dienstkonten, Protokoll, Betrieb'],
        ],
        'roles' => [
            'reader' => ['collection.read'],
            'editor' => ['reader', 'content.edit', 'shared_content.edit', 'publisher.edit'],
            'admin' => ['editor', 'administration.access'],
        ],
    ],

    // Heikle Schritte der Administration nur mit frischer Bestätigung (KONZEPT-ADMIN AD8)
    'step_up' => [
        'routes' => true,
        'path' => 'bestaetigen',
        'middleware' => ['web', 'auth', 'zweiter-faktor'],
        'view' => 'bestaetigen',
        'home' => '/admin',
        'own_factor' => false,
    ],

    // E-Mail nur über die Umgebung (MAIL_*); ohne Versand zeigt die Administration Links zum Weitergeben
    'mail' => ['environment' => true, 'routes' => false],

    // Dienstkonten: Inhalte nur als Entwurf, veröffentlicht wird immer durch einen Menschen (CDX-F-23); dazu interne Angaben der Prüfliste (#48)
    'service_accounts' => [
        'scopes' => [
            'codex:content_imports.read' => 'Lieferungen und Prüfberichte lesen',
            'codex:content_imports.write' => 'Inhalte prüfen und als Entwurf liefern',
            'codex:change_review_items.read' => 'Prüfaufträge und Empfänger der Mitteilungen lesen',
            'codex:change_review_items.write' => 'Stand der Prüfaufträge setzen, Empfänger der Mitteilungen festlegen',
            'codex:mandatory_document_assessments.write' => 'Relevanz der Pflichtdokumente je Organisation setzen',
        ],
        'scope_abilities' => [
            'codex:content_imports.read' => 'administration.access',
            'codex:content_imports.write' => 'administration.access',
            'codex:change_review_items.read' => 'administration.access',
            'codex:change_review_items.write' => 'administration.access',
            'codex:mandatory_document_assessments.write' => 'administration.access',
        ],
        'ability' => 'administration.access',
        'manage_all_ability' => 'administration.access',
    ],

    // Suchmaschinen: nur in der Produktion, nur diese Seiten und nur mit CODEX_SUCHMASCHINEN=true (AppServiceProvider)
    'search_index' => [
        'enabled' => true,
        'public_paths' => [
            '/', '/vergleich', '/herkunft', '/rechtsgrundlagen', '/hierarchie', '/texte', '/aenderungen', '/praxis', '/wegweiser',
            '/gemeinden', '/schulgemeinden', '/standorte', '/schultraeger', '/matrix', '/pflicht', '/grundlagen', '/entwickler',
            '/hilfe', '/versionen', '/impressum', '/datenschutz', '/rechtliches',
        ],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    // Vorschau der PDF und Nachbau in eigenen Rahmen; https: für «Original ⟷ Nachbau» mit den Websites der Gemeinden
    'security_headers' => [
        'frame_src' => ["'self'", 'https:'],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],

    'cors' => [
        'paths' => ['api/*', 'embed/*'],
        'allowed_methods' => ['GET', 'HEAD', 'OPTIONS'],
        'allowed_origins' => ['*'],
        'allowed_origins_patterns' => [],
        'allowed_headers' => ['Accept', 'Accept-Language', 'Authorization', 'Content-Type', 'If-None-Match', 'X-Request-Id'],
        'exposed_headers' => ['ETag', 'Retry-After', 'X-Request-Id'],
        'max_age' => 86400,
        'supports_credentials' => false,
    ],
];
