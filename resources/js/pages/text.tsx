import { Alert } from '@eduksx/ui';
import { Link, router } from '@inertiajs/react';
import { Suspense, use, useState } from 'react';
import { Badge, Extern, Kopf, ThemenLinks } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import Textkoerper from '@/components/textkoerper';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import type { Textdaten } from '@/lib/textfassung';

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
        : fed && idx === f.length - 1 && kuenftig(akt.in_kraft_bis)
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
                            className={knopf()}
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

    if (!daten) {
        return (
            <Alert variant="destructive" className="mb-4" role="alert">
                Textfassung konnte nicht geladen werden.
            </Alert>
        );
    }
    return <Textkoerper daten={daten} markieren={markieren} nur={nur} />;
}

/** Tag im Format TT.MM.JJJJ liegt nach heute. */
function kuenftig(tag: string): boolean {
    const [t, m, j] = tag.split('.').map(Number);
    return new Date(j, m - 1, t) > new Date();
}
