# Betrieb von EduKSX-Codex (#91)

Stand: 28.12.2026. Codex läuft auf dem bestehenden Produktionsserver der Plattform (Entscheid 28.12.2026). Ein eigener Server wird nicht
bestellt. Noch ist dort nichts eingerichtet. Lokaler Betrieb: [README](../README.md).

Server, Proxy mit HTTPS, Zugang, Geheimnisse, Überwachung und Sicherung gehören zum Betrieb der Plattform und stehen im Repository
MarKusSX-Operation ([Plattform §7.3a](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-PLATTFORM.md)).
Hier steht nur, was Codex dafür liefert und verlangt.

## Entscheide

| Punkt | Festlegung | Status |
| --- | --- | --- |
| Server | bestehender Produktionsserver der Plattform in der Schweiz | Erledigt 🟢 |
| TEST | bestehender Testserver der Plattform, nur mit erfundenen Daten; Vorschlag: zuerst dort einrichten | Offen |
| Image | fertig und signiert in der Registry von GitHub (`ghcr.io`), wie bei Glossary und Registry ([#114](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/114)) | Offen |
| Echtbetrieb | erst nach Klärung der Vorabkontrolle ([#8](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/8)) | Offen |

## Was Codex braucht

| Teil | Angabe |
| --- | --- |
| Dienste | `app` (Port 80 im Container), `zeitplan` und PostgreSQL 18; Muster: [`docker/compose.yaml`](../docker/compose.yaml) |
| Adresse | `APP_URL` vor dem ersten Hochladen endgültig setzen: Hochgeladene PDF speichern sie |
| Proxy | setzt `X-Forwarded-Proto` und `X-Forwarded-For` selbst, denn Codex vertraut ihm; Port der Anwendung nie direkt öffnen |
| Angaben | `CODEX_IMPRESSUM_*`, `MAIL_*`; auf TEST `MAIL_MAILER=log` |
| Suchmaschinen | `CODEX_SUCHMASCHINEN=true` nur in der Produktion |
| Zustand | `/up` und `/health`; Verbindungen nach aussen siehe README |

## Was zu sichern ist

- **Datenbank:** mit Wiederherstellung auf einen Zeitpunkt (DB-Standard C2).
- **Volume `storage`:** hochgeladene PDF und der Schlüssel `APP_KEY`. Ohne ihn sind verschlüsselte Angaben verloren.
- Beide Teile gehören zum selben Zeitpunkt. Eine Sicherung der Produktion kommt nicht auf TEST.
- Nach dem Zurückspielen seither gelöschte Konten und Daten nochmals löschen, dann `/health`, Anmeldung, Suche und ein hochgeladenes PDF prüfen.

## Weg in den Betrieb

| Schritt | Status |
| --- | --- |
| Image veröffentlichen und signieren (#114) | Offen |
| Auf dem Testserver einrichten und prüfen | Offen |
| Wiederherstellung einmal proben | Offen |
| Vorabkontrolle klären (#8) | Offen |
| In der Produktion einrichten, mit Freigabe durch Projektverantwortliche:r | Offen |
