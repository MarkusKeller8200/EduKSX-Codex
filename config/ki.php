<?php

/*
 * KI-Anbieter für «Fragen» (#54). Den Schlüssel bringt jede Person selbst mit; auf dem Server liegt keiner.
 * Nur diese Adressen werden aufgerufen. «Ort» und «Hinweis» sind Angaben der Anbieter und vor dem Betrieb zu prüfen (KW17).
 */
return [
    'providers' => [
        'infomaniak' => [
            'name' => 'Infomaniak AI Tools', 'ort' => 'Schweiz', 'art' => 'openai', 'adresse' => 'https://api.infomaniak.com/1/ai/{produkt}/openai', 'produkt' => true,
            'laenge' => ['max_tokens' => 5000], 'schluessel' => 'https://manager.infomaniak.com', 'hinweis' => 'Rechenzentren in der Schweiz. Braucht zusätzlich die Produkt-ID.',
        ],
        'mistral' => [
            'name' => 'Mistral', 'ort' => 'EU', 'art' => 'openai', 'adresse' => 'https://api.mistral.ai/v1',
            'laenge' => ['max_tokens' => 8000], 'schluessel' => 'https://console.mistral.ai', 'hinweis' => 'Anbieter in Frankreich.',
        ],
        'anthropic' => [
            'name' => 'Anthropic (Claude)', 'ort' => 'USA', 'art' => 'anthropic',
            // Reihenfolge = Vorschlag; andere Modelle kennen die verwendeten Angaben nicht alle
            'modelle' => ['claude-opus-5-6', 'claude-sonnet-5-6', 'claude-haiku-5-5'],
            'schluessel' => 'https://platform.claude.com/settings/keys', 'hinweis' => 'Anbieter in den USA. Je nach Modell bewahrt er Eingaben bis 30 Tage auf.',
        ],
        'openai' => [
            'name' => 'OpenAI', 'ort' => 'USA', 'art' => 'openai', 'adresse' => 'https://api.openai.com/v1',
            'laenge' => ['max_completion_tokens' => 16000], 'zusatz' => ['store' => false],
            'schluessel' => 'https://platform.openai.com/api-keys', 'hinweis' => 'Anbieter in den USA. Er bewahrt Eingaben bis 30 Tage auf.',
        ],
    ],
    // Namen von Modellen, die keine Fragen beantworten (Einbettung, Bild, Ton)
    'ohne_chat' => '/embed|whisper|tts|audio|realtime|image|dall-e|moderation|transcribe|ocr|rerank|bge|flux|photomaker|sora|search|instruct$|davinci|babbage/i',
    'sekunden' => 90,
    // So viele Fragen laufen gleichzeitig; jede belegt einen Prozess des Servers
    'plaetze' => (int) env('CODEX_KI_PLAETZE', 4),
];
