{{-- Kopf und Nutzungshinweis der API-Seiten (/api/docs) --}}
        {{-- Kopf mit Wortmarke nach CI MarKusSXCH (Segmente dekorativ, Name für Bildschirmleser) --}}
        <header class="api-head">
            <a href="/" class="wm" aria-label="EduKSX-Codex – zur Website"><span aria-hidden="true"><span class="v">E</span>du<span class="o">K</span><span class="b">SX</span>-Codex</span></a>
            <nav aria-label="API">
                <a href="/api/docs">Dokumentation</a> ·
                <a href="/api/openapi.json">OpenAPI (JSON)</a> ·
                <a href="/api/v1">/api/v1</a> ·
                <a href="/">Website</a>
            </nav>
        </header>

        <p class="api-note" role="note">
            <strong>Vorschau:</strong> Bis Version 1.0 können sich Felder und Endpunkte noch ändern
            (Hinweise unter <a href="/versionen">Versionen</a>). Danach gilt: v1 bleibt rückwärtskompatibel.
            Ohne Schlüssel, {{ config('eduksx.rate_limit.api') }} Abrufe pro Minute, ohne Zusage zur Verfügbarkeit.
            Daten unter <a href="{{ config('codex.data_license.url') }}">{{ config('codex.data_license.name') }}</a>
            – Nennung «{{ config('codex.data_license.attribution') }}».
        </p>

