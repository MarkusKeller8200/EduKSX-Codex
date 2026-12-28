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
| TEST | bestehender Testserver der Plattform, nur mit erfundenen Daten; Codex wird zuerst dort eingerichtet (Entscheid 28.12.2026) | In Arbeit |
| Image | fertig und signiert in der Registry von GitHub (`ghcr.io`), wie bei Glossary und Registry ([#114](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/114)) | In Arbeit |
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

## Image

`ghcr.io/markuskeller8200/eduksx-codex`, nur für amd64. Der Dienst `zeitplan` verwendet dasselbe Image wie `app`.

| Tag | Zeigt auf | Setzt |
| --- | --- | --- |
| `main`, `main-<sha>` | jeden Stand auf `main` mit grüner CI | Workflow `image` |
| `test` | den Stand für den Testserver | Actions › `test-freigeben` (Standard `main`), dazu jede Version |
| `X.Y.Z`, `stable` | die Version, `stable` nur ohne Zusatz wie `-beta.1` | Workflow `image` beim Merge des Versions-PR |

- Die Stufe setzt jede Umgebung selbst mit `APP_STUFE` (`beta` auf Test, `stabil` in der Produktion).
- Nach dem ersten Lauf muss Projektverantwortliche:r das Paket möglicherweise auf öffentlich stellen (Package settings › Change visibility).
  Sonst brauchen die Server eine Anmeldung.
- Signatur prüfen:

```sh
cosign verify ghcr.io/markuskeller8200/eduksx-codex:test \
  --certificate-identity https://github.com/MarkusKeller8200/EduKSX-Codex/.github/workflows/image.yml@refs/heads/main \
  --certificate-oidc-issuer https://token.actions.githubusercontent.com
gh attestation verify oci://ghcr.io/markuskeller8200/eduksx-codex:test --repo MarkusKeller8200/EduKSX-Codex
```

## Was zu sichern ist

- **Datenbank:** mit Wiederherstellung auf einen Zeitpunkt (DB-Standard C2).
- **Volume `storage`:** hochgeladene PDF und der Schlüssel `APP_KEY`. Ohne ihn sind verschlüsselte Angaben verloren.
- Beide Teile gehören zum selben Zeitpunkt. Eine Sicherung der Produktion kommt nicht auf TEST.
- Nach dem Zurückspielen seither gelöschte Konten und Daten nochmals löschen, dann `/health`, Anmeldung, Suche und ein hochgeladenes PDF prüfen.

## Weg in den Betrieb

| Schritt | Status |
| --- | --- |
| Image veröffentlichen und signieren (#114) | In Arbeit |
| Auf dem Testserver einrichten und prüfen | In Arbeit |
| Wiederherstellung einmal proben | Offen |
| Vorabkontrolle klären (#8) | Offen |
| In der Produktion einrichten, mit Freigabe durch Projektverantwortliche:r | Offen |
