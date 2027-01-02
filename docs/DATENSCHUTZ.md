# Datenschutz – EduKSX-Codex

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid).

| Grundlage         | Wert                     |
| ----------------- | ------------------------ |
| Daten             | Personendaten            |
| Schutzbedarf      | öffentlich               |
| Anwendbares Recht | IDG (Kanton Zürich), DSG |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Wegen der Bearbeitung durch ein öffentliches Organ ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären».
> Stand 02.01.2027: Entwürfe der [Folgenabschätzung](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) und der [Einschätzung zur Vorabkontrolle](VORABKONTROLLE.md) liegen vor. Entschieden ist der Start ohne KI und ohne Gemeindekonten, ohne Vorabkontrolle; Prüfung durch eine Fachperson offen.

## 1. Datenfluss

**Status: OFFEN**

Stand der Umsetzung (2026-12-23), Einzelheiten im [Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md):
Konten der Redaktion mit Passkeys (nur öffentlicher Schlüssel und Name des Geräts), Empfänger der Mitteilungen, Einladungen und Korrekturen zu Angaben der Behörden. Die Rechtssammlung
selbst ist öffentlich. Alles liegt in PostgreSQL und im Dateispeicher der Instanz; E-Mail geht über den Dienst in `MAIL_*`.

- Welche Personendaten werden erhoben, von wem, zu welchem Zweck?
- Wo werden sie gespeichert (Server, Region, Anbieter) und wohin fliessen sie (Schnittstellen, Exporte, E-Mail)?
- Skizze oder Tabelle: Quelle → Verarbeitung → Ablage → Empfänger.

## 2. Aufbewahrung und Löschung

