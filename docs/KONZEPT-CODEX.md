# Konzept: Codex – systematische Rechtssammlung

Stand: 24.12.2026 · Verantwortlich: Markus Keller · Herkunft: MarkusKeller8200/EduKSX-Architektur#119 und MarkusKeller8200/EduKSX-Architektur#121 (am 26.11.2026 hierher
verschoben, Architektur verweist auf dieses Dokument) · Status: **BESCHLOSSEN** 26.11.2026 (CX1–CX16), 22.11. bis 24.12.2026 (CX17–CX30), **ZU PRÜFEN**:
Funktionsliste §2 · Verbindlichkeit: Stufen nach [KONZEPT-VORLAGE.md](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-VORLAGE.md).

Seit dem 24.12.2026 enthält dieses Konzept auch die fachlichen Bereiche, Entscheide und Anforderungen aus dem Prototyp
(§9 bis §12). Nummerierung der Dokumente: [KONZEPT-NUMMERIERUNG.md](KONZEPT-NUMMERIERUNG.md).

Ergänzt den Abschnitt `codex` der [Modulübersicht](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md). Grundlagen:
[Anmeldung](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md), [Design](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md) (DS4, Ausnahme DS14), [Plugins](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-PLUGINS.md) (P2, P7),
[Datenschutz ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md) (Cloudflare nur öffentliche Inhalte, «anbieten, dann löschen»).

## 1. Ziel

Codex ist die **systematische Rechtssammlung** von Schul- und politischen Gemeinden: Erlasse und Reglemente mit
Systematik, Versionen und Gültigkeit, öffentlich publiziert. Jede Gemeinde kann Codex als **ihre eigene Rechtssammlung**
nutzen und auf ihrer Homepage einbinden. Später erlaubt Codex die **Gegenüberstellung** mehrerer Gemeinden.

**Mandant** ist die einzelne Schul- oder politische Gemeinde (Organisation nach [Rollen](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ROLLEN.md)).

### 1.1 Schulträger und Gemeindearten (Status: Erledigt, im Bestand umgesetzt)

Mandant kann jeder Schulträger der Volksschule sein. Codex ordnet jede Gemeinde und jede Schulgemeinde mit einem
Kürzel ein (Bestand `gemeindearten`, `schulstufen`; Hilfe «Abkürzungen»):

| Kürzel | Bedeutung |
| --- | --- |
| PG | Politische Gemeinde ohne Schulaufgaben – die Volksschule führen Schulgemeinden |
| EG, EG-P, EG-S | Einheitsgemeinde: führt die ganze Volksschule, nur die Primar- oder nur die Sekundarstufe |
| SG-P, SG-S, SG-V | Schulgemeinde im Gebiet **einer** politischen Gemeinde, Stufe Primar, Sekundar oder Volksschule |
| KSG-P, KSG-S, KSG-V | Kreisschulgemeinde im Gebiet **mehrerer** politischer Gemeinden (§ 3 Abs. 1 GG) |

**Kreissekundarschulen (KSG-S):** Sekundarschulgemeinden als eigenständige Gemeinde, die das Gebiet mehrerer
politischer Gemeinden umfassen. Stand 06.12.2026 sind es **25** (Mitglieder nach der Schulträgerkarte des
Gemeindeamts, Stand 22.11.2026): Affoltern a. A.-Aeugst a. A., Bonstetten, Hausen a. A., Knonau-Maschwanden-Mettmenstetten,
Obfelden-Ottenbach (Bezirk Affoltern); Birmensdorf-Aesch, Weiningen (Dietikon); Dübendorf-Schwerzenbach,
Nänikon-Greifensee (Uster); Elgg, Rickenbach, Seuzach, Turbenthal-Wildberg (Winterthur); Andelfingen, Kreis Uhwiesen,
Kreis Marthalen, Ossingen-Truttikon (Andelfingen); Bülach, Embrach (Bülach); Dielsdorf, Niederhasli-Niederglatt,
Unteres Furttal, Regensdorf-Buchs-Dällikon, Rümlang-Oberglatt, Stadel (Dielsdorf).

Nicht dazu gehören Sekundarschulgemeinden für nur eine politische Gemeinde (SG-S: Wädenswil, Uster, Wila),
Volksschulgemeinden über mehrere Gemeinden (KSG-V) und Zweckverbände (Kilchberg-Rüschlikon, Erlenbach-Herrliberg):
Ein Zweckverband ist keine Gemeinde und erscheint nicht als Schulgemeinde.

