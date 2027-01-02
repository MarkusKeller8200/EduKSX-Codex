# Vorabkontrolle – EduKSX-Codex (#8)

Stand: 2027-01-02 · Modulversion: 0.1.0 · Status: **Start mit Stufe 1 entschieden** am 02.01.2027; Stufen 2 und 3 offen. Arbeitshilfe, keine
Rechtsberatung; durch eine Fachperson noch nicht geprüft
([Prüfauftrag](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/PRUEFAUFTRAG-DATENSCHUTZ.md) Frage 12).

Das Dokument beantwortet, ob Codex vor dem Start in der Produktion der Datenschutzbeauftragten des Kantons Zürich (DSB) vorzulegen ist. Teil 4
ist der Entwurf der Mitteilung, falls ja. Die Risiken stehen in der
[Folgenabschätzung](DATENSCHUTZ-FOLGENABSCHAETZUNG.md), die Daten im [Verzeichnis](DATENSCHUTZ-VERZEICHNIS.md).

## 1. Ergebnis

**Entscheid 02.01.2027 (Projektverantwortliche:r, Kachel):** Codex startet in der Produktion ohne KI und ohne Gemeindekonten (Stufe 1). Vor dem Start gibt
es keine Vorabkontrolle. Die Bedingungen in Teil 5 und die Freigabe zum Ausrollen bleiben nötig.

| Stufe | Umfang | Vorabkontrolle | Status |
| --- | --- | --- | --- |
| 1 | Codex öffentlich in der Produktion, Konten nur für die zentrale Redaktion, «Fragen (KI)» aus, keine Gemeinde nutzt Codex im Auftrag | **nach dieser Einschätzung nicht nötig** | 🟢 Erledigt, entschieden 02.01.2027 |
| 2 | Eine Gemeinde oder Schule pflegt ihre Sammlung selbst in Codex, KI aus | **voraussichtlich nicht nötig**; die Gemeinde macht ihre eigene Folgenabschätzung und entscheidet | Offen, je Gemeinde |
| 3 | «Fragen (KI)» eingeschaltet, sobald ein öffentliches Organ Codex einsetzt | **voraussichtlich nötig** (neue Technologie, § 24 Abs. 1 lit. c IDV) | Offen |

Stufe 1 setzt voraus, dass Codex auf eigene Verantwortung einer privaten Betreiberin läuft, als Hilfsmittel neben der amtlichen
Publikation (CX17). Betreibt es eine Schule oder Gemeinde, gilt Stufe 2. In `.github/blueprint.toml` steht `oeffentliches_organ = true`; das
passt zu Stufe 2 und 3. Wer Betreiberin ist, legt Projektverantwortliche:r fest (Impressum).

## 2. Rechtslage

Gelesen im Bestand von Codex (Stand 17.11.2026): IDG in der Fassung vom 01.05.2024, IDV Nachtrag 108, DSG in der Fassung vom 07.07.2025.

| Norm | Inhalt | Folge für Codex |
| --- | --- | --- |
| § 3 Abs. 1 IDG | Öffentliche Organe sind Behörden von Kanton und Gemeinden sowie Private, die mit öffentlichen Aufgaben betraut sind | Eine private Betreiberin ohne Auftrag fällt nicht darunter |
| § 10 Abs. 1 IDG | Das öffentliche Organ bewertet bei **jeder** beabsichtigten Bearbeitung von Personendaten die Risiken (Folgenabschätzung) | Pflicht jeder Gemeinde, die Codex einsetzt; sie kann unsere Folgenabschätzung als Grundlage nehmen |
| § 10 Abs. 2 IDG | Nur bei **besonderen Risiken** geht das Vorhaben vorab an die DSB (Vorabkontrolle) | Prüfung in Teil 3 |
| § 24 IDV | Merkmale besonderer Risiken, Inhalt der Mitteilung | Teile 3 und 4 |
| § 6 IDG, § 25 IDV | Bearbeiten im Auftrag nur mit schriftlichem Auftrag | Vertrag mit jeder Gemeinde, ab Stufe 2 |
| Art. 22 und 23 DSG | Folgenabschätzung bei **hohem** Risiko; bleibt es hoch, vorher Stellungnahme des EDÖB | Stufe 1: kein hohes Risiko erkennbar |
| Art. 24 DSG, § 12a IDG | Verletzungen der Datensicherheit melden: Private dem EDÖB (Art. 24 DSG), öffentliche Organe der DSB (§ 12a IDG) | Ablauf vor dem Start festlegen |
| Art. 9 und 19 DSG | Auftragsbearbeiter nur mit Vertrag oder Gesetz; Betroffene informieren | Vertrag mit dem Hoster, vollständige Datenschutzerklärung |

