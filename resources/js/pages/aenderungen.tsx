import { Alert } from '@eduksx/ui';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Extern, Kopf } from '@/components/bausteine';
import EmpfaengerKarte, {
    ROLLEN,
    type Empfaenger,
} from '@/components/empfaenger';
import { knopf } from '@/components/knopf';
import OrgWahl from '@/components/org-wahl';
import Titel from '@/components/titel';
import { D, ORG } from '@/lib/bestand';
import { anzahl, datumWert, link } from '@/lib/hilfen';
import { speichern } from '@/lib/speichern';
import type { Aenderung, Organisation, Pruefdokument } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Stand = { status: string; am: string; notiz: string };

/** Stand eines Prüfauftrags; ohne Eintrag ist er offen */
const STAND: Record<string, string> = {
    open: 'offen',
    checked_no_change: 'keine Anpassung nötig',
    adaptation_needed: 'Anpassung nötig',
    adapted: 'angepasst',
    not_relevant: 'nicht relevant',
};

const istErledigt = (stand?: Stand): boolean =>
    stand !== undefined && stand.status !== 'adaptation_needed';

type Pruefung = {
    /** «Erlass|Fassung|Organisation|Titel» → Stand der Prüfung */
    geprueft: Record<string, Stand>;
    empfaenger: Record<string, Record<string, Empfaenger>>;
};

const ZEITRAEUME: [number, string][] = [
    [6, 'letzte 6 Monate'],
    [12, 'letzte 12 Monate'],
    [24, 'letzte 24 Monate'],
    [0, 'alle'],
];

const schluessel = (a: Aenderung, d: Pruefdokument): string =>
    [a.nr, a.nach, d.org, d.titel].join('|');

