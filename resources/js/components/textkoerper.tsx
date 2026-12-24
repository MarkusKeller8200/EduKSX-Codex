import { Fragment, type ReactNode, useEffect } from 'react';
import Tabellenrahmen from '@/components/tabellenrahmen';
import {
    anker,
    type Blockart,
    blockArt,
    blockText,
    tabelle,
    type Textaenderung,
    type Textdaten,
    zerlegen,
} from '@/lib/textfassung';

/** Text einer Fassung mit Fussnoten, auf Wunsch mit den Änderungen gegenüber der Fassung davor. */
export default function Textkoerper({
    daten,
    markieren,
    nur,
}: {
    daten: Textdaten;
    markieren: boolean;
    nur: boolean;
}) {
    const { bloecke, fussnoten } = zerlegen(daten.text);
    const aenderungen = markieren ? (daten.delta?.aenderungen ?? []) : [];

    // Sprung auf eine Stelle (#par-28, #fn-3), sobald der Text da ist
    useEffect(() => {
        const ziel = window.location.hash.slice(1);
        if (ziel) {
            document.getElementById(ziel)?.scrollIntoView();
        }
    }, []);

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
    const vergeben = new Set<string>();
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
        let id: string | null = null;
        if (art === 'h3') {
            letzter = i;
            // Anhänge zählen oft neu; der Anker gehört der ersten Stelle
            id = anker(blockText(bloecke[i]));
            if (id && vergeben.has(id)) {
                id = null;
            } else if (id) {
                vergeben.add(id);
            }
        }
        if (nur && !c) {
            continue;
        }
        if (c && !(c.op === '+' && art === 'h3')) {
            kontext();
        }
        if (c?.op === '~') {
            out.push(
                <Block key={i} art={art} zusatz="geaendert" id={id}>
                    <Markiert teile={c.teile} />
                </Block>,
            );
            continue;
        }
        const zellen = c ? null : tabelle(bloecke[i]);
        if (zellen) {
            out.push(<Texttabelle key={i} zeilen={zellen} />);
            continue;
        }
        out.push(
            <Block key={i} art={art} zusatz={c ? 'neu' : undefined} id={id}>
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
    id,
    children,
}: {
    art: Blockart;
    zusatz?: string;
    id?: string | null;
    children: ReactNode;
}) {
    const Element = ELEMENT[art];
    return (
        <Element
            id={id ?? undefined}
            className={`tb tb-${art}${zusatz ? ` ${zusatz}` : ''}`}
        >
            {children}
            {id ? (
                <a
                    className="tb-anker"
                    href={`#${id}`}
                    aria-label="Link auf diese Bestimmung"
                >
                    #
                </a>
            ) : null}
        </Element>
    );
}

/** Tabelle aus dem Text; welche Zeile der Kopf ist, sagt das PDF nicht. */
function Texttabelle({ zeilen }: { zeilen: string[][] }) {
    return (
        <Tabellenrahmen className="my-3">
            <table>
                <tbody>
                    {zeilen.map((zeile, z) => (
                        <tr key={z}>
                            {zeile.map((zelle, s) => (
                                <td key={s}>
                                    <MitFussnoten text={zelle} />
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </Tabellenrahmen>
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
