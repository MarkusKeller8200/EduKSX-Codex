import { Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Extern, Kopf } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import type { Traeger } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

// Quelle: Darstellung (Aufbau: Karte wechseln, Gemeinde suchen, Auswahl-Chips, Legende «Trägertyp (effektiv)», Tabelle) nach der
// Schulträgerkarte des Gemeindeamts Kanton Zürich, https://www.zh.ch/de/politik-staat/gemeinden.html (Umsetzung Statistisches Amt,
// Observable-Notebook https://observablehq.com/d/e7eda8b7a89086a1). Eigene Umsetzung ohne übernommenen Code; Daten und Gebiete aus dieser
// Quelle (tools/schulverzeichnis.py, data/schultraeger.json).
const FARBEN: Record<string, string> = {
    'Politische Gemeinde': 'var(--muted-foreground)',
    Primarschulgemeinde: 'var(--success)',
    Sekundarschulgemeinde: 'var(--success)',
    Volksschulgemeinde: 'var(--brand-violet)',
    Zweckverband: 'var(--info)',
    Anschlussvertrag: 'var(--warning)',
};
const HOECHSTENS = 6;
const BREITE = 600;

type Stufe = 'P' | 'S';
type Flaeche =
    (typeof D)['standorte']['schultraegerkarte']['flaechen']['P'][number];

const traegertyp = (t: Traeger): string =>
    t.anschlussvertrag ? 'Anschlussvertrag' : t.typ;