/** Rechtsänderungen und die kommunalen Dokumente, die deshalb zu prüfen sind. */
export default function Aenderungen({
    org: id,
    monate,
    pruefung,
}: {
    org: string | null;
    /** 0 = alle */
    monate: number;
    /** Interner Stand, nur für die Redaktion. */
    pruefung: Pruefung | null;
}) {
    const [geprueft, setGeprueft] = useState(pruefung?.geprueft ?? {});
    const [fehler, setFehler] = useState('');
    const org = id ? ORG[id] : null;
    const grenze = new Date();
    grenze.setMonth(grenze.getMonth() - monate);
    const liste = D.monitoring.aenderungen
        .filter((a) => !monate || datumWert(a.datum) >= grenze)
        .map((a) => ({
            a,
            dokumente: a.dokumente.filter((d) => !id || d.org === id),
            kenntnis: Object.entries(a.kenntnis)
                .filter(([o]) => !id || o === id)
                .reduce((n, [, zahl]) => n + zahl, 0),
        }));
    const alle = liste.flatMap(({ a, dokumente }) =>
        dokumente.map((d) => ({ d, stand: geprueft[schluessel(a, d)] })),
    );
    const erledigt = alle.filter((x) => istErledigt(x.stand)).length;
    const anpassen = alle.filter(
        (x) => x.stand?.status === 'adaptation_needed',
    ).length;
    const sichtbar = liste.filter(
        (x) => !org || x.dokumente.length || x.kenntnis,
    );
    const besuchen = (neueOrg: string | null, neueMonate: number) =>
        router.visit(
            link('aenderungen', neueOrg ?? 'alle', String(neueMonate)),
            { preserveScroll: true },
        );
    const markieren = async (a: Aenderung, d: Pruefdokument, neu: Stand) => {
        setFehler('');
        try {
            await speichern(`/redaktion/pruefliste/${d.org}`, {
                erlass: a.nr,
                fassung: a.nach,
                titel: d.titel,
                status: neu.status,
                notiz: neu.notiz || null,
            });
        } catch (x) {
            setFehler(x instanceof Error ? x.message : String(x));
            return;
        }
        setGeprueft((alt) => {
            const { [schluessel(a, d)]: _alt, ...rest } = alt;
            return neu.status === 'open'
                ? rest
                : { ...rest, [schluessel(a, d)]: neu };
        });
    };
    return (
        <>
            <Titel>Rechtsänderungen & Prüfliste</Titel>
            <Kopf
                titel={`Rechtsänderungen & Prüfliste${org ? ` · ${org.kurz}` : ''}`}
                unter="Was sich in Bundes- und Kantonserlassen zuletzt geändert hat – und welche kommunalen Reglemente deshalb zu prüfen sind."
            />
            <Alert className="mb-4">
                {D.monitoring.hinweis}
                {pruefung
                    ? ''
                    : ' Den Stand je Dokument setzt die Redaktion der Organisation nach der Anmeldung.'}
            </Alert>
            {fehler ? (
                <Alert variant="destructive" className="mb-4" role="alert">
                    {fehler}
                </Alert>
            ) : null}
            <div className="filterzeile">
                <span className="small">Organisation </span>
                <OrgWahl
                    wert={id}
                    leer="alle Organisationen"
                    mitTyp={false}
                    onWahl={(wahl) => besuchen(wahl, monate)}
                />
                <span className="small"> Zeitraum </span>
                <select
                    aria-label="Zeitraum"
                    value={monate}
                    onChange={(e) => besuchen(id, Number(e.target.value))}
                >
                    {ZEITRAEUME.map(([wert, text]) => (
                        <option key={wert} value={wert}>
                            {text}
                        </option>
                    ))}
                </select>
            </div>
            <div className="karten">
                <Zahl
                    titel="Erlasse geändert"
                    zahl={liste.length}
                    text="letzte geltende Änderung im Zeitraum"
                />
                <Zahl
                    titel="Verbindungen betroffen"
                    zahl={liste.reduce((n, x) => n + x.a.kanten.length, 0)}
                    text="Belegstelle in der Normenhierarchie geändert"
                />
                <Zahl
                    titel="Dokumente zu prüfen"
                    zahl={alle.length - erledigt}
                    text={
                        [
                            erledigt ? `${erledigt} geprüft` : '',
                            anpassen ? `bei ${anpassen} Anpassung nötig` : '',
                        ]
                            .filter(Boolean)
                            .join(', ') || 'Belegstelle geändert'
                    }
                />
                <Zahl
                    titel="Zur Kenntnis"
                    zahl={liste.reduce((n, x) => n + x.kenntnis, 0)}
                    text="gestützt auf den Erlass, andere Stellen geändert"
                />
            </div>
            {org && pruefung?.empfaenger[org.id] ? (
                <EmpfaengerKarte
                    key={org.id}
                    o={org}
                    empfaenger={pruefung.empfaenger[org.id]}
                />
            ) : null}
            <Uebersicht
                org={id}
                monate={monate}
                alle={alle}
                aenderungen={liste.map((x) => x.a)}
                empfaenger={pruefung?.empfaenger ?? null}
            />
            {sichtbar.map((x) => (
                <Karte
                    key={x.a.nr}
                    {...x}
                    org={org}
                    geprueft={geprueft}
                    darf={(o) => pruefung?.empfaenger[o] !== undefined}
                    onMarkieren={(d, neu) => void markieren(x.a, d, neu)}
                />
            ))}
            {sichtbar.length ? null : (
                <p className="muted">Keine Änderungen im gewählten Zeitraum.</p>
            )}
        </>
    );
}

function Zahl({
    titel,
    zahl,
    text,
}: {
    titel: string;
    zahl: number;
    text: string;
}) {
    return (
        <div className="karte">
            <div className="titel">{titel}</div>
            <div className="zahl">{zahl}</div>
            <div className="small muted">{text}</div>
        </div>
    );
}