**Status: BESCHLOSSEN** 28.12.2026 (Fristen gelten, #79). Noch ausgeschaltet: Projektverantwortliche:r prüft zuerst die Vorschau.

Der tägliche Lauf `codex:loeschfristen` löscht erst, wenn die Administration ihn unter «Betrieb» einschaltet. Bis dahin
zeigt er nur, was er löschen würde. Die Fristen mit * sind dort einstellbar.

| Daten | Frist | Was geschieht | Status |
| --- | --- | --- | --- |
| Gesperrte Konten | 12 Monate nach der Sperre * | Konto, Passkeys, Sitzungen und Zuteilungen gelöscht; im Verlauf «gelöschtes Konto» | Beschlossen, ausgeschaltet |
| Einladungen zu Konten, Links für Passwörter | 30 Tage, 1 Tag | gelöscht | Beschlossen, ausgeschaltet |
| Korrekturen aus «Angaben prüfen» | 12 Monate nach dem Ende der Kampagne * | entschiedene gelöscht, unerledigte bleiben | Beschlossen, ausgeschaltet |
| Adressen in Einladungen «Angaben prüfen» | 12 Monate nach dem Ende der Kampagne * | Adresse entfernt, Status bleibt für die Auswertung | Beschlossen, ausgeschaltet |
| Inhalt alter Lieferungen | 24 Monate * | Inhalt entfernt, Protokoll und Herkunft bleiben (CDX-F-24) | Beschlossen, ausgeschaltet |
| Erledigtes im Eingangskorb | 30 Tage | Eintrag gelöscht; Erlass, Fassung und Datei bleiben | Beschlossen, ausgeschaltet |
| Verlauf zu Konten, Korrekturen, Empfängern | 12 Monate * | gelöscht | Beschlossen, ausgeschaltet |
| Verlauf der Inhalte | 12 Monate * | Name entfernt, die Änderung selbst bleibt nachvollziehbar | Beschlossen, ausgeschaltet |
| Verlauf der Dienstkonten | Zugriffe 12 Monate; Verwaltung 5 Jahre nach dem Ende des Schlüssels oder Dienstkontos, Vorgabe von `eduksx/core` (KONZEPT-ROLLEN §8i DT7) | räumt der Core selbst auf, unabhängig vom Schalter; bis 0.1.0 waren 12 Monate vorgesehen | Im Test |
| Sicherheitsprotokoll, Mail-Protokoll | nach Vorgabe von `eduksx/core` | räumt der Core selbst auf, unabhängig vom Schalter | Erledigt |

Ein PIN verfällt mit dem Ende der Kampagne. Alle Läufe brauchen den Dienst «zeitplan» (`docker/compose.yaml`).

- Aufbewahrungsfrist je Datenart (gesetzliche Grundlage bzw. Archivpflicht).
- Wer löscht wann und wie (automatisch, von Hand)? Wie werden Löschungen nachgewiesen?
- Umgang mit Daten ausgetretener Personen und mit Testdaten.

## 3. Zugriffskonzept

**Status: OFFEN**

Stand der Umsetzung: Rollen `reader`, `editor`, `admin` nach [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), Zuteilung je
Herausgeber, zweiter Faktor für Redaktion und Administration, frische Bestätigung für heikle Schritte, Sperre nach
Fehlversuchen, Sicherheitsprotokoll. Notfallzugriff und regelmässige Kontrolle der Konten sind offen.

- Rollen und Rechte: wer sieht und ändert welche Daten?
- Anmeldung, Mehrfaktor, Protokollierung der Zugriffe.
- Administratorzugänge und Notfallzugriff.

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN**

Stand der Umsetzung: Karten laden Kacheln direkt von `wmts.geo.admin.ch` (swisstopo erhält die IP-Adresse der
Besucher:innen). Die PDF-Vorschau ruft die Website der Gemeinde vom Server ab, ohne Angaben zur Person. «Original und
Nachbau» zeigt die Website der Gemeinde im Rahmen. Schriften liegen auf der eigenen Instanz. Über den MCP-Server (`/mcp`, abschaltbar) fragen KI-Assistenten der Nutzer:innen öffentliche Daten ab;
für deren Anbieter ist die Person verantwortlich, die den Assistenten verwendet. Eingaben werden nicht protokolliert. Hosting: Infomaniak (Schweiz), bestehender Server der Plattform, Entscheid 28.12.2026 (#91), noch nicht eingerichtet. Der E-Mail-Dienst ist noch zu bestimmen.

- Welche externen Dienste (Hosting, E-Mail, Analyse, Bibliotheken mit Netzwerkzugriff) erhalten Daten?
- KI-Dienste: Werden Personendaten an KI-Dienste übermittelt? Wenn ja, mit welcher Rechtsgrundlage und welchem Vertrag
  (Auftragsbearbeitung, Datenstandort, keine Nutzung zum Training)?
- Verträge und Auftragsbearbeitungen sind festgehalten (Ablageort).

Abrufe durch den Server (#41): Die Nachführung fragt `fedlex.data.admin.ch`, `www.zh.ch` und `www.notes.zh.ch` nach
neuen Fassungen. Übertragen werden nur Fundstellen von Bundes- und Kantonsrecht, keine Personendaten. (Status: Im Test)

«Fragen (KI)» (#54): Die Anwendung ruft einen KI-Dienst nur auf, wenn eine Person ihren eigenen Schlüssel hinterlegt hat.
(Status: Im Test)

- Anbieter zur Auswahl: Infomaniak (Schweiz), Mistral (EU), Anthropic und OpenAI (USA). Der Vertrag besteht zwischen der
  Person oder ihrer Stelle und dem Anbieter; die Angaben zu Ort und Aufbewahrung stammen von den Anbietern.
- Übertragen werden Frage, höchstens drei vorangehende Fragen mit Antworten, Name der gewählten Organisation und
  öffentliche Textstellen. E-Mail, Telefon, AHV-Nummer und Namen mit Anrede, Titel oder Funktion weist Codex zurück;
  Textstellen mit solchen Angaben gehen nicht mit. Namen ohne Anrede erkennt die Prüfung nicht.
- Prompt, Antwort und Schlüssel werden weder gespeichert noch protokolliert; im Protokoll stehen Anbieter und Statuscode.
- Der Schlüssel liegt verschlüsselt (`APP_KEY`) im Konto oder in der Sitzung und lässt sich auch bei
  ausgeschalteter Funktion entfernen (Konto). Abschalten: Administration › Betrieb.
- **BESCHLOSSEN 28.12.2026 (#77):** Alle vier Anbieter bleiben zugelassen, auch die in den USA. Eine Stelle kann die Auswahl
  in `config/ki.php` einschränken. Die Vorabkontrolle (#8) ist weiterhin offen.

## 5. Backups und Wiederherstellung

**Status: OFFEN**

Stand der Umsetzung (01.01.2027): Auf test wird die Datenbank laufend und verschlüsselt in der Schweiz gesichert, die Wiederherstellung ist geprobt.
Für die Produktion offen; dort gehört auch das Volume `codex-storage` (PDF und `APP_KEY`) dazu.

- Was wird wie oft gesichert, wo liegen die Sicherungen, wie lange werden sie aufbewahrt?
- Sind Sicherungen verschlüsselt? Wann wurde die Wiederherstellung zuletzt getestet?

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

Stand der Umsetzung: Hinweise unter `/datenschutz`. Auskunft: «Meine Daten» im eigenen Konto und für die Administration
(#44, Status: Im Test). Löschung: Konto sperren, danach nach Frist (#39, ausgeschaltet) oder von Hand.

- Auskunft, Berichtigung, Löschung: Ablauf und zuständige Stelle.
- Information der betroffenen Personen (Datenschutzerklärung bzw. Hinweis in der Anwendung).

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
| 28.12.2026 | Löschfristen (§2) | 12 und 24 Monate gelten; einschalten erst nach Prüfung der Vorschau | #79 |
| 28.12.2026 | KI-Anbieter (§4) | Infomaniak, Mistral, Anthropic und OpenAI bleiben zugelassen | #77 |
| 28.12.2026 | Nachführung (§4) | läuft weiter; Anfrage an den Kanton zum automatischen Abruf | #80 |
| 28.12.2026 | Hosting (§4) | bestehender Server der Plattform bei Infomaniak, Sicherung durch den Betrieb der Plattform | #91 |
| 02.01.2027 | DSFA und Vorabkontrolle | Start in der Produktion ohne «Fragen (KI)» und ohne Gemeindekonten, dafür keine Vorabkontrolle; neu zu beurteilen vor der ersten Gemeinde, vor dem Einschalten der KI und mit dem revidierten IDG | #8, § 10 IDG, § 24 IDV, [VORABKONTROLLE.md](VORABKONTROLLE.md) |
