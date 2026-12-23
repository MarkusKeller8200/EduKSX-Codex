import { usePage } from '@inertiajs/react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Extern } from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { traegerText } from '@/lib/hilfen';
import { KATEGORIEN } from '@/lib/standorte';
import type { Anlage, Verwaltung } from '@/types/bestand';

const MITTE: L.LatLngTuple = [47.42, 8.65];
const NACHWEIS =
    '© <a href="https://www.swisstopo.admin.ch/" target="_blank" rel="noopener">swisstopo</a> · Daten: Bildungsdirektion ZH, Gemeindeamt, Stadt Zürich';
const GEBIETE = {
    P: { titel: 'Primarschulträger (Gebiete)', farbe: 'var(--info)' },
    S: { titel: 'Sekundarschulträger (Gebiete)', farbe: 'var(--brand-violet)' },
} as const;

type Auswahl = { art: 'v'; v: Verwaltung } | { art: 'a'; a: Anlage };

/** Karte der Verwaltungen und Schulanlagen auf der Landeskarte; `markiert` hebt die Gebiete der Schulträger hervor. */
export default function StandortKarte({
    verwaltungen,
    anlagen,
    markiert,
    hoehe = 600,
}: {
    verwaltungen: Verwaltung[];
    anlagen: Anlage[];
    /** Codes der Schulträgerkarte */
    markiert: string[];
    hoehe?: number;
}) {
    const { kacheln } = usePage().props.karte;
    const rahmen = useRef<HTMLDivElement>(null);
    const [karte, setKarte] = useState<L.Map | null>(null);
    const [auswahl, setAuswahl] = useState<Auswahl | null>(null);
    const [inhalt] = useState(() => document.createElement('div'));
    const [fenster] = useState(() => L.popup({ content: inhalt }));
    const codes = markiert.join(',');

    // Karte mit Hintergrund und Gebieten
    useEffect(() => {
        if (!rahmen.current) {
            return;
        }
        const map = L.map(rahmen.current, {
            scrollWheelZoom: false,
            zoomSnap: 0.25,
        }).setView(MITTE, 10);
        const massstab = () => {
            const zoom = map.getZoom();
            map.getContainer().classList.toggle('klein', zoom < 12);
            map.getContainer().classList.toggle(
                'mittel',
                zoom >= 12 && zoom < 14,
            );
        };
        map.on('zoomend', massstab);
        massstab();
        const hintergrund = hintergruende(kacheln);
        Object.values(hintergrund)[0]?.addTo(map);
        const gewaehlt = codes ? codes.split(',') : [];
        const ebenen = { P: gebiete('P', gewaehlt), S: gebiete('S', gewaehlt) };
        const stufe = (['P', 'S'] as const).find((s) =>
            D.standorte.schultraegerkarte.traeger.some(
                (t) => t.stufe === s && gewaehlt.includes(t.code),
            ),
        );
        if (stufe) {
            ebenen[stufe].addTo(map);
        }
        L.control
            .layers(
                hintergrund,
                {
                    [GEBIETE.P.titel]: ebenen.P,
                    [GEBIETE.S.titel]: ebenen.S,
                },
                { collapsed: false },
            )
            .addTo(map);
        setKarte(map);
        return () => {
            setKarte(null);
            map.remove();
        };
    }, [kacheln, codes]);

    // Marken; der Ausschnitt folgt der Auswahl
    useEffect(() => {
        if (!karte) {
            return;
        }
        const ausschnitt = L.latLngBounds([]);
        const gruppe = L.layerGroup().addTo(karte);
        const marke = (
            ort: { lat?: number; lon?: number },
            art: string,
            titel: string,
            wahl: Auswahl,
        ) => {
            if (!ort.lat || !ort.lon) {
                return;
            }
            const stelle: L.LatLngTuple = [ort.lat, ort.lon];
            const verwaltung = art === 'Verwaltung';
            const oeffnen = () => {
                setAuswahl(wahl);
                fenster.setLatLng(stelle).openOn(karte);
            };
            L.marker(stelle, {
                riseOnHover: true,
                zIndexOffset: verwaltung ? 1000 : 0,
                keyboard: true,
                title: titel,
                alt: titel,
                icon: zeichen(art),
            })
                .on('click', oeffnen)
                .on('keypress', (e) => {
                    if (e.originalEvent.key === 'Enter') {
                        oeffnen();
                    }
                })
                .addTo(gruppe);
            ausschnitt.extend(stelle);
        };
        anlagen.forEach((a) => marke(a, a.kategorie, a.name, { art: 'a', a }));
        verwaltungen.forEach((v) =>
            marke(
                v,
                'Verwaltung',
                [v.behoerde, v.kontaktstelle].filter(Boolean).join(' – '),
                { art: 'v', v },
            ),
        );
        for (const f of flaechen(codes)) {
            ausschnitt.extend(L.geoJSON(f).getBounds());
        }
        if (ausschnitt.isValid()) {
            karte.fitBounds(ausschnitt, { padding: [20, 20], maxZoom: 15 });
        } else {
            karte.setView(MITTE, 10);
        }
        return () => {
            gruppe.remove();
        };
    }, [karte, verwaltungen, anlagen, codes, fenster]);

    // Grösse des Fensters nach dem Zeichnen des Inhalts anpassen
    useEffect(() => {
        if (auswahl && fenster.isOpen()) {
            fenster.update();
        }
    }, [auswahl, fenster]);

    return (
        <>
            <div
                ref={rahmen}
                className="karte-map"
                style={{ height: hoehe }}
                role="region"
                aria-label="Karte der Schulstandorte"
            />
            {createPortal(
                auswahl?.art === 'v' ? (
                    <Verwaltungsangaben v={auswahl.v} />
                ) : auswahl ? (
                    <Anlagenangaben a={auswahl.a} />
                ) : null,
                inhalt,
            )}
        </>
    );
}

