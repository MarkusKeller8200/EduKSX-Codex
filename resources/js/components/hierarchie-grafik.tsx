import { useCallback, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { anzahl } from '@/lib/hilfen';
import {
    linienLegen,
    type Kasten,
    type Verbindung,
} from '@/lib/hierarchie-linien';
import type {
    Hierarchie,
    Kantenvorschlag,
    Knoten,
    Organisation,
} from '@/types/bestand';

/** Beispiele des Knotens, bei gewählter Organisation nur ihre; null = der Knoten führt keine. */
export function beispiele(
    k: Knoten,
    org: Organisation | null,
): NonNullable<Knoten['beispiele']> | null {
    if (!k.beispiele) {
        return null;
    }
    return org ? k.beispiele.filter((b) => b.org === org.id) : k.beispiele;
}

function linienArt({ art, vorschlag }: Verbindung): string {
    if (vorschlag) {
        return 'vorschlag';
    }
    if (/nicht direkt/.test(art)) {
        return 'nicht';
    }
    if (/Vollzug/.test(art)) {
        return 'vollzug';
    }
    if (/subsidi/.test(art)) {
        return 'subsidiaer';
    }
    return /Grundlage/.test(art) ? 'grundlage' : 'verweis';
}

/** Ebenen mit Kästchen und Verbindungslinien; die Lage der Linien folgt den gemessenen Kästchen. */
export default function HierarchieGrafik({
    H,
    org,
    vorschlaege,
    gewaehlt,
    onWahl,
}: {
    H: Hierarchie;
    org: Organisation | null;
    vorschlaege: Kantenvorschlag[];
    gewaehlt: string | null;
    onWahl: (id: string) => void;
}) {
    const buehne = useRef<HTMLDivElement>(null);
    const [masse, setMasse] = useState({
        breite: 0,
        hoehe: 0,
        kaesten: {} as Record<string, Kasten>,
    });
    const messen = useCallback(() => {
        const el = buehne.current;
        if (!el) {
            return;
        }
        const r0 = el.getBoundingClientRect();
        const kaesten: Record<string, Kasten> = {};
        el.querySelectorAll<HTMLElement>('[data-knoten]').forEach((b) => {
            const r = b.getBoundingClientRect();
            kaesten[b.dataset.knoten ?? ''] = {
                links: r.left - r0.left,
                rechts: r.right - r0.left,
                oben: r.top - r0.top,
                unten: r.bottom - r0.top,
            };
        });
        setMasse({ breite: r0.width, hoehe: r0.height, kaesten });
    }, []);
    useLayoutEffect(() => {
        messen();
        const beobachter = new ResizeObserver(messen);
        if (buehne.current) {
            beobachter.observe(buehne.current);
        }
        return () => beobachter.disconnect();
    }, [messen, H, org]);

    const linien = useMemo(() => {
        const ebenen = Object.fromEntries(H.knoten.map((k) => [k.id, k.ebene]));
        const verbindungen: Verbindung[] = [
            ...H.kanten.map(({ von, nach, art }) => ({
                von,
                nach,
                art,
                vorschlag: false,
            })),
            ...vorschlaege.map((v) => ({
                von: v.von,
                nach: v.nach,
                art: `Vorschlag: ${v.art}`,
                vorschlag: true,
            })),
        ];
        return linienLegen(
            verbindungen,
            masse.kaesten,
            (id) => ebenen[id],
            gewaehlt,
        );
    }, [H, masse, vorschlaege, gewaehlt]);

    const nachbarn = new Set(
        H.kanten
            .filter((k) => k.von === gewaehlt || k.nach === gewaehlt)
            .flatMap((k) => [k.von, k.nach]),
    );
    const titel = Object.fromEntries(H.knoten.map((k) => [k.id, k.titel]));
    const groesse = { width: masse.breite, height: masse.hoehe };
    return (
        <div ref={buehne} className={`hierarchie${org ? ' mit-org' : ''}`}>
            <svg className="hierarchie-linien" aria-hidden="true" {...groesse}>
                <defs>
                    <marker
                        id="pfeil"
                        viewBox="0 0 10 10"
                        refX="9"
                        refY="5"
                        markerWidth="7"
                        markerHeight="7"
                        orient="auto-start-reverse"
                    >
                        <path d="M0,0 L10,5 L0,10 z" className="h-pfeil" />
                    </marker>
                </defs>
                {linien.map((l, i) => (
                    <g
                        key={i}
                        className={`h-kante${l.an ? ' an' : ''}${l.aus ? ' aus' : ''}`}
                    >
                        <path
                            d={l.pfad}
                            className={`h-linie h-${linienArt(l)}`}
                            markerEnd="url(#pfeil)"
                        >
                            <title>{`${titel[l.von]} → ${titel[l.nach]}: ${l.art}`}</title>
                        </path>
                    </g>
                ))}
            </svg>
            <svg
                className="hierarchie-linien oben"
                aria-hidden="true"
                {...groesse}
            >
                {linien.map((l, i) =>
                    l.beschriftung ? (
                        <text
                            key={i}
                            {...l.beschriftung}
                            className={`h-label${l.an ? ' an' : ''}`}
                        >
                            {l.art}
                        </text>
                    ) : null,
                )}
            </svg>
            {H.ebenen.map((ebene, i) => (
                <div key={ebene} className="h-ebene">
                    <div className="h-ebene-titel">{ebene}</div>
                    <div className="h-knoten">
                        {H.knoten
                            .filter((k) => k.ebene === i)
                            .map((k) => (
                                <KnotenKasten
                                    key={k.id}
                                    k={k}
                                    thema={H.id}
                                    org={org}
                                    aktiv={k.id === gewaehlt}
                                    blass={
                                        gewaehlt !== null &&
                                        k.id !== gewaehlt &&
                                        !nachbarn.has(k.id)
                                    }
                                    onWahl={onWahl}
                                />
                            ))}
                    </div>
                </div>
            ))}
        </div>
    );
}

function KnotenKasten({
    k,
    thema,
    org,
    aktiv,
    blass,
    onWahl,
}: {
    k: Knoten;
    thema: string;
    org: Organisation | null;
    aktiv: boolean;
    blass: boolean;
    onWahl: (id: string) => void;
}) {
    const b = beispiele(k, org);
    const weitere = (k.themen ?? [])
        .filter((t) => t[0] !== thema)
        .map((t) => t[1]);
    return (
        <button
            type="button"
            className={`h-box${org && b?.length === 0 ? ' leer' : ''}${aktiv ? ' aktiv' : ''}${blass ? ' blass' : ''}`}
            data-knoten={k.id}
            aria-pressed={aktiv}
            onClick={() => onWahl(k.id)}
        >
            <strong>{k.titel}</strong>
            <span className="small muted">{`${k.fundstelle} · ${k.art}`}</span>
            {k.versionen ? (
                <span className="small">{`⟲ ${anzahl(k.versionen, 'Fassung', 'Fassungen')} aufbereitet`}</span>
            ) : null}
            {b ? (
                <span className="small">
                    {org
                        ? b.length
                            ? `${anzahl(b.length, 'Dokument', 'Dokumente')} in ${org.kurz}`
                            : `kein Dokument in ${org.kurz} gefunden`
                        : `${anzahl(b.length, 'Beispiel', 'Beispiele')} aus erfassten Gemeinden`}
                </span>
            ) : null}
            {k.liste ? (
                <span className="small">
                    {anzahl(k.liste.length, 'Beschluss', 'Beschlüsse')}
                </span>
            ) : null}
            {weitere.length ? (
                <span className="small muted" title={weitere.join(', ')}>
                    {weitere.length > 2
                        ? `auch in ${weitere.length} weiteren Themen`
                        : `auch in: ${weitere.join(', ')}`}
                </span>
            ) : null}
        </button>
    );
}
