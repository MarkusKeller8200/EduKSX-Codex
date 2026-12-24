<?php

/*
 * EduKSX-Codex: Version, Build und Einstellungen.
 */
return [
    // Texterkennung für gescannte PDF (#90): tesseract (auf dem eigenen Server) oder aus
    'texterkennung' => env('CODEX_TEXTERKENNUNG', 'tesseract'),

    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0',
    'build' => env('CODEX_BUILD'),
    'build_date' => env('CODEX_BUILD_DATE'),
    'build_describe' => env('CODEX_BUILD_DESCRIBE'),
    'stufe' => env('APP_STUFE'),
    'app_version' => env('APP_VERSION'),
    'commit' => env('APP_COMMIT'),
    'source_url' => env('CODEX_SOURCE_URL', 'https://github.com/MarkusKeller8200/EduKSX-Codex'),
    'pages_url' => env('CODEX_PAGES_URL', 'https://markuskeller8200.github.io/EduKSX-Codex/'),
    'support_url' => env('CODEX_SUPPORT_URL', 'https://ko-fi.com/markussxch'),
    // Entwurf bis zum Entscheid über die Datenlizenz (docs/LIZENZEN.md)
    'data_license' => ['name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/deed.de', 'attribution' => 'EduKSX-Codex'],
    'imprint' => [
        'operator' => (string) env('CODEX_IMPRESSUM_BETREIBER', ''),
        'address' => (string) env('CODEX_IMPRESSUM_ADRESSE', ''),
        'email' => (string) env('CODEX_IMPRESSUM_EMAIL', ''),
        'privacy_email' => (string) env('CODEX_IMPRESSUM_DATENSCHUTZ', ''),
    ],
    'search_engines' => (bool) env('CODEX_SUCHMASCHINEN', false),
    'csp_enforce' => (bool) env('CODEX_CSP_ENFORCE', false),
    // Kacheln der Landeskarte (swisstopo WMTS); leer = Karte ohne Hintergrund, keine Verbindung nach aussen
    'map_tiles' => (string) env('CODEX_KARTEN_KACHELN', 'https://wmts.geo.admin.ch/1.0.0/ch.swisstopo.pixelkarte-grau/default/current/3857/{z}/{x}/{y}.jpeg'),
    // Überwachter Ordner mit einem Unterordner je Sammlung (Schlüssel wie in der Adresse); leer = aus (#52)
    'intake_folder' => rtrim((string) env('CODEX_EINGANG_PFAD', ''), '/'),
    // PDF der Gemeinden für die Vorschau durch den Codex laden (gleiche Herkunft wie die hinterlegte Adresse)
    'pdf_preview' => (bool) env('CODEX_PDF_VORSCHAU', true),
];
