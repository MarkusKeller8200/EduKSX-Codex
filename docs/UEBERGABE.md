# Übergabe an einen neuen Chat – EduKSX-Codex

Stand: **2026-12-28** – erste Version 0.1.0 mit der ganzen Umsetzung nach dem Prototyp.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende KONZEPT-*.md.

**Stand Code und CI**

- Die Umsetzung ist seit dem 23.12.2026 mit Pull Request #33 auf `main`.
- «Einstellungen anwenden» läuft seit dem 23.12.2026 mit einem neuen `BLUEPRINT_ADMIN_TOKEN`, `ci` startet. Lokal prüfen:
  `composer ci:check` (243 Tests, davon 2 übersprungen, ohne Tesseract 3), immer auch einmal in einem Lauf: Teilläufe zeigen nicht, wenn ein Test die
  Datenbank für die folgenden leert. Tests mit Datenbank erben darum von `BestandTestCase`.
- Lokaler Betrieb unter Windows: `codex.cmd` (#60) und `codex-aktualisieren.cmd` (#62), siehe README. Immer nur aus einem
  Verzeichnis starten. Compose-Projekt und Container heissen `eduksx-codex`; der erste Start kopiert die Daten der früheren
  Gruppe `codex`. Proben nur mit eigenem `COMPOSE_PROJECT_NAME`, `CODEX_CONTAINER`, `CODEX_IMAGE` und `CODEX_PORT`.
- 0.1.0 ist die erste Version; Tag und Release legt `release.yml` nach dem Merge des Versions-PR an. Weitere nur auf ausdrückliche Freigabe.
  `release.yml` wartet auf `ci` und `image`, damit es zu jeder Version ein Image gibt (#114).
- Neue Versionen von `eduksx/core` schlägt Dependabot als eigenen Pull Request ohne Wartezeit vor (#122). Vor dem Merge Brüche und
  Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` ist seit dem 01.01.2027 auf 0.20.0. Bei jedem Update alle neuen Migrationen der genutzten Bereiche (`security`,
  `service-accounts`, `settings`, `mail`, `history`, `passkeys`) übernehmen, nicht nur die in den Versionshinweisen genannten. Status: Im Test.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #45 bis #47 | 0.5.0 | `triage` | E-Mail und OneDrive, Ereignisse, Muster für politische Gemeinden; alle zurückgestellt, Entscheid 28.12.2026 |
| #71 | 0.5.0 | `triage` | Funktionsadressen der Kreissekundarschulen prüfen |
| #76, #77 | 0.5.0 | `triage` | Fragen mit KI: mit echten Anbietern prüfen; Anbieter festlegen und ins Konzept aufnehmen |
| #78 bis #80 | 0.5.0 | `triage` | E-Mail echt prüfen und Mitteilungen einschalten, Löschfristen, Nutzungsbedingungen von Fedlex und ZH-Lex |
| #98 | 0.5.0 | `_3 Beta-Test` | Pflichtkatalog und Muster mit denselben 59 Dokumenten |
| #48 | 0.5.0 | `_3 Beta-Test` | API: Prüfaufträge lesen und ihren Stand setzen, Relevanz der Pflichtdokumente setzen |
| #108 bis #112 | 0.2.0 | `triage` | Lücken aus #3: Archivangebot, Endtest, Testabdeckung, Nachweis ISMS, Pflichtseiten |
| #114 | 0.2.0 | `_2 in Arbeit` | Image veröffentlichen und signieren, Voraussetzung für #91; freigegeben 28.12.2026 |
| #113 | 0.5.0 | `triage` | Unterschriften über EduKSX-Sign |
| #99 | 0.5.0 | `triage` | Anschreiben an die Kreissekundarschulen, stellt vorerst EduKSX-Registry vor |
| #83, #84 | 0.5.0 | `triage` | #83 vorerst nicht, Entscheid 24.12.2026: Repository aufräumen (`__pycache__`, Renovate, #15 und #18); lokale Umstellung abschliessen, Sicherungen entfernen |
| #89, #91 | 0.5.0 | `triage` | Ident, Entra ID und Google; Hosting, Registry und Sicherung |
| #3 | 0.2.0 | `triage` | Abgleich mit EduKSX-Architektur 0.4.0; Entscheid 28.12.2026: Punkt für Punkt nachprüfen, Lücken als Issues |
| #8, #9 | 0.2.0 | `triage` | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle, Konformität mit dem Blueprint |
| #56 | 0.2.0 | ohne Status-Label | Fremdkomponenten: Änderungen prüfen (automatisch angelegt) |
| #59 | 0.2.0 | `_3 Beta-Test` | Meldung von CodeQL, Weiterleitung umgeschrieben (#106) |
| #104 | 0.2.0 | `triage` | Nachprüfung zu 0.1.0: echter Scan, Zürcher Erlasse, Stoppen des Zeitplans |

Schliessen erst mit abgehakter Testliste.

**Zu entscheiden durch Projektverantwortliche:r**

| Punkt | Vorschlag, so umgesetzt | Status |
| --- | --- | --- |
| Löschfristen (`docs/DATENSCHUTZ.md` §2, #79) | **Entschieden 28.12.2026:** 12 und 24 Monate gelten; einschalten erst, wenn Projektverantwortliche:r die Vorschau geprüft hat | In Arbeit |
| Mitteilungen einschalten (#78) | erst nach Prüfung der Adressen in der Vorschau, ausgeschaltet | Offen |
| Maschinelle Vorschläge der Normenhierarchie öffentlich zeigen | **Entschieden 24.12.2026:** erst nach Bestätigung; umgesetzt mit #67 | Erledigt 🟢 |
| Texterkennung (#90) | **Entschieden 28.12.2026:** Tesseract auf dem eigenen Server bleibt | Erledigt 🟢 |
| Pflichtkatalog um 14 Dokumente ergänzen (#98) | **Entschieden 28.12.2026:** alle 14 aufnehmen, Stufen als Vorschlag | Im Test |
| Fünf reservierte Nummern ohne Dokument (#98): 110.1.1, 120.1.1, 150.1, 300.1.1, 510.1 | **Entschieden 28.12.2026:** ins Muster und in den Pflichtkatalog | Im Test |
| Anschreiben der Kreissekundarschulen (#99) | **Entschieden 28.12.2026:** vorerst EduKSX-Registry vorstellen; Text entworfen, Versand durch Projektverantwortliche:r | In Arbeit |
| Aufnahme per E-Mail (#45), Ereignisse (#46), Muster für politische Gemeinden (#47), Ident, Entra ID und Google (#89) | **Entschieden 28.12.2026:** zurückgestellt | Erledigt 🟢 |
| Schreibende API (#48) | **Entschieden 28.12.2026:** nur Prüfaufträge und Relevanz der Pflichtdokumente | Im Test |
| Nutzungsbedingungen von Fedlex und ZH-Lex (CDX-P-01, #80) | **Entschieden 28.12.2026:** läuft weiter; Anfrage an zhweb@zh.ch entworfen, Projektverantwortliche:r verschickt sie. Die [Nutzungshinweise](https://www.zh.ch/de/nutzungshinweise.html) nehmen Gesetzestexte vom Schutz aus, sagen aber nichts zum automatischen Abruf; Lizenz von Fedlex noch zu klären | In Arbeit |
| Fragen mit KI (#54, #77): Anbieter in den USA zulassen? | **Entschieden 28.12.2026:** alle vier Anbieter bleiben zugelassen | Erledigt 🟢 |
| Fragen mit KI (#54, #77) im Konzept der Architektur nachtragen | eigener Schlüssel je Person statt eines Zugangs der Plattform | Offen |
| Meldung von CodeQL (Stufe mittel, #59) | **Entschieden 28.12.2026:** Code umschreiben statt schliessen, siehe #106 | Im Test |
| Vorabkontrolle (#8) | Entwürfe vom 02.01.2027: [VORABKONTROLLE.md](VORABKONTROLLE.md) und Folgenabschätzung. Vorschlag: Produktion ohne «Fragen (KI)» und ohne Gemeindekonten starten, dann ist nach der Einschätzung keine Vorabkontrolle nötig; Bedingungen V1 bis V11 | Offen |
| Hosting (#91) | **Entschieden 28.12.2026:** bestehender Produktionsserver der Plattform, kein eigener Server; zuerst auf dem Testserver, Produktion mit eigener Freigabe. Image: #114, Einrichtung im Repository für den Betrieb | In Arbeit |

**Hinweise für die Arbeit**

- Erstes Konto: `php artisan codex:konto {email} {name} --rolle=admin`; Konten ohne Zuteilung pflegen alle Sammlungen.
- Tests brauchen die Datenbank `codex_test`; die Tests laden den Bestand einmal je Lauf.
- `extra` (jsonb) überschreibt Spalten in der Anzeige. Wird eine Spalte bearbeitet, den Schlüssel aus `extra` entfernen.
- Adressen hochgeladener PDF sind vollständig gespeichert. Ein Wechsel von `APP_URL` verlangt eine Anpassung der Daten.
- `codex:nachfuehren --trocken` zuerst laufen lassen. Echte Läufe vom 23.12. haben Fedlex, ZH-Lex,
  swisstopo und acht PDF von Gemeinden gelesen: Die Nachführung stimmt, in vier Zürcher Erlassen werden alle Paragrafen
  erkannt (459). Begriffslisten, Tabellen und lose Verweiszahlen liest Codex seit #81 (`app/Sammlung/PdfTabelle.php`), geprüft am
  Leitfaden Rechtssammlung und an nachgestellten Dateien, noch nicht am VSG. Tabellen mit Aufzählungen in den Zellen
  oder versetzten Zeilen bleiben Fliesstext. Beim Anstaltsvertrag KZU in Höri fehlen dem PDF Ziffern: «Mit Texterkennung lesen».
  Der Text von ZH-Lex kommt aus dem PDF und bleibt darum ein Vorschlag.
- «Fragen (KI)»: Code in `app/Ki`, Anbieter in `config/ki.php`. Das Modell bekommt keine Werkzeuge; was kein wörtliches Zitat
  aus ganzen Wörtern einer gefundenen Stelle hat, wird verworfen (`Auskunft::checked`). Restrisiko: Ob die Folgerung zum
  Zitat passt, prüft Codex nicht; ein präparierter Erlass könnte die Formulierung beeinflussen, aber nichts auslösen. Mit echten Anbietern noch nie geprüft.
- Die Suche braucht für hohes Tempo die Erweiterung `pg_trgm`; darf der Datenbankbenutzer sie nicht anlegen, läuft sie
  langsamer, aber richtig.
- Mit `eduksx.mail.environment` läuft der Versand nur über `MAIL_*`; die Tabelle der Mailverbindungen gibt es nicht.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Offene Entscheide

- Auftrag: offene Fragen und Entscheide mit Karten abfragen. Entschieden: #3, #45 bis #48, #59, #77, #79, #80, #89, #90, #91, #98, #99
  (Tabellen oben).
- Abgleich zu #3: Modulvorlage, Stack und Rollen sind erfüllt, ausser den Lücken #108 bis #113. Antwortzeiten im Container ohne Last,
  21 Abrufe je Adresse: p95 höchstens 159 ms (Suche), übrige unter 35 ms; Ziel 300 ms. Unter Last nicht gemessen (#109).
- Hosting: zuerst Infomaniak VPS Lite gewählt, danach der bestehende Produktionsserver der Plattform. Es wird nichts bestellt.
  Anforderungen in [BETRIEB.md](BETRIEB.md); die Einrichtung steht als Issue in MarKusSX-Operation.

### Sitzung 2026-12-28 – Version 0.1.0

- Auftrag: erste Version 0.1.0 erstellen, Issues im Test abhaken und schliessen, geschlossene der Version zuordnen, offene weiterschieben.
- Alle Issues auf `_3 Beta-Test` (auch #102) abgehakt und geschlossen; alle geschlossenen Issues stehen in 0.1.0. #59 und die Issues ohne Version
  (#3, #8, #9, #56) stehen in 0.2.0, ebenso die offenen Pull Requests #15, #18, #57, #58 und #101. Issues in 0.5.0 bleiben dort.
- Abgehakt auf Anweisung, nicht nach einem eigenen Test. Nie am echten System geprüft: E-Mail (#78), KI-Anbieter (#76), Scan, Zürcher
  Erlasse und Stoppen des Zeitplans (#104).
- Meilenstein 0.2.0 heisst neu «Pflege, Datenschutz und Sicherheit», weil sein bisheriger Inhalt in 0.1.0 steckt. 0.3.0 und 0.4.0 sind leer.

### Sitzung 2026-12-28 – Blueprint 0.17.0 und EduKSX-UI 0.18.0

- Auftrag: auf Blueprint 0.17.0 und UI 0.18.0 aktualisieren (#102). Neue Abhängigkeit: Schrift Space Grotesk (OFL-1.1) für die Titel
  in Campus und Bühne, verlangt von EduKSX-UI und KONZEPT-DESIGN DS20.
- Bei jedem Update von `@eduksx/ui` den festen Text von `colorSchemeInitScript()` in `resources/views/app.blade.php` vergleichen.
- Mit axe geprüft: alle Seiten im Menü hell, dunkel und am Handy, fünf Seiten je Stil und im Kontrastmodus, auch Redaktion und
  Administration. Nicht geprüft: Kartenbilder (im Container gesperrt).
- Nicht übernommen: `docker/lokal.sh` (Hinweis der Konformität, lokal gilt weiterhin `codex.cmd`). `renovate.json` und `[renovate]`
  bleiben nach dem Entscheid vom 24.12.2026 zu #83; der Blueprint meldet sie weiterhin.

### Sitzung 2026-12-24, Abend – Offene Punkte aus dem Konzept

- Auftrag: «Gibt es noch etwas aus dem Konzept zum erledigen. Wenn ja mit dem weiter machen». Gelesen als Freigabe für die im Konzept
  entschiedenen bzw. klar beschriebenen Punkte. Umgesetzt: #66, #67, #70, #82, #90 (mit #97 gemergt), danach #81. Neu angelegt: #98, #99.
- Ohne Rückfrage gewählt, zu bestätigen: Tesseract statt eines Dienstes; Führungsdokumente ohne Nummer am Schluss des Sachgebiets;
  die 14 Dokumente stehen im Muster, in den Pflichtkatalog kommen sie erst mit einer Freigabe.
- Texterkennung mit nachgestellten Scans geprüft (rund 1,6 s je Seite). Römische Ziffern und hochgestellte Zahlen werden
  manchmal falsch gelesen, darum der Hinweis zum Vergleichen. Ein echter Scan einer Gemeinde ist noch nicht geprüft.
- Entscheid 24.12.2026 (Kachel): #83 vorerst nicht umsetzen, nichts aufräumen.
- Das Image mit Tesseract baut auf GitHub. Nicht geprüft: das Stoppen des Zeitplans im laufenden Container.

### Sitzung 2026-12-24 – Oberfläche nach den Vorgaben

- Auftrag: «UI muss noch an Vorgaben angepasst werden». Gelesen als: Regeln der Plattform (KONZEPT-DESIGN in EduKSX-Architektur,
  GUIDELINE von EduKSX-UI), Inhalte und Menüpunkte bleiben wie im Prototyp. Umgesetzt: #93 (Rahmen), #94 (Bausteine).
- Abweichungen, zu bestätigen: Der Baum mit Bezirken und Gemeinden ist ein eigener Baustein unter `SideNav`, weil er mehr als drei
  Ebenen, Zähler und eine Suche hat (DS31). Auf Bildschirmen unter 480 px Höhe steht die Fusszeile am Ende der Seite statt fest unten.
- Mit axe geprüft (hell, dunkel, Kontrast, Handy, Tablet), auch Redaktion und Administration. Kartenbilder auf dem lokalen Codex geprüft; die Karte lag über der Fusszeile, behoben.
- Beobachtung für EduKSX-UI: Das Blau der Wortmarke hat auf Weiss 4,46:1 statt 4,5:1 (Logo, von WCAG ausgenommen).

### Sitzung 2026-12-24 – Prüfung der Umsetzung

- Auftrag: Oberfläche, Zugang zum ersten Konto, Konzept, Meilensteine und Issues sowie die Integration von Core prüfen.
- Oberfläche gegen den Prototyp verglichen: 55 von 60 Schulgemeinden zeigten Fehler 500 (#86), die mitgelieferte Schrift
  wurde nicht verwendet (#87). Beides behoben; ein Test ruft jetzt alle Schulgemeinden ab.
- Übergabe und Projektstand mit GitHub abgeglichen (#88), fehlende Issues #89 bis #91 angelegt. #86 bis #88 sind mit #92 gemergt und geschlossen.
- Entscheid 24.12.2026 (Kachel): Das erste Konto erhält weiterhin einen Einmal-Link über `codex.cmd konto`, keine Datei.
- Nicht geprüft: Bereiche hinter der Anmeldung, Handy-Ansicht, Kartenbilder.

### Sitzung 2026-12-24 – Merge, lokaler Betrieb und Abschluss des Threads «EduKSX-Codex nach Prototyp umsetzen»

- Die ganze Umsetzung ist mit #33 auf `main`; «Einstellungen anwenden» und `ci` laufen mit dem erneuerten Token.
- Lokaler Betrieb unter Windows (#60, #62): umgestellt auf die Gruppe `eduksx-codex`, Daten vollständig übernommen.
- Text aus PDF und Nachführung gegen die echten Dienste geprüft (#55), KI-Anbindung wie von aussen geprüft (#54).
- Entscheid 24.12.2026: Offenes als Issue anlegen, dann den Thread schliessen. Angelegt: #76 bis #84 (`triage`, 0.5.0).

### Sitzung 2026-12-24 – Abgleich Chat «Kreissekundarschulen» (06.12.2026)

- Ergebnis des Chats ins Konzept übernommen: §1.1 «Schulträger und Gemeindearten» mit den 25 Kreissekundarschulen (#69).
  Bestand und Hilfe stimmten bereits (25 KSG-S); keine Abweichung zum Code.
- Die Korrektur «25 statt 12 KSG-S» in der Übergabe von EduKSX-Prototyp ist dort mit PR #126 gemergt.
- Offen als Issue (`triage`, 0.5.0): Kampagne «Angaben prüfen» für eine Auswahl, z. B. nur KSG-S (#70); auffällige
  Funktionsadressen von fünf Kreissekundarschulen (#71). Zweck des Anschreibens noch festzulegen (#70).

### Sitzung 2026-12-23, Abend – Aufnahme, Muster und Betrieb

- Auftrag: bis 24.12., 04:00 selbständig weiterarbeiten und alles selbst entscheiden. Umgesetzt: #34 bis #44.
- Zweite Durchsicht des Codes: Dateien mit mehrdeutigem Namen warten im Eingangskorb, statt das Hochladen abzubrechen (#34);
  künftige Nachträge des Kantons werden erst ab ihrem Publikationsdatum vorgeschlagen (#41).
- Abgleich mit dem Pflichtenheft: Es fehlten die Suche auf der Oberfläche (CDX-F-07) und die fünf Zustände je Prüfauftrag
  (CDX-F-28); beides ergänzt (#49, #50). Dazu der überwachte Ordner (#52) und das Auslesen einer ganzen Sammlung (#51).
- Auftrag vom 23.12., 21:00: KI-Anbindung über die API eines Anbieters, jede Person mit eigenem Schlüssel; umgesetzt als
  «Fragen (KI)» (#54). Danach Befunde aus dem ersten Lauf gegen die echten Dienste behoben (#55).
- Prüfung der KI-Anbindung wie von aussen: Ein abgelehnter Schlüssel blieb kurz im Klartext in der Sitzung, ungeprüfter Text
  kam über «offen» auf die Seite, Zitate durften mitten im Wort beginnen («zulässig» aus «unzulässig»), ein Abbruch löste
  noch einen Aufruf aus, bei ausgeschalteter Funktion liess sich der Schlüssel nicht entfernen. Alles behoben und getestet.
- Letzte Prüfrunde vom 23.12.: Redaktion mit jeder Rolle im Browser durchgespielt, Update vom ersten Docker-Stand mit eigenen
  Daten ohne Verlust geprüft, Grenzen für PDF und ZIP, eigene Fehlerseiten (#53). In #45 bis #48 steht, welche Angaben fehlen.
- Durchsicht aller Seiten mit axe (WCAG 2.1 AA), hell und dunkel, PC und Handy: Tabellen mit der Tastatur erreichbar,
  Farben im dunklen Modus, kein seitliches Überlaufen, Dialoge wieder in der Mitte.
- Suche mit 11 000 Fassungen gemessen und beschleunigt; Lieferung mit 10 000 Einträgen in 13 s geprüft (CDX-NF-08).

### Sitzung 2026-12-23 – Umsetzung nach Prototyp

- Meilensteine 0.1.0 bis 0.4.0 umgesetzt (#19 bis #32), Blueprint 0.16.0 übernommen, Image und Compose vorbereitet.
- Vor dem Release offen: Beta-Test durch Projektverantwortliche:r, Datenschutzpunkte in [DATENSCHUTZ.md](DATENSCHUTZ.md).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- **2026-12-24, Kacheln:** Mustersystematik mit dreistelligen Nummern (CX21, #66); maschinelle Vorschläge der Normenhierarchie öffentlich
  erst nach Bestätigung (CX22, #67). Entscheide des Prototyps als CX17 bis CX30 in KONZEPT-CODEX.md (#68).
- **2026-12-23, Auftrag Projektverantwortliche:r:** Codex vollständig nach dem Prototyp umsetzen, Aufbau wie Glossary.
- **2026-12-23, Auftrag Projektverantwortliche:r:** KI nur mit dem eigenen Schlüssel der Nutzer:innen, kein Schlüssel der Plattform.
- **2026-12-23, ohne Rückfrage entschieden (Auftrag vom 23.12., 19:06), noch zu bestätigen:**
  - Passkeys ergänzen die Authenticator-App, sie ersetzen sie nicht; höchstens zehn je Konto.
  - Aus PDF gelesener Text wird erst nach einer Freigabe öffentlich und bleibt gekennzeichnet.
  - Der Eingangskorb legt Dokumente als Entwurf ab; sofort publiziert wird nur, wenn die Sammlung es so einstellt.
  - Die Mustersystematik gilt nur für Schulgemeinden und heisst «Vorschlag, zu prüfen».
  - Mitteilungen und Löschfristen sind ausgeschaltet, bis Adressen und Fristen bestätigt sind.
  - Die Nachführung ist eingeschaltet, legt aber nur Entwürfe an; der MCP-Server ist eingeschaltet, liest nur Öffentliches.
  - Übernommene Vorschläge der Normenhierarchie laufen über Entwurf und Freigabe, Ablehnen wirkt sofort und ist umkehrbar.
  - Der überwachte Ordner ergänzt die Wege aus CX16: Codex sieht nur den Ordner, braucht keine Zugangsdaten und löscht nichts.
  - Die schreibende API (#48) bleibt zurückgestellt: kein Abnehmer, mehr Angriffsfläche. Die Muster für politische Gemeinden
    (#47) brauchen einen fachlichen Vorschlag, die Ereignisse (#46) zuerst eine Erweiterung in `eduksx/core`.
  - «Fragen (KI)» geht auch ohne Konto; der Schlüssel gilt dann nur für die Sitzung. Codex speichert keine Fragen.
  - Eine Zuordnung von Hand in Matrix und Pflichtkatalog geht dem Suchmuster vor.
- **2026-12-23, bei der Umsetzung gewählt, noch zu bestätigen:** PostgreSQL in allen Umgebungen (kein SQLite);
  Lieferungen über die API werden immer Entwürfe; PIN aus 4 Zeichen Kennung und 8 geheimen Zeichen, Sperre nach fünf
  Fehlversuchen, Adresse und PIN nie in derselben Nachricht.
