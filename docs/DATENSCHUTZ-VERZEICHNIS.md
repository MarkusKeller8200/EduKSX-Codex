# Verzeichnis der Bearbeitungen – Modul `codex`

Vorlage aus EduKSX-Architektur ([Modulvorlage](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-MODULVORLAGE.md) 4.3) – kopieren als
`docs/DATENSCHUTZ-VERZEICHNIS.md` im Modul. Grundlage: DB-Standard B7–B9, API-Standard C9. Arbeitshilfe, keine
Rechtsberatung. Nur erfundene Beispiele, keine echten Personen- oder Organisationsnamen.

Stand: 2027-01-02 · Modulversion: 0.1.0 · Verantwortlich (Modul): offen · Geprüft durch Fachperson: **noch nicht geprüft**

## 1. Angaben zum Modul

| Feld | Inhalt |
|---|---|
| Modul (Schlüssel, Marketingname) | `codex`, EduKSX-Codex |
| Betriebsart | zentral |
| Verantwortliche (Datenherrschaft) | Start ohne Gemeinde: die Betreiberin (offen, [VORABKONTROLLE.md](VORABKONTROLLE.md) Stufe 1); danach die Schule bzw. Gemeinde als öffentliches Organ, Plattform als Auftragsbearbeiterin |
| Auftragsbearbeitungsvertrag | offen |
| Anwendbares Recht | IDG ZH / DSG / DSGVO (strengstes gilt, DB B7) |
| Höchste Datenklasse | vertraulich (Konten, PIN); die Rechtssammlung ist öffentlich |
| Folgenabschätzung nötig? | ja für jedes öffentliche Organ, das Codex einsetzt (§ 10 Abs. 1 IDG); [Entwurf](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) liegt vor, Vorabkontrolle: für den Start ohne KI und Gemeindekonten nicht nötig ([Entscheid 02.01.2027](VORABKONTROLLE.md)) |
| Datenort | Schweiz, Server der Plattform bei Infomaniak (Entscheid 28.12.2026, #91); Vertrag offen |

## 2. Bearbeitungen

Eine Zeile je Zweck. Spalten «Tabellen» und «Operationen» werden aus dem Code erzeugt (DB B9, API C9), der Rest von
Hand gepflegt.

| Zweck | Rechtsgrundlage / Auftrag | Betroffene | Datenkategorien (Klassen) | Tabellen | Operationen (`operationId`) | Empfänger (Scopes, Module, Dritte) | Löschfrist |
|---|---|---|---|---|---|---|---|
| Konten für Redaktion und Administration | offen | Redaktion, Administration | Name, E-Mail, Rolle, Passwort und zweiter Faktor (nur geschützt gespeichert), Passkeys (öffentlicher Schlüssel, Name des Geräts) | `users`, `publisher_editors`, `sessions`, `auth_passkeys` | keine (nur Oberfläche) | keine | Vorschlag: 12 Monate nach der Sperre |
| Mitteilungen bei Rechtsänderungen | offen | Verwaltung, Behörden | Rolle, E-Mail; im Versandprotokoll nur ein Hash der Adresse | `change_notification_recipients`, `change_notifications` | `listNotificationRecipients`, `setNotificationRecipients` | Redaktion der Organisation, Dienstkonten mit `codex:change_review_items.*`, E-Mail-Dienst | offen |
| Dokumente aufnehmen | offen | Redaktion; Personen, die in einem Dokument vorkommen | Datei, Name der Datei, Konto | `intake_documents`, Dateiablage, überwachter Ordner (wenn eingerichtet; dort räumt die Gemeinde selbst auf) | keine | Redaktion der Organisation | Vorschlag: 30 Tage nach dem Einordnen |
| Angaben der Behörden prüfen | offen | Behörden, Verwaltung | Adresse der Organisation, PIN (Hash), eingereichte Korrekturen | `data_review_campaigns`, `data_review_invitations`, Korrekturen | keine | Redaktion | PIN bis Ende der Kampagne, sonst Vorschlag 12 Monate danach |
| Auslieferung und Sitzung, auch ohne Konto | offen | Lesende, Redaktion | Sitzung: IP-Adresse, Browser, Zeitpunkt; Webserver: Anfrage mit Suchbegriff, Browser; Angriffserkennung: Inhalt der Anfrage, bei Treffern IP-Adresse | `sessions`, Protokoll des Webservers (am Container zu prüfen), CrowdSec (auf test) | keine | Betrieb der Plattform | Sitzung 2 Stunden ohne Nutzung; Protokolle des Betriebs 30 Tage, Sicherheitsereignisse 1 Jahr; Sicherungen offen |
| Dienstkonten für andere Systeme | offen | verantwortliche Person, Stellvertretung | Konto, Verlauf der Vorgänge und Zugriffe | Tabellen der Dienstkonten | keine (nur Oberfläche) | Administration | Zugriffe 12 Monate, Verwaltung 5 Jahre nach dem Ende |
| Nachvollziehbarkeit und Sicherheit | offen | Redaktion, Administration | Konto, Zeitpunkt, Vorgang | Sicherheitsprotokoll, Spalten `created_by_id`, `updated_by_id` | keine | Administration | offen |
| Fragen mit KI (#54) | freiwillig, eigener Schlüssel | Nutzer:innen | Anbieter, Modell, Produkt-ID, Schlüssel (verschlüsselt); Fragen und Antworten werden nicht gespeichert | `ai_accesses`, Sitzung | keine (nur Oberfläche) | gewählter KI-Anbieter | bis zum Entfernen oder mit dem Konto, sonst Ende der Sitzung |

## 3. Bekanntgaben und Unterauftragnehmer

| Empfänger | Zweck | Daten | Ort | Grundlage / Vertrag |
|---|---|---|---|---|
| swisstopo (geo.admin.ch) | Kartenbild | IP-Adresse der Besucher:innen, direkt vom Browser | Schweiz | öffentlicher Dienst |
| Websites der Gemeinden | «Original neben Nachbau» im Rahmen | IP-Adresse der Besucher:innen, direkt vom Browser | je Gemeinde | Bestimmungen der Gemeinde |
| Infomaniak | Server und verschlüsselte Sicherungen | alle Daten der Instanz | Schweiz | Vertrag offen |
| E-Mail-Dienst | Einladungen, Passwort, Mitteilungen | E-Mail-Adresse, Inhalt der Nachricht | offen | offen |
| Fedlex, Kanton Zürich | neue Fassungen abrufen | keine Personendaten, nur Fundstellen | Schweiz | öffentliche Dienste, Nutzungsbedingungen zu prüfen (CDX-P-01) |
| KI-Anbieter nach Wahl der Person (#54) | Fragen beantworten | Frage, bisheriges Gespräch, öffentliche Textstellen, eigener Schlüssel | Schweiz, EU oder USA | Vertrag der Person mit dem Anbieter |
| EduKSX-Ident | Anmeldung (noch nicht angebunden) | keine | – | – |

## 4. Technische und organisatorische Massnahmen

- Datenklasse je Feld (DB B2), geprüft im Konformitätstest; Rechte je Herausgeber
- Zweiter Faktor für Redaktion und Administration, frische Bestätigung für heikle Schritte
- Sicherheitsprotokoll ohne Klartext von E-Mail-Adressen; Aufbewahrung offen
- PIN nur als Hash gespeichert, Sperre nach fünf Fehlversuchen, Adresse und PIN in getrennten Nachrichten
- Tests nur mit erfundenen Konten (`.example`)
- **Noch nicht umgesetzt:** Löschregister (DB B3), Sicherung des Volumes `storage` (die Datenbank ist auf test gesichert, Wiederherstellung am 01.01.2027 geprobt), Anbindung an EduKSX-Ident

## 5. Rechte der Betroffenen

| Recht | Umsetzung im Modul |
|---|---|
| Auskunft, Datenherausgabe | «Meine Daten» im eigenen Konto, für schriftliche Anfragen unter Administration › Konten (DB B8) |
| Berichtigung | Name im eigenen Konto, E-Mail durch die Administration |
| Löschung | Konto sperren durch die Administration; Löschen nach Frist ist umgesetzt und noch ausgeschaltet |
| Einschränkung | noch nicht umgesetzt (DB B13) |

## 6. Verlauf

- 2026-12-23: angelegt, aus dem Code ausgefüllt.
- 2026-12-23: Passkeys, Mitteilungen, Eingangskorb, Nachführung, «Meine Daten» und Löschfristen ergänzt.
- 2027-01-02: Sitzung und Protokoll der Lesenden, Infomaniak und Datenort ergänzt (#8).
