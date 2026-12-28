# EduKSX-Codex

Systematische Rechtssammlungen der Gemeinden und Schulgemeinden im Kanton Zürich: erfasst, verglichen, mit Bundes- und
Kantonsrecht verknüpft und auf der eigenen Website einbindbar. Lesen ist öffentlich, Redaktion und Administration
brauchen ein Konto mit zweitem Faktor. Massgeblich bleibt immer die amtliche Publikation.

Aktuelle Version: siehe [VERSION](VERSION) und [CHANGELOG.md](CHANGELOG.md). Bis 1.0 gilt das Projekt als Prototyp.

## Was es kann

- **Rechtssammlungen** von Gemeinden und Schulgemeinden mit Prüfung gegen den kantonalen Leitfaden, Struktur-Matrix und
  Pflichtkatalog
- **Rechtsgrundlagen, Normenhierarchien und Textfassungen** mit Unterschieden, Rechtsänderungen, Prüfliste und einem Link
  je Paragraf; neue Fassungen von Bund und Kanton kommen als Entwurf dazu
- **Elternwegweiser und Praxisthemen**, Karte der Schulstandorte und Schulträger
- **Redaktion**: eigene Sammlung mit Eingangskorb, Entwurf und Publikation, Text aus PDF, eigenes CSS, Import (JSON, CSV,
  Excel) mit Freigabe
- **Mustersystematik** für Schulgemeinden mit Zuordnung und Vergleich
- **Angaben prüfen** durch Behörden mit einmaligem PIN, per E-Mail oder Brief
- **Einbindung** als JavaScript-Baustein, iFrame, über die öffentliche API (`/api/docs`) oder für
  KI-Assistenten über MCP (`/mcp`, nur lesend)
- **Fragen mit KI**: Antworten aus den Texten im Codex mit geprüften Zitaten; jede Person verwendet den eigenen Schlüssel bei
  Infomaniak, Mistral, Anthropic oder OpenAI

## Lokal starten

Unter Windows mit Docker Desktop, ohne weitere Werkzeuge:

```powershell
.\codex.cmd                    # baut das Image, startet Codex und öffnet den Browser
.\codex-aktualisieren.cmd      # holt den neuesten Stand von main, baut neu und ersetzt den Container
.\codex.cmd konto              # erstes Konto anlegen
.\codex.cmd status             # laufende Dienste; auch: protokoll, stopp
```

Beide Dateien lassen sich auch doppelklicken. In Docker Desktop heissen Gruppe und Container `eduksx-codex`. Lief Codex
noch als Gruppe «codex», kopiert das Skript deren Daten beim ersten Start und lässt die alten Volumes als Sicherung stehen.

Das Skript erzeugt beim ersten Mal ein Passwort für die Datenbank in `docker/.env` (nicht im Repository, bitte aufbewahren).
Lief Codex bisher aus einem anderen Verzeichnis, übernimmt es dessen Passwort, und die Daten bleiben erhalten. Danach nur
noch aus einem Verzeichnis starten.

Unter macOS und Linux:

```bash
CODEX_DB_PASSWORD=ein-passwort docker compose -f docker/compose.yaml up -d --build
docker compose -f docker/compose.yaml exec app php artisan codex:konto admin@schule.example "Vorname Name" --rolle=admin
```

Die Anwendung läuft danach auf <http://localhost:8080>. Das Anlegen des Kontos gibt einen Link aus, mit dem Sie das
Passwort setzen; beim ersten Anmelden richten Sie den zweiten Faktor ein.

Für die Entwicklung mit PHP 8.5, Composer, Node.js 26 und PostgreSQL 18:

```bash
createdb codex && createdb codex_test   # Zugang siehe .env.example
composer setup                          # Pakete, .env, Datenbank mit Bestand, Oberfläche
composer dev                            # Server und Vite
composer ci:check                       # Stil, Typen und Tests
```

## Betrieb

