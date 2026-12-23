import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { alleDokumente, link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Abgleich() {
    const R = D.rechtsgrundlagen;
    const E = R.eintraege;
    const mitV = E.filter((e) => e.anzahl_versionen);
    // je Erlass einmal zählen, auch wenn mehrere Einträge auf ihn zeigen
    const erlasse = new Map(
        mitV.map((e) => [e.fundstelle.split(' / ')[0], e.anzahl_versionen]),
    );
    const anzErl = erlasse.size;
    const anzV = [...erlasse.values()].reduce((n, k) => n + k, 0);
    const bund = mitV.filter((e) => e.ebene === 'Bund');
    const orgs = D.organisationen;
    return (
        <>
            <Titel>{'Versionen & Abgleich'}</Titel>
            <Kopf
                titel="Versionen & Abgleich"
                unter="Wie EduKSX-Codex neue Fassungen findet und übernimmt. Alte Versionen bleiben erhalten; bei jedem Dokument zeigt «⟲ n» die Anzahl Versionen, ein Klick öffnet die Historik."
            />
            <div className="karten">
                <div className="karte">
                    <div className="titel">Fedlex – Bundesrecht</div>
                    <div className="zahl">
                        {
                            E.filter(
                                (e) =>
                                    e.ebene === 'Bund' ||
                                    e.ebene === 'International',
                            ).length
                        }
                    </div>
                    <div className="small muted">
                        {bund.length
                            ? `${bund.reduce((n, e) => n + e.anzahl_versionen, 0)} Fassungen («Stand am») über den Fedlex-SPARQL-Endpunkt`
                            : 'Stand noch nicht abgefragt'}
                    </div>
                </div>
                <div className="karte">
                    <div className="titel">ZH-Lex – kantonale Erlasse</div>
                    <div className="zahl">{anzErl}</div>
                    <div className="small muted">{`${anzV} Versionen (Nachträge), abgerufen ${R.zhlex_abgerufen}`}</div>
                </div>
                <div className="karte">
                    <div className="titel">Textfassungen (Markdown)</div>
                    <div className="zahl">
                        {Object.keys(D.texte.erlasse).length}
                    </div>
                    <div className="small muted">
                        <Link href={link('texte')}>Erlasse aufbereitet →</Link>
                    </div>
                </div>
                <div className="karte">
                    <div className="titel">Rechtssammlungen der Gemeinden</div>
                    <div className="zahl">{orgs.length}</div>
                    <div className="small muted">{`Analyse v1, erfasst ${orgs[0].analysiert_am}`}</div>
                </div>
            </div>
            <section className="karte">
                <h2>Ablauf eines Abgleichs</h2>
                <ol>
                    <li>
                        <strong>Suchen: </strong>je Quelle ein Leser – ZH-Lex
                        über die Suche nach Ordnungsnummer und die «Historie
                        Nachtragsnr.», Fedlex über «Stand am», Gemeinde-Websites
                        über die bekannte Struktur (Menüpfad, Ordner, Tabellen).
                    </li>
                    <li>
                        <strong>Vergleichen: </strong>jedes Dokument hat eine
                        feste Kennung (LS-/SR-Nummer bzw. Organisation +
                        Erlassnummer oder normalisierter Titel). Neu ist eine
                        Version, wenn sich Nachtrag, Stand,
                        Veröffentlichungsdatum, Dateidatum oder Prüfsumme der
                        Datei ändert.
                    </li>
                    <li>
                        <strong>Prüfliste: </strong>Treffer landen als «neu»,
                        «geändert» oder «nicht mehr publiziert» in einer
                        Prüfliste – nichts wird ohne Bestätigung übernommen.
                    </li>
                    <li>
                        <strong>Übernehmen: </strong>bestätigte Änderungen
                        werden als neue Version angehängt; die bisherige wird
                        «abgelöst», aber nie gelöscht. Bei Gemeinden zählt die
                        Analyse-Version eins hoch, mit Datum.
                    </li>
                    <li>
                        <strong>Rhythmus: </strong>geplanter Lauf (z. B.
                        wöchentlich ZH-Lex, monatlich Gemeinden) und auf
                        Knopfdruck; Ergebnis als Mitteilung an die
                        verantwortliche Person.
                    </li>
                </ol>
            </section>
            <h2>Stand je Organisation</h2>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Organisation',
                                'Analyse',
                                'Zuletzt analysiert',
                                'Dokumente',
                                'mit Datum',
                                'mit Version im Titel',
                            ].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {orgs.map((o, i) => {
                            const docs = alleDokumente(o.sections);
                            return (
                                <tr key={i}>
                                    <th scope="row">
                                        <Link href={link('org', o.id)}>
                                            {o.kurz}
                                        </Link>
                                    </th>
                                    <td>{`Version ${o.analyse_version}`}</td>
                                    <td>{o.analysiert_am}</td>
                                    <td className="zahlrechts">
                                        {docs.length}
                                    </td>
                                    <td className="zahlrechts">
                                        {
                                            docs.filter(
                                                (d) => d.veroeffentlicht,
                                            ).length
                                        }
                                    </td>
                                    <td className="zahlrechts">
                                        {docs.filter((d) => d.version).length}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Tabellenrahmen>
            <p className="small muted">
                «mit Datum»: Veröffentlichungsdatum laut Website. Wo die Website
                keines zeigt, ergänzt der nächste Abgleich das Dateidatum
                (gekennzeichnet «aus Datei»). «Gültig seit» (Inkraftsetzung)
                wird getrennt geführt. Konzept: docs/KONZEPT-CODEX-VERSIONEN.md.
            </p>
        </>
    );
}
