import { Link } from '@inertiajs/react';
import { lazy, Suspense, useMemo, useState } from 'react';
import { Extern, Kopf } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import { AbweichungenKarte, VwTraegerLink } from '@/components/schultraeger';
import Titel from '@/components/titel';
import { D, GEM_BEZ } from '@/lib/bestand';
import { link, stufeText, traegerText, vwBezirk } from '@/lib/hilfen';
import { KATEGORIEN } from '@/lib/standorte';
import type { Anlage, Verwaltung } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

// Leaflet nur laden, wenn die Karte gebraucht wird
const StandortKarte = lazy(() => import('@/components/standort-karte'));

/** Schulstandorte mit Karte und Listen; `filter` ist ein Schulträger oder eine Gemeinde. */
export default function Standorte({ filter }: { filter: string | null }) {
    const [suche, setSuche] = useState('');
    const [bezirk, setBezirk] = useState('');
    const [arten, setArten] = useState(() =>
        KATEGORIEN.map((k) => k.art).filter(
            (art) =>
                art !== 'Sekundarstufe II / Tertiär' && art !== 'Kindergarten',
        ),
    );
    const { verwaltungen, anlagen } = useMemo(() => {
        const f = suche.trim().toLowerCase();
        const passt = (texte: (string | null | undefined)[]) =>
            texte.join(' ').toLowerCase().includes(f);
        return {
            verwaltungen: D.standorte.verwaltungen.filter(
                (v) =>
                    arten.includes('Verwaltung') &&
                    (!filter ||
                        v.traeger.name === filter ||
                        v.traeger.gemeinden?.includes(filter)) &&
                    (!bezirk || vwBezirk(v) === bezirk) &&
                    passt([
                        v.titel,
                        v.behoerde,
                        ...v.adresse,
                        v.vsa_nr,
                        v.traeger.name,
                    ]),
            ),
            anlagen: D.standorte.anlagen.filter(
                (a) =>
                    arten.includes(a.kategorie) &&
                    (!filter ||
                        [a.traeger, a.traeger_alt, a.gemeinde].includes(
                            filter,
                        ) ||
                        a.gemeinde === `${filter} (ZH)`) &&
                    (!bezirk || GEM_BEZ[a.gemeinde ?? ''] === bezirk) &&
                    passt([
                        a.name,
                        a.gemeinde,
                        ...(a.adresse ?? []),
                        a.traeger,
                        a.einheit,
                    ]),
            ),
        };
    }, [suche, bezirk, arten, filter]);
    const schulgemeinde = D.schulgemeinden.find((x) => x.name === filter);
    const gemeinde = D.gemeinden.find((x) => x.gemeinde === filter);
    const markiert =
        schulgemeinde?.traeger_codes ??
        (gemeinde
            ? [...gemeinde.traeger_karte.P, ...gemeinde.traeger_karte.S].map(
                  (t) => t.code,
              )
            : []);
    const titel = filter
        ? `Schulstandorte – ${filter}`
        : 'Schulstandorte Volksschule';
    return (
        <>
            <Titel>{titel}</Titel>
            <Kopf
                titel={titel}
                unter={`Schulträger mit Verwaltungsstandort, Kontakt und Lage sowie die Schulanlagen – Kanton Zürich. Stand ${D.standorte.meta.stand}.`}
                aktionen={
                    filter ? (
                        <Link className={knopf()} href={link('standorte')}>
                            Alle Standorte
                        </Link>
                    ) : null
                }
            />
            <Quellen />
            <AbweichungenKarte />
            <div className="filterzeile">
                <input
                    type="search"
                    placeholder="Gemeinde, Schule, Adresse oder VSA-Nr."
                    aria-label="Standorte durchsuchen"
                    value={suche}
                    onChange={(e) => setSuche(e.target.value)}
                />
                <select
                    aria-label="Bezirk"
                    value={bezirk}
                    onChange={(e) => setBezirk(e.target.value)}
                >
                    <option value="">Alle Bezirke</option>
                    {D.bezirke.map((b) => (
                        <option key={b} value={b}>
                            {b}
                        </option>
                    ))}
                </select>
            </div>
            <div className="filterzeile small">
                {KATEGORIEN.map((k) => (
                    <label key={k.art} className="legende-punkt">
                        <input
                            type="checkbox"
                            checked={arten.includes(k.art)}
                            onChange={(e) =>
                                setArten(
                                    e.target.checked
                                        ? [...arten, k.art]
                                        : arten.filter((x) => x !== k.art),
                                )
                            }
                        />
                        <span
                            className={`st-marke legende${k.art === 'Verwaltung' ? ' st-verwaltung' : ''}`}
                            aria-hidden="true"
                        >
                            <span style={{ background: k.farbe }}>
                                {k.zeichen}
                            </span>
                        </span>
                        {` ${k.titel} (${k.art === 'Verwaltung' ? D.standorte.verwaltungen.length : D.standorte.anlagen.filter((a) => a.kategorie === k.art).length})`}
                    </label>
                ))}
            </div>
            <p
                className="small muted"
                aria-live="polite"
            >{`${verwaltungen.length} Verwaltungen/Behörden · ${anlagen.length} Schulanlagen`}</p>
            <Suspense
                fallback={<div className="karte-map" style={{ height: 600 }} />}
            >
                <StandortKarte
                    verwaltungen={verwaltungen}
                    anlagen={anlagen}
                    markiert={markiert}
                />
            </Suspense>
            <Verwaltungsliste verwaltungen={verwaltungen} />
            <Anlagenliste anlagen={anlagen} />
        </>
    );
}