/** Prüfliste je Organisation: offene, geprüfte und nur zur Kenntnis genommene Dokumente. */
function Uebersicht({
    org,
    monate,
    alle,
    aenderungen,
    empfaenger,
}: {
    org: string | null;
    monate: number;
    alle: { d: Pruefdokument; stand?: Stand }[];
    aenderungen: Aenderung[];
    empfaenger: Pruefung['empfaenger'] | null;
}) {
    const zeilen = D.organisationen
        .filter((o) => !org || o.id === org)
        .map((o) => {
            const eigene = alle.filter((x) => x.d.org === o.id);
            const erledigt = eigene.filter((x) => istErledigt(x.stand)).length;
            return {
                o,
                erledigt,
                offen: eigene.length - erledigt,
                kenntnis: aenderungen.reduce(
                    (n, a) => n + (a.kenntnis[o.id] ?? 0),
                    0,
                ),
            };
        })
        .filter((z) => z.offen || z.erledigt || z.kenntnis)
        .sort((a, b) => b.offen - a.offen || b.kenntnis - a.kenntnis);
    if (!zeilen.length) {
        return null;
    }
    return (
        <section className="karte">
            <h2>Prüfliste je Organisation</h2>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Organisation',
                                'Zu prüfen',
                                'Geprüft',
                                'Zur Kenntnis',
                                ...(empfaenger ? ['Mitteilung an'] : []),
                                'Ansicht',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {zeilen.map(({ o, offen, erledigt, kenntnis }) => (
                            <tr key={o.id}>
                                <th scope="row">{o.kurz}</th>
                                <td className="zahlrechts">{offen}</td>
                                <td className="zahlrechts">{erledigt}</td>
                                <td className="zahlrechts">{kenntnis}</td>
                                {empfaenger ? (
                                    <td className="small">
                                        {Object.keys(ROLLEN)
                                            .filter(
                                                (r) =>
                                                    empfaenger[o.id]?.[r].aktiv,
                                            )
                                            .map((r) => ROLLEN[r])
                                            .join(', ') || '–'}
                                    </td>
                                ) : null}
                                <td>
                                    <Link
                                        className={knopf('outline', 'sm')}
                                        href={link(
                                            'aenderungen',
                                            o.id,
                                            String(monate),
                                        )}
                                    >
                                        Nur diese
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </section>
    );
}

/** «2 × geändert, neu» */
function zusammenfassung(stelle: Aenderung['stellen'][number]): string {
    return [...Map.groupBy(stelle.aenderungen, (x) => x.op)]
        .map(([op, x]) => (x.length > 1 ? `${x.length} × ` : '') + op)
        .join(', ');
}

function Karte({
    a,
    dokumente,
    kenntnis,
    org,
    geprueft,
    darf,
    onMarkieren,
}: {
    a: Aenderung;
    dokumente: Pruefdokument[];
    kenntnis: number;
    org: Organisation | null;
    geprueft: Record<string, Stand>;
    darf: (org: string) => boolean;
    onMarkieren: (d: Pruefdokument, neu: Stand) => void;
}) {
    const mitPruefung = dokumente.some((d) => darf(d.org));
    const orte = Object.keys(a.kenntnis).length;
    return (
        <section className="karte aenderung">
            <h2>{`${a.fundstelle} – ${a.titel}`}</h2>
            <p className="small muted">
                {`Fassung ${a.von} → ${a.nach}, veröffentlicht ${a.datum} · ${anzahl(a.stellen.length, 'Stelle', 'Stellen')} geändert${a.kosmetisch ? ` (${a.kosmetisch} reine Umbrüche ausgeblendet)` : ''} · `}
                <Link href={link('text', a.nr, a.nach)}>
                    Änderungen im Text →
                </Link>
            </p>
            <div className="stellen">
                {a.stellen.map((st, i) => (
                    <details key={i} className="beleg-block">
                        <summary>
                            <strong>{st.stelle.replace(/\.$/, '')}</strong>
                            {` – ${zusammenfassung(st)}`}
                        </summary>
                        <ul className="small">
                            {st.aenderungen.map((x, j) => (
                                <li key={j}>
                                    <em>{`${x.op}: `}</em>
                                    {x.text}
                                </li>
                            ))}
                        </ul>
                    </details>
                ))}
            </div>
            {a.kanten.length ? (
                <>
                    <h3>Verbindungen mit geänderter Belegstelle</h3>
                    <ul>
                        {a.kanten.map((k, i) => (
                            <li key={i}>
                                <Link
                                    href={link('hierarchie', k.thema, org?.id)}
                                >
                                    {k.thema_titel}
                                </Link>
                                {`: ${k.von} → ${k.nach} (${k.art}, ${k.stellen.join(', ')})`}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
            {a.eltern.length ? (
                <>
                    <h3>Elternwegweiser</h3>
                    <ul>
                        {a.eltern.map((e, i) => (
                            <li key={i}>
                                <Link href={link('wegweiser', org?.id)}>
                                    {e.titel}
                                </Link>
                                {` – ${e.stelle}`}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
            {dokumente.length ? (
                <>
                    <h3>{`Kommunale Dokumente zu prüfen (${dokumente.length})`}</h3>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    {[
                                        'Organisation',
                                        'Dokument',
                                        'Thema',
                                        'Geänderte Belegstelle',
                                        ...(mitPruefung ? ['Stand'] : []),
                                    ].map((x) => (
                                        <th key={x} scope="col">
                                            {x}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {dokumente.map((d, i) => (
                                    <tr key={i}>
                                        <td>
                                            <Link href={link('org', d.org)}>
                                                {d.orgname}
                                            </Link>
                                        </td>
                                        <td>
                                            {d.url ? (
                                                <Extern
                                                    url={d.url}
                                                    text={d.titel}
                                                />
                                            ) : (
                                                d.titel
                                            )}
                                        </td>
                                        <td>
                                            <Link
                                                href={link(
                                                    'hierarchie',
                                                    d.thema,
                                                    d.org,
                                                )}
                                            >
                                                {d.thema_titel}
                                            </Link>
                                        </td>
                                        <td>{d.stellen.join(', ')}</td>
                                        {mitPruefung ? (
                                            <td>
                                                {darf(d.org) ? (
                                                    <StandWahl
                                                        titel={d.titel}
                                                        stand={
                                                            geprueft[
                                                                schluessel(a, d)
                                                            ]
                                                        }
                                                        onWahl={(neu) =>
                                                            onMarkieren(d, neu)
                                                        }
                                                    />
                                                ) : null}
                                            </td>
                                        ) : null}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </>
            ) : null}
            {kenntnis ? (
                <p className="small muted">{`Zur Kenntnis: ${anzahl(kenntnis, 'Dokument', 'Dokumente')}${org ? '' : ` in ${anzahl(orte, 'Organisation', 'Organisationen')}`} ${kenntnis === 1 ? 'stützt' : 'stützen'} sich auf diesen Erlass; geändert wurden andere Stellen.`}</p>
            ) : null}
        </section>
    );
}

/** Stand und Bemerkung zu einem Prüfauftrag; beides sieht nur die Redaktion. */
function StandWahl({
    titel,
    stand,
    onWahl,
}: {
    titel: string;
    stand?: Stand;
    onWahl: (neu: Stand) => void;
}) {
    const heute = new Date().toISOString().slice(0, 10);
    return (
        <>
            <select
                aria-label={`Stand: ${titel}`}
                value={stand?.status ?? 'open'}
                onChange={(e) =>
                    onWahl({
                        status: e.target.value,
                        am: heute,
                        notiz: stand?.notiz ?? '',
                    })
                }
            >
                {Object.entries(STAND).map(([wert, text]) => (
                    <option key={wert} value={wert}>
                        {text}
                    </option>
                ))}
            </select>
            {stand ? (
                <>
                    <input
                        type="text"
                        className="stand-notiz"
                        aria-label={`Bemerkung: ${titel}`}
                        placeholder="Bemerkung"
                        maxLength={500}
                        defaultValue={stand.notiz}
                        onBlur={(e) => {
                            const notiz = e.target.value.trim();
                            if (notiz !== stand.notiz) {
                                onWahl({ ...stand, am: heute, notiz });
                            }
                        }}
                    />
                    <div className="small muted">
                        {`am ${stand.am.split('-').reverse().join('.')}`}
                    </div>
                </>
            ) : null}
        </>
    );
}
