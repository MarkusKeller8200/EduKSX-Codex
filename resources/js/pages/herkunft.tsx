import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import {
    Badge,
    Extern,
    Kopf,
    KlasseBadge,
    EbeneBadge,
} from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { link, nachEbene } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Herkunft() {
    const R = D.rechtsgrundlagen;
    const E = R.eintraege;
    const nach: Record<string, number> = {};
    E.forEach((e) => {
        nach[e.herkunft] = (nach[e.herkunft] || 0) + 1;
    });
    const beschreibung: Record<string, string> = {
        Fedlex: 'Systematische Rechtssammlung (SR) des Bundes – geltendes Bundesrecht und Staatsverträge, dauerhafte ELI-Links.',
        'ZH-Lex':
            'Zürcher Gesetzessammlung: Loseblattsammlung (LS) = geltendes kantonales Recht nach Sachgebieten; Offizielle Sammlung (OS) = Erlasse und Änderungen chronologisch.',
        Gemeindeamt:
            'Gemeindeorganisation, Musterordnungen, Leitfaden systematische Rechtssammlung, Verzeichnis der Gemeinden.',
        Volksschulamt:
            'Erläuterungen und Vollzugshilfen für die Volksschule (Organisation, Personal, Unterricht) – keine amtliche Publikation der Erlasse selbst.',
        Bildungsrat:
            'Bildungsratsbeschlüsse (BRB) zu Lehrplan, Lektionentafel, Lehrmitteln und Beurteilung.',
        Kommunal:
            'Systematische Rechtssammlung der Schulgemeinde bzw. der Gemeinde mit Schulaufgaben: Gemeindeordnung, Organisationsstatut, Geschäftsordnung, Personal- und Entschädigungsverordnung, Reglemente. Platzhalter «Schule XYZ» – wird durch die gewählte Schulgemeinde ersetzt.',
    };
    const weitere = [
        [
            'Rechtsgrundlagen für öffentliche Schulen im Kanton Zürich',
            `Ausgangsliste mit ${E.length} Einträgen (Bund bis Gemeinde), Stand der Recherche ${R.stand} – abgelegt in quellen/`,
            link('rechtsgrundlagen'),
        ],
        [
            'Leitfaden systematische Rechtssammlung',
            'Gemeindeamt / VZGV, Juni 2018, Ergänzung Februar 2019 – abgelegt in quellen/',
            link('grundlagen'),
        ],
        [
            'Verzeichnis der Gemeinden des Kantons Zürich',
            'Gemeindeamt, Stand 1. Juli 2026 – Schulgemeinden und Gemeinden mit Schulaufgaben',
            null,
        ],
        [
            'Liste politische Gemeinden',
            'Gemeindeamt – Verwaltungs-E-Mail, daraus die Websites der 160 Gemeinden',
            null,
        ],
        [
            'Websites der Gemeinden und Schulgemeinden',
            `${D.organisationen.length} Rechtssammlungen, Stand ${D.stand} – alle Dokumentlinks führen auf die Originale`,
            link('vergleich'),
        ],
    ];
    const KAT = R.quellenkatalog;
    const katalog = R.quellenklassen.map((k, i) => {
        const q = nachEbene(
            KAT.filter((x) => x.klasse === k.klasse),
            (x) => [x.name, x.ebene],
        );
        return (
            <Fragment key={i}>
                <h3>
                    <KlasseBadge k={k.klasse} />
                    {` ${k.titel} (${q.length})`}
                    <span className="small muted">{` – Aufnahme: ${k.aufnahme}`}</span>
                </h3>
                <Tabellenrahmen>
                    <table className="kompakt">
                        <thead>
                            <tr>
                                {[
                                    'Quelle',
                                    'Ebene',
                                    'Herausgeber',
                                    'Inhalt',
                                    'Verbindlichkeit',
                                    'Versionierung',
                                    'Priorität',
                                ].map((x, i) => (
                                    <th key={i} scope="col">
                                        {x}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {q.map((x, i) => (
                                <tr key={i}>
                                    <th scope="row">
                                        {x.url ? (
                                            <Extern
                                                url={x.url}
                                                text={`${x.name} ↗`}
                                            />
                                        ) : (
                                            <>
                                                <span>{x.name}</span>{' '}
                                                <Badge
                                                    cls="warnung"
                                                    sym="…"
                                                    text={
                                                        x.name.indexOf('XYZ') >=
                                                        0
                                                            ? 'Platzhalter'
                                                            : 'je Bezirk'
                                                    }
                                                />
                                            </>
                                        )}
                                    </th>
                                    <td>{x.ebene}</td>
                                    <td>{x.herausgeber}</td>
                                    <td>{x.inhalt}</td>
                                    <td>{x.verbindlichkeit}</td>
                                    <td>{x.versionierung}</td>
                                    <td>{x.prioritaet}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Tabellenrahmen>
            </Fragment>
        );
    });
    return (
        <>
            <Titel>Publikationsquellen</Titel>
            <Kopf
                titel="Publikationsquellen"
                unter="Woher die Rechtsgrundlagen und Daten in EduKSX-Codex stammen. Massgebend ist immer die amtliche Publikation; herausgebende Behörde, massgebende Publikationsstelle und Downloadort werden getrennt geführt."
                aktionen={
                    <>
                        <Link className={knopf()} href={link('abgleich')}>
                            {'Versionen & Abgleich'}
                        </Link>
                    </>
                }
            />
            <h2>{`Quellenkatalog nach Klassen A–F (${KAT.length} Quellen)`}</h2>
            {katalog}
            <h2>Massgebende Publikationsquellen der Rechtsgrundlagen-Liste</h2>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            {[
                                'Ebene',
                                'Massgebende Quelle',
                                'Was dort publiziert wird',
                                'Einträge in der Liste',
                            ].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {nachEbene(R.publikationsquellen, (q) => [
                            q.behoerde || q.ebene,
                            q.name,
                        ]).map((q, i) => {
                            const key =
                                q.ebene === 'Gemeinde'
                                    ? 'Kommunal'
                                    : /Fedlex/.test(q.name)
                                      ? 'Fedlex'
                                      : /ZH-Lex/.test(q.name)
                                        ? 'ZH-Lex'
                                        : /Gemeindeamt/.test(q.name)
                                          ? 'Gemeindeamt'
                                          : /Volksschule/.test(q.name)
                                            ? 'Volksschulamt'
                                            : 'Bildungsrat';
                            return (
                                <tr key={i}>
                                    <th scope="row">
                                        <EbeneBadge e={q.ebene} />
                                        {q.behoerde ? (
                                            <div className="small muted">
                                                {q.behoerde}
                                            </div>
                                        ) : null}
                                    </th>
                                    <td>
                                        {q.url ? (
                                            <Extern
                                                url={q.url}
                                                text={`${q.name} ↗`}
                                            />
                                        ) : (
                                            <>
                                                <span>{q.name}</span>
                                                <div className="small">
                                                    <Badge
                                                        cls="warnung"
                                                        sym="…"
                                                        text="Platzhalter"
                                                    />{' '}
                                                    <Link
                                                        href={link(
                                                            'schulgemeinden',
                                                        )}
                                                    >
                                                        erfasste Schulgemeinden
                                                        →
                                                    </Link>
                                                </div>
                                            </>
                                        )}
                                    </td>
                                    <td>{beschreibung[key] || ''}</td>
                                    <td className="zahlrechts">
                                        {nach[key] || 0}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Tabellenrahmen>
            <p className="small muted">{`${nach['Personalamt Kanton Zürich'] || 0} Einträge verweisen auf das Handbuch Personalrecht des Kantons, ${nach['Kanton Zürich'] || 0} auf weitere Seiten des Kantons (Leitfaden Informationsverwaltung, MAB-Grundlagen). Für die Rechtsgrundlagen-Liste werden diese Hinweise durch den direkten ZH-Lex- bzw. Fedlex-Link ergänzt.`}</p>
            <h2>Direktlinks</h2>
            <ul>
                <li>
                    <strong>ZH-Lex: </strong>
                    dauerhafter Link auf die aktuelle Fassung über die
                    Ordnungsnummer –{' '}
                    <code>
                        {
                            'http://www.zhlex.zh.ch/Erlass.html?Open&Ordnr=412.100'
                        }
                    </code>
                </li>
                <li>
                    <strong>Fedlex: </strong>
                    ELI-Link auf die systematische Fassung – z. B.{' '}
                    <code>https://www.fedlex.admin.ch/eli/cc/1999/404/de</code>
                </li>
            </ul>
            <h2>Weitere Quellen dieses Prototyps</h2>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            {['Quelle', 'Inhalt und Stand', ''].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {weitere.map((w, i) => (
                            <tr key={i}>
                                <th scope="row">{w[0]}</th>
                                <td>{w[1]}</td>
                                <td>
                                    {w[2] ? <a href={w[2]}>ansehen →</a> : null}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}