function Quellen() {
    const M = D.standorte.meta;
    const MA = D.standorte.meta_anlagen;
    const z = D.standorte.zuordnung;
    return (
        <details className="karte">
            <summary>
                <strong>Quellen, Felder und Grenzen</strong>
            </summary>
            <ul className="small">
                <li>
                    <strong>Schulträger und Verwaltung: </strong>
                    <Extern
                        url={M.quelle}
                        text="Bildungsdirektion, «Schule finden» ↗"
                    />
                    {` – ${D.standorte.verwaltungen.length} Einträge mit VSA-Nummer, Behörde, Kontaktstelle, Adresse, Telefon, E-Mail, Website. Zuordnung: ${z.EG || 0} Einheitsgemeinden, ${z.SG || 0} Schulgemeinden, ${z.Vertrag || 0} Anschlussverträge, ${z.ZV || 0} Zweckverbände.`}
                </li>
                <li>
                    <strong>Lage: </strong>Adresse im amtlichen
                    Gebäudeadressverzeichnis (swisstopo) gesucht → gebäudegenaue
                    Koordinaten, EGID und BFS-Nummer; sonst die Koordinaten des
                    Verzeichnisses.
                </li>
                <li>
                    <strong>Schulanlagen: </strong>
                    {`${MA.quellen.join('; ')}. ${MA.hinweis}`}
                </li>
                <li>
                    <strong>Abweichender Verwaltungsstandort: </strong>
                    Jede Behörde kann mehrere Standorte haben (Verwaltung,
                    Sekretariat, Schulhaus). Die Kontaktstelle zeigt, ob die
                    Adresse eine Schulverwaltung, ein Schulhaus oder die
                    Gemeindeverwaltung ist.
                </li>
                <li>
                    <strong>Personendaten: </strong>Namen, persönliche
                    E-Mail-Adressen und Wohnadressen von Kontaktpersonen sind
                    nicht übernommen.
                </li>
                <li>
                    <strong>Schulträgergebiete: </strong>
                    <Extern
                        url={D.standorte.schultraegerkarte.meta.quelle}
                        text="Schulträgerkarte Gemeindeamt ↗"
                    />{' '}
                    – Primar- und Sekundarschulträger mit Code, Schulgebiet,
                    Anschlussverträgen und Zweckverbänden; Gebiete als Ebene
                    zuschaltbar (Geometrie Stand 1.1.2023).
                </li>
                <li>
                    <strong>Ausgeblendet: </strong>Privatschulen (Entscheid
                    22.11.2026). Sonderschulen ohne Adresse in der Liste des
                    Volksschulamts sind über den Namen verortet – sonst «Lage zu
                    prüfen».
                </li>
            </ul>
        </details>
    );
}