**Anschreiben (Status: Offen):** Für das Anschreiben aller 25 Kreissekundarschulen liegt eine Kontaktliste aus dem
Schulverzeichnis der Bildungsdirektion vor (Funktionsadressen, keine Personendaten). Eine Kampagne «Angaben prüfen»
für eine Auswahl von Schulträgern gibt es (Im Test, #70); das Anschreiben stellt vorerst EduKSX-Registry vor (Entscheid 28.12.2026, #99), «Angaben prüfen» folgt später. Auffällige Adressen stehen in #71.

**Nichtziele:** keine Unterschriften (→ `sign`), keine allgemeine Dokumentablage (→ `intranet`), keine
Vernehmlassungs- oder Genehmigungsabläufe (→ `flow`).

## 2. Öffentlichkeit (CX1 BESCHLOSSEN, Funktionsliste ZU PRÜFEN)

Codex ist **öffentlich wie das Glossary**: Lesen braucht keine Anmeldung. Welche Funktion öffentlich ist, wird vor der
Umsetzung im Repo EduKSX-Codex noch einmal geprüft. Vorschlag (**EMPFOHLEN**):

| Öffentlich, ohne Anmeldung | Mit Anmeldung (Rolle nach [Rollen](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ROLLEN.md)) |
| --- | --- |
| Rechtssammlung einer Gemeinde lesen, durchsuchen, nach Systematik blättern | Erlasse erfassen, bearbeiten, Versionen anlegen (`editor`) |
| aktuelle und frühere Fassungen, Gültigkeit, Änderungsverlauf | Fassung freigeben und publizieren (`admin` der Gemeinde) |
| Gegenüberstellung mehrerer Gemeinden | Muster-Einträge zuordnen oder deaktivieren (§5) |
| Einbettung auf der Gemeinde-Homepage, lesende API (§4) | CSS und Template für die Einbettung pflegen (§4.2) |
| PDF/Druck einer Fassung | Mandanten, Rollen, Einstellungen (`admin`) |

Öffentliche Inhalte dürfen über Cloudflare ausgeliefert werden ([Datenschutz ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md)); Konten
und Entwürfe nicht.

## 3. Anmeldung (CX2 BESCHLOSSEN)

**Identisch wie Glossary:** lokales Login als Standard (Passwort plus zweiter Faktor bzw. Passkey), Anbindung an
EduKSX-Ident optional; Entra ID und Google wie in allen Modulen ebenfalls optional. Regeln, Notfallkonten und
Umschalten nach [KONZEPT-ANMELDUNG.md](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) (AN1–AN5), umgesetzt mit dem Baustein «Anmeldung» aus
`eduksx/core`. Eine öffentliche Selbstregistrierung gibt es in Codex nicht (kein Modus `mixed`).

## 4. Einbindung bei der Gemeinde

### 4.1 Drei Wege (CX3 BESCHLOSSEN)

| Weg | Für wen | Eigenschaften |
| --- | --- | --- |
| **JS-Baustein** (Standard) | Homepages, die ein Script erlauben | ein `<script>`-Tag plus Element `<eduksx-codex gemeinde="…">` (Web Component mit Shadow DOM, wie im [Plugin-Konzept](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-PLUGINS.md)); Tiefenlinks auf einzelne Erlasse über die Adresse der Homepage; Inhalte für Suchmaschinen über die öffentliche Codex-Seite mit `canonical` |
| **iFrame** (Rückfall) | CMS ohne eigene Scripts | eine Adresse je Gemeinde, Höhe passt sich per `postMessage` an; Optik über das CSS der Gemeinde (§4.2) |
| **Öffentliche API** | Gemeinden bzw. Webdienstleister, die selbst darstellen | lesend, ohne Anmeldung, nach [API-Guideline](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-API-GUIDELINE.md) (`/codex/v1`, OpenAPI); Ratenbegrenzung; nur publizierte Fassungen |

Für den JS-Baustein gelten die Sicherheitsregeln aus [Plugins](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-PLUGINS.md) P6 sinngemäss (Script nur vom
Codex-Host, feste Version im Pfad bzw. Subresource Integrity). Der iFrame ist hier – anders als bei Plugins in
unseren Modulen (P4) – als Rückfall für fremde Homepages erlaubt, weil er nur öffentliche Inhalte ohne Anmeldung zeigt.

Die Einbettung zeigt nur **publizierte** Inhalte. Die Bearbeitung findet immer in Codex selbst statt, nie in der
Einbettung.

### 4.2 Eigenes CSS je Gemeinde (CX4 BESCHLOSSEN, Ausnahme zu DS4)

- Jede Gemeinde kann für **die eingebettete Rechtssammlung** eigenes CSS hinterlegen, damit sie wie ihre Homepage aussieht.
- Für weniger Versierte erstellen wir ein **CSS-Template nach dem Vorbild der Homepage** der Gemeinde (Farben,
  Schrift, Abstände); die Gemeinde übernimmt es oder passt es an.
- **Geltungsbereich:** nur die Einbettung (JS-Baustein im Shadow DOM, iFrame). Codex selbst, seine öffentliche Seite
  und die Administration folgen weiterhin **DS4** (ganzes Theme über bekannte Tokens, Kontrastprüfung) – festgehalten
  als **DS14** im [Design-Konzept](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md).
- **Prüfung beim Speichern (Pflicht):** kein `@import`, keine `url()` auf fremde Adressen (Schriften und Bilder nur
  von der Homepage-Domain der Gemeinde oder aus Codex), kein `expression`/`behavior`, Grössenbeschränkung; das CSS
  wirkt nur innerhalb des Bausteins.
- **Barrierefreiheit:** Codex führt beim Speichern eine Kontrastprüfung durch und **warnt**; die Verantwortung für das
  eigene CSS liegt bei der Gemeinde. Struktur, Überschriften und Tastaturbedienung liefert der Baustein unverändert.

## 5. Mustersystematik (CX5–CX8 BESCHLOSSEN)

- **Vorschlag (CX5):** Sind alle Gemeinden aufgenommen, stellen wir einen **Vorschlag für Nummerierung und Namen** der
  Dokumente vor (Mustersystematik). Gepflegt wird er zentral von EduKSX. Die Nutzung ist **optional**.
- **Liste je Gemeinde (CX6):** Die Gemeinde geht die Liste der Muster-Einträge durch und entscheidet je Eintrag, ob sie
  das Dokument hat. Hat sie es nicht, **deaktiviert** sie den Eintrag.
- **Zuordnen statt umbenennen (CX7):** Die Gemeinde ordnet ihre Erlasse den Muster-Einträgen zu. Ihre **eigene Nummer
  und Bezeichnung bleiben** – oder sie übernimmt die des Musters. Die Zuordnung ist die Grundlage für die
  Gegenüberstellung.
- **Deaktiviert im Vergleich (CX8):** In der eigenen Rechtssammlung ist ein deaktivierter Eintrag unsichtbar. In der
  Gegenüberstellung erscheint die Gemeinde mit **«kein Erlass»** – das ist selbst eine Aussage.
- **Nummern (CX21):** dreistellig nach Sachgebiet und Gruppe, z. B. «120.1 Personalverordnung»
  ([KONZEPT-NUMMERIERUNG.md](KONZEPT-NUMMERIERUNG.md)). Im Test ([#66](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/66)).
- Ändert sich die Mustersystematik, bleibt jede Zuordnung erhalten; neue Einträge erscheinen der Gemeinde als
  «noch nicht entschieden».

## 6. Aufnahme und Pflege der Dokumente

### 6.1 Formate (CX9, CX10 BESCHLOSSEN)

- Codex nimmt **nur PDF** an, dazu optional je Erlass eine **Markdown-Datei (MD)** mit dem gegliederten Text
  (Titel, Abschnitte, Artikel). Andere Formate (Word, Bilder) weist Codex mit einem Hinweis ab; ein ZIP darf PDF und
  MD enthalten.
- **MD ist die Grundlage für die MCP-Funktionen** (MCP nach [API-Guideline](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-API-GUIDELINE.md) D5, Werkzeuge `codex_<operation>`: Erlasse und Artikel
  finden, zitieren, vergleichen)
  sowie für Volltextsuche, Artikelvergleich zwischen Gemeinden und den Unterschied zwischen Fassungen.
- Liefert die Gemeinde kein MD, **bietet Codex an, es zu erstellen** (Auslesen des PDF, bei Scans mit Texterkennung,
  KI-gestützt). Scans liest Tesseract auf dem eigenen Server, kein Dokument geht nach aussen (Im Test, [#90](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/90)).
  Ein von uns erstelltes MD wird erst nach **Freigabe durch einen Menschen** verwendet (CX11).
- **Massgebend ist die publizierte Originalfassung (PDF)** (CX10). Bei von uns erstellten MD-Dateien zeigt Codex immer
  den Hinweis «Massgebend ist die publizierte Originalfassung» mit Link auf das PDF; bei MD der Gemeinde entscheidet sie.

### 6.2 Einlieferung (CX12, CX13 BESCHLOSSEN)

Alle Wege führen in denselben **Eingangskorb** der Gemeinde; danach gilt 6.3.

| Weg | Wie | Absicherung |
| --- | --- | --- |
| **Ziehen und Ablegen** | einzeln, mehrere oder ZIP in Codex | angemeldet (`editor`) |
| **E-Mail** | eigene Adresse je Gemeinde; Anhänge (PDF, MD, ZIP) landen im Eingangskorb | nur freigegebene Absenderadressen, SPF/DKIM geprüft; nie direkt publiziert |
| **OneDrive / SharePoint** | überwachter Ordner der Gemeinde über Microsoft Graph | Zustimmung durch die Gemeinde (OAuth), nur Leserecht auf den Ordner; Anbindung über EduKSX-Connectors |
| **Dropbox** | überwachter Ordner über die Dropbox-API | wie OneDrive |
| **Übernahme von der Homepage** (Ersterfassung) | Codex holt die PDF von der heutigen Seite der Gemeinde | öffentliche Daten, **keine besondere Freigabe** (CX13); EMPFOHLEN: `robots.txt` beachten, Abfragen drosseln, Gemeinde informieren |
| **Excel-Vorlage** (EMPFOHLEN, Ersterfassung) | eine Zeile je Erlass mit Nummer, Titel, Daten, Dateiname | angemeldet (`editor`) |

**Ersterfassung (CX12):** durch die Gemeinde selbst oder durch uns als Dienstleistung – die Gemeinde wählt. In beiden
Fällen gibt die Gemeinde frei.

### 6.3 Erkennen und Einordnen (CX14–CX16 BESCHLOSSEN)

Jedes eingehende Dokument durchläuft:

1. **Doppelt?** Gleiche Datei (Prüfsumme) wie vorhanden → verworfen mit Hinweis.
2. **Neue Fassung?** Nummer bzw. Titel eines bekannten Erlasses → als neue Fassung angehängt; Codex zeigt den
   Unterschied zur bisherigen Fassung (auf Basis MD) und schlägt das Datum vor, ab dem die alte ausser Kraft tritt.
3. **Neuer Erlass?** Codex liest Titel, Beschlussdatum, Inkrafttreten und beschliessendes Organ aus und **schlägt die
   Kategorie** in der Systematik vor (KI-gestützt, CX14).
4. **Nomenklatur stimmt?** Entspricht Dateiname oder Titel genau der Mustersystematik oder einer Nummer, die die
   Gemeinde bereits zugeordnet hat, wird das Dokument **direkt eingeordnet, ohne Prüfung** (CX15). Sonst bleibt es mit
   Vorschlag im Eingangskorb, bis ein Mensch bestätigt.

**Publikation nach direkter Einordnung (CX16):** je Gemeinde einstellbar – Vorgabe «nur einordnen» (Publikation per
Klick, auch gesammelt «alle freigeben»), wahlweise «direkt publizieren». Auch bei «direkt publizieren» bleibt ein von
uns erstelltes MD bis zur Freigabe unveröffentlicht; publiziert wird dann zuerst das PDF. Jede automatische Einordnung
und Publikation wird protokolliert und lässt sich zurücknehmen.

## 7. Daten und Aufbewahrung

- Personendaten: wenig (Konten der Bearbeitenden, Namen in Erlassen nur, wo sie zum Rechtstext gehören).
- Fassungen werden nicht gelöscht, sondern ausser Kraft gesetzt; der Verlauf bleibt öffentlich.
- Beim Vertragsende gilt «anbieten, dann löschen» mit Export PDF/A plus CSV ([Datenschutz ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md)).

## 8. Entscheide

| Nr. | Frage | Entscheid | Status |
| --- | --- | --- | --- |
| CX1 | Öffentlichkeit | öffentlich lesbar wie Glossary; Funktionsliste §2 vor der Umsetzung prüfen | BESCHLOSSEN 26.11.2026, Liste ZU PRÜFEN |
| CX2 | Anmeldung | wie Glossary: lokales Login Standard, Ident optional (AN1–AN5), keine Selbstregistrierung | BESCHLOSSEN 26.11.2026 |
| CX3 | Einbindung | JS-Baustein (Standard), iFrame (Rückfall) und öffentliche lesende API | BESCHLOSSEN 26.11.2026 |
| CX4 | Eigenes CSS | je Gemeinde, nur für die Einbettung, geprüft beim Speichern; Template nach Homepage; Ausnahme DS14 zu DS4 | BESCHLOSSEN 26.11.2026 |
| CX5 | Mustersystematik | Vorschlag für Nummerierung und Namen, sobald alle Gemeinden aufgenommen sind; optional | BESCHLOSSEN 26.11.2026 |
| CX6 | Liste je Gemeinde | Gemeinde entscheidet je Muster-Eintrag; nicht vorhanden → deaktivieren | BESCHLOSSEN 26.11.2026 |
| CX7 | Eigene Dokumente | Zuordnung zum Muster; eigene Nummer und Bezeichnung bleiben oder Muster übernehmen | BESCHLOSSEN 26.11.2026 |
| CX8 | Deaktiviert im Vergleich | eigene Sammlung: unsichtbar; Gegenüberstellung: «kein Erlass» | BESCHLOSSEN 26.11.2026 |
| CX9 | Formate | nur PDF, optional MD; fehlt MD, bieten wir die Erstellung an; MD ist Grundlage für MCP, Suche und Vergleich | BESCHLOSSEN 26.11.2026 |
| CX10 | Massgebende Fassung | publiziertes Original-PDF; Hinweis mit Link immer bei von uns erstelltem MD | BESCHLOSSEN 26.11.2026 |
| CX11 | KI beim Auslesen und Zuordnen | ja, Freigabe durch einen Menschen | BESCHLOSSEN 26.11.2026 |
| CX12 | Ersterfassung | durch die Gemeinde oder durch uns als Dienstleistung, wählbar | BESCHLOSSEN 26.11.2026 |
| CX13 | Übernahme von der Homepage | ohne besondere Freigabe (öffentliche Daten) | BESCHLOSSEN 26.11.2026 |
| CX14 | Erkennen beim Hochladen | Doppelte, neue Fassungen und neue Erlasse erkennen; Kategorie vorschlagen | BESCHLOSSEN 26.11.2026 |
| CX15 | Nomenklatur stimmt | direkte Einordnung ohne Prüfung | BESCHLOSSEN 26.11.2026 |
| CX16 | Publikation nach direkter Einordnung; Einlieferung | je Gemeinde einstellbar (Vorgabe «nur einordnen»); Einlieferung per Ziehen und Ablegen, E-Mail, OneDrive/SharePoint, Dropbox | BESCHLOSSEN 26.11.2026 |
| CX17 | Verhältnis zur amtlichen Sammlung | Codex ist vorerst Hilfsmittel neben der amtlichen Publikation. Nutzt eine Gemeinde Codex als Publikationsorgan, erhält sie ein Login für die eigene Sammlung | BESCHLOSSEN 22.11.2026 |
| CX18 | Quellenklassen | Bildungsratsbeschlüsse Klasse B (verbindlich); Merkblätter von Volksschulamt und anderen Behörden Klasse C, nur als Hinweis mit Quelle und Link, auch in den Praxisthemen | BESCHLOSSEN 22.11.2026, bestätigt 24.11.2026 (Flow E23) |
| CX19 | Normenhierarchien | jede Freigabe speichert eine unveränderliche Fassung; neun Gruppen vorerst bestätigt | BESCHLOSSEN 22.11.2026 |
| CX20 | KI-Recherche | monatlich und auf Anlass, auch auf Wunsch einer Gemeinde; die KI reicht Probeläufe ein und übernimmt sie als Entwurf, veröffentlichen darf nur die Redaktion | BESCHLOSSEN 22.11.2026 |
| CX21 | Nummern der Mustersystematik | dreistellig mit Laufnummer (120.1) statt kurz (1.09) | BESCHLOSSEN 24.12.2026 (Kachel); Umbau Im Test ([#66](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/66)) |
| CX22 | Maschinelle Vorschläge der Normenhierarchie | öffentlich erst nach Bestätigung; vorher sieht sie nur die Redaktion | BESCHLOSSEN 24.12.2026 (Kachel); Anpassung Im Test ([#67](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/67)) |
| CX23 | Dokumenttyp A/B/C | bleibt Vorschlag «zu prüfen» bis zur fachlichen Abnahme | BESCHLOSSEN 22.11.2026 |
| CX24 | Rechtsänderungen | geänderte Belegstelle ergibt einen Prüfauftrag, andere Änderungen gehen zur Kenntnis; Empfänger je Organisation einstellbar | BESCHLOSSEN 22.11.2026 |
| CX25 | Gemeindearten | PG, EG, EG-P, EG-S, SG und KSG mit Stufe; Sekundarschule Bülach ist eine Kreissekundarschule (KSG-S); Liste in §1.1 | BESCHLOSSEN 22.11.2026 |
| CX26 | Beta mit den Verwaltungen | jede Verwaltung erhält beim offiziellen Beta-Release einmalig einen PIN und kann ihre Angaben richtigstellen | BESCHLOSSEN 22.11.2026 |
| CX27 | Privatschulen | ausgeblendet, werden voraussichtlich später entfernt | BESCHLOSSEN 22.11.2026 |
| CX28 | Fragen mit KI | nur mit dem eigenen Schlüssel der Person, kein Schlüssel der Plattform; Fragen werden nicht gespeichert | BESCHLOSSEN 23.12.2026; alle vier Anbieter zugelassen, auch USA, BESCHLOSSEN 28.12.2026 (#77) |
| CX29 | Gemeindeeigene Erlasse und Merkblätter für andere Module | Codex führt Erlasse und Fassungen, EduKSX-Flow verweist nur mit Stelle und geprüfter Fassung | BESCHLOSSEN 10.12.2026 (Flow E20, E24) |
| CX30 | Fassungen und Datum | alte Fassungen bleiben, Spalten «Veröffentlicht» und «Version»; fehlt ein Datum, gilt das der Datei mit Vermerk «aus Datei» | BESCHLOSSEN 20.11.2026 |

## 9. Fachliche Bereiche aus dem Prototyp

Umgesetzt ist der Prototyp «Rechtssammlung» 0.41.4; alles steht im Beta-Test ([PROJEKTSTAND.md](PROJEKTSTAND.md)).

| Bereich | Inhalt | Status |
| --- | --- | --- |
| Verzeichnis | alle 160 politischen Gemeinden und 60 Schulgemeinden mit Gemeindeart, Mitgliedern, Standorten und Schulträgerkarte | Im Test |
| Rechtssammlungen | 16 erfasste Sammlungen mit 935 Dokumenten, Prüfung gegen den Leitfaden des Gemeindeamts, Nachbau, Vergleich | Im Test |
| Bundes- und Kantonsrecht | Fassungen aus Fedlex und ZH-Lex mit Text und farbigen Unterschieden je Paragraf | Im Test |
| Normenhierarchien | Themen in neun Gruppen (Schule, Kinder, Eltern, Personal, Unterricht, Behörden & Organisation, Finanzen & Beschaffung, Information & ICT, Infrastruktur & Sicherheit), jede Verbindung mit Belegstelle | Im Test |
| Elternwegweiser, Praxisthemen | 13 Elternfragen und fünf Themen für Schulleitungen mit Rechtsstellen und Hinweisen | Im Test |
| Pflichtkatalog | 59 Dokumente einer Schulgemeinde (40 aus dem Prototyp, 19 ergänzt mit #98) mit Pflichtstufe P/B/O und Typ A/B/C, «keine Relevanz» je Organisation | Im Test; fachlich ZU PRÜFEN |
| Rechtsänderungen | Prüfaufträge bei neuer Fassung mit fünf Zuständen, Mitteilungen | Im Test |
| Angaben prüfen | PIN je Schulträger, Korrekturen, Entscheid der Redaktion | Im Test |

**Ebene und Behörde sind getrennt:** Ebenen sind International, Bund, Interkantonal, Kanton, Bezirk und Gemeinde. Kantonsrat,
Regierungsrat, Bildungsrat, Volksschulamt und Gemeindeamt sind Behörden innerhalb des Kantons.

### Zusammenspiel mit anderen Modulen

| Partner | Inhalt | Status |
| --- | --- | --- |
| `flow` | Erlasse, Fassungen und Unterschiede je Paragraf; Ereignis `codex.act_version.created` löst dort Reviews aus | Offen ([#46](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/46)) |
| `staffing` | Gesetzestexte (LPG, LPVO, VVO) für die Hilfe statt eigener Kopie | API Im Test |
| EduKSX-AI | Codex als Werkzeug über MCP, nur lesend | MCP Im Test |
| `sign` | Unterschriften unter Erlasse | Offen |

## 10. Anforderungen

Aus dem Pflichtenheft des Prototyps, mit dem Stand im Repo vom 23.12.2026. «Im Test» heisst: Das verlinkte Issue steht auf
`_3 Beta-Test`; die Abnahme steht aus.

| ID | Anforderung | Priorität | Herkunft im Prototyp | Status |
| --- | --- | --- | --- | --- |
| CDX-F-01 | Verzeichnis der Bezirke, politischen Gemeinden (BFS-Nr., Einheitsgemeinde, Schulträger) und Schulgemeinden mit Mitgliedern; Erfassungsstand je Bezirk. | MUSS | Menü Bezirk › Gemeinden / Schulgemeinden | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-02 | Rechtssammlung je Organisation: Rubriken (verschachtelt, Nummer, Reihenfolge), Erlasse mit Art, Fundstelle, Abkürzung. | MUSS | Organisation › Struktur | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-03 | Fassungen je Erlass mit Bezeichnung, Nachtrag, Publikation, Inkraft/Aufhebung, Herkunft des Datums, Originaldatei (Prüfsumme) und Textfassung. | MUSS | Dokumente, Fassungen | Im Test ([#23](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/23)) |
| CDX-F-04 | Gültige Fassung zu einem Stichtag; Vergleich zweier Fassungen mit Unterschieden. | MUSS | Gesetzestexte & Verordnungen | Im Test ([#23](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/23), [#49](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/49)) |
| CDX-F-05 | Einteilung jedes Dokuments nach Art (Gemeindeerlass, Behördenerlass, Vertrag, nicht rechtsetzend, Raumplan, gehört nicht in die SR, unklar). | MUSS | Arten | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-06 | Bundes- und Kantonsrecht automatisch aus Fedlex und ZH-Lex übernehmen (Fassungen, Text, Verweise), als gemeinsamer Bestand für alle Mandanten. | MUSS | Bundesrecht aus Fedlex, ZH-Lex-Fassungen | Im Test ([#23](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/23), [#41](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/41)) |
| CDX-F-07 | Volltextsuche über Titel und Texte, Filter nach Organisation, Ebene, Thema, Stichtag; Auflösen von Fundstellen («LS 412.100 § 12»). | MUSS | Suche | Im Test ([#28](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/28), [#49](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/49)) |
| CDX-F-08 | Rechtsgrundlagen für Schulen: Erlass + Stelle + Relevanz je Sachbereich; Quellenkatalog mit Klassen, Priorität, Versionierung, Verbindlichkeit. | MUSS | Rechtsgrundlagen | Im Test ([#23](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/23)) |
| CDX-F-09 | Normenhierarchien je Thema (Volksschule, Sonderpädagogik, Personal, Datenschutz & ICT, Finanzen …) mit Ebenen, Knoten, Kanten mit Beleg; Ansicht je Organisation mit kommunalen Erlassen. | SOLL | Normenhierarchie | Im Test ([#24](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/24)) |
| CDX-F-10 | Maschinelle Verbindungsvorschläge aus Verweisen; Redaktion bestätigt oder lehnt ab; fehlende Erlasse werden gemeldet. | SOLL | Vorschläge | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31), [#42](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/42)); Sichtbarkeit nach CX22 Im Test ([#67](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/67)) |
| CDX-F-11 | Pflichtkatalog Schulgemeinde (Kategorien, P/B/O, Aufnahme, Quelle, Suchmuster) mit Prüfstatus. | MUSS | Pflichtkatalog | Im Test ([#27](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/27)) |
| CDX-F-12 | Vergleichsmatrix Pflichtdokumente × Organisationen mit automatischer Zuordnung über Suchmuster und Handkorrektur. | SOLL | Matrix | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25), [#43](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/43)) |
| CDX-F-13 | Leitfaden-Prüfung je Organisation (Gliederung, max. 9 Sachgebiete, Nummern, nur Erlasse/Verträge, Kennzeichnung nicht rechtsetzend, Systematik Anhang 1/2) als Anhaltspunkt mit Status ja/nein/unsicher/info. | SOLL | Grundlagen, Leitfaden | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-14 | Analysen versioniert je Organisation (Erfassung, Nachführung) mit Befunden und Kennzahlen. | SOLL | Evaluation | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-15 | Einbettbares Widget für die Website der Schulgemeinde (Sachgebiet › Unterordner › Dokument, Suche, PDF-Vorschau, Höhe per `postMessage`). | MUSS | `embed/` | Im Test ([#29](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/29)) |
| CDX-F-16 | Redaktion der eigenen Sammlung: Rubriken pflegen, Erlass anlegen, neue Fassung hochladen (Text wird erzeugt), alte Fassung aufheben. | MUSS | – (Ausbau) | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31), [#34](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/34)) |
| CDX-F-17 | Bereitstellung für andere Module: Gesetzestexte für die Hilfe (Staffing), Quellenlinks (Flow), Ereignis bei neuer Fassung. | SOLL | Staffing-Hilfe | API Im Test ([#28](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/28)), Ereignisse Offen ([#46](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/46)) |
| CDX-F-18 | Darstellung der Rechtssammlung im Auftritt der Gemeinde (Schrift, Farben, ohne Logo), gekennzeichnet als «keine offizielle Seite», solange Codex nicht die amtliche Sammlung ist. | KANN | Demo-Seiten | Im Test ([#25](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/25)) |
| CDX-F-19 | Redaktionelle Inhalte (Normenhierarchien, Elternwegweiser, Pflichtkatalog, Rechtsgrundlagen) liegen in der Datenbank und werden ohne Deploy gepflegt; Zuordnung siehe 3.7. | MUSS | heute im Generator `build.py` | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-20 | Pflege-API über fachliche Schlüssel: Hierarchie, Elternthema und Pflichtdokument per `PUT …/by-key/{key}` anlegen oder vollständig ersetzen, per `DELETE` löschen; `dry_run` prüft ohne zu speichern. | MUSS | `tools/inhalte.py pruefen` | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-21 | Import als Inhaltspaket (JSON), Excel-Arbeitsmappe oder CSV-Dateien nach Importvorlage; Probelauf mit Prüfbericht je Datensatz (neu, geändert, gelöscht, unverändert; Fehler, Warnungen), danach Übernahme. | MUSS | `tools/inhalte.py`, `data/inhalte/` | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-22 | Export im selben Format (JSON, Excel, CSV) als Ausgangspunkt für Änderungen («herunterladen – ändern – einlesen»). | MUSS | `tools/inhalte.py export` | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-23 | Freigabe: Importe und Änderungen über die API sind Entwürfe; öffentlich erst nach fachlicher Prüfung und Freigabe durch die zentrale Redaktion (`…/publication`), mit Ereignis `codex.content.published`. | MUSS | – | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-24 | Nachvollziehbarkeit: jeder Importlauf mit Herkunft (API, CSV, Excel, KI-Recherche), Recherchevermerk, Quellen, Prüfsumme der Datei und Protokoll je Datensatz; Datensätze verweisen auf den letzten Importlauf. | MUSS | – | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-25 | KI-gestützte Aktualisierung nach der Anweisung [`KI-RECHERCHE.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/codex/KI-RECHERCHE.md): Abgleich mit ZH-Lex/Fedlex, Lieferung als Inhaltspaket, nie direkte Veröffentlichung. | SOLL | Recherchen im Chat | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-26 | Dokumenttyp A/B/C je Pflichtdokument und je kommunalem Dokument: A Rechtserlass (gehört in die Rechtssammlung, § 7 Abs. 2 GG), B verbindliches Führungsdokument, C ergänzendes Dokument; A/B je nach Ausgestaltung. Vorschlag bis zur fachlichen Abnahme sichtbar als «zu prüfen». | SOLL | Pflichtkatalog, Struktur-Matrix, Dokumentlisten | Im Test ([#27](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/27)) |
| CDX-F-27 | Je Organisation und Pflichtdokument «keine Relevanz» setzen, mit Grund (gibt es nicht, muss nicht geregelt werden, anderswo geregelt, anderer Grund) und Bemerkung; nicht relevante Einträge zählen nicht zur Vollständigkeit und erscheinen in der Struktur-Matrix als «keine Relevanz». Recht: Redaktion der Organisation. | MUSS | Pflichtkatalog «Für Organisation erfassen» (im Prototyp nur im Browser gespeichert); auch über die API setzbar (#48) | Im Test ([#27](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/27), [#32](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/32)) |
| CDX-F-28 | Rechtsänderungs-Monitoring: bei neuer Fassung die geänderten Stellen bestimmen (reine Umbrüche der Umwandlung ausgenommen), Verbindungen mit geänderter Belegstelle und Rechtsstellen im Elternwegweiser kennzeichnen und für die kommunalen Dokumente der betroffenen Knoten Prüfaufträge anlegen (zu prüfen bzw. zur Kenntnis); Status je Prüfauftrag (offen, keine Anpassung, Anpassung nötig, angepasst, nicht relevant); Mitteilung an die Organisation. | MUSS | Seite «Rechtsänderungen & Prüfliste» (Prüfstatus im Prototyp nur im Browser) | Im Test ([#27](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/27), [#32](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/32), [#37](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/37), [#50](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/50)) |
| CDX-F-29 | Praxisthemen für Schulleitungen (KI, Prävention, Notfall, Kommunikation, Partizipation): Fragen, Rechtsstellen, Normenhierarchien, Regelungen der Gemeinde und Hinweise kantonaler Stellen mit Quelle, als ergänzende Quelle (Klasse C) getrennt von den Rechtsstellen. | SOLL | Seite «Praxisthemen Schulleitung» | Im Test ([#24](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/24)) |
| CDX-F-30 | Versionierung der Normenhierarchien: jede Freigabe speichert eine unveränderliche Fassung mit Gültigkeit (ab/bis), vollständigem Stand und Änderungsübersicht; Abruf der geltenden Fassung, einer bestimmten Fassung und der Fassung an einem Stichtag. | MUSS | – (Datenmodell, API) | Im Test ([#31](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/31)) |
| CDX-F-31 | Gemeindeart je Gemeinde und Schulgemeinde mit Kürzel: PG (politische Gemeinde ohne Schulaufgaben), EG / EG-P / EG-S (Einheitsgemeinde ganz bzw. je Stufe), SG (Schulgemeinde, eine politische Gemeinde), KSG (Kreisschulgemeinde, mehrere politische Gemeinden, § 3 Abs. 1 GG), bei Schulgemeinden mit Stufe -P, -S, -V; «?» bei hergeleiteter Einordnung. | SOLL | Menü, Gemeinden, Schulgemeinden | Im Test ([#24](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/24)) |
| CDX-F-32 | Empfänger der Mitteilungen bei Rechtsänderungen je Organisation einstellbar: Rolle (Schulverwaltung, Schulpflege, Schulleitung, Gemeindeschreiber/in, andere), E-Mail (leer = Funktionsadresse), Anlass (nur Prüfaufträge oder auch «zur Kenntnis»), aktiv; Vorgabe alle vier Rollen. Tabelle `change_notification_recipients`, API `…/publishers/{key}/notification-recipients`. | MUSS | Rechtsänderungen (je Organisation) | Im Test ([#27](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/27), [#32](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/32), [#37](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/37)) |
| CDX-F-33 | Mitglieder der Schulgemeinden als pflegbare Liste mit Quelle je Zeile (`data/schulgemeinden-mitglieder.csv` → `school_community_members`, `is_confirmed`); Abgleich mit den amtlichen Eckwerten des Gemeindeamts (160 politische Gemeinden, 114 mit Schulaufgaben, 60 Schulgemeinden, 8 Volksschulgemeinden) mit Hinweis bei Abweichung. | SOLL | Gemeinden, Schulgemeinden | ZU PRÜFEN (kein eigenes Issue) |
| CDX-F-34 | Ebene = staatliche Ebene (International, Bund, Interkantonal, Kanton, Bezirk, Gemeinde); Behörden innerhalb einer Ebene getrennt geführt (Feld Behörde/Erlassgeber): Kantonsrat, Regierungsrat, Bildungsrat (eigene Rechtsetzung, Klasse B), Volksschulamt und Gemeindeamt (Vollzug und Aufsicht, Klasse C), Bezirksrat (Rekurs, Klasse E). Sortierung: Ebene, innerhalb Kanton nach Behörde. | MUSS | Rechtsgrundlagen, Publikationsquellen, Normenhierarchien | Im Test ([#23](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/23)) |
| CDX-F-35 | Schulstammdaten je Schulträger nach Review 22.11.2026: Kanton, Bezirk, politische Gemeinde, Schulorganisation, Organisationstyp, Stufe, VSA-Nr., Adresse, Website, E-Mail (Funktionsadresse), Telefon, Trägerschaft (öffentlich/privat), Quelle, letzte Prüfung, eindeutige ID. Import aus dem Schulverzeichnis der Bildungsdirektion (`tools/schulverzeichnis.py`); keine Personendaten. | MUSS | Schulstandorte, Schulgemeinden, Gemeinden | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-36 | Standorte getrennt vom Schulträger (`school_sites`): Verwaltung, Sekretariat, Gemeindeverwaltung, Schulhaus, Kindergarten – ein Hauptstandort der Verwaltung, weitere Standorte beliebig (abweichender Verwaltungsstandort). Lage gebäudegenau aus dem amtlichen Gebäudeadressverzeichnis (EGID, BFS-Nr.), Schulhäuser aus swissNAMES3D bzw. Open Data der Stadt Zürich; Karte mit Filter nach Bezirk, Art und Schulträger. | MUSS | Schulstandorte (Karte) | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-37 | Gemeindeart aus dem Schulverzeichnis ableiten (eigene Primar- bzw. Sekundarbehörde → EG, EG-P, EG-S; sonst PG) und mit den Eckwerten des Gemeindeamts abgleichen; Abweichungen zu früheren Erfassungen anzeigen. | SOLL | Gemeinden, Schulgemeinden | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-38 | Schulträgerkarte des Gemeindeamts übernehmen: Primar- und Sekundarschulträger je Gemeinde mit Code, Schulgebiet, Anschlussvertrag, Zweckverband und Gebietsgeometrie; massgebend für Gemeindeart und Mitgliedgemeinden. Abweichungen zum Schulverzeichnis anzeigen. | MUSS | Gemeinden, Schulgemeinden, Karte | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-39 | Links je Schulträger erzeugen und beim Schulträger speichern (`links`): Codex-Karte mit Schulträgergebiet (stabil), Schulträgerkarte, Schulverzeichnis, Website, map.geo.admin.ch (LV95). | SOLL | Schulgemeinde, Gemeinde | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-40 | Beta-Release: je Schulträger ein einmaliger PIN (zufällig, nur Hash, Ablauf, Sperre nach 5 Fehlversuchen) an die Funktionsadresse; Prüfsitzung nur für diesen Schulträger; Bestätigen oder Korrekturen je Feld einreichen (Verwaltung, Kontakt, Schulanlagen mit Stufe, Mitgliedgemeinden); Redaktion übernimmt oder lehnt ab. Tabellen `data_review_campaigns`, `data_review_invitations`, `data_corrections`, API `/data-review/…`. | MUSS | Angaben prüfen (Beta) | Im Test ([#32](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/32)) |
| CDX-F-41 | Weitere amtliche Standortlisten: Sonderschulen (Volksschulamt, nach Bezirk und Typ), Sekundarstufe II (Geodatensatz GIS-ZH 600); Privatschulen (Register Volksschulamt) importiert, aber ausgeblendet. | KANN | Schulstandorte (Karte) | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |
| CDX-F-42 | Zweite Darstellung «Schulträgerkarte» als Flächenkarte wie beim Gemeindeamt: Wechsel Primar/Sekundar, Gemeinde suchen, Auswahl (Chips, im Link), Legende «Trägertyp (effektiv)» mit Anzahl, Tabelle Schulträger/Trägertyp/Gemeindegebiet; Quellenangabe Gemeindeamt/Statistisches Amt auf der Seite und im Code (eigene Umsetzung). | SOLL | Schulträgerkarte | Im Test ([#26](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/26)) |

Nicht fachliche Anforderungen:

| ID | Anforderung | Priorität | Status |
| --- | --- | --- | --- |
| CDX-NF-01 | Öffentliche Leseansicht ohne Anmeldung, cachebar (CDN), mit `noindex` bis zur Freigabe als amtliche Sammlung. | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-02 | Abrufe bei Fedlex (SPARQL) und ZH-Lex (PDF) zeitgesteuert, schonend (Rate-Limit), mit Prüfsumme; Änderungen nur bei neuer Fassung. | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-03 | Textaufbereitung reproduzierbar (gleiche PDF → gleicher Text), Abweichungen zum Original prüfbar. | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-04 | Suche < 500 ms über 10 000 Fassungen; Volltextindex Deutsch. | SOLL | Offen (im Beta-Test prüfen) |
| CDX-NF-05 | Original-Dateien unverändert in der Dokumentenablage; Codex zeigt Hinweis, dass die Originalquelle massgeblich ist. | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-06 | Barrierefreie Darstellung von Gesetzestexten (Überschriften, Anker je Paragraf, Fussnoten). | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-07 | Import idempotent: dasselbe Paket zweimal eingelesen ergibt keine Änderung; Übernahme in einer Transaktion (alles oder nichts). | MUSS | Offen (im Beta-Test prüfen) |
| CDX-NF-08 | Importgrösse bis 5 MB bzw. 10 000 Zeilen in unter 30 s geprüft; grössere Lieferungen als Warteschlangen-Job. | SOLL | Offen (im Beta-Test prüfen) |

Anpassung gegenüber dem Pflichtenheft: Import und Textaufbereitung laufen in PHP, nicht als eigener Python-Dienst. Das Anlegen
einzelner Erlasse über die API ist zurückgestellt; über die API setzbar sind der Stand der Prüfaufträge und die Relevanz der Pflichtdokumente (Entscheid 28.12.2026, [#48](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/48)); Pakete und fachliche Schlüssel decken CDX-F-20 ab.

## 11. Prüfpunkte vor dem Echtbetrieb

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| CDX-P-01 | Nutzungsbedingungen von Fedlex und ZH-Lex für automatischen Abruf und Wiedergabe geprüft; Quellenangabe in jeder Ansicht. | Recht | Offen |
| CDX-P-02 | Urheber- und Publikationsrechte für Erlasse der Gemeinden geklärt (Einverständnis der Gemeinde für Übernahme/Einbettung). | Recht | Offen |
| CDX-P-03 | Hinweis «massgeblich ist die amtliche Publikation» überall sichtbar; Codex nicht als amtliche Sammlung bezeichnet, solange nicht beschlossen. | Recht | Offen |
| CDX-P-04 | Textaufbereitung stichprobenweise gegen Original geprüft (je Erlass mind. 3 Paragrafen, Fussnoten, Tabellen). | Fachlich | Offen |
| CDX-P-05 | Pflichtkatalog (Status «ZU PRÜFEN») fachlich abgenommen (Gemeindeamt bzw. Fachstelle). | Fachlich | Offen |
| CDX-P-06 | Normenhierarchien: alle Verbindungen mit Beleg; maschinelle Vorschläge öffentlich erst nach Bestätigung sichtbar (CX22). | Fachlich | Offen |
| CDX-P-07 | Stichtagsabfrage gegen bekannte Fassungswechsel getestet (Inkraft/Aufhebung, rückwirkende Änderungen). | Tests | Offen |
| CDX-P-08 | Widget auf einer Pilot-Website eingebunden (CSP, `frame-ancestors`, Barrierefreiheit, Höhe). | Abnahme | Offen |
| CDX-P-09 | Import-Jobs überwacht (Fehler, Laufzeit, Änderungen) und ohne Last für die Quellen (Rate-Limit). | Betrieb | Offen |
| CDX-P-10 | Keine Personendaten in Erlassen veröffentlicht, die nicht amtlich publiziert sind (z. B. Unterschriften, Kontaktdaten). | Datenschutz | Offen |

## 12. Offene Punkte aus dem Prototyp

| Punkt | Verbindlichkeit | Status |
| --- | --- | --- |
| Normenhierarchien und Pflichtkatalog durch Volksschulamt, Gemeindeamt oder Rechtsdienst prüfen lassen | ZU PRÜFEN | Offen |
| Gemeindeart bei Zweckverband oder Anschlussvertrag (Kilchberg, Rüschlikon, Erlenbach, Herrliberg, Brütten, Seegräben, Zumikon) | ZU PRÜFEN | Offen |
| 36 Schulareale ohne sichere Zuordnung und 12 Sonderschulen ohne Lage | ZU PRÜFEN | Offen |
| Versand der PIN (E-Mail oder Brief), Gültigkeit (Vorschlag 30 Tage), Verwaltungen ohne Funktionsadresse | ZU PRÜFEN | Offen |
| UVG (SR 832.20) in die Rechtsgrundlagen Volksschule aufnehmen (Unfallmeldung, Befund aus EduKSX-Flow) | EMPFOHLEN | Offen |
| Vier-Augen-Prinzip bei der Freigabe | EMPFOHLEN | Offen |
| Nutzungsbedingungen von Fedlex und ZH-Lex (CDX-P-01) | ZU PRÜFEN | Offen |

### Quellen

| Was | Wo |
| --- | --- |
| Klickbarer Prototyp | <https://markuskeller8200.github.io/EduKSX-Prototyp/rechtssammlung/> |
| Pflichtenheft | [`PFLICHTENHEFT.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/codex/PFLICHTENHEFT.md) |
| Konzept Versionen, Textfassung, Normenhierarchie | [`KONZEPT-CODEX-VERSIONEN.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/KONZEPT-CODEX-VERSIONEN.md) |
| Anweisung für die KI-Recherche | [`KI-RECHERCHE.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/codex/KI-RECHERCHE.md) |
| Evaluation der Rechtssammlungen | [`evaluation.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/rechtssammlung/docs/evaluation.md) |

## 13. Rahmen der Anwendung

Festgelegt bei der Einrichtung am 10./11.12.2026 ([#6](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/6),
[#11](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/11)), technisch in `.github/blueprint.toml` (`[projekt]`,
`[datenschutz]`, `[betrieb]`).

| Punkt | Festlegung | Status |
| --- | --- | --- |
| Art | Web-Anwendung (Laravel), keine Desktop-Anwendung | Erledigt (10.12.2026) |
| Lizenz | AGPL-3.0-or-later wie Glossary und Ident, Inhaber MarkusKeller8200 | Erledigt (10.12.2026) |
| Sprache | Oberfläche nur auf Deutsch (Schweiz) | Erledigt (10.12.2026) |
| Barrierefreiheit | WCAG 2.1 AA (eCH-0059), weil öffentliche Organe Codex nutzen; ergänzt CDX-NF-06; für das eigene CSS der Gemeinden gilt §4.2 | Erledigt (10.12.2026) |
| Daten und Schutzbedarf | Personendaten (wenig, §7); Schutzbedarf «öffentlich», weil die Rechtssammlung öffentlich ist | Erledigt (10.12.2026) |
| Anwendbares Recht | IDG Kanton Zürich für die Schulträger; zusätzlich DSG, weil bei der Einrichtung auch Unternehmen und der Bund als Nutzende angegeben wurden. Welche Rolle sie haben (z. B. Webdienstleister über die öffentliche API, §4.1), ist zu klären | Offen |
| Datenschutz-Folgenabschätzung | ob eine DSFA bzw. Vorabkontrolle nötig ist ([#8](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/8), [DATENSCHUTZ-FOLGENABSCHAETZUNG.md](DATENSCHUTZ-FOLGENABSCHAETZUNG.md)) | Offen |
| Umgebungen | Entwicklung (DEV), Test (TEST) und Produktion (PROD) getrennt, je mit eigenen Daten und Zugängen | Erledigt (10.12.2026) |
| Abhängigkeiten | nur geprüfte Pakete (Lizenz und Pflege), Fremdkomponenten werden monatlich geprüft | Erledigt (10.12.2026) |

## 14. Verlauf

- 26.11.2026: Angelegt (MarkusKeller8200/EduKSX-Architektur#119) mit den Vorgaben von Markus Keller; CX1–CX8 im Chat entschieden.
- 26.11.2026: §6 Aufnahme und Pflege der Dokumente (MarkusKeller8200/EduKSX-Architektur#121); CX9–CX16 im Chat entschieden.
- 26.11.2026: Aus EduKSX-Architektur ins Repo EduKSX-Codex verschoben.
- 24.12.2026: §1.1 Schulträger und Gemeindearten mit den 25 Kreissekundarschulen ergänzt (Chat vom 06.12.2026, #69).
- 24.12.2026: Mit Pflichtenheft, Konzept «Versionen» und Entscheiden des Prototyps zusammengeführt (CX17–CX30, §9 bis §12); CX21 und
  CX22 per Kachel entschieden.
- 24.12.2026: §13 Rahmen der Anwendung aus der Einrichtung vom 10./11.12.2026 nachgetragen ([#74](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/74)).
- 24.12.2026: CX21, CX22, Auswahl der Kampagne und Texterkennung umgesetzt, Im Test ([#66](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/66), [#67](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/67), [#70](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/70), [#90](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/90)).
