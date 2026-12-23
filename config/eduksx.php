<?php

/*
 * Einstellungen für eduksx/core. Nicht genannte Abschnitte gelten wie im Core (Zusammenführung auf oberster Ebene).
 */
return [
    // Modulschlüssel aus dem Modulregister (EduKSX-Architektur docs/REGISTER-MODULE.md), nie geändert
    'module' => 'codex',
    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Codex',
        'operation_mode' => 'central',
        'api_versions' => ['v1'],
        'scopes_offered' => ['codex:content_imports.read', 'codex:content_imports.write'],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'internal',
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

    // Dienstkonten: nur Import als Entwurf; veröffentlicht wird immer durch einen Menschen (CDX-F-23)
    'service_accounts' => [
        'scopes' => [
            'codex:content_imports.read' => 'Lieferungen und Prüfberichte lesen',
            'codex:content_imports.write' => 'Inhalte prüfen und als Entwurf liefern',
        ],
        'scope_abilities' => [
            'codex:content_imports.read' => 'administration.access',
            'codex:content_imports.write' => 'administration.access',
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
