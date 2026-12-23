# EduKSX-Codex – Projektstand

> Stand 2026-12-23 (19:00): Der Prototyp «Rechtssammlung» ist als Anwendung umgesetzt (Meilensteine 0.1.0 bis 0.4.0) und
> liegt als Pull Request #33 zur Prüfung bereit. Als Nächstes folgen Merge, Beta-Test und das erste Release.

## Umgesetzt

| Bereich | Stand | Meilenstein | Issues |
| --- | --- | --- | --- |
| Grundgerüst, Datenmodell, Bestand | bereit zum Test | 0.1.0 | #19, #20, #21 |
| Öffentliche Ansichten, Karte, Nachbau | bereit zum Test | 0.2.0 | #22 bis #27 |
| API, Austausch, Einbindung, Entwicklerseiten | bereit zum Test | 0.3.0 | #28, #29 |
| Anmeldung, Administration, Redaktion, Angaben prüfen | bereit zum Test | 0.4.0 | #30, #31, #32 |

Die Ansichten zeigen dieselben Daten wie der Prototyp; das prüft `tests/Feature/ParitaetTest.php`.

## Offen bzw. geplant

- Muster-Systematik der Gemeinden (CX5 bis CX8) und Text aus PDF automatisch lesen (CX9 bis CX11, eigener Dienst nötig)
- Aufnahme über E-Mail, OneDrive und Dropbox, Einstellung je Gemeinde (CX16)
- Passkeys und Anbindung an EduKSX-Ident, Entra ID und Google (CX2)
- Automatisches Löschen alter Einladungen, Korrekturen und Protokolle (siehe [DATENSCHUTZ.md](DATENSCHUTZ.md) §2)
- Hosting, Registry für das Image, Sicherung und Wiederherstellung
- Von aussen zu prüfen: Vorschau echter PDF der Gemeinden, Kartenkacheln von swisstopo, Versand von E-Mail

## Technik

- **Server:** Laravel 13, PHP 8.5, `eduksx/core`. Seiten in `app/Http/Controllers`, abgeleitete Daten in
  `app/Fachlogik`, Anzeigebereiche in `app/Anzeige` (zwischengespeichert über `App\Support\Bereiche`), Import und Freigabe
  in `app/Pflege`, eigene Sammlung in `app/Sammlung`, PIN und Kampagnen in `app/Angaben`.
- **Oberfläche:** Inertia, React 19, TypeScript und Tailwind 4 in `resources/js`, Einbettung in `resources/embed`.
- **Datenbank:** PostgreSQL in allen Umgebungen, Schema `codex`, SQL in `database/schema`, Bestand in `database/bestand`.
- **Neue Spalte:** immer auch in `app/Support/Datenklassen.php` eintragen, sonst scheitert der Konformitätstest.
- **Rechte:** [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), erzeugt mit `php artisan eduksx:rollen-rechte`.
- **Prüfen:** `composer ci:check` (129 Tests, rund eine Minute)
