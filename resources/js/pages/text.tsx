import { Link, router } from '@inertiajs/react';
import {
    Fragment,
    type ReactNode,
    Suspense,
    use,
    useEffect,
    useState,
} from 'react';
import { Badge, Extern, Kopf, ThemenLinks } from '@/components/bausteine';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import {
    type Blockart,
    blockArt,
    blockText,
    type Textaenderung,
    type Textdaten,
    zerlegen,
} from '@/lib/textfassung';

const geladen = new Map<string, Promise<Textdaten | null>>();

function textLaden(ls: string, nachtrag: string): Promise<Textdaten | null> {
    const adresse = `/daten/text/${encodeURIComponent(ls)}/${encodeURIComponent(nachtrag)}`;
    let daten = geladen.get(adresse);
    if (!daten) {
        daten = fetch(adresse, { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? (r.json() as Promise<Textdaten>) : null))
            .catch(() => null);
        geladen.set(adresse, daten);
        void daten.then((wert) => wert ?? geladen.delete(adresse));
    }
    return daten;
}

export default function Text({
    ls,
    nachtrag,
}: {
    ls: string;
    nachtrag: string;
}) {
    const e = D.texte.erlasse[ls];
    const f = e.fassungen;
    const idx = f.findIndex((x) => x.nachtrag === nachtrag);
    const vor = idx > 0 ? f[idx - 1] : null;
    const akt = f[idx];
    const fed = e.quelle === 'Fedlex';
    const [markieren, setMarkieren] = useState(true);
    const [nur, setNur] = useState(false);
    const geltung = !akt.in_kraft_bis
        ? 'geltend'
        : fed && idx === f.length - 1
          ? `geltend, nächste Fassung ab ${akt.in_kraft_bis}`
          : `in Kraft bis ${akt.in_kraft_bis}`;

    return (
        <>
            <Titel>{e.titel}</Titel>
            <p className="small muted">
                <Link href={link('texte')}>Textfassungen</Link>
                {` › ${e.fundstelle}`}
            </p>
            <Kopf
                titel={e.titel}
                unter={`${e.fundstelle} · ${fed ? `Stand ${akt.veroeffentlicht}` : `Nachtrag ${akt.nachtrag} · veröffentlicht ${akt.veroeffentlicht || '–'}`} · ${geltung}`}
                aktionen={
                    <>
                        <Extern
                            url={akt.seite}
                            text={
                                fed
                                    ? 'Amtliche Fassung (Fedlex) ↗'
                                    : 'Amtliche Fassung (ZH-Lex) ↗'
                            }
                        />{' '}
                        <a
                            className="btn"
                            href={`${link('texte', ls, akt.nachtrag)}.md`}
                            download
                        >
                            Markdown herunterladen
                        </a>
                    </>
                }
            />
            {e.themen.length ? (
                <p className="small">
                    <strong>In der Normenhierarchie: </strong>
                    <ThemenLinks themen={e.themen} />
                </p>
            ) : null}
            <div className="filterzeile">
                <select
                    aria-label="Fassung wählen"
                    value={nachtrag}
                    onChange={(ev) =>
                        router.visit(link('text', ls, ev.target.value))
                    }
                >
                    {[...f].reverse().map((x) => (
                        <option key={x.nachtrag} value={x.nachtrag}>
                            {fed
                                ? `Stand ${x.veroeffentlicht}`
                                : `Nachtrag ${x.nachtrag} · veröffentlicht ${x.veroeffentlicht || '–'}`}
                        </option>
                    ))}
                </select>
                <label>
                    <input
                        type="checkbox"
                        checked={vor !== null && markieren}
                        disabled={!vor}
                        onChange={(ev) => setMarkieren(ev.target.checked)}
                    />{' '}
                    Änderungen markieren
                </label>
                <label>
                    <input
                        type="checkbox"
                        checked={vor !== null && nur}
                        disabled={!vor}
                        onChange={(ev) => setNur(ev.target.checked)}
                    />{' '}
                    nur Änderungen
                </label>
                {vor && akt.delta ? (
                    <span className="small">
                        {fed
                            ? `gegenüber Stand ${vor.veroeffentlicht}: `
                            : `gegenüber Nachtrag ${vor.nachtrag}: `}
                        <Badge
                            cls="erfolg"
                            sym="+"
                            text={`${akt.delta.neu} neu`}
                        />{' '}
                        <Badge
                            cls="fehler"
                            sym="–"
                            text={`${akt.delta.gestrichen} gestrichen`}
                        />{' '}
                        <Badge
                            cls="warnung"
                            sym="~"
                            text={`${akt.delta.geaendert} geändert`}
                        />
                    </span>
                ) : null}
            </div>
            {vor ? null : (
                <p className="small muted">
                    {e.voll
                        ? 'Erste aufbereitete Fassung – kein Vergleich möglich.'
                        : 'Nur die geltende Fassung ist aufbereitet.'}
                </p>
            )}
            <p className="small muted">
                <ins>eingefügt</ins> · <del>gestrichen</del> ·{' '}
                <span className="legende-neu">neuer Absatz</span> ·{' '}
                <span className="legende-weg">gestrichener Absatz</span> –
                maschinell erzeugt, massgebend ist die amtliche Fassung.
            </p>
            <Suspense
                fallback={
                    <p className="muted" role="status">
                        Text wird geladen …
                    </p>
                }
            >
                <Textfassung
                    key={`${ls}:${nachtrag}`}
                    ls={ls}
                    nachtrag={nachtrag}
                    markieren={vor !== null && markieren}
                    nur={vor !== null && nur}
                />
            </Suspense>
        </>
    );
}