/** Landeskarte hell, farbig und Luftbild; bei eigener Kachelquelle nur diese, ohne Quelle kein Hintergrund. */
function hintergruende(kacheln: string): Record<string, L.TileLayer> {
    if (!kacheln) {
        return {};
    }
    const ebene = (adresse: string, optionen?: L.TileLayerOptions) =>
        L.tileLayer(adresse, {
            maxZoom: 19,
            attribution: NACHWEIS,
            ...optionen,
        });
    const grau = 'ch.swisstopo.pixelkarte-grau';
    if (!kacheln.includes(grau)) {
        return { Hintergrund: ebene(kacheln, { opacity: 0.6 }) };
    }
    return {
        'Landeskarte hell': ebene(kacheln, {
            opacity: 0.4,
            className: 'kachel-hell',
        }),
        'Landeskarte farbig': ebene(
            kacheln.replace(grau, 'ch.swisstopo.pixelkarte-farbe'),
            { opacity: 0.6 },
        ),
        Luftbild: ebene(kacheln.replace(grau, 'ch.swisstopo.swissimage')),
    };
}

type Gebiet = GeoJSON.Feature<
    GeoJSON.Polygon | GeoJSON.MultiPolygon,
    { code: string; name: string }
>;

function alsFeature(f: {
    code: string;
    name: string;
    typ: string;
    koord: unknown;
}): Gebiet {
    return {
        type: 'Feature',
        properties: { code: f.code, name: f.name },
        geometry: { type: f.typ, coordinates: f.koord } as Gebiet['geometry'],
    };
}

/** Flächen der hervorgehobenen Schulträger; Primarstufe vor Sekundarstufe. */
function flaechen(codes: string): Gebiet[] {
    const gewaehlt = codes ? codes.split(',') : [];
    const alle = D.standorte.schultraegerkarte.flaechen;
    const treffer = [alle.P, alle.S].map((liste) =>
        liste.filter((f) => gewaehlt.includes(f.code)).map(alsFeature),
    );
    return treffer.find((liste) => liste.length) ?? [];
}

