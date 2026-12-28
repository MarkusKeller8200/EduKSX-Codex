# Konzept: Nummerierung der systematischen Rechtssammlung einer Schulgemeinde

Stand: 24.12.2026 · Verantwortlich: Markus Keller · Status: Schema **BESCHLOSSEN** 24.12.2026 (CX21 in
[KONZEPT-CODEX.md](KONZEPT-CODEX.md)), Nummernplan und Pflichtstufen **ZU PRÜFEN** · Herkunft: Vorschlag vom 4.12.2026

Für die Gemeinden bleibt das Muster freiwillig (CX5 bis CX7): Eigene Nummern und Bezeichnungen dürfen bleiben.

**Folgen für den heutigen Stand** (`database/data/mustersystematik-dreistellig.json`, früher Nummern wie 1.09), Issue [#66](https://github.com/MarkusKeller8200/EduKSX-Codex/issues/66):

| Punkt | Status |
| --- | --- |
| Nummern auf das neue Schema umstellen; der Schlüssel `entry_key` und die Zuordnungen der Gemeinden bleiben | Im Test |
| Führungsdokumente (Typ B) sind heute nummeriert, erhalten nach diesem Konzept aber keine Nummer. Vorschlag: Der Eintrag bleibt ohne Nummer in der Liste | Im Test |
| 14 Dokumente aus «Ergänzung» ins Muster aufnehmen | Im Test |
| Dieselben 14 Dokumente in den Pflichtkatalog aufnehmen, Pflichtstufen als Vorschlag bis zur fachlichen Prüfung (Entscheid 28.12.2026, #98) | In Arbeit |
| Fünf Nummern des Plans (110.1.1, 120.1.1, 150.1, 300.1.1, 510.1) stehen für Dokumente, die bisher weder im Muster noch in der Ergänzung vorkamen. Sie kommen ins Muster und mit den Stufen des Plans in den Pflichtkatalog (Entscheid 28.12.2026, #98); 300.1 heisst darum «Tagesstrukturreglement» ohne «mit Betreuungstarif» | In Arbeit |

## Kurzfassung

Vorgeschlagen wird eine **vierstufige Dezimalnummer nach dem Leitfaden des Gemeindeamts**, wie sie Dürnten, Meilen, Winkel und Dübendorf verwenden: Sachgebiet › Untergruppe › Gruppe › Erlass, z. B. **100.1 Gemeindeordnung**. Für Schulgemeinden gelten die fünf Sachgebiete aus Anhang 2 des Leitfadens. Nummeriert werden nur rechtsetzende Dokumente (Typ A und, soweit rechtsetzend, A/B aus dem Pflichtkatalog des Prototyps). Führungsdokumente wie Schulprogramm oder Aktenplan erhalten keine Nummer in der Rechtssammlung.

**Grundlagen**

- § 7 Abs. 2 Gemeindegesetz (LS 131.1) und § 2 Gemeindeverordnung (LS 131.11): Recht in einer systematischen Rechtssammlung veröffentlichen, nach Sachgebieten gegliedert.
- Leitfaden «Aufbau einer systematischen Rechtssammlung», Gemeindeamt Kanton Zürich mit VZGV, Juni 2018 / Februar 2019: höchstens neun Sachgebiete, jedes Dokument mit eindeutiger Nummer, die mit der Ziffer des Sachgebiets beginnt; Gliederung starr, vorab festgelegt und veröffentlicht.
- Muster: [Rechtssammlung Gemeinde Dürnten, Kapitel 1](https://www.duernten.ch/gk-gemeindebevoelkerung/kapitel/4018) – Gruppe 100 Allgemeines, 110 Entschädigung, 120 Personalrecht, 130 Informationsverwaltung; Spalte «Gültig seit».
- Prototyp EduKSX-Codex: Pflichtkatalog mit 40 Dokumenten (Pflichtstufe P/B/O, Dokumenttyp A/B/C – Einstufung noch zu prüfen) und Auswertung von 16 Zürcher Rechtssammlungen (Stand 17.11.2026).

## Aufbau der Nummer

| Stufe | Stellen | Bedeutung | Beispiel |
| --- | --- | --- | --- |
| Sachgebiet | 1 Ziffer | eines der fünf Sachgebiete (Anhang 2) | 1 Gemeinde – Behörden – Verwaltung |
| Untergruppe | 2 Ziffern | Themenblock im Sachgebiet | 10 Organisation und Personal |
| Gruppe | 3 Ziffern, in Zehnerschritten | Überschrift in der Liste | 120 Personalrecht |
| Erlass | Gruppe + Laufnummer | ein Dokument | 120.1 Personalverordnung |
| Anhang, Ausführung | Erlass + Laufnummer | Tarif, Anhang, Vollziehungsbestimmungen zum Erlass | 120.1.1 Vollziehungsbestimmungen |

In der veröffentlichten Liste stehen je Zeile **Nummer · Titel · Gültig seit** (wie Dürnten). Die Gruppen 100, 110, 120, 130 entsprechen bewusst den Gruppen der politischen Gemeinden, damit Personal- und Organisationserlasse in Schul- und politischer Gemeinde gleich gefunden werden.

## Sachgebiete und Gruppen

Die fünf Sachgebiete übernimmt der Vorschlag unverändert aus Anhang 2 des Leitfadens; die Gruppen sind der Vorschlag. Leere Gruppen bleiben reserviert und werden nicht angezeigt.

| Sachgebiet (Leitfaden Anhang 2) | Gruppen (Vorschlag) |
| --- | --- |
| 1 Gemeinde – Behörden – Verwaltung | 100 Allgemeines (Organisation, Kompetenzen) · 110 Entschädigung von Behörden · 120 Personalrecht · 130 Informationsverwaltung, Datenschutz, ICT · 140 Kommissionen · 150 Zusammenarbeit (Anschlussverträge, Zweckverbände) |
| 2 Schulbetrieb (Kindergarten, Primar- und Sekundarstufe) | 200 Schulordnung · 210 Mitwirkung · 220 Lager, Exkursionen, Schulreisen · 230 Dispensation, Jokertage, Sonderpädagogik |
| 3 Schulergänzende Angebote | 300 Tagesstrukturen · 310 Musikschule, Freifächer, Bibliothek · 320 Schülertransport, Schulweg |
| 4 Sport, Freizeit und Schulanlagen | 400 Benutzung der Schulanlagen · 410 Sportanlagen · 420 Freiwillige Lager, Freizeitangebote |
| 5 Finanzen – Gebühren | 500 Gebühren (themenübergreifend) · 510 Haushaltführung |

Der Leitfaden nennt im Sachgebiet 4 nur «Sport und Freizeit»; die Benutzung der Schulanlagen gehört nach Anhang 1 ebenfalls dorthin, deshalb der erweiterte Titel.

## Nummernplan der wichtigsten Dokumente

Pflicht: **P** gesetzlich vorgeschrieben · **B** Pflicht, wenn die Aufgabe wahrgenommen bzw. die Regelung erlassen wird · **O** freiwillig. Typ: **A** Rechtserlass · **A/B** je nach Ausgestaltung – nur in die Sammlung, soweit rechtsetzend. Die Nummer gilt für Schulgemeinden; zu Einheitsgemeinden siehe unten.

| Nr. | Dokument | Pflicht | Typ | Hinweis |
| --- | --- | --- | --- | --- |
| 1 | Gemeinde – Behörden – Verwaltung |  |  |  |
| 100.1 | Gemeindeordnung (Schulgemeindeordnung) | P | A | Gemeindeerlass, «Ordnung» |
| 100.2 | Organisationsstatut der Schule | P | A | normative Bestimmungen |
| 100.3 | Geschäftsordnung der Schulpflege | P | A | Behördenerlass |
| 100.4 | Unterschriften- und Kompetenzenreglement | B | A | wenn selbstständiger Erlass |
| 100.5 | Finanzkompetenzenreglement | B | A | wenn separater Erlass |
| 100.6 | Reglement zur Ausgabenbewilligung | O | A/B |  |
| 110.1 | Entschädigungsverordnung der Behörden | B | A |  |
| 110.1.1 | Entschädigungsreglement (Ansätze, Ausführung) | B | A | zur Verordnung |
| 120.1 | Personalverordnung / Personalreglement | O | A |  |
| 120.1.1 | Vollziehungsbestimmungen zur Personalverordnung | O | A |  |
| 120.2 | Besoldungs- / Lohnreglement | B | A | wenn eigenständig |
| 120.3 | Spesenreglement | O | A/B |  |
| 130.1 | Reglement Informationsverwaltung und Archivierung | B | A/B | normative Teile |
| 130.2 | Datenschutzreglement | O | A/B |  |
| 130.3 | ICT-Nutzungsreglement Schülerinnen und Schüler | O | A/B |  |
| 130.4 | BYOD-Reglement | O | A/B |  |
| 130.5 | Reglement Videoüberwachung | B | A | bei Anlage mit Videoüberwachung |
| 140.1 | Reglement über Behördenkommissionen | B | A |  |
| 140.2 | Reglement über beratende Kommissionen | O | A/B |  |
| 150.1 | Anschluss- und Zusammenarbeitsverträge, Zweckverbandsstatuten | B | A | Pflicht nach Leitfaden Rz. 6, je Vertrag eine Nummer |
| 2 | Schulbetrieb |  |  |  |
| 200.1 | Schulordnung / Schulhausordnung | B | A/B | bei verbindlichen allgemeinen Regeln |
| 200.2 | Hausaufgabenreglement | O | A/B |  |
| 200.3 | Reglement Nutzung privater elektronischer Geräte | O | A/B |  |
| 210.1 | Reglement Elternmitwirkung | B | A/B |  |
| 220.1 | Reglement Klassenlager und Exkursionen | O | B | nur, wenn rechtsetzend (z. B. Elternbeiträge) |
| 3 | Schulergänzende Angebote |  |  |  |
| 300.1 | Tagesstrukturreglement | B | A/B |  |
| 300.1.1 | Betreuungstarif | B | A/B | zum Tagesstrukturreglement |
| 4 | Sport, Freizeit und Schulanlagen |  |  |  |
| 400.1 | Reglement ausserschulische Nutzung von Schulanlagen | O | A |  |
| 400.1.1 | Tarifordnung Vermietung von Schulräumen | B | A | zum Nutzungsreglement |
| 400.2 | Schulraumbenutzungsreglement | O | A |  |
| 400.3 | Hausordnung für externe Nutzerinnen und Nutzer | O | A/B |  |
| 400.4 | Parkplatzreglement Schulanlagen | O | A |  |
| 410.1 | Turnhallen-Nutzungsordnung | O | A |  |
| 410.2 | Reglement Aussenanlagen und Sportplätze | O | A |  |
| 5 | Finanzen – Gebühren |  |  |  |
| 500.1 | Gebührenverordnung | B | A | Gemeindeerlass |
| 500.2 | Gebührenreglement / Gebührentarif | B | A | Behördenerlass |
| 510.1 | Erlass über die Haushaltführung (z. B. Globalbudget) | B | A | generell-abstrakt, Leitfaden Rz. 8 |

Tarife, die nur zu einem Reglement gehören, erhalten dessen Nummer mit Zusatz (400.1.1); themenübergreifende Gebührenerlasse stehen im Sachgebiet 5.

## Ergänzung: Dokumente, die im Katalog fehlen

Geprüft am 4.12.2026: alle 935 Dokumente der 16 im Prototyp erfassten Rechtssammlungen gegen den Pflichtkatalog sowie die Beispiele in Anhang 2 des Leitfadens. Folgende Erlasse werden von Schulen bzw. im Sachgebiet «Schule» mehrfach veröffentlicht, haben aber keinen Eintrag im Katalog. Vorschlag: in den Katalog aufnehmen und so nummerieren.

| Nr. | Dokument | Pflicht (Vorschlag) | Belege im Prototyp | Grundlage |
| --- | --- | --- | --- | --- |
| 120.4 | Reglement unbesoldete Urlaube (Personal) | O | Meilen | Personalrecht |
| 130.6 | Reglement Foto- und Videoaufnahmen (Bildrechte) | O | Schule Trüllikon | Datenschutz |
| 150.2 | Anschlussvertrag oder Zweckverband Schulpsychologischer Dienst | B | Sek Dübendorf-Schwerzenbach, Fehraltorf, SKM (Zweckverband Andelfingen) | Leitfaden Anhang 2; interkommunale Verträge gehören in die Sammlung |
| 150.3 | Verträge über Schulgeld und Aufnahme auswärtiger Schülerinnen und Schüler | B | Meilen (Verträge mit Herrliberg und Uetikon) | § 11 VSG, Schulgeld |
| 230.1 | Reglement Absenzen, Dispensationen und Jokertage | B | Sek Dübendorf-Schwerzenbach, Fehraltorf | Leitfaden Anhang 2 |
| 230.2 | Reglement Schulgelder und Beiträge an externe Schulen | O | Meilen (2 Reglemente), Fehraltorf | § 11 VSG |
| 310.1 | Reglement Schulzahnpflege | B | Schule Trüllikon, SKM, Meilen, Fehraltorf | Verordnung über die Schul- und Volkszahnpflege (LS 818.22) |
| 310.2 | Reglement / Beitragsreglement Musikschule | B | Meilen, Dübendorf | Leitfaden Anhang 2 |
| 310.3 | Benutzungsordnung Schul- bzw. Gemeindebibliothek | O | Winkel, Meilen, Fehraltorf | Leitfaden Anhang 2 |
| 310.4 | Reglement Aufgabenhilfe (z. B. Ufzgi-Club) | O | Sek Dübendorf-Schwerzenbach | Leitfaden Anhang 2 |
| 320.1 | Reglement Schulweg und Schülertransport | B | Schule Trüllikon, Meilen | § 8 Abs. 3 VSV |
| 300.2 | Elternbeitragsreglement (Hort, Betreuung, Lager) | B | Schule Bachenbülach, Fehraltorf, Gemeinde Trüllikon | Elternbeiträge |
| 420.1 | Reglement freiwilliger Schulsport, Ski- und Sportlager | O | Meilen | Leitfaden Anhang 2 |
| 510.2 | Reglement Rechnungsvisum | O | SKM | Finanzkompetenzen |

Ausserdem in einzelnen Sammlungen, für eine Aufnahme zu selten: Reglement Berufsvorbereitungsjahr, Mittelschulvorbereitung, Reglement Sozialbeiträge, Schularealordnung (passt zu 400.3), Ausschuss Sonderpädagogik (passt zu 140).

**Pflichtveröffentlichung ausserhalb der Rechtssammlung:** Das Verzeichnis der Informationsbestände (VIB) fehlt im Katalog. Gemeinden und Schulgemeinden müssen es nach § 14 Abs. 4 IDG erstellen und öffentlich zugänglich machen; es ist kein Rechtserlass und erhält deshalb keine Nummer. In den erfassten Sammlungen veröffentlichen es nur drei Organisationen (SKM, Hochfelden, Fehraltorf), keine Primar- oder Sekundarschulgemeinde ausser der SKM.

## Dokumente ohne Nummer

Nicht rechtsetzende Führungsdokumente (Typ B) und ergänzende Dokumente (Typ C) gehören nicht in die Rechtssammlung (Leitfaden Rz. 7 und 8). Sie werden auf der Schulwebsite separat veröffentlicht, ohne Nummer aus dieser Systematik. Soll eines trotzdem in der Sammlung erscheinen, braucht es den Vermerk «nicht rechtsetzend».

- Schulprogramm (Pflicht, Typ B)
- Ordnungssystem / Aktenplan (Pflicht, Typ B)
- Informationssicherheitsleitlinie (Typ B)
- ICT-Nutzungsreglement Mitarbeitende (Typ B, internes Personalrecht)
- Geschäftsordnung der Schulkonferenz (Typ B)
- Schülerpartizipationsreglement (Typ B)
- Reglement für Weiterbildungen (Typ B)
- Richtlinien zum Umgang mit Disziplinarmassnahmen (Typ B)
- Beschlüsse, Budget, Rechnung, Protokolle, Merkblätter und Formulare
- Verzeichnis der Informationsbestände (Pflicht nach § 14 Abs. 4 IDG, separat veröffentlichen)

## Einheitsgemeinden

In einer Einheitsgemeinde gibt es nur eine Rechtssammlung, die der politischen Gemeinde mit neun Sachgebieten (Leitfaden Anhang 1). Die Schule liegt dort im **Sachgebiet 4 «Schule & Bildung – Sport – Freizeit – Kultur»**; Organisation, Personal, Entschädigung und Informationsverwaltung regelt die Gemeinde gemeinsam im Sachgebiet 1, Gebühren im Sachgebiet 6. Vorschlag für die Zuordnung:

| Schulgemeinde (Anhang 2) | Einheitsgemeinde (Anhang 1) |
| --- | --- |
| 100.1 Gemeindeordnung | 100.1 Gemeindeordnung der politischen Gemeinde |
| 100.2 Organisationsstatut der Schule | 400.1 |
| 100.3 Geschäftsordnung der Schulpflege | 400.2 |
| 110 / 120 / 130 Entschädigung, Personal, Informationsverwaltung | Erlasse der Gemeinde in 110 / 120 / 130; schulspezifische Ergänzungen dort mit eigener Nummer |
| 200 Schulordnung · 210 Mitwirkung · 220 Lager | 410 · 420 · 430 |
| 300 Tagesstrukturen | 440 |
| 400 Schulanlagen · 410 Sportanlagen | 450 · 460 |
| 500 Gebühren | Sachgebiet 6 (Finanzen – Steuern – Gebühren) |

Hat die Gemeinde ihr Sachgebiet 4 bereits anders gegliedert, gilt deren Gliederung; die Tabelle dient dann als Zuordnungshilfe. Nach Anhang 1 führen auch politische Gemeinden ohne Schulaufgaben das Sachgebiet «Schule».

## Regeln für Vergabe und Pflege

- **Nummer bleibt fest.** Eine Revision behält die Nummer; das Datum «Gültig seit» ändert. Frühere Fassungen werden ins Archiv verschoben, nicht neu nummeriert.
- **Keine Wiederverwendung.** Wird ein Erlass aufgehoben, wird er aus der Sammlung entfernt; seine Nummer wird nicht neu vergeben.
- **Zehnerschritte für Gruppen, Laufnummern für Erlasse.** Neue Gruppen erhalten die nächste freie Zehnerzahl (160, 170 …), neue Erlasse die nächste Laufnummer der Gruppe.
- **Bezeichnung nach Leitfaden.** Erlass der Gemeinde (Gemeindeversammlung bzw. Urne) = «Verordnung», Ausnahme Gemeindeordnung; Erlass der Schulpflege = «Reglement».
- **Titel in der Liste:** Nummer · Titel · Gültig seit, z. B. «120.1 · Personalverordnung · 01.08.2022». Kein Datum im Titel.
- **Dateiname:** <Nummer>_<Gültig seit JJJJ-MM-TT>_<Kurztitel>.pdf, z. B. 120.1_2022-08-01_Personalverordnung.pdf. Das Datum im Dateinamen unterscheidet Fassungen.
- **Vorab festlegen und veröffentlichen.** Die Systematik wird von der Schulpflege beschlossen und mit der Sammlung veröffentlicht (Leitfaden: Gliederung starr, vorab festgelegt).

## Anwendungsbeispiel Sekundarschule Bülach

Die Sammlung der Sek Bülach ist heute in fünf Rubriken gegliedert; die Titel beginnen mit einem Datum, eine Erlassnummer gibt es nicht (Erfassung im Prototyp vom 17.11.2026). Zuordnung nach diesem Vorschlag:

| Heutiger Titel | Neue Nr. | Neuer Titel |
| --- | --- | --- |
| 2022.01.01 Gemeindeordnung | 100.1 | Gemeindeordnung |
| 2026.04.01 Geschäftsordnung ab 01.04.2026 def_signed | 100.3 | Geschäftsordnung der Schulpflege |
| 2010.08.16 Entschädigungsverordnung | 110.1 | Entschädigungsverordnung |
| 2024.03.07 Anpassung RPK Entschädigung ab 01.01.2024 | 110.1.1 | Entschädigung RPK – zu prüfen, ob Erlass oder Beschluss |
| 2022.08.01 Personalverordnung | 120.1 | Personalverordnung |
| 2022.08.01 Personalverordnung Vollziehungsbestimmungen | 120.1.1 | Vollziehungsbestimmungen zur Personalverordnung |
| 2022.08.01 Personalverordnung Anhang BWS | 120.1.2 | Anhang BWS zur Personalverordnung |
| 2011.04.12 Reglement VideoüberwachungSchulanlagen | 130.5 | Reglement Videoüberwachung Schulanlagen |
| 2018 Reglement Klassenlager, Wintersportlager, Projektwochen, Exkursionen und Schulreisen | 220.1 | Reglement Klassenlager und Exkursionen |
| 2023.08.01 Erlass über die Haushaltführung mit Globalbudget | 510.1 | Erlass über die Haushaltführung mit Globalbudget |
| 2024.06.06 Gebührenverordnung | 500.1 | Gebührenverordnung |
| 2024.06.11 Gebührentarif | 500.2 | Gebührentarif |

In der erfassten Sammlung nicht gefunden: **100.2 Organisationsstatut** (Pflicht) – prüfen, ob es besteht und veröffentlicht werden muss.

## Offene Punkte

| Punkt | Status |
| --- | --- |
| Die Einstufung Pflicht/Typ im Pflichtkatalog des Prototyps ist fachlich noch nicht geprüft; sie bestimmt, welche Dokumente eine Nummer erhalten. | Offen |
| Ob die Videoüberwachung in 130 (Datenschutz) oder 400 (Schulanlagen) steht – Vorschlag 130, weil der Leitfaden Datenschutz dem Sachgebiet 1 zuordnet. | Offen |
| Ob die Finanzkompetenzen in 100 (Kompetenzen, Anhang 1) oder 510 (Haushalt) stehen – Vorschlag 100. | Offen |
| Kreisschulgemeinden mit mehreren Gemeinden: ob Anschlussverträge mit Nachbargemeinden bestehen, die nach Leitfaden Rz. 6 in 150 gehören. | Offen |
| Konkordanz für Einheitsgemeinden: mit einer Gemeinde abgleichen, die ihr Sachgebiet 4 bereits nummeriert hat (z. B. Dübendorf oder Meilen). | Offen |
| Pflichtstufe der ergänzten Dokumente (Schulzahnpflege, Schulweg und Transport, Musikschule) mit dem Volksschulamt bzw. der Gesundheitsdirektion klären – B heisst: Pflicht, sobald die Schule die Aufgabe selbst regelt. | Offen |

## Nächste Schritte

| Schritt | Status |
| --- | --- |
| Nummernplan mit Gemeindeamt bzw. Schulpflege abstimmen | Offen |
| Nummer als Feld im Muster führen | Im Test |
| Nummer als Feld im Pflichtkatalog führen | Offen |
| In der Beta-Prüfung den Verwaltungen zur Bestätigung vorlegen | Offen |