function Textfassung({
    ls,
    nachtrag,
    markieren,
    nur,
}: {
    ls: string;
    nachtrag: string;
    markieren: boolean;
    nur: boolean;
}) {
    const daten = use(textLaden(ls, nachtrag));

    // Sprung auf eine Stelle (#fn-3), sobald der Text da ist
    useEffect(() => {
        const ziel = window.location.hash.slice(1);
        if (ziel) {
            document.getElementById(ziel)?.scrollIntoView();
        }
    }, []);

    if (!daten) {
        return (
            <p className="meldung fehler" role="alert">
                Textfassung konnte nicht geladen werden.
            </p>
        );
    }
    const { bloecke, fussnoten } = zerlegen(daten.text);
    const aenderungen = markieren ? (daten.delta?.aenderungen ?? []) : [];

    return (
        <div className="textfassung">
            {absaetze(bloecke, aenderungen, nur)}
            {fussnoten.length && !nur ? (
                <Fussnoten eintraege={fussnoten} />
            ) : null}
            {nur && !aenderungen.length ? (
                <p className="muted">
                    Keine Änderungen gegenüber der Vorgängerfassung.
                </p>
            ) : null}
        </div>
    );
}

/** Absätze mit Markierungen; bei «nur Änderungen» steht die zugehörige Bestimmung (§) als Zwischentitel davor. */
function absaetze(
    bloecke: string[],
    aenderungen: Textaenderung[],
    nur: boolean,
): ReactNode[] {
    const weg = new Map<number, string[]>();
    const mark = new Map<number, Textaenderung>();
    for (const c of aenderungen) {
        if (c.op === '-') {
            weg.set(c.vor, [...(weg.get(c.vor) ?? []), c.text]);
        } else {
            mark.set(c.i, c);
        }
    }
    const out: ReactNode[] = [];
    let letzter: number | null = null;
    let gezeigt: number | null = null;
    const kontext = () => {
        if (nur && letzter !== null && gezeigt !== letzter) {
            out.push(
                <Block key={`k${letzter}`} art="h3" zusatz="kontext">
                    <MitFussnoten text={blockText(bloecke[letzter])} />
                </Block>,
            );
            gezeigt = letzter;
        }
    };
    for (let i = 0; i <= bloecke.length; i++) {
        (weg.get(i) ?? []).forEach((text, n) => {
            kontext();
            out.push(
                <Block
                    key={`w${i}-${n}`}
                    art={blockArt(text)}
                    zusatz="geloescht"
                >
                    <span className="sr-only">Gestrichen: </span>
                    <MitFussnoten text={blockText(text)} />
                </Block>,
            );
        });
        if (i === bloecke.length) {
            break;
        }
        const art = blockArt(bloecke[i]);
        const c = mark.get(i);
        if (art === 'h3') {
            letzter = i;
        }
        if (nur && !c) {
            continue;
        }
        if (c && !(c.op === '+' && art === 'h3')) {
            kontext();
        }
        if (c?.op === '~') {
            out.push(
                <Block key={i} art={art} zusatz="geaendert">
                    <Markiert teile={c.teile} />
                </Block>,
            );
            continue;
        }
        out.push(
            <Block key={i} art={art} zusatz={c ? 'neu' : undefined}>
                {c ? <span className="sr-only">Neu: </span> : null}
                <MitFussnoten text={blockText(bloecke[i])} />
            </Block>,
        );
        if (c && art === 'h3') {
            gezeigt = i;
        }
    }
    return out;
}

const ELEMENT = {
    h1: 'h2',
    h2: 'h3',
    h3: 'h4',
    li: 'div',
    rand: 'p',
    p: 'p',
} as const;

function Block({
    art,
    zusatz,
    children,
}: {
    art: Blockart;
    zusatz?: string;
    children: ReactNode;
}) {
    const Element = ELEMENT[art];
    return (
        <Element className={`tb tb-${art}${zusatz ? ` ${zusatz}` : ''}`}>
            {children}
        </Element>
    );
}

/** Text mit hochgestellten Verweisen auf die Fussnoten ([^3]). */
function MitFussnoten({ text }: { text: string }) {
    return text.split(/\[\^(\w+)\]/).map((teil, i) =>
        i % 2 ? (
            <sup key={i} className="fn">
                <a
                    href={`#fn-${teil}`}
                    aria-label={`Fussnote ${teil}`}
                    onClick={() => {
                        const liste = document
                            .getElementById(`fn-${teil}`)
                            ?.closest('details');
                        if (liste) {
                            liste.open = true;
                        }
                    }}
                >
                    {teil}
                </a>
            </sup>
        ) : (
            <Fragment key={i}>{teil}</Fragment>
        ),
    );
}

function Markiert({ teile }: { teile: [string, string][] }) {
    return teile.map(([op, roh], i) => {
        const text = i === 0 ? blockText(roh) : roh;
        if (op === '=') {
            return <Fragment key={i}>{text} </Fragment>;
        }
        const Element = op === '+' ? 'ins' : 'del';
        return (
            <Fragment key={i}>
                <Element>
                    <span className="sr-only">
                        {op === '+' ? ' eingefügt: ' : ' gestrichen: '}
                    </span>
                    {text}
                </Element>{' '}
            </Fragment>
        );
    });
}

function Fussnoten({ eintraege }: { eintraege: [string, string][] }) {
    return (
        <details className="fussnoten">
            <summary>Fussnoten ({eintraege.length})</summary>
            <ol>
                {eintraege.map(([nr, text]) => (
                    <li
                        key={nr}
                        id={`fn-${nr}`}
                        value={/^\d+$/.test(nr) ? Number(nr) : undefined}
                    >
                        {text}
                    </li>
                ))}
            </ol>
        </details>
    );
}
