# EduKSX-Codex – Projektstand

> Stand 2026-12-24: Der Prototyp «Rechtssammlung» ist als Anwendung umgesetzt (Meilensteine 0.1.0 bis 0.4.0), dazu
> Aufnahme, Muster und Betrieb (0.5.0). Alles ist seit dem 23.12.2026 auf `main` (#33). Als Nächstes folgen Beta-Test und das erste Release.

## Umgesetzt

| Bereich | Stand | Meilenstein | Issues |
| --- | --- | --- | --- |
| Grundgerüst, Datenmodell, Bestand | bereit zum Test | 0.1.0 | #19, #20, #21 |
| Öffentliche Ansichten, Karte, Nachbau | bereit zum Test | 0.2.0 | #22 bis #27 |
| API, Austausch, Einbindung, Entwicklerseiten | bereit zum Test | 0.3.0 | #28, #29 |
| Anmeldung, Administration, Redaktion, Angaben prüfen | bereit zum Test | 0.4.0 | #30, #31, #32 |
| Eingangskorb, Text aus PDF, Mustersystematik | bereit zum Test | 0.5.0 | #34, #35, #36 |
| Nachführung Bund und Kanton, Mitteilungen | bereit zum Test; Abruf gegen Fedlex, ZH-Lex und Gemeinden am 23.12. geprüft; Versand von E-Mail nie echt geprüft | 0.5.0 | #41, #37, #55 |
| Passkeys, Löschfristen, «Meine Daten», MCP-Server | bereit zum Test | 0.5.0 | #38, #39, #44, #40 |
| Vorschläge der Normenhierarchien, Zuordnung von Hand | bereit zum Test | 0.5.0 | #42, #43 |
| Suche, Stand je Prüfauftrag | bereit zum Test | 0.5.0 | #49, #50 |
| Überwachter Ordner, Texte einer ganzen Sammlung | bereit zum Test | 0.5.0 | #52, #51 |
| Fragen mit KI und eigenem Schlüssel | bereit zum Test, Anbieter nur nachgestellt geprüft | 0.5.0 | #54 |
| Eigene Fehlerseiten | bereit zum Test | 0.5.0 | #53 |
| Texterkennung für Scans, Auswahl der Schulträger in «Angaben prüfen», dreistellige Mustersystematik, Vorschläge nur für die Redaktion | bereit zum Test | 0.5.0 | #90, #70, #66, #67 |
| Text aus PDF: Begriffslisten, Tabellen, lose Verweiszahlen, Texterkennung auf Verlangen | bereit zum Test, am Volksschulgesetz noch zu prüfen | 0.5.0 | #81 |
| Lokaler Betrieb: Zeitplan stoppt sauber, `codex:konto` ohne Protokollzeile | bereit zum Test, Stoppen am laufenden Container noch zu prüfen | 0.5.0 | #82 |
| Oberfläche nach KONZEPT-DESIGN der Plattform: Rahmen und Bausteine aus `@eduksx/ui` | bereit zum Test | 0.5.0 | #93, #94 |
| EduKSX-UI 0.18.0 mit wählbaren Stilen, Blueprint 0.17.0 | bereit zum Test | 0.5.0 | #102 |

Die Ansichten zeigen dieselben Daten wie der Prototyp; das prüft `tests/Feature/ParitaetTest.php`.

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| Aufnahme über E-Mail sowie direkte Anbindung an OneDrive und Dropbox (#45); über einen abgeglichenen Ordner geht es schon | Offen, wartet auf Freigabe |
| Ereignisse an andere Module (#46) | Offen, zuerst in `eduksx/core` |
| Mustersystematik für politische Gemeinden (#47) | Offen, fachlicher Vorschlag fehlt |
| Schreibende API für einzelne Datensätze (#48) | Offen, Bedarf zu klären |
| Anschreiben der 25 Kreissekundarschulen: Zweck und Text (#99); die Auswahl in der Kampagne ist umgesetzt | Offen, zu entscheiden |
| Funktionsadressen von fünf Kreissekundarschulen prüfen (#71) | Offen, wartet auf Freigabe |
| Die 14 ergänzten Dokumente in den Pflichtkatalog übernehmen (#66): `database/data/pflichtkatalog-ergaenzung.json` unter Redaktion › Import und Export einlesen und freigeben (#98) | Offen |
| Anbindung an EduKSX-Ident, Entra ID und Google (CX2, #89) | Offen |
| Hosting, Registry für das Image, Sicherung und Wiederherstellung (#91) | Offen |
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
- **Prüfen:** `composer ci:check` (228 Tests, davon 2 übersprungen, rund eine Minute)
