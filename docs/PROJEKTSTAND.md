# EduKSX-Codex – Projektstand

> Stand 2026-12-28: Version 0.1.0 ist die erste Version. Sie enthält die ganze Umsetzung nach dem Prototyp «Rechtssammlung» samt
> Aufnahme, Muster und Betrieb, also auch alles, was unter 0.2.0 bis 0.5.0 geplant war. Offenes steht in 0.2.0 und 0.5.0.

## Umgesetzt

| Bereich | Stand | Meilenstein | Issues |
| --- | --- | --- | --- |
| Grundgerüst, Datenmodell, Bestand | in 0.1.0 | 0.1.0 | #19, #20, #21 |
| Öffentliche Ansichten, Karte, Nachbau | in 0.1.0 | 0.1.0 | #22 bis #27 |
| API, Austausch, Einbindung, Entwicklerseiten | in 0.1.0 | 0.1.0 | #28, #29 |
| Anmeldung, Administration, Redaktion, Angaben prüfen | in 0.1.0 | 0.1.0 | #30, #31, #32 |
| Eingangskorb, Text aus PDF, Mustersystematik | in 0.1.0 | 0.1.0 | #34, #35, #36 |
| Nachführung Bund und Kanton, Mitteilungen | in 0.1.0; Abruf gegen Fedlex, ZH-Lex und Gemeinden am 23.12. geprüft; Versand von E-Mail nie echt geprüft | 0.1.0 | #41, #37, #55 |
| Passkeys, Löschfristen, «Meine Daten», MCP-Server | in 0.1.0 | 0.1.0 | #38, #39, #44, #40 |
| Vorschläge der Normenhierarchien, Zuordnung von Hand | in 0.1.0 | 0.1.0 | #42, #43 |
| Suche, Stand je Prüfauftrag | in 0.1.0 | 0.1.0 | #49, #50 |
| Überwachter Ordner, Texte einer ganzen Sammlung | in 0.1.0 | 0.1.0 | #52, #51 |
| Fragen mit KI und eigenem Schlüssel | in 0.1.0, Anbieter nur nachgestellt geprüft | 0.1.0 | #54 |
| Eigene Fehlerseiten | in 0.1.0 | 0.1.0 | #53 |
| Texterkennung für Scans, Auswahl der Schulträger in «Angaben prüfen», dreistellige Mustersystematik, Vorschläge nur für die Redaktion | in 0.1.0 | 0.1.0 | #90, #70, #66, #67 |
| Text aus PDF: Begriffslisten, Tabellen, lose Verweiszahlen, Texterkennung auf Verlangen | in 0.1.0, am Volksschulgesetz noch zu prüfen | 0.1.0 | #81 |
| Lokaler Betrieb: Zeitplan stoppt sauber, `codex:konto` ohne Protokollzeile | in 0.1.0, Stoppen am laufenden Container noch zu prüfen | 0.1.0 | #82 |
| Oberfläche nach KONZEPT-DESIGN der Plattform: Rahmen und Bausteine aus `@eduksx/ui` | in 0.1.0 | 0.1.0 | #93, #94 |
| EduKSX-UI 0.18.0 mit wählbaren Stilen, Blueprint 0.17.0 | in 0.1.0 | 0.1.0 | #102 |

Die Ansichten zeigen dieselben Daten wie der Prototyp; das prüft `tests/Feature/ParitaetTest.php`.

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| Aufnahme über E-Mail sowie direkte Anbindung an OneDrive und Dropbox (#45); über einen abgeglichenen Ordner geht es schon | Zurückgestellt, Entscheid 28.12.2026 |
| Ereignisse an andere Module (#46) | Zurückgestellt, Entscheid 28.12.2026: Die Module fragen Änderungen ab |
| Mustersystematik für politische Gemeinden (#47) | Zurückgestellt, Entscheid 28.12.2026: vorerst nur Schulgemeinden |
| Schreibende API (#48): Prüfaufträge und Relevanz der Pflichtdokumente; mehr ist zurückgestellt | Im Test |
| Anschreiben der 25 Kreissekundarschulen (#99): stellt vorerst EduKSX-Registry vor, Text entworfen | In Arbeit |
| Funktionsadressen von fünf Kreissekundarschulen prüfen (#71) | Offen, wartet auf Freigabe |
| Pflichtkatalog und Mustersystematik mit denselben 59 Dokumenten (#98) | Im Test |
| Anbindung an EduKSX-Ident, Entra ID und Google (CX2, #89) | Zurückgestellt bis zum Echtbetrieb, Entscheid 28.12.2026 |
| Hosting, Registry für das Image, Sicherung und Wiederherstellung (#91): bestehender Produktionsserver der Plattform, entschieden 28.12.2026, siehe [BETRIEB.md](BETRIEB.md); signiertes Image auf ghcr.io (#114), zuerst auf dem Testserver | In Arbeit |
| Lücken aus dem Abgleich mit der Architektur (#3): Archivangebot #108, Endtest #109, Testabdeckung #110, Nachweis ISMS #111, Pflichtseiten #112, Unterschriften #113 | Offen |
| Von aussen zu prüfen: Fedlex, ZH-Lex, swisstopo und PDF der Gemeinden | Erledigt 🟢 (23.12.2026, #55) |
| Von aussen zu prüfen: Versand von E-Mail (#78), KI-Anbieter (#76) | Offen |

## Technik

- **Server:** Laravel 13, PHP 8.5, `eduksx/core`. Seiten in `app/Http/Controllers`, abgeleitete Daten in
  `app/Fachlogik`, Anzeigebereiche in `app/Anzeige` (zwischengespeichert über `App\Support\Bereiche`), Import und Freigabe
  in `app/Pflege`, eigene Sammlung, Eingangskorb und Text aus PDF in `app/Sammlung`, Bundes- und Kantonsrecht in `app/Nachfuehrung`,
  MCP-Werkzeuge in `app/Mcp`, PIN und Kampagnen in `app/Angaben`.
- **Oberfläche:** Inertia, React 19, TypeScript und Tailwind 4 in `resources/js`, Einbettung in `resources/embed`.
  Rahmen in `layouts/app-layout.tsx`, Menü, Pfad und Schnellsuche aus `lib/menu.tsx` und `lib/befehle.tsx`; Bausteine aus
  `@eduksx/ui`, `resources/css/codex.css` enthält nur, was es dort nicht gibt.
- **Datenbank:** PostgreSQL in allen Umgebungen, Schema `codex`, SQL in `database/schema`, Bestand in `database/bestand`.
- **Neue Spalte:** immer auch in `app/Support/Datenklassen.php` eintragen, sonst scheitert der Konformitätstest.
- **Rechte:** [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), erzeugt mit `php artisan eduksx:rollen-rechte`.
- **Prüfen:** `composer ci:check` (243 Tests, davon 2 übersprungen, rund eine Minute)