/** Schulträgerkarte: Auswahl und Stufe stehen in der Adresse und lassen sich als Link teilen. */
export default function Schultraeger({
    auswahl,
    stufe,
}: {
    auswahl: string[];
    stufe: Stufe;
}) {
    const STK = D.standorte.schultraegerkarte;
    const traeger = useMemo(() => {
        const karte = new Map(
            STK.traeger
                .filter((t) => t.stufe === stufe)
                .map((t) => [t.code, t]),
        );
        // Gebiete ohne Eintrag in der Trägerliste führt die politische Gemeinde
        for (const f of STK.flaechen[stufe]) {
            if (!karte.has(f.code)) {
                karte.set(f.code, {
                    stufe,
                    code: f.code,
                    name: f.name,
                    typ: 'Politische Gemeinde',
                    bezeichnung: f.name,
                    bfs: 0,
                    schulgebiet: '',
                    anschlussvertrag: null,
                });
            }
        }
        return karte;
    }, [STK, stufe]);
    const setzen = (neu: string[], neueStufe: Stufe = stufe) =>
        router.visit(
            // ohne Auswahl steht «keine» in der Adresse, damit die Stufe erhalten bleibt
            neu.length || neueStufe === 'S'
                ? link('schultraeger', neu.join(',') || 'keine', neueStufe)
                : link('schultraeger'),
            { preserveScroll: true, preserveState: true, replace: true },
        );
    const umschalten = (code: string) =>
        setzen(
            auswahl.includes(code)
                ? auswahl.filter((c) => c !== code)
                : [...auswahl, code].slice(-HOECHSTENS),
        );
    const gewaehlt = auswahl
        .map((c) => traeger.get(c))
        .filter((t) => t !== undefined);
    const zahl = Map.groupBy(
        STK.traeger.filter((t) => t.stufe === stufe),
        traegertyp,
    );

    return (
        <>
            <Titel>Schulträgerkarte</Titel>
            <Kopf
                titel="Schulträgerkarte"
                unter="Wo Schulgemeinden und wo politische Gemeinden die Aufgaben der Volksschule erfüllen – Darstellung nach der Schulträgerkarte des Gemeindeamts."
                aktionen={
                    <Link className={knopf()} href={link('standorte')}>
                        Schulstandorte (Karte)
                    </Link>
                }
            />
            <fieldset className="tk-wechsel">
                <legend>Karte wechseln</legend>
                {(
                    [
                        ['P', 'Primarschulträger'],
                        ['S', 'Sekundarschulträger'],
                    ] as const
                ).map(([wert, text]) => (
                    <label key={wert}>
                        <input
                            type="radio"
                            name="tk-stufe"
                            value={wert}
                            checked={wert === stufe}
                            onChange={() => setzen([], wert)}
                        />
                        {` ${text}`}
                    </label>
                ))}
            </fieldset>
            <div className="tk-kopf">
                <div className="filterzeile">
                    <Gemeindesuche
                        onGemeinde={(name) => {
                            const codes = D.gemeinden
                                .find(
                                    (g) =>
                                        g.gemeinde.toLowerCase() ===
                                        name.toLowerCase(),
                                )
                                ?.traeger_karte[stufe].map((t) => t.code);
                            if (codes?.length) {
                                setzen(
                                    [...new Set([...auswahl, ...codes])].slice(
                                        -HOECHSTENS,
                                    ),
                                );
                            }
                        }}
                    />
                </div>
                <div className="tk-chips">
                    {gewaehlt.map((t) => (
                        <button
                            key={t.code}
                            type="button"
                            className="tk-chip"
                            aria-label={`${t.bezeichnung} entfernen`}
                            onClick={() => umschalten(t.code)}
                        >
                            <span className="tk-punkt" aria-hidden="true" />
                            {t.name}
                            <span aria-hidden="true"> ×</span>
                        </button>
                    ))}
                </div>
            </div>
            <div className="tk-legende">
                <strong>Trägertyp (effektiv)</strong>
                <div>
                    {Object.keys(FARBEN)
                        .filter((typ) => zahl.has(typ))
                        .map((typ) => (
                            <span key={typ} className="tk-leg">
                                <span
                                    className="tk-feld"
                                    style={{ background: FARBEN[typ] }}
                                    aria-hidden="true"
                                />
                                {`${typ} (${zahl.get(typ)?.length})`}
                            </span>
                        ))}
                </div>
            </div>
            <div className="tk-raster">
                <div className="tk-kartenbox">
                    <Karte
                        stufe={stufe}
                        traeger={traeger}
                        auswahl={auswahl}
                        onWahl={umschalten}
                    />
                </div>
                <div className="tk-tabelle">
                    <Auswahltabelle traeger={gewaehlt} />
                </div>
            </div>
            <p className="small muted">
                Quelle: Darstellung, Daten und Gebiete nach der{' '}
                <Extern
                    url={STK.meta.quelle}
                    text="Schulträgerkarte des Gemeindeamts Kanton Zürich ↗"
                />{' '}
                (Umsetzung und Daten: Statistisches Amt Kanton Zürich,{' '}
                <Extern
                    url="https://observablehq.com/d/e7eda8b7a89086a1"
                    text="Observable-Notebook ↗"
                />
                {`; Gebiete Stand ${STK.meta.flaechen_stand}). Eigene Umsetzung in EduKSX-Codex, kein Code übernommen. Die Auswahl steht in der Adresse und lässt sich als Link teilen.`}
            </p>
        </>
    );
}

function Gemeindesuche({ onGemeinde }: { onGemeinde: (name: string) => void }) {
    const [suche, setSuche] = useState('');
    const namen = useMemo(
        () => new Set(D.gemeinden.map((g) => g.gemeinde.toLowerCase())),
        [],
    );
    return (
        <>
            <input
                type="search"
                list="tk-gemeinden"
                placeholder="Gemeinde suchen"
                aria-label="Gemeinde suchen"
                value={suche}
                onChange={(e) => {
                    setSuche(e.target.value);
                    // Auswahl aus der Vorschlagsliste gilt sofort, getippter Text mit der Eingabetaste
                    if (
                        !(e.nativeEvent instanceof InputEvent) ||
                        e.nativeEvent.inputType === 'insertReplacementText'
                    ) {
                        onGemeinde(e.target.value.trim());
                    }
                }}
                onKeyDown={(e) => {
                    if (
                        e.key === 'Enter' &&
                        namen.has(suche.trim().toLowerCase())
                    ) {
                        onGemeinde(suche.trim());
                    }
                }}
            />
            <datalist id="tk-gemeinden">
                {D.gemeinden.map((g) => (
                    <option key={g.gemeinde} value={g.gemeinde} />
                ))}
            </datalist>
        </>
    );
}

/** Flächen als SVG-Pfade; Projektion: x = Länge · cos(47.4°), y = −Breite, für den Kanton genügend flächentreu. */
function zeichnen(flaechen: Flaeche[]): {
    pfade: { f: Flaeche; d: string }[];
    hoehe: number;
} {
    const k = Math.cos((47.4 * Math.PI) / 180);
    const ringe = (f: Flaeche): number[][][] =>
        f.typ === 'MultiPolygon'
            ? (f.koord as number[][][][]).flat()
            : (f.koord as number[][][]);
    const punkte = flaechen.flatMap((f) => ringe(f).flat());
    const xs = punkte.map((p) => p[0] * k);
    const ys = punkte.map((p) => -p[1]);
    const grenze = (werte: number[], wahl: (a: number, b: number) => number) =>
        werte.reduce((a, b) => wahl(a, b));
    const [minX, maxX, minY, maxY] = [
        grenze(xs, Math.min),
        grenze(xs, Math.max),
        grenze(ys, Math.min),
        grenze(ys, Math.max),
    ];
    const massstab = BREITE / (maxX - minX);
    const punkt = ([laenge, breite]: number[]) =>
        `${((laenge * k - minX) * massstab).toFixed(1)},${((-breite - minY) * massstab).toFixed(1)}`;
    return {
        pfade: flaechen.map((f) => ({
            f,
            d: ringe(f)
                .map((r) => `M${r.map(punkt).join('L')}Z`)
                .join(''),
        })),
        hoehe: (maxY - minY) * massstab,
    };
}

function Karte({
    stufe,
    traeger,
    auswahl,
    onWahl,
}: {
    stufe: Stufe;
    traeger: Map<string, Traeger>;
    auswahl: string[];
    onWahl: (code: string) => void;
}) {
    const flaechen = D.standorte.schultraegerkarte.flaechen[stufe];
    const { pfade, hoehe } = useMemo(() => zeichnen(flaechen), [flaechen]);
    // Auswahl zuoberst, damit der Rand sichtbar ist
    const geordnet = pfade.toSorted(
        (a, b) =>
            Number(auswahl.includes(a.f.code)) -
            Number(auswahl.includes(b.f.code)),
    );
    return (
        <svg
            viewBox={`-6 -6 ${BREITE + 12} ${hoehe + 12}`}
            className="tk-karte"
            role="group"
            aria-label={`${stufe === 'P' ? 'Primarschulträger' : 'Sekundarschulträger'} im Kanton Zürich`}
        >
            {geordnet.map(({ f, d }) => {
                const t = traeger.get(f.code);
                if (!t) {
                    return null;
                }
                const an = auswahl.includes(f.code);
                return (
                    <path
                        key={f.code}
                        d={d}
                        fill={
                            FARBEN[traegertyp(t)] ?? 'var(--muted-foreground)'
                        }
                        className={`tk-flaeche${an ? ' an' : ''}`}
                        tabIndex={0}
                        role="button"
                        aria-pressed={an}
                        aria-label={`${t.bezeichnung}, ${traegertyp(t)}`}
                        onClick={() => onWahl(f.code)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                onWahl(f.code);
                            }
                        }}
                    >
                        <title>
                            {[t.bezeichnung, traegertyp(t), t.schulgebiet]
                                .filter(Boolean)
                                .join(' – ')}
                        </title>
                    </path>
                );
            })}
        </svg>
    );
}