function gebiete(stufe: 'P' | 'S', gewaehlt: string[]): L.GeoJSON {
    const { flaechen: alle, traeger } = D.standorte.schultraegerkarte;
    const nachCode = new Map(
        traeger.filter((t) => t.stufe === stufe).map((t) => [t.code, t]),
    );
    const sammlung: GeoJSON.FeatureCollection = {
        type: 'FeatureCollection',
        features: alle[stufe].map(alsFeature),
    };
    return L.geoJSON(sammlung, {
        style: (f) => {
            const an = gewaehlt.includes(String(f?.properties?.code));
            return {
                color: GEBIETE[stufe].farbe,
                weight: an ? 3 : 1,
                fillOpacity: an ? 0.25 : 0.04,
                opacity: an ? 1 : 0.6,
            };
        },
        onEachFeature: (f, ebene) => {
            const { code, name } = f.properties as Gebiet['properties'];
            const t = nachCode.get(code);
            const text = document.createElement('span');
            text.textContent = [
                t?.bezeichnung ?? name,
                `Code ${code}`,
                t?.anschlussvertrag,
            ]
                .filter(Boolean)
                .join(' · ');
            ebene.bindTooltip(text, { sticky: true });
        },
    });
}

function zeichen(art: string): L.DivIcon {
    const k = KATEGORIEN.find((x) => x.art === art) ?? KATEGORIEN[1];
    const verwaltung = art === 'Verwaltung';
    const groesse = verwaltung ? 26 : 20;
    const html = document.createElement('span');
    html.style.background = k.farbe;
    html.textContent = k.zeichen;
    return L.divIcon({
        className: `st-marke${verwaltung ? ' st-verwaltung' : ''}`,
        iconSize: [groesse, groesse],
        html,
    });
}

function Anlagenangaben({ a }: { a: Anlage }) {
    const art = [
        a.kategorie,
        a.einheit,
        a.sonderschultyp,
        a.schultyp &&
            a.schultyp + (a.standort_typ ? ` (${a.standort_typ})` : ''),
    ];
    return (
        <>
            <strong>{a.name}</strong>
            <div className="small">{art.filter(Boolean).join(' · ')}</div>
            {a.stufen_text ? (
                <div className="small">{`Stufen: ${a.stufen_text}`}</div>
            ) : null}
            {a.lage_zu_pruefen ? (
                <div className="small">{`Lage zu prüfen (${a.koordinaten_quelle ?? 'keine Adresse'})`}</div>
            ) : null}
            {a.adresse?.length ? (
                <div className="small">{a.adresse.join(', ')}</div>
            ) : null}
            {a.traeger ? (
                <div className="small muted">{`Schulträger: ${traegerText(a)}`}</div>
            ) : null}
            <div className="small muted">{`Quelle: ${a.quelle}`}</div>
            {a.website ? (
                <div className="small">
                    <Extern url={a.website} text="Website ↗" />
                </div>
            ) : null}
        </>
    );
}

function Verwaltungsangaben({ v }: { v: Verwaltung }) {
    return (
        <>
            <strong>{v.behoerde}</strong>
            {v.vsa_nr ? (
                <span className="small muted">{` (VSA-Nr. ${v.vsa_nr})`}</span>
            ) : null}
            <div className="small">
                {[v.kontaktstelle, v.adresse.join(', ')]
                    .filter(Boolean)
                    .join(' · ')}
            </div>
            <div className="small">
                {v.telefon ? `☎ ${v.telefon}  ` : ''}
                {v.email ? <a href={`mailto:${v.email}`}>{v.email}</a> : null}
            </div>
            {v.websites[0] ? (
                <div className="small">
                    <Extern url={v.websites[0]} text="Website ↗" />
                </div>
            ) : null}
        </>
    );
}