Ablauf für einen Server mit Sicherung und Wiederherstellung: [docs/BETRIEB.md](docs/BETRIEB.md) (Vorschlag, #91).

| Thema | Umsetzung |
| --- | --- |
| Datenbank | PostgreSQL, alle Tabellen im Schema `codex`; Migrationen laufen beim Start des Containers |
| Bestand | `php artisan codex:bestand` übernimmt `database/bestand` nur in eine leere Datenbank |
| Dateien | hochgeladene PDF in `storage/app/private/erlasse` (Volume sichern), Pfad änderbar mit `CODEX_ABLAGE` |
| Adresse | `APP_URL`; hochgeladene PDF speichern ihre vollständige Adresse, vor dem ersten Hochladen also richtig setzen |
| Überwachter Ordner | `CODEX_EINGANG` in Compose (sonst `CODEX_EINGANG_PFAD`): ein Unterordner je Sammlung, z. B. `ps-truellikon`; auch ein mit OneDrive oder Dropbox abgeglichener Ordner. Verarbeitetes wandert nach `erledigt` oder `abgelehnt`, Codex löscht nichts. Der Ordner muss für Codex beschreibbar sein |
| Ersterfassung | `php artisan codex:texte <sammlung>` liest den Text aller Dokumente ohne Text aus den PDF, als Entwurf |
| E-Mail | `MAIL_*`; ohne Versand zeigt die Administration Links zum Weitergeben |
| Suchmaschinen | `CODEX_SUCHMASCHINEN=true` nur auf der öffentlichen Instanz |
| Zeitplan | Dienst `zeitplan` in Compose, sonst `php artisan schedule:work`: Nachführung (montags), Mitteilungen, Löschfristen |
| Schalter | Administration › Betrieb: MCP, Fragen mit KI (`CODEX_KI`) und Nachführung sind ein-, Mitteilungen und Löschfristen ausgeschaltet; dort steht auch eine Vorschau |
| Fragen mit KI | kein Schlüssel auf dem Server; höchstens `CODEX_KI_PLAETZE` (4) Fragen gleichzeitig, eine Antwort dauert bis 3 Minuten |
| Text aus PDF | braucht `pdftotext` (poppler), im Image enthalten |
| Texterkennung | gescannte PDF liest Tesseract auf dem eigenen Server, im Image enthalten; ausschalten mit `CODEX_TEXTERKENNUNG=aus`. In der Redaktion bis 90 s je Dokument, grössere mit `codex:texte` |
| Ausgehend | `fedlex.data.admin.ch`, `www.zh.ch`, `www.notes.zh.ch` (Nachführung), `api.infomaniak.com`, `api.mistral.ai`, `api.anthropic.com`, `api.openai.com` (Fragen mit KI), Websites der Gemeinden (PDF-Vorschau) |
| Zustand | `/health`, `/up` und `/.well-known/eduksx-module.json` |

## Konzept

Eigenschaften, Einbindung bei Gemeinden, Mustersystematik sowie Aufnahme und Pflege der Dokumente:
[docs/KONZEPT-CODEX.md](docs/KONZEPT-CODEX.md). Umsetzungsstand: [docs/PROJEKTSTAND.md](docs/PROJEKTSTAND.md).
Plattformweite Vorgaben stehen in [EduKSX-Architektur](https://github.com/MarkusKeller8200/EduKSX-Architektur).

## Mitmachen

Fehler, Verbesserungen und Ideen bitte über die [Issue-Formulare](../../issues/new/choose) melden.
Wie Meldungen freigegeben, umgesetzt und veröffentlicht werden, steht in [CONTRIBUTING.md](CONTRIBUTING.md) und
[docs/GITHUB-ABLAUF.md](docs/GITHUB-ABLAUF.md). Sicherheitslücken bitte nicht öffentlich melden, sondern wie in
[SECURITY.md](SECURITY.md) beschrieben.

Hinweise für KI-Agenten: [AGENTS.md](AGENTS.md).