function Auswahltabelle({ traeger }: { traeger: Traeger[] }) {
    return (
        <Tabellenrahmen>
            <table className="kompakt">
                <thead>
                    <tr>
                        {[
                            'Schulträger',
                            'Trägertyp',
                            'Gemeindegebiet',
                            'Standorte',
                        ].map((x) => (
                            <th key={x} scope="col">
                                {x}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {traeger.length ? null : (
                        <tr>
                            <td colSpan={4} className="muted">
                                Auf der Karte klicken oder eine Gemeinde suchen,
                                um Schulträger auszuwählen.
                            </td>
                        </tr>
                    )}
                    {traeger.map((t) => {
                        const sg = D.schulgemeinden.find((x) =>
                            x.traeger_codes.includes(t.code),
                        );
                        const gemeinde = D.gemeinden.find(
                            (x) => x.bfs === t.bfs,
                        );
                        const ziel = sg
                            ? link('sg', sg.name)
                            : gemeinde
                              ? link(
                                    'gemeinde',
                                    gemeinde.bezirk,
                                    gemeinde.gemeinde,
                                )
                              : null;
                        const ort = sg?.name ?? gemeinde?.gemeinde;
                        return (
                            <tr key={t.code}>
                                <td>
                                    <span
                                        className="tk-punkt"
                                        aria-hidden="true"
                                    />{' '}
                                    {ziel ? (
                                        <Link href={ziel}>{t.bezeichnung}</Link>
                                    ) : (
                                        t.bezeichnung
                                    )}
                                    <div className="small muted">{`Code ${t.code}`}</div>
                                </td>
                                <td>
                                    {traegertyp(t) +
                                        (t.anschlussvertrag
                                            ? ` – ${t.anschlussvertrag}`
                                            : '')}
                                </td>
                                <td className="small">{t.schulgebiet}</td>
                                <td>
                                    {ort ? (
                                        <Link
                                            className={knopf('outline', 'sm')}
                                            href={link('standorte', ort)}
                                        >
                                            Standorte
                                        </Link>
                                    ) : null}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}
