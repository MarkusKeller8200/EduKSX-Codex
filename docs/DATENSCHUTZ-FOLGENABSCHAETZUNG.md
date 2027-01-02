# Datenschutz-Folgenabschätzung – Modul `codex`

Vorlage aus EduKSX-Architektur ([Modulvorlage](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-MODULVORLAGE.md) 4.3) – kopieren als
`docs/DATENSCHUTZ-FOLGENABSCHAETZUNG.md` im Modul. Pflicht nach DB-Standard B10, wenn das Modul Daten der Klasse
«besonders schützenswert» bearbeitet oder Personendaten online für viele Personen zugänglich macht. Für Kunden im Kanton
Zürich gilt **zusätzlich** die Vorlage des Kantons; bei besonderen Risiken legt der Kunde das Vorhaben der bzw. dem
Datenschutzbeauftragten zur **Vorabkontrolle** vor. Arbeitshilfe, keine Rechtsberatung; nur erfundene Beispiele.

> **Entwurf, ausgefüllt am 02.01.2027 aus Code und Dokumenten (#8).** Noch nicht durch eine Fachperson geprüft und nicht freigegeben. Einstufungen sind
> Vorschläge.

Stand: 2027-01-02 · Modulversion: 0.1.0 · Erstellt von: KI-Agent im Auftrag von Projektverantwortliche:r · Geprüft durch Fachperson: offen

## 1. Vorhaben

- Codex veröffentlicht die Rechtssammlungen von Gemeinden und Schulen sowie Bundes- und Kantonsrecht. Lesen geht ohne Konto; eine kleine
  Redaktion pflegt die Inhalte mit Konto.
- Daten, Zwecke und Empfänger: [Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md). Ob eine Vorabkontrolle nötig ist:
  [VORABKONTROLLE.md](VORABKONTROLLE.md).
- Auslöser nach DB-Standard B10: Codex hat keine Felder der Klasse «besonders schützenswert», und Konten sind nicht online zugänglich. Die
  Abschätzung liegt trotzdem vor, weil § 10 Abs. 1 IDG sie von jedem öffentlichen Organ verlangt, das Codex einsetzt.
- Neu gegenüber der letzten Fassung: erste ausgefüllte Fassung.

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort |
|---|---|
| Ist jede Datenkategorie für den Zweck nötig? Was wurde weggelassen? | Konten: Name, E-Mail, Rolle, Anmeldung; nötig für Rechte und Nachvollziehbarkeit. Empfänger: Funktionsadressen statt persönlicher Adressen. Keine Selbstregistrierung, keine Analyse- und Werbedienste, Fragen an die KI werden nicht gespeichert. Zu prüfen: IP-Adresse und Browser in der Sitzung von Lesenden ohne Konto (M5) |
| Gibt es eine mildere Lösung (weniger Daten, Pseudonyme, kürzere Fristen)? | Ja, bei Lesenden ohne Konto: IP-Adresse nicht speichern, Suchbegriffe nicht protokollieren (M5). Bei der KI: ausschalten oder auf Anbieter in der Schweiz beschränken |
| Wie lange werden die Daten aufbewahrt, und warum so lange? | Fristen in [DATENSCHUTZ.md](DATENSCHUTZ.md) §2, 12 und 24 Monate, beschlossen und noch ausgeschaltet (#79). Sitzungen: 2 Stunden ohne Nutzung (Vorgabe im Code), danach nach und nach gelöscht. In den Sicherungen der Datenbank bleiben gelöschte Daten auf test bis zu vier Vollsicherungen lang (wöchentlich); für die Produktion noch festzulegen |
| Werden Daten Minderjähriger bearbeitet? Welche Schutzmassnahmen gelten? | Nicht vorgesehen. Lernende haben keine Konten. In Dokumenten könnten sie irrtümlich vorkommen, siehe R5 |

## 3. Risiken für die Betroffenen

Eintrittswahrscheinlichkeit und Schwere je Risiko: tief / mittel / hoch.

| Nr. | Risiko | Betroffene | Wahrscheinlichkeit | Schwere | Massnahmen | Restrisiko |
|---|---|---|---|---|---|---|
| R1 | Unbefugter Zugriff einer anderen Organisation | Redaktion, Empfänger | tief | tief | Rechte je Herausgeber, Konten ohne Selbstregistrierung | tief |
| R2 | Zugriff mit gestohlenem Konto | Redaktion, Administration; bei Falschpublikation die Gemeinde | tief | mittel | Zweiter Faktor oder Passkey für Redaktion und Administration, Sperre nach Fehlversuchen, frische Bestätigung, Sicherheitsprotokoll | tief |
| R3 | Datenabfluss über Protokolle oder Exporte | Lesende, Redaktion | mittel | tief | Sicherheitsprotokoll laut Verzeichnis ohne Klartext von E-Mail-Adressen, Caddy ohne Zugriffsprotokoll. **Lücke:** Die Sitzung speichert IP-Adresse und Browser. Der Webserver im Container protokolliert voraussichtlich Anfrage samt Suchbegriff und Browser, als Absender nur den Proxy (am Container zu prüfen); der Betrieb sammelt diese Protokolle 30 Tage (M5) | tief nach M5 |
| R4 | Verlust oder Verfälschung | Redaktion, Öffentlichkeit | tief | mittel | Laufende, verschlüsselte Sicherung in der Schweiz, Wiederherstellung auf test am 01.01.2027 bestanden, Verlauf der Änderungen. **Lücke:** In der Produktion ist noch nichts eingerichtet, das Volume `storage` auch auf test nicht gesichert (M4) | tief nach M4 |
| R5 | Personendaten in einem publizierten Dokument (Namen, Unterschriften, irrtümlich ein Entscheid über eine Person) | Behördenmitglieder, Dritte | mittel | mittel, im Irrtumsfall hoch | Vorgabe «nur einordnen», Publikation von Hand; Texterkennung auf dem eigenen Server. **Lücke:** kein Hinweis beim Hochladen und publizierte Fassungen und Erlasse lassen sich in der Oberfläche nicht löschen, nur aufheben; ein Ablauf für das sofortige Entfernen fehlt (M6) | mittel, tief nach M6 |
| R6 | Personendaten in Fragen an einen KI-Anbieter, auch in den USA | Lesende, genannte Dritte | mittel | mittel bis hoch | Filter für E-Mail-, Telefon- und AHV-Nummern und Namen mit Anrede, Hinweis, keine Speicherung, eigener Schlüssel. **Lücke:** Namen ohne Anrede und Beschreibungen («mein Kind hat …») erkennt der Filter nicht | mittel; entfällt, wenn die KI aus ist (M1) |
| R7 | Bekanntgabe an Dritte ohne Grundlage | Lesende | tief | tief | Karte von swisstopo (Schweiz) erhält die IP-Adresse, in der Datenschutzerklärung genannt. Originalseiten der Gemeinden im Rahmen ebenso. Hoster noch ohne Vertrag (M2) | tief nach M2 |

## 4. Massnahmen und Nachweise

| Nr. | Massnahme | Vor dem Start nötig | Status |
|---|---|---|---|
| M1 | «Fragen (KI)» in der Produktion ausschalten (`CODEX_KI=false`), bis die Vorabkontrolle dafür geklärt ist | ja | Entschieden 02.01.2027, Umsetzung Offen |
| M2 | Vertrag zur Auftragsbearbeitung mit Infomaniak | ja | Offen |
| M3 | Löschfristen nach Prüfung der Vorschau einschalten (#79) | ja | Offen |
| M4 | In der Produktion Datenbank und Volume `storage` zum selben Zeitpunkt sichern und die Wiederherstellung proben | ja | Offen |
| M5 | IP-Adresse und Browser für Lesende ohne Konto nicht speichern, Suchbegriffe nicht protokollieren; sonst in der Datenschutzerklärung nennen (#132) | ja, mindestens die Erklärung | Offen |
| M6 | Hinweis beim Hochladen «keine Personendaten ausser zum Rechtstext» und beschriebener Ablauf für das sofortige Entfernen, auch aus Sicherungen und Suchmaschinen (#132) | Ablauf ja, Hinweis vor der ersten Gemeinde | Offen |
| M7 | Sicherheitsnachweis: ASVS Level 2, Scan, Penetrationstest (API C10) | vor der ersten Gemeinde | Offen |
| M8 | Ablauf bei Datenschutzverletzungen (DB B13); Anleitung für Administrator:innen | Ablauf ja, Anleitung vor der ersten Gemeinde | Offen |

Ein Protokoll der Lesezugriffe (DB B11) entfällt: Codex hat keine Felder der Klasse «besonders schützenswert».

## 5. Ergebnis

- Restrisiko, Vorschlag: **tragbar**, wenn M1 bis M5 und die Abläufe aus M6 und M8 vor dem Start erledigt sind. Mit eingeschalteter KI bleibt R6 «mittel».
- Vorabkontrolle nötig: **nein** für den Start ohne KI und ohne Gemeinde (Entscheid 02.01.2027); Begründung in [VORABKONTROLLE.md](VORABKONTROLLE.md).
- Freigabe durch die verantwortliche Stelle: offen

## 6. Verlauf

- 2027-01-02: erste ausgefüllte Fassung, Entwurf (#8).
