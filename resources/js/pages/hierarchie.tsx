import { Button } from '@eduksx/ui';
import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Kopf } from '@/components/bausteine';
import HierarchieDetail from '@/components/hierarchie-detail';
import HierarchieGrafik from '@/components/hierarchie-grafik';
import OrgWahl from '@/components/org-wahl';
import Titel from '@/components/titel';
import { D, ORG } from '@/lib/bestand';
import { letzteFassung, link } from '@/lib/hilfen';
import type { Hierarchie, Kantenvorschlag } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Paar = { von: string; nach: string };
type Eigenschaften = {
    thema: string;
    org: string | null;
    vorschlaege: Kantenvorschlag[];
    abgelehnt: Paar[];
};
const KEINE: Kantenvorschlag[] = [];

/** Normenhierarchie eines Themas, wahlweise mit den Dokumenten einer Organisation. */
export default function HierarchieSeite(props: Eigenschaften) {
    // eigener Zustand je Thema und Organisation
    return <Thema key={`${props.thema}|${props.org}`} {...props} />;
}

function Thema({ thema, org: id, vorschlaege, abgelehnt }: Eigenschaften) {
    const [gewaehlt, setGewaehlt] = useState<string | null>(null);
    const [mitVorschlaegen, setMitVorschlaegen] = useState(false);
    const H = D.hierarchien.find((x) => x.id === thema);
    if (!H) {
        return null;
    }
    const org = id ? ORG[id] : null;
    return (
        <>
            <Titel>{`Normenhierarchie – ${H.titel}`}</Titel>
            <Kopf
                titel={`Normenhierarchie – ${H.titel}${org ? ` · ${org.kurz}` : ''}`}
                unter="Vom übergeordneten Recht über Gesetz und Verordnung des Kantons bis zum Erlass der Gemeinde. Pfeile zeigen auf die übergeordnete Norm."
            />
            <Themenwahl H={H} org={id} />
            <div className="filterzeile">
                <span className="small">Ansicht für </span>
                <OrgWahl
                    wert={id}
                    leer="alle erfassten Organisationen"
                    onWahl={(wahl) =>
                        router.visit(link('hierarchie', H.id, wahl), {
                            preserveScroll: true,
                        })
                    }
                />
                {org ? (
                    <Link
                        className="small"
                        href={link('org', org.id)}
                    >{`Rechtssammlung ${org.kurz} →`}</Link>
                ) : null}
            </div>
            <p className="small muted">{H.hinweis}</p>
            <div className="hierarchie-legende small">
                <span className="lg lg-vollzug">Vollzug</span>
                <span className="lg lg-subsidiaer">subsidiär anwendbar</span>
                <span className="lg lg-verweis">verweist auf</span>
                <span className="lg lg-grundlage">Grundlage</span>
                {H.kanten.some((x) => /nicht direkt/.test(x.art)) ? (
                    <span className="lg lg-nicht">nicht direkt anwendbar</span>
                ) : null}
            </div>
            <div className="hierarchie-rahmen">
                <HierarchieGrafik
                    H={H}
                    org={org}
                    vorschlaege={mitVorschlaegen ? vorschlaege : KEINE}
                    gewaehlt={gewaehlt}
                    onWahl={setGewaehlt}
                />
                <HierarchieDetail H={H} gewaehlt={gewaehlt} org={org} />
            </div>
            <Abgleich
                H={H}
                vorschlaege={vorschlaege}
                abgelehnt={abgelehnt}
                mitVorschlaegen={mitVorschlaegen}
                onVorschlaege={setMitVorschlaegen}
            />
        </>
    );
}

