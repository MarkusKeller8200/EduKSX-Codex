# Changelog – EduKSX-Codex

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- **Pflichtkatalog und Mustersystematik mit denselben 59 Dokumenten (#98):** Im Pflichtkatalog stehen 19 weitere Dokumente, zum Beispiel
  Schulzahnpflege, Musikschule und Schulweg. Das Muster hat fünf neue Einträge: 110.1.1, 120.1.1, 150.1, 300.1.1 und 510.1. Pflichtstufen und
  Typen sind Vorschläge und fachlich zu prüfen. Was die Redaktion schon erfasst hat, bleibt. **Vor dem Update:** eine Migration.
- **API: Prüfaufträge und Relevanz der Pflichtdokumente (#48):** Ein Dienstkonto kann Prüfaufträge lesen, ihren Stand setzen und je Organisation
  «keine Relevanz» mit Grund festhalten. Neu ist das Recht `codex:mandatory_document_assessments.write`; `codex:change_review_items.read` und
  `codex:change_review_items.write` gelten jetzt auch für Prüfaufträge.

- **Unterlagen zur Vorabkontrolle (#8):** Folgenabschätzung als Entwurf ausgefüllt, neu `docs/VORABKONTROLLE.md` mit Einschätzung, Entwurf der
  Mitteilung und Bedingungen vor dem Start in der Produktion. Entschieden: Start ohne KI und ohne Gemeindekonten. Prüfung durch eine Fachperson offen.

- **Fertiges Image auf ghcr.io (#114):** Jeder Stand auf `main` mit grüner CI kommt als signiertes Image mit Herkunftsnachweis in die
  Registry von GitHub. Eine Version setzt die Tags für Test und Produktion, `test-freigeben` nur den Tag für Test. Tag und Release
  entstehen erst, wenn das Image veröffentlicht ist.

### Geändert

- **`eduksx/core` auf 0.20.0 (bisher 0.12.0-beta.11):** Nach 10 falschen Passwörtern in 15 Minuten nimmt die Anmeldung für dieses Konto 15
  Minuten lang kein Passwort an, egal von welcher Adresse. Eine frische Bestätigung gilt nur noch für das Konto, das sie abgegeben hat.
  **Vor dem Update:** fünf Migrationen.
- **Verlauf der Dienstkonten:** Das Löschen übernimmt der Core mit eigenen Fristen: Zugriffe nach 12 Monaten, Einträge zur Verwaltung 5 Jahre
  nach dem Ende des Schlüssels oder Dienstkontos (KONZEPT-ROLLEN §8i DT7). `codex:loeschfristen` lässt diesen Verlauf darum aus.
- **Weiterleitung alter Prototyp-Adressen (#59):** Sie läuft über den Verlauf des Browsers und kann damit nur auf Codex selbst
  führen. Die Links funktionieren wie bisher.

### Sicherheit

- `vite-plus` 1.12.0 samt Vite-Alias behebt Sicherheitsmeldungen im Werkzeug für das Bauen der Oberfläche.
- `egulias/email-validator` 4.0.7 behebt zwei Sicherheitsmeldungen: eingeschleuste SMTP-Befehle und hohe Rechenlast durch präparierte Adressen.

## [0.1.0] – 2026-12-28

### In Kürze

- Codex zeigt die Rechtssammlungen der Zürcher Gemeinden und Schulgemeinden an einem Ort.
- Alle können Erlasse suchen, lesen und vergleichen. Dafür braucht es kein Konto.
- Gemeinden und Schulen pflegen ihre Sammlung nach der Anmeldung selbst.
- E-Mails an Gemeinden und das automatische Löschen sind noch ausgeschaltet.

### Neu

- **Texterkennung für gescannte PDF (#90):** «Text aus PDF» und `codex:texte` lesen auch Scans, mit Tesseract auf dem eigenen
  Server. Das Ergebnis bleibt ein Entwurf bis zur Freigabe und trägt den Hinweis, es Wort für Wort zu vergleichen.
- **«Angaben prüfen» für eine Auswahl (#70):** Eine Kampagne lässt sich auf Gemeindearten und Bezirke einschränken, z. B. auf die
  25 Kreissekundarschulen; die Redaktion sieht vor dem Anlegen, wie viele Schulträger es sind.

### Geändert

- **Oberfläche mit EduKSX-UI 0.18.0 (#102):** Unter «Erscheinungsbild» gibt es vier Stile (Klassisch, Campus, Bühne, Clay) und
  passende Modul-Symbole; Klassisch bleibt die Vorgabe. Oben links steht das Symbol des Codex. Die eingeklappte Seitenleiste zeigt
  je Hauptmenü ein Symbol mit Kurzwort. In der Fusszeile stehen die Links in der Reihenfolge der Plattform.
- **Blueprint 0.17.0 übernommen (#102):** Skripte und Workflows aktualisiert, fünf gemeinsame Skills für KI-Agenten aus
  EduKSX-Registry.
- **Text aus PDF (#81):** Begriffslisten in zwei Spalten werden zur Aufzählung «Begriff: Erklärung», einfache Tabellen bleiben
  Tabellen, lose Verweiszahlen werden Fussnoten. Fehlen im Text eines PDF Ziffern, kann die Redaktion es mit Texterkennung lesen.
- **Mustersystematik mit dreistelligen Nummern (#66):** «120.1 Personalverordnung» statt «1.09», gegliedert nach Gruppen.
  Führungsdokumente stehen ohne Nummer am Schluss, 14 Dokumente aus der Ergänzung sind neu. Zuordnungen der Gemeinden bleiben.
- **Vorschläge der Normenhierarchie nur noch für die Redaktion (#67):** Öffentliche Seiten, Daten und Schnittstellen zeigen eine
  maschinell gefundene Verbindung erst, wenn die Redaktion sie bestätigt hat. Die Schnittstelle dafür verlangt ein Dienstkonto.
- **Oberfläche nach den Vorgaben der Plattform (#93, #94):** Kopfzeile mit Schnellsuche (Ctrl K oder `/`), Breite, Ausrichtung,
  Vollbild, Farbschema, Kontrast, Erscheinungsbild und Menü der angemeldeten Person. Menü mit Symbolen in einer Seitenleiste, die sich einklappen
  lässt und auf dem Handy als Fenster aufgeht; Bezirke und Gemeinden stehen darunter. Pfad über jeder Seite, Fusszeile immer
  sichtbar, Hinweis bei einer neuen Version. Knöpfe, Hinweise, Kennzeichen, Dialoge und Rückfragen kommen aus `@eduksx/ui`.
- **Konzept zusammengeführt (#68):** `docs/KONZEPT-CODEX.md` enthält jetzt auch Entscheide, Anforderungen und Prüfpunkte aus dem
  Prototyp; neu `docs/KONZEPT-NUMMERIERUNG.md` für die Nummern der Mustersystematik.
- **Nachführung nach dem ersten echten Lauf verbessert (#55):** Die heute gültige Fassung wird auch erkannt, wenn schon eine
  künftige bekannt ist; eine Fassung gilt am Stichtag von selbst als ersetzt. Randtitel der Zürcher Gesetzessammlung
  werden Titel der Paragrafen, Inhaltsverzeichnisse in PDF hinterlassen keine leeren Artikel.
- **Bedienung und Sicherheit nachgebessert (#22, #30):** Breite Tabellen sind mit der Tastatur erreichbar, Fehlerfarben im
  dunklen Modus gut lesbar, keine Seite läuft auf dem Handy über den Rand. «Passwort vergessen» verrät auch über die
  Antwortzeit nicht, ob es ein Konto gibt; die PDF-Vorschau prüft auch IPv6-Adressen und Weiterleitungen.
- **Grenzen für grosse Dateien (#34, #35, #52):** Sehr grosse oder präparierte PDF und ZIP werden nach festen Grenzen
  abgebrochen statt den Server auszulasten; eine Datei, an der die Verarbeitung scheitert, hält den überwachten Ordner nicht auf.
- **Suche schneller bei vielen Fassungen (#28):** Index für Wortteile und Lesen in der Reihenfolge der Ausgabe; mit 11 000
  Fassungen 0,1 bis 0,3 s statt rund 2 s, bei langen Wörtern ohne Treffer bis 1,7 s.
- **Blueprint 0.16.0 übernommen:** Skripte und Workflows aktualisiert, tägliche Prüfung der Abhängigkeiten, Skill
  `github-ablauf`, Dependabot für Composer, npm und Docker.
- **Blueprint 0.11.0 übernommen (#11):** Skripte und Workflow auf den finalen Stand gebracht (u. a. Prüfsummen der
  Blueprint-Dateien in `.github/blueprint/DATEIEN`, Schema-Prüfung der Konfiguration, Updates nur aus Releases);
  Renovate für das interne Paket `eduksx/core` (`renovate.json`); `docs/GITHUB-ABLAUF.md` nach Vorlage nachgeführt.
- **Blueprint 0.11.0-beta.1 übernommen (#6):** Laufzeitdateien und Workflows auf den Stand von my-github-blueprint
  gebracht (u. a. Release-Regel, Status-Labels beim Schliessen, Konformität, Einstellungen per Workflow, Pages-Seite
  in `site/`); neue Pflichtdokumente (LICENSE AGPL-3.0-or-later, CODE_OF_CONDUCT, CLAUDE.md, Übergabe und
  Projektstand, Datenschutz, Lizenzübersicht); Start-Checkliste in `.github/blueprint.toml` nachgetragen;
  Beispielwerte fürs Deployment auskommentiert; alte Kopien der Einrichtungswerkzeuge entfernt.

### Behoben

- **Lokaler Betrieb (#82):** Der Zeitplan stoppt sofort statt nach zehn Sekunden, und `codex:konto` zeigt nur noch Meldung und Link.
- **Karte der Schulstandorte (#93):** Die Karte liegt beim Scrollen nicht mehr über der Fusszeile und der Kopfzeile.
- **Schulgemeinden ohne erfasste Rechtssammlung (#86):** Ihre Seiten zeigten «Fehler 500», jetzt erscheint der Steckbrief.
- **Schrift (#87):** Die mitgelieferte Schrift Inter wird verwendet, auch wenn sie auf dem Gerät nicht installiert ist.

### Hinzugefügt

- **Aktualisieren unter Windows (#62):** `codex-aktualisieren.cmd` holt den neuesten Stand, baut Codex neu und ersetzt den
  laufenden Container. Eigene Änderungen werden nie überschrieben. Gruppe und Container heissen in Docker jetzt
  `eduksx-codex`; die Daten der früheren Gruppe «codex» werden beim ersten Start kopiert, die alten Volumes bleiben stehen.
- **Start unter Windows (#60):** `codex.cmd` baut Codex aus dem Quellcode und startet es im lokalen Docker, mit einem Aufruf
  oder Doppelklick. Bestehende Daten und das Passwort der Datenbank bleiben erhalten.
- **Fragen mit KI (#54):** Fragen zum Schulrecht in eigenen Worten stellen. Codex sucht die Textstellen, ein KI-Modell
  formuliert die Antwort; gezeigt wird nur, was ein geprüftes wörtliches Zitat hat. Jede Person verwendet den eigenen
  Schlüssel bei Infomaniak, Mistral, Anthropic oder OpenAI. Fragen werden nicht gespeichert; abschaltbar unter
  Administration › Betrieb.
- **Eigene Fehlerseiten (#53):** «Kein Zugriff», «Seite nicht gefunden» und Serverfehler auf Deutsch, mit Links und
  Fehlernummer; läuft ein Formular ab, bleiben die Eingaben stehen.
- **Suche (#49):** eigene Seite für die Suche in Titeln und Texten, mit Filter nach Ebene, Organisation, Thema und Stichtag.
  Eine Fundstelle wie «LS 412.100 § 28» führt direkt zur Bestimmung.
- **Stand je Prüfauftrag (#50):** offen, keine Anpassung nötig, Anpassung nötig, angepasst oder nicht relevant, dazu eine
  Bemerkung; sichtbar nur für die Redaktion.
- **Überwachter Ordner (#52):** Dokumente aus einem Ordner je Sammlung kommen von selbst in den Eingangskorb, auch wenn der
  Ordner mit OneDrive oder Dropbox abgeglichen ist.
- **Texte einer ganzen Sammlung (#51):** `codex:texte` liest für die Ersterfassung alle PDF einer Sammlung, als Entwurf.
- **Grundgerüst und Bestand (#19, #20, #21):** Laravel 13 mit PHP 8.5, Inertia, React und PostgreSQL; Datenmodell im
  Schema `codex` und Übernahme des Bestands aus dem Prototyp mit `php artisan codex:bestand`.
- **Öffentliche Ansichten (#22 bis #27):** alle Ansichten des Prototyps, darunter Übersicht, Rechtssammlungen,
  Rechtsgrundlagen, Normenhierarchien, Textfassungen, Rechtsänderungen, Elternwegweiser, Praxisthemen, Karten,
  Struktur-Matrix, Pflichtkatalog, Leitfaden sowie Einbettung und Nachbau.
- **Schnittstelle (#28, #29):** öffentliche API `/api/v1` mit OpenAPI-Beschreibung, Lieferungen über Dienstkonten als
  Entwurf, Austausch als JSON, CSV und Excel.
- **Anmeldung und Administration (#30):** Konten mit zweitem Faktor, Dienstkonten und Sicherheitsprotokoll.
- **Passkeys (#38):** Anmelden ohne Passwort mit Fingerabdruck, Gesicht oder PIN des Geräts; einrichten und entfernen im
  eigenen Konto. Die Authenticator-App bleibt als zweiter Weg Pflicht.
- **Text aus PDF (#35):** Codex liest den Text eines Erlasses mit Gliederung, Absätzen und Fussnoten aus dem PDF. Er wird
  neben dem PDF geprüft und erst nach der Freigabe öffentlich, mit Hinweis auf die massgebende Originalfassung. Neue Seite
  je kommunalem Dokument mit Fassungen und Unterschied zur Fassung davor.
- **Eingangskorb je Sammlung (#34):** PDF, dazu Markdown gleichen Namens, oder ZIP ablegen. Codex erkennt Nummer, Titel, Daten, erlassendes Organ und passende Rubrik, verwirft Doppelte und ordnet genau Benanntes direkt ein, als Entwurf oder auf Wunsch sofort publiziert. Alles andere wartet mit Vorschlag auf Bestätigung; Entwürfe lassen sich gesammelt publizieren und Einordnungen zurücknehmen.
- **Bundes- und Kantonsrecht nachführen (#41):** Codex sucht wöchentlich bei Fedlex und ZH-Lex nach neuen Fassungen
  (`php artisan codex:nachfuehren`, abschaltbar unter Administration › Betrieb) und legt sie als Entwurf ab. Unter
  Redaktion › Bundes- und Kantonsrecht stehen die Änderungen gegenüber der geltenden Fassung; mit der Freigabe werden
  Fassungskette, Unterschiede und Prüfaufträge der Gemeinden nachgeführt.
- **Vorschläge der Normenhierarchien (#42):** Aus den Texten erkannte Verbindungen lassen sich auf der Seite des Themas
  als Entwurf übernehmen, ablehnen und zurückholen.
- **Zuordnung von Hand (#43):** Wer eine Sammlung pflegt, ordnet Dokumente in der Struktur-Matrix und im Pflichtkatalog
  selbst zu, wenn das Suchmuster sie nicht erkennt.
- **Link auf einzelne Bestimmungen (#23):** Jeder Paragraf und Artikel hat eine eigene Adresse (`…#par-28`, `…#art-12a`);
  Suche, Fundstellen und MCP-Server verweisen direkt darauf.
- **Mitteilungen bei Rechtsänderungen (#37):** Je Adresse eine gesammelte E-Mail an Werktagen, jede Änderung nur einmal.
  Ohne eigene Einstellung geht sie an die Funktionsadresse der Verwaltung. Ab Werk ausgeschaltet; die Vorschau unter
  Administration › Betrieb zeigt, wer was erhielte. Empfänger auch über die API (`…/notification-recipients`).
- **Meine Daten (#44):** Jedes Konto lädt alles, was Codex zu ihm gespeichert hat, als Datei herunter; die Administration
  kann dasselbe für eine schriftliche Anfrage tun. Jeder Abruf steht im Sicherheitsprotokoll.
- **Löschfristen (#39):** Täglicher Lauf für gesperrte Konten, Angaben aus «Angaben prüfen», alte Lieferungen und den
  Verlauf, mit einstellbaren Fristen. Ab Werk ausgeschaltet und mit Probelauf. Neuer Dienst «zeitplan» in Docker Compose.
- **MCP-Server (#40):** KI-Assistenten finden, zitieren und vergleichen Erlasse über `/mcp`, mit sieben lesenden
  Werkzeugen `codex_…` und denselben öffentlichen Daten wie die API. Abschaltbar unter Administration › Betrieb.
- **Mustersystematik (#36):** Vorschlag für Nummer und Name von 40 Dokumenten einer Schulgemeinde. Jede Gemeinde ordnet
  ihre Erlasse zu oder sagt, dass sie ein Dokument nicht hat; Vorschläge aus den Titeln helfen dabei. Öffentliche
  Gegenüberstellung unter `/muster`, Pflege wie bei den anderen gemeinsamen Inhalten.
- **Redaktion (#31):** Import und Freigabe, Pflege der gemeinsamen Inhalte, eigene Sammlung mit Entwurf, Publikation
  und Aufhebung, eigenes CSS mit Prüfung.
- **Angaben prüfen (#32):** Kampagnen mit einmaligem PIN per E-Mail oder Brief, Korrekturen mit Entscheid.
- **Betrieb (#19):** `Dockerfile` und `docker/compose.yaml` mit PostgreSQL, Workflows `ci` und `image`.
- **Konzept Codex (#4):** `docs/KONZEPT-CODEX.md` mit CX1–CX16 (Öffentlichkeit, Anmeldung, Einbindung bei Gemeinden,
  eigenes CSS, Mustersystematik, Aufnahme und Pflege der Dokumente), aus EduKSX-Architektur hierher verschoben.