**Totalrevision des IDG:** vom Kantonsrat am 23.03.2026 beschlossen, in Kraft voraussichtlich Mitte 2027
([datenrecht.ch](https://datenrecht.ch/en/kt-zh-totalrevision-des-idg-verabschiedet/)). Danach sind Paragrafen und Ergebnis neu zu prüfen.

**Nicht eingesehen:** das [Merkblatt Vorabkontrolle](https://docs.datenschutz.ch/u/d/publikationen/formulare-merkblaetter/merkblatt_vorabkontrolle.pdf)
und das [Merkblatt zu KI](https://docs.datenschutz.ch/u/d/publikationen/formulare-merkblaetter/Merkblatt-Vorgehen-beim-Einsatz-von-KI-in-oeffentlichen-Organen.pdf)
der DSB im Volltext. Vor einer Einreichung abgleichen.

## 3. Prüfung der besonderen Risiken (§ 24 Abs. 1 IDV)

Die Liste ist nicht abschliessend («insbesondere»).

| Merkmal | Stufen 1 und 2 (KI aus) | Stufe 3 (KI ein) |
| --- | --- | --- |
| a. Abrufverfahren | Nein. Öffentlich abrufbar sind publizierte Erlasse. Konten, Empfänger und Korrekturen ruft keine andere Stelle ab | wie links |
| b. Vielzahl besonderer Personendaten | Nein. Codex hat kein Feld dafür. Zufällig könnten sie in einem hochgeladenen Dokument stehen; die Redaktion prüft vor dem Publizieren | Nein, aber Fragen sind Freitext und könnten sie enthalten |
| c. neue Technologien | Nein. Webanwendung mit Datenbank; Texterkennung läuft auf dem eigenen Server. Über den MCP-Server lesen KI-Assistenten nur öffentliche Daten | **Ja**, nach verbreiteter Ansicht gilt KI als neue Technologie |
| d. mindestens drei Organe bearbeiten gemeinsam | Nein. Jede Gemeinde pflegt nur ihre Sammlung. ZU PRÜFEN, sobald drei Gemeinden Konten haben | wie links |
| e. grosse Anzahl von Personen | Eher nein. Wenige Konten. Viele lesen ohne Konto; von ihnen fallen nur technische Angaben an (IP-Adresse, Browser). ZU PRÜFEN durch die Fachperson | Eher nein, gleicher Vorbehalt |

## 4. Entwurf der Mitteilung an die DSB (§ 24 Abs. 2 IDV)

Nur einreichen, wenn der Entscheid es verlangt. Einreichen muss das **öffentliche Organ**, das Codex einsetzt, nicht das Projekt. Angaben in
[Klammern] ergänzt die einreichende Stelle; Namen und Adressen gehören nicht in dieses öffentliche Repository.

> **Betreff:** Vorabkontrolle nach § 10 Abs. 2 IDG: Einsatz von EduKSX-Codex
>
> **a. Beschreibung.** [Gemeinde] will ihre Rechtssammlung mit EduKSX-Codex führen und veröffentlichen. Codex zeigt Erlasse mit Fassungen und
> Gültigkeit, öffentlich und ohne Anmeldung. Mitarbeitende der [Stelle] pflegen die Sammlung mit einem persönlichen Konto. Auf Wunsch
> beantwortet «Fragen (KI)» Fragen zur Rechtssammlung: Die fragende Person hinterlegt einen eigenen Schlüssel bei einem KI-Anbieter (Schweiz,
> EU oder USA). Übermittelt werden die Frage, höchstens drei vorangehende Fragen mit Antworten, der Name der Gemeinde und öffentliche Textstellen.
> Bearbeitet werden Name, E-Mail und Rolle der Konten, Funktionsadressen für Mitteilungen, ein Verlauf der Änderungen, ein
> Sicherheitsprotokoll sowie IP-Adresse und Browser bei der Nutzung. Felder für besondere Personendaten gibt es nicht.
> Betrieb: [Betreiberin], Server und Sicherungen bei Infomaniak in der Schweiz.
>
> **b. Rechtslage.** Aufgabe: Führung und Veröffentlichung der Rechtssammlung nach [Bestimmung]. Personendaten werden nur bearbeitet, soweit
> das dafür geeignet und erforderlich ist (§ 8 Abs. 1 IDG). Der Betrieb ist ein Bearbeiten im Auftrag (§ 6 IDG, § 25 IDV), Vertrag vom
> [Datum]. Anlass der Vorlage ist der Einsatz neuer Technologien (§ 24 Abs. 1 lit. c IDV). Bei Anbietern ausserhalb der Schweiz ist § 19 IDG
> zu beurteilen.
>
> **c. Massnahmen.** Zweiter Faktor für alle Konten der Redaktion und Administration; Rechte je Gemeinde; Löschfristen [erst nennen, wenn
> eingeschaltet]; verschlüsselte Sicherungen mit geprobter Wiederherstellung [erst nennen, wenn in der Produktion geprobt]. Für die KI: abschaltbar; Fragen und Antworten werden nicht gespeichert; E-Mail-, Telefon- und
> AHV-Nummern sowie Namen mit Anrede, Titel oder Funktion weist Codex zurück (Namen ohne Anrede erkennt es nicht); Hinweis, keine
> Personendaten einzugeben. Einzelheiten: Folgenabschätzung in der Beilage.
>
> **Beilagen:** Folgenabschätzung, Verzeichnis der Bearbeitungen, Vertrag mit der Betreiberin, Liste der Unterauftragnehmer.
>
> **Fragen:** Genügen die Massnahmen für «Fragen (KI)» mit eigenem Schlüssel? Sind Anbieter in den USA zulässig, wenn die Person den Vertrag
> selbst abschliesst?

## 5. Bedingungen vor dem Start in der Produktion (Stufe 1)

| Nr. | Bedingung | Wer | Status |
| --- | --- | --- | --- |
| V1 | Entscheid zu Teil 1 in [DATENSCHUTZ.md](DATENSCHUTZ.md) festhalten | Projektverantwortliche:r | 🟢 Erledigt (02.01.2027) |
| V2 | Betreiberin und Adresse für Datenschutz im Impressum (`CODEX_IMPRESSUM_*`) | Projektverantwortliche:r | Offen |
| V3 | Vertrag zur Auftragsbearbeitung mit Infomaniak, auch für Sicherung und E-Mail (MarKusSX-Operation, KONZEPT-COMPLIANCE D5) | Projektverantwortliche:r | Offen |
| V4 | `CODEX_KI=false` im Stack der Produktion; danach in der Administration prüfen, dass «Fragen» aus ist | Betrieb | Offen |
| V5 | Datenschutzerklärung: Verantwortliche, Zwecke, Empfänger und anwendbares Recht je Stufe (Art. 19 DSG); Speicherung von IP-Adresse und Browser in der Sitzung, Protokolle, Angriffserkennung, Hoster und Fristen; Abschnitt zur KI anpassen (#132) | Codex | Offen |
| V6 | Vorschau der Löschfristen prüfen, dann einschalten (#79) | Projektverantwortliche:r | Offen |
| V7 | Datenbank und Volume `storage` in der Produktion sichern, Wiederherstellung dort proben (BETRIEB.md) | Betrieb | Offen |
| V8 | Kein Cloudflare-Proxy vor Codex, weil es eine Anmeldung hat (Operation E31); nur DNS | Betrieb | Offen |
| V9 | Mitteilungen und «Angaben prüfen» bleiben aus bzw. ohne Kampagne, bis der E-Mail-Dienst geprüft ist (#78) | Betrieb | Offen |
| V10 | Ablauf bei Datenschutzverletzungen festlegen, mit Meldestelle | Projektverantwortliche:r | Offen |
| V11 | Ablauf, um ein publiziertes Dokument mit Personendaten sofort zu entfernen: Die Oberfläche löscht nur Entwürfe (#132) | Codex | Offen |

Ab Stufe 2 zusätzlich: Rechtsgrundlage je Zweck im Verzeichnis (§ 8 IDG, heute «offen»), Vertrag je Gemeinde, deren Folgenabschätzung, Nachweis ISMS (#111), Archivangebot (#108), Prüfung durch die Fachperson.
