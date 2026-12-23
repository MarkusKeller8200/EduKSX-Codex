# Übergabe an einen neuen Chat – EduKSX-Codex

Stand: **2026-12-23 (19:00)** – noch kein Release; die ganze Umsetzung liegt im Pull Request #33 (Entwurf).
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen.

## Start nächster Chat (Übergabe 2026-12-23, 19:00)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende KONZEPT-*.md.

**Stand Code und CI**

- Branch `claude/project-thread-74qie5`, Pull Request #33. `main` enthält die Umsetzung noch nicht.
- Der Workflow `ci` startet erst nach dem Merge: `shivammathur/setup-php` ist in den Actions-Einstellungen noch nicht
  erlaubt. Die Freigabe steht in `.github/blueprint.toml`; «Einstellungen anwenden» setzt sie, sobald sie auf `main` ist.
  Bis dahin lokal prüfen: `composer ci:check` (129 Tests).
- `VERSION` steht auf 0.1.0, ein Release gibt es noch nicht. Nur auf ausdrückliche Freigabe.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #19 bis #21 | 0.1.0 | `_2 in Arbeit` | Grundgerüst, Datenmodell, Bestand |
| #22 bis #27 | 0.2.0 | `_2 in Arbeit` | öffentliche Ansichten |
| #28, #29 | 0.3.0 | `_2 in Arbeit` | API, Entwicklerseiten |
| #30 bis #32 | 0.4.0 | `_2 in Arbeit` | Anmeldung, Redaktion, Angaben prüfen |

Mit dem Merge wechseln sie selbst auf `_3 Beta-Test`. Schliessen erst mit abgehakter Testliste.

**Zu entscheiden durch Projektverantwortliche:r**

- Pull Requests #15 und #18 (Blueprint 0.11.1 und 0.15.0) sind durch Blueprint 0.16.0 in #33 überholt und können zu.
- `.github/blueprint/__pycache__` ist eingecheckt, obwohl es nur erzeugte Dateien enthält; ebenfalls erst nach Rückfrage löschen.
- `renovate.json` und der Abschnitt `[renovate]` werden nicht mehr gebraucht; gelöscht wird nur nach Rückfrage.

**Hinweise für die Arbeit**

- Erstes Konto: `php artisan codex:konto {email} {name} --rolle=admin`; Konten ohne Zuteilung pflegen alle Sammlungen.
- Tests brauchen die Datenbank `codex_test`; die Tests laden den Bestand einmal je Lauf.
- `extra` (jsonb) überschreibt Spalten in der Anzeige. Wird eine Spalte bearbeitet, den Schlüssel aus `extra` entfernen.
- Adressen hochgeladener PDF sind vollständig gespeichert. Ein Wechsel von `APP_URL` verlangt eine Anpassung der Daten.
- Mit `eduksx.mail.environment` läuft der Versand nur über `MAIL_*`; die Tabelle der Mailverbindungen gibt es nicht.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-23 – Umsetzung nach Prototyp

- Meilensteine 0.1.0 bis 0.4.0 umgesetzt (#19 bis #32), Blueprint 0.16.0 übernommen, Image und Compose vorbereitet.
- Vor dem Release offen: Beta-Test durch Projektverantwortliche:r, Datenschutzpunkte in [DATENSCHUTZ.md](DATENSCHUTZ.md).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- **2026-12-23, Auftrag Projektverantwortliche:r:** Codex vollständig nach dem Prototyp umsetzen, Aufbau wie Glossary.
- **2026-12-23, bei der Umsetzung gewählt, noch zu bestätigen:** PostgreSQL in allen Umgebungen (kein SQLite);
  Lieferungen über die API werden immer Entwürfe; PIN aus 4 Zeichen Kennung und 8 geheimen Zeichen, Sperre nach fünf
  Fehlversuchen, Adresse und PIN nie in derselben Nachricht.