function Themenwahl({ H, org }: { H: Hierarchie; org: string | null }) {
    const gruppen = Map.groupBy(D.hierarchien, (x) => x.gruppe);
    return (
        <nav
            className="themenwahl"
            aria-label="Thema wählen – geordnet nach Bezug zur Volksschule"
        >
            {[...gruppen].map(([titel, themen]) => (
                <div
                    key={titel}
                    className={`themengruppe${titel === H.gruppe ? ' aktiv' : ''}`}
                >
                    <div className="themengruppe-titel">{titel}</div>
                    <ul>
                        {themen.map((x) => (
                            <li key={x.id}>
                                <Link
                                    href={link('hierarchie', x.id, org)}
                                    title={x.titel}
                                    aria-current={
                                        x.id === H.id ? 'page' : undefined
                                    }
                                    className={x.id === H.id ? 'aktiv' : ''}
                                >
                                    {x.kurz || x.titel}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </nav>
    );
}

function Abgleich({
    H,
    vorschlaege: V,
    abgelehnt,
    mitVorschlaegen,
    onVorschlaege,
}: {
    H: Hierarchie;
    vorschlaege: Kantenvorschlag[];
    abgelehnt: Paar[];
    mitVorschlaegen: boolean;
    onVorschlaege: (an: boolean) => void;
}) {
    const zahl = (status: string) =>
        H.kanten.filter((k) => k.status === status).length;
    const titel = (id: string) => H.knoten.find((k) => k.id === id)?.titel;
    const redigieren = usePage().props.auth.can.editShared;
    const [wahl, setWahl] = useState<string[]>([]);
    const [laeuft, setLaeuft] = useState(false);
    const paar = (v: Paar) => `${v.von}>${v.nach}`;
    const entscheiden = (entscheid: string, paare: string[]) =>
        router.post(
            `/redaktion/hierarchien/${H.id}/vorschlaege`,
            { entscheid, paare },
            {
                preserveScroll: true,
                onStart: () => setLaeuft(true),
                onFinish: () => {
                    setLaeuft(false);
                    setWahl([]);
                },
            },
        );
    return (
        <section className="karte">
            <h2>Abgleich mit der maschinellen Auswertung</h2>
            <p className="small muted">
                Aus den Textfassungen ausgelesen: Ingress («gestützt auf …») als
                Grundlage, § 1 bzw. Art. 1 mit «Vollzug» als Vollzug, Fussnoten
                als Verweise. Massgebend bleiben die von Hand gesetzten
                Verbindungen.
                {redigieren
                    ? ' Vorschläge sind zu prüfen und erst nach der Bestätigung öffentlich.'
                    : null}
            </p>
            <p>
                <Badge
                    cls="erfolg"
                    sym="✓"
                    text={`${zahl('bestaetigt')} bestätigt`}
                />{' '}
                <Badge
                    cls="warnung"
                    sym="✋"
                    text={`${zahl('nur_hand')} nur von Hand`}
                />{' '}
                <Badge
                    cls="neutral"
                    sym="○"
                    text={`${zahl('kommunal_oder_ohne_text')} ohne Textfassung (kommunal, Beschlüsse)`}
                />{' '}
                {V.length ? (
                    <label className="small">
                        <input
                            type="checkbox"
                            checked={mitVorschlaegen}
                            onChange={(e) => onVorschlaege(e.target.checked)}
                        />
                        {` ${V.length}${V.length === 1 ? ' Vorschlag' : ' Vorschläge'} in der Grafik zeigen (orange gestrichelt)`}
                    </label>
                ) : redigieren ? (
                    <span className="small muted">keine Vorschläge</span>
                ) : null}
            </p>
            {V.length ? (
                <Tabellenrahmen>
                    <table className="kompakt">
                        <caption className="small">
                            Vorschläge: Verbindungen zwischen Erlassen dieses
                            Themas, die von Hand noch nicht gesetzt sind
                        </caption>
                        <Tabellenkopf
                            spalten={[
                                ...(redigieren ? ['Wahl'] : []),
                                'Von',
                                'Nach',
                                'Art',
                                'Fundstelle',
                                'Verweise',
                            ]}
                        />
                        <tbody>
                            {V.map((v, i) => (
                                <tr key={i}>
                                    {redigieren ? (
                                        <td>
                                            <input
                                                type="checkbox"
                                                aria-label={`${titel(v.von)} mit ${titel(v.nach)} verbinden`}
                                                checked={wahl.includes(paar(v))}
                                                onChange={(e) =>
                                                    setWahl(
                                                        e.target.checked
                                                            ? [...wahl, paar(v)]
                                                            : wahl.filter(
                                                                  (w) =>
                                                                      w !==
                                                                      paar(v),
                                                              ),
                                                    )
                                                }
                                            />
                                        </td>
                                    ) : null}
                                    <td>{titel(v.von)}</td>
                                    <td>{titel(v.nach)}</td>
                                    <td>{v.art}</td>
                                    <td>{v.stelle}</td>
                                    <td className="zahlrechts">
                                        {v.verweise || '–'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Tabellenrahmen>
            ) : null}
            {V.length && redigieren ? (
                <p className="my-3 flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        disabled={laeuft || !wahl.length}
                        onClick={() => entscheiden('uebernehmen', wahl)}
                    >
                        {`Gewählte als Entwurf übernehmen (${wahl.length})`}
                    </Button>
                    <Button
                        variant="outline"
                        disabled={laeuft || !wahl.length}
                        onClick={() => entscheiden('ablehnen', wahl)}
                    >
                        Gewählte ablehnen
                    </Button>
                </p>
            ) : null}
            {abgelehnt.length ? (
                <details className="my-3">
                    <summary>{`${abgelehnt.length} abgelehnt`}</summary>
                    <ul>
                        {abgelehnt.map((v) => (
                            <li key={paar(v)}>
                                {`${titel(v.von)} mit ${titel(v.nach)} `}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={laeuft}
                                    onClick={() =>
                                        entscheiden('zurueckholen', [paar(v)])
                                    }
                                >
                                    Zurückholen
                                </Button>
                            </li>
                        ))}
                    </ul>
                </details>
            ) : null}
            {H.fehlende_erlasse.length ? (
                <Tabellenrahmen>
                    <table className="kompakt">
                        <caption className="small">
                            Weitere Erlasse, auf die sich die Erlasse dieses
                            Themas stützen oder oft verweisen – nicht in der
                            Hierarchie
                        </caption>
                        <Tabellenkopf
                            spalten={[
                                'Erlass im Thema',
                                'verweist auf',
                                'Titel',
                                'Art',
                                'Verweise',
                            ]}
                        />
                        <tbody>
                            {H.fehlende_erlasse.map((f, i) => (
                                <tr key={i}>
                                    <td>{titel(f.von)}</td>
                                    <td className="nowrap">
                                        <Fundstelle ziel={f.ziel} />
                                    </td>
                                    <td>{f.titel || '–'}</td>
                                    <td>{f.art}</td>
                                    <td className="zahlrechts">
                                        {f.verweise || '–'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Tabellenrahmen>
            ) : null}
        </section>
    );
}

function Tabellenkopf({ spalten }: { spalten: string[] }) {
    return (
        <thead>
            <tr>
                {spalten.map((x) => (
                    <th key={x} scope="col">
                        {x}
                    </th>
                ))}
            </tr>
        </thead>
    );
}

/** Fundstelle, verlinkt mit der Textfassung, sofern vorhanden. */
function Fundstelle({ ziel }: { ziel: string }) {
    const ls = ziel.replace(/^LS /, '').replace(/^SR /, 'sr-');
    const fassung = letzteFassung(ls);
    return fassung ? (
        <Link href={link('text', ls, fassung)}>{ziel}</Link>
    ) : (
        ziel
    );
}
