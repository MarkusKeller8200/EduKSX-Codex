# Betrieb auf einem Server (#91)

Stand: 28.12.2026. **Vorschlag, noch nie ausgeführt.** Entschieden ist der Anbieter (Infomaniak VPS Lite), bestellt ist nichts.
Die Bestellung und jeden Schritt am Server gibt Projektverantwortliche:r frei. Lokaler Betrieb: [README](../README.md).

## Entscheide

| Punkt | Vorschlag oder Entscheid | Status |
| --- | --- | --- |
| Anbieter | Infomaniak VPS Lite, Linux, Rechenzentrum in der Schweiz (Entscheid 28.12.2026) | Erledigt 🟢 |
| Grösse | 2 vCPU, 4 GB Arbeitsspeicher, 60 GB; lässt sich nur vergrössern, nicht verkleinern | Offen |
| Laufzeit | Der Preis von CHF 7.20 im Monat gilt bei 36 Monaten im Voraus, ohne MWST. Preise kürzerer Laufzeiten im Bestellvorgang ansehen | Offen |
| Verfügbarkeit | VPS Lite hat keine garantierte Verfügbarkeit. Das Ziel der Plattform sind 99,5 % je Monat, als internes Ziel | Offen |
| Image | Workflow veröffentlicht es je Version in der Registry von GitHub (`ghcr.io`), PROD zieht eine feste Version | Offen |
| Sicherung | täglich, verschlüsselt, an einen zweiten Ort; Vorschlag Swiss Backup (1 TB ab CHF 4.18 im Monat) | Offen |
| TEST | eigener Server mit eigenen Daten und Zugängen, damit ein Fehler dort PROD nicht trifft; kostet einen zweiten VPS | Offen |
| Echtbetrieb | erst nach Klärung der Vorabkontrolle (#8) | Offen |

Quellen, abgerufen am 28.12.2026: [VPS Lite](https://www.infomaniak.com/de/hosting/vps-lite),
[Sicherung eines VPS](https://www.infomaniak.com/en/support/faq/2812/backing-up-a-vps-cloud-vps-lite),
[Swiss Backup](https://www.infomaniak.com/en/swiss-backup/prices).

## Was VPS Lite nicht bietet

- **Keine Snapshots:** Die Produktseite schliesst sie aus, die Hilfe nennt sie für beide Angebote. Wir rechnen ohne sie.
- **Keine Sicherung durch Infomaniak:** Sie ist unsere Aufgabe, siehe unten.
- **Port 25 ausgehend gesperrt:** E-Mail geht über einen Mail-Dienst mit Anmeldung (`MAIL_*`, meist Port 587).

## Einrichten

1. Server mit einem unterstützten Linux bestellen, Anmeldung nur mit SSH-Schlüssel, Sicherheitsupdates automatisch.
2. In der Firewall von Infomaniak nur 80 und 443 öffnen, SSH nur für die eigene Adresse.
3. Docker mit Compose installieren und das Repository auf dem Tag der Version auschecken.
4. `docker/.env` anlegen: `CODEX_DB_PASSWORD` und `CODEX_URL` mit der endgültigen Adresse. Hochgeladene PDF speichern die Adresse,
   sie muss also vor dem ersten Hochladen stimmen. In `.env.docker` folgen `CODEX_IMPRESSUM_*` und `MAIL_*`.
5. Einen Proxy mit HTTPS davor setzen, zum Beispiel Caddy, das Zertifikate selbst erneuert. Er leitet auf `127.0.0.1:8080` und setzt
   `X-Forwarded-Proto` und `X-Forwarded-For` selbst, denn Codex vertraut dem Proxy.
6. `docker compose -f docker/compose.yaml up -d --build` starten, bis das Image aus der Registry kommt. Danach `/health` prüfen und das
   erste Konto mit `codex:konto` anlegen.
7. `/up` von ausserhalb jede Minute abfragen lassen.

## Sichern

Zu sichern sind zwei Teile: die Datenbank und das Volume `codex-storage` (hochgeladene PDF und `APP_KEY`). Beide gehören zum selben
Zeitpunkt. [restic](https://restic.net) verschlüsselt vor dem Übertragen und kann über S3 oder SFTP ablegen.

```bash
set -euo pipefail
C="docker compose -f docker/compose.yaml"
$C exec -T db pg_dump -Fc -U codex codex | restic backup --stdin --stdin-filename codex.dump
$C exec -T app tar -C storage/app -cf - . | restic backup --stdin --stdin-filename codex-storage.tar
restic forget --keep-daily 30 --prune
```

- Täglich ausserhalb des Löschlaufs um 03:15 ausführen; ein Fehler muss jemanden erreichen.
- Das Passwort von restic liegt getrennt vom Server und in einer Kopie offline. Ohne Passwort ist die Sicherung wertlos.
- 30 Tage entsprechen der Höchstdauer aus KONZEPT-DATENSICHERUNG (SI14) der Plattform.

## Wiederherstellen

Zuerst auf TEST mit erfundenen Daten proben, dann einmal im Jahr. Eine Sicherung von PROD kommt nicht auf TEST.

1. Leeren Server wie oben einrichten, dieselbe Version von Codex auschecken und nur `db` starten.
2. `restic dump latest codex.dump --path /codex.dump | $C exec -T db pg_restore -U codex -d codex --clean --if-exists`
3. `$C up -d app`, danach
   `restic dump latest codex-storage.tar --path /codex-storage.tar | $C exec -T app tar -C storage/app -xf -` und `$C restart app`.
4. Seit der Sicherung gelöschte Konten und Daten nochmals löschen; `codex:loeschfristen` ausführen, sobald die Fristen eingeschaltet sind.
5. `/health`, Anmeldung, Suche und ein hochgeladenes PDF prüfen. Dauer und Ergebnis hier festhalten.

## Aktualisieren

Vorher sichern, im Wartungsfenster (Sonntag 03:00 bis 05:00) den neuen Tag auschecken und starten. Migrationen laufen beim Start.
Zurück geht es mit dem alten Tag und der Sicherung von vorher.

## Zum Abschluss von #91

| Schritt | Status |
| --- | --- |
| Offene Punkte oben entscheiden | Offen |
| Server bestellen (Projektverantwortliche:r) | Offen |
| Workflow für das Image | Offen |
| Sicherung eingerichtet und Wiederherstellung geprobt | Offen |
