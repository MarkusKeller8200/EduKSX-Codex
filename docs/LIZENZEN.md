# Lizenzen

Eigene Einschätzungen (Rechte am Code, Dienste, Vorlagen) gehören hierher; beim Neuerzeugen ersetzt `third_party.py --lizenzen` nur den markierten Block unten.

## Komponenten und Lizenzen

<!-- third-party:liste -->

Erzeugt aus `docs/third-party.json` mit `python3 .github/blueprint/third_party.py --lizenzen`. Die Spalte «Vermarkten» sagt, ob ein vermarktetes bzw. kostenpflichtiges Angebot die Komponente so einsetzen darf.

### Dieses Projekt

| Komponente                                                       | Verwendung     | Lizenz            | Vermarkten |
| ---------------------------------------------------------------- | -------------- | ----------------- | ---------- |
| [EduKSX-Codex](https://github.com/MarkusKeller8200/EduKSX-Codex) | Dieses Projekt | AGPL-3.0-or-later | ❔ offen   |

### Im Programm bzw. auf dem Server enthalten

| Komponente                                                                                                 | Verwendung                                                                                                                                                         | Lizenz           | Vermarkten |
| ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------- | ---------- |
| [@eduksx/ui](https://github.com/MarkusKeller8200/EduKSX-UI)                                                | Gemeinsame Oberflächenbausteine der EduKSX-Module, auch Lucide-Symbole                                                                                             | MIT              | ✅ frei    |
| [@fontsource-variable/inter](https://github.com/rsms/inter)                                                | Schrift Inter, selbst ausgeliefert                                                                                                                                 | OFL-1.1          | ✅ frei    |
| [@fontsource-variable/space-grotesk](https://github.com/floriankarsten/space-grotesk)                      | Titelschrift Space Grotesk der Stile Campus und Bühne, selbst ausgeliefert                                                                                         | OFL-1.1          | ✅ frei    |
| [@inertiajs/react](https://inertiajs.com/)                                                                 | Verbindung Laravel–React (Seiten)                                                                                                                                  | MIT              | ✅ frei    |
| [@inertiajs/vite](https://inertiajs.com/)                                                                  | Inertia-Seiten beim Bauen                                                                                                                                          | MIT              | ✅ frei    |
| [@scalar/api-reference](https://github.com/scalar/scalar)                                                  | API-Dokumentation (OpenAPI)                                                                                                                                        | MIT              | ✅ frei    |
| [@tailwindcss/vite](https://tailwindcss.com)                                                               | Tailwind CSS beim Bauen                                                                                                                                            | MIT              | ✅ frei    |
| [@types/react](https://github.com/DefinitelyTyped/DefinitelyTyped/tree/master/types/react)                 | Typen für TypeScript                                                                                                                                               | MIT              | ✅ frei    |
| [@types/react-dom](https://github.com/DefinitelyTyped/DefinitelyTyped/tree/master/types/react-dom)         | Typen für TypeScript                                                                                                                                               | MIT              | ✅ frei    |
| [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/tree/main/packages/plugin-react#readme) | React beim Bauen                                                                                                                                                   | MIT              | ✅ frei    |
| [clsx](https://github.com/lukeed/clsx#readme)                                                              | CSS-Klassen zusammensetzen                                                                                                                                         | MIT              | ✅ frei    |
| [laravel-vite-plugin](https://github.com/laravel/vite-plugin)                                              | Laravel-Anbindung für Vite                                                                                                                                         | MIT              | ✅ frei    |
| [leaflet](https://leafletjs.com/)                                                                          | Karte der Schulstandorte und Schulträger                                                                                                                           | BSD-2-Clause     | ✅ frei    |
| [qrcode](https://github.com/soldair/node-qrcode)                                                           | QR-Codes (Zwei-Faktor, Teilen)                                                                                                                                     | MIT              | ✅ frei    |
| [react](https://react.dev/)                                                                                | Oberfläche                                                                                                                                                         | MIT              | ✅ frei    |
| [react-dom](https://react.dev/)                                                                            | Oberfläche im Browser                                                                                                                                              | MIT              | ✅ frei    |
| [tailwind-merge](https://github.com/dcastil/tailwind-merge)                                                | CSS-Klassen zusammenführen                                                                                                                                         | MIT              | ✅ frei    |
| [tailwindcss](https://tailwindcss.com)                                                                     | CSS-Framework                                                                                                                                                      | MIT              | ✅ frei    |
| [typescript](https://www.typescriptlang.org/)                                                              | Typprüfung                                                                                                                                                         | Apache-2.0       | ✅ frei    |
| [vite](https://vite.dev)                                                                                   | Bauen der Oberfläche                                                                                                                                               | MIT              | ✅ frei    |
| [concurrently](https://github.com/open-cli-tools/concurrently#readme)                                      | Entwicklungsserver parallel starten                                                                                                                                | MIT              | ✅ frei    |
| [eduksx/core](https://github.com/MarkusKeller8200/EduKSX-Core)                                             | Gemeinsame Bausteine der EduKSX-Module (API, Sicherheit, Protokoll)                                                                                                | MIT              | ✅ frei    |
| [inertiajs/inertia-laravel](https://github.com/inertiajs/inertia-laravel)                                  | Verbindung Laravel–React (Server)                                                                                                                                  | MIT              | ✅ frei    |
| [laravel/framework](https://laravel.com)                                                                   | Anwendungs-Framework                                                                                                                                               | MIT              | ✅ frei    |
| [laravel/tinker](https://github.com/laravel/tinker)                                                        | Konsole für Wartung                                                                                                                                                | MIT              | ✅ frei    |
| [openspout/openspout](https://github.com/openspout/openspout)                                              | Excel-Dateien für Austausch und Import                                                                                                                             | MIT              | ✅ frei    |
| [laravel/mcp](https://github.com/laravel/mcp)                                                              | MCP-Server für KI-Assistenten (nur lesen)                                                                                                                          | MIT              | ✅ frei    |
| [anthropic-ai/sdk](https://github.com/anthropics/anthropic-sdk-php)                                        | Aufruf von Claude für «Fragen (KI)» mit dem Schlüssel der Person; zieht open-telemetry/api (Apache-2.0), php-http/discovery (MIT) und standard-webhooks (MIT) nach | Apache-2.0       | ✅ frei    |
| [web-auth/webauthn-lib](https://github.com/web-auth/webauthn-lib)                                          | Prüft Passkeys bei der Anmeldung (WebAuthn)                                                                                                                        | MIT              | ✅ frei    |
| [Poppler (pdftotext, pdftoppm)](https://poppler.freedesktop.org/)                                          | Liest Text aus PDF und zeichnet Seiten für die Texterkennung, läuft auf dem eigenen Server als eigenes Programm                                                    | GPL-2.0-or-later | ✅ frei    |
| [Tesseract mit Sprachdaten Deutsch](https://github.com/tesseract-ocr/tesseract)                            | Texterkennung für gescannte PDF, läuft auf dem eigenen Server als eigenes Programm                                                                                 | Apache-2.0       | ✅ frei    |

### Bau, Tests und Entwicklung (nicht ausgeliefert)

| Komponente                                                                                    | Verwendung                                 | Lizenz       | Vermarkten |
| --------------------------------------------------------------------------------------------- | ------------------------------------------ | ------------ | ---------- |
| [@types/qrcode](https://github.com/DefinitelyTyped/DefinitelyTyped/tree/master/types/qrcode)  | Typen für qrcode                           | MIT          | ✅ frei    |
| [@rolldown/plugin-babel](https://github.com/rolldown/plugins/tree/main/packages/babel#readme) | React Compiler beim Bauen                  | MIT          | ✅ frei    |
| [@types/leaflet](https://github.com/DefinitelyTyped/DefinitelyTyped)                          | Typen für Leaflet                          | MIT          | ✅ frei    |
| [@types/node](https://github.com/DefinitelyTyped/DefinitelyTyped/tree/master/types/node)      | Typen für Node.js                          | MIT          | ✅ frei    |
| [babel-plugin-react-compiler](https://github.com/facebook/react#readme)                       | React Compiler                             | MIT          | ✅ frei    |
| [vite-plus](https://viteplus.dev/guide)                                                       | Werkzeugkette (Prüfen, Formatieren, Bauen) | MIT          | ✅ frei    |
| [fakerphp/faker](https://github.com/FakerPHP/Faker)                                           | Testdaten                                  | MIT          | ✅ frei    |
| [larastan/larastan](https://github.com/larastan/larastan)                                     | Statische Analyse                          | MIT          | ✅ frei    |
| [laravel/pail](https://github.com/laravel/pail)                                               | Protokolle lesen                           | MIT          | ✅ frei    |
| [laravel/pao](https://github.com/laravel/pao)                                                 | Testausgabe für Agenten                    | MIT          | ✅ frei    |
| [laravel/pint](https://laravel.com)                                                           | Code formatieren                           | MIT          | ✅ frei    |
| [mockery/mockery](https://github.com/mockery/mockery)                                         | Tests (Mocks)                              | BSD-3-Clause | ✅ frei    |
| [nunomaduro/collision](https://github.com/nunomaduro/collision)                               | Fehlerausgabe in der Konsole               | MIT          | ✅ frei    |
| [phpunit/phpunit](https://phpunit.de/)                                                        | Tests                                      | BSD-3-Clause | ✅ frei    |

### Online-Dienste

| Komponente                                                                                        | Verwendung                                                                   | Lizenz                                                  | Vermarkten |
| ------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- | ------------------------------------------------------- | ---------- |
| [swisstopo – Landeskarte (WMTS)](https://www.geo.admin.ch/de/allgemeine-nutzungsbedingungen-bgdi) | Hintergrund der Karten; der Browser lädt die Kacheln direkt von geo.admin.ch | Nutzungsbedingungen geo.admin.ch, Quellenangabe Pflicht | ❔ offen   |
| [Infomaniak AI Tools](https://www.infomaniak.com/)                                                | KI-Modell für «Fragen (KI)», nur mit dem eigenen Schlüssel der Person        | Vertrag der Person mit dem Anbieter                     | ❔ offen   |
| [Mistral AI](https://mistral.ai/)                                                                 | KI-Modell für «Fragen (KI)», nur mit dem eigenen Schlüssel der Person        | Vertrag der Person mit dem Anbieter                     | ❔ offen   |
| [Anthropic (Claude)](https://www.anthropic.com/)                                                  | KI-Modell für «Fragen (KI)», nur mit dem eigenen Schlüssel der Person        | Vertrag der Person mit dem Anbieter                     | ❔ offen   |
| [OpenAI](https://openai.com/)                                                                     | KI-Modell für «Fragen (KI)», nur mit dem eigenen Schlüssel der Person        | Vertrag der Person mit dem Anbieter                     | ❔ offen   |

### Vorlagen, Formatbeschreibungen und Texte

| Komponente                                                                   | Verwendung                                                            | Lizenz                                            | Vermarkten |
| ---------------------------------------------------------------------------- | --------------------------------------------------------------------- | ------------------------------------------------- | ---------- |
| [Leitfaden Systematische Rechtssammlung (Kanton Zürich)](https://www.zh.ch/) | Grundlage der Prüfpunkte; Originaldatei als Download (public/quellen) | amtliches Dokument, Rechte vor Vermarktung klären | ❔ offen   |

**Noch zu klären (Vermarkten):** swisstopo – Landeskarte (WMTS), Infomaniak AI Tools, Mistral AI, Anthropic (Claude), OpenAI, Leitfaden Systematische Rechtssammlung (Kanton Zürich)

<!-- /third-party:liste -->