function Verwaltungsliste({ verwaltungen }: { verwaltungen: Verwaltung[] }) {
    return (
        <>
            <h2>{`Schulträger und Verwaltungsstandorte (${verwaltungen.length})`}</h2>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'VSA-Nr.',
                                'Behörde / Kontaktstelle',
                                'Schulträger',
                                'Stufe',
                                'Adresse',
                                'Kontakt',
                                'Lage',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {verwaltungen.map((v) => (
                            <tr key={v.id}>
                                <td className="nowrap">{v.vsa_nr || '–'}</td>
                                <td>
                                    <strong>{v.behoerde}</strong>
                                    {v.kontaktstelle ? (
                                        <div className="small muted">{`${v.kontaktstelle} · ${v.standort_art}`}</div>
                                    ) : (
                                        <div className="small muted">
                                            {v.standort_art}
                                        </div>
                                    )}
                                </td>
                                <td>
                                    <VwTraegerLink v={v} />
                                </td>
                                <td>{stufeText(v.stufe)}</td>
                                <td>
                                    {v.adresse.join(', ')}
                                    {v.adresse_hinweis ? (
                                        <div className="small muted">
                                            {v.adresse_hinweis}
                                        </div>
                                    ) : null}
                                </td>
                                <td className="small">
                                    {v.telefon ? <div>{v.telefon}</div> : null}
                                    {v.email ? (
                                        <div>
                                            <a href={`mailto:${v.email}`}>
                                                {v.email}
                                            </a>
                                        </div>
                                    ) : null}
                                    {v.websites.slice(0, 2).map((w, i) => (
                                        <div key={i}>
                                            <Extern url={w} />
                                        </div>
                                    ))}
                                </td>
                                <td className="small">
                                    {v.lat ? (
                                        <>
                                            <Extern
                                                url={v.map_geo_admin ?? ''}
                                                text="map.geo.admin ↗"
                                            />
                                            <div className="muted">
                                                {(v.koordinaten_quelle ?? '') +
                                                    (v.egid
                                                        ? ` · EGID ${v.egid}`
                                                        : '') +
                                                    ((v.abweichung_m ?? 0) > 200
                                                        ? ` · Verzeichnis-Punkt ${v.abweichung_m} m daneben`
                                                        : '')}
                                            </div>
                                        </>
                                    ) : (
                                        '–'
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}

function Anlagenliste({ anlagen }: { anlagen: Anlage[] }) {
    return (
        <details className="karte">
            <summary>
                <strong>{`Schulanlagen (${anlagen.length})`}</strong>
            </summary>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Schulanlage',
                                'Art',
                                'Gemeinde',
                                'Schulträger (hergeleitet)',
                                'Quelle',
                                'Lage',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {anlagen.map((a) => (
                            <tr key={a.id}>
                                <td>
                                    <strong>{a.name}</strong>
                                    {a.adresse?.length ? (
                                        <div className="small muted">
                                            {a.adresse.join(', ')}
                                        </div>
                                    ) : null}
                                </td>
                                <td>{a.kategorie}</td>
                                <td>{a.gemeinde || '–'}</td>
                                <td>{traegerText(a)}</td>
                                <td className="small muted">{a.quelle}</td>
                                <td className="small">
                                    {a.lat ? (
                                        <Extern
                                            url={a.map_geo_admin ?? ''}
                                            text="map.geo.admin ↗"
                                        />
                                    ) : (
                                        <span className="muted">
                                            Lage zu prüfen
                                        </span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </details>
    );
}
