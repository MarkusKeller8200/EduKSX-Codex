# Changelog – EduKSX-Codex

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Geändert

- **Blueprint 0.11.0 übernommen (#11):** Skripte und Workflow auf den finalen Stand gebracht (u. a. Prüfsummen der
  Blueprint-Dateien in `.github/blueprint/DATEIEN`, Schema-Prüfung der Konfiguration, Updates nur aus Releases);
  Renovate für das interne Paket `eduksx/core` (`renovate.json`); `docs/GITHUB-ABLAUF.md` nach Vorlage nachgeführt.
- **Blueprint 0.11.0-beta.1 übernommen (#6):** Laufzeitdateien und Workflows auf den Stand von my-github-blueprint
  gebracht (u. a. Release-Regel, Status-Labels beim Schliessen, Konformität, Einstellungen per Workflow, Pages-Seite
  in `site/`); neue Pflichtdokumente (LICENSE AGPL-3.0-or-later, CODE_OF_CONDUCT, CLAUDE.md, Übergabe und
  Projektstand, Datenschutz, Lizenzübersicht); Start-Checkliste in `.github/blueprint.toml` nachgetragen;
  Beispielwerte fürs Deployment auskommentiert; alte Kopien der Einrichtungswerkzeuge entfernt.

### Hinzugefügt

- **Konzept Codex (#4):** `docs/KONZEPT-CODEX.md` mit CX1–CX16 (Öffentlichkeit, Anmeldung, Einbindung bei Gemeinden,
  eigenes CSS, Mustersystematik, Aufnahme und Pflege der Dokumente), aus EduKSX-Architektur hierher verschoben.
