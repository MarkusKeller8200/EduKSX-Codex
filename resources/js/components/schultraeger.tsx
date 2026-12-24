import { Button } from '@eduksx/ui';
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { Extern, ArtBadge } from '@/components/bausteine';
import { D, GEM_BEZ } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import type {
    Links,
    Verwaltung,
    TraegerKarte as TraegerKarteDaten,
    TraegerKurz,
} from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

export function VwTraegerLink({ v }: { v: Verwaltung }) {
    const t = v.traeger;
    if (t.art === 'SG') return <Link href={link('sg', t.name)}>{t.name}</Link>;
    if (t.art === 'EG')
        return (
            <>
                <Link
                    href={link('gemeinde', GEM_BEZ[t.name] || '', t.name)}
                >{`Gemeinde ${t.name}`}</Link>
                {t.schulkreis ? (
                    <span className="muted">{` · Schulkreis ${t.schulkreis}`}</span>
                ) : null}
            </>
        );
    return (
        <span>{(t.art === 'Vertrag' ? 'Anschlussvertrag ' : '') + t.name}</span>
    );
}

export function AbweichungenKarte() {
    const S = D.standorte.schultraegerkarte;
    if (!S.abweichungen.length) return null;
    return (
        <details className="karte">
            <summary>
                <strong>{`Abgleich Schulträgerkarte ↔ Schulverzeichnis: ${S.abweichungen.length} Abweichungen – zu prüfen`}</strong>
            </summary>
            <p className="small">
                Massgebend für die Gemeindeart ist die Schulträgerkarte des
                Gemeindeamts. Bei Zweckverband und Anschlussvertrag führt die
                Gemeinde die Sekundarstufe nicht selbst; ob sie trotzdem als
                Einheitsgemeinde (EG) gelten soll, ist zu prüfen.
            </p>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Gemeinde',
                                'Schulverzeichnis',
                                'Schulträgerkarte',
                                'Grund',
                            ].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {S.abweichungen.map((a, i) => (
                            <tr key={i}>
                                <td>{a.gemeinde}</td>
                                <td>
                                    <ArtBadge k={a.verzeichnis} />
                                </td>
                                <td>
                                    <ArtBadge k={a.karte} />
                                </td>
                                <td>{a.grund}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </details>
    );
}

export function LinksKarte({
    titel,
    l,
}: {
    titel: string;
    l: Links | undefined;
}) {
    if (!l) return null;
    const namen: Record<keyof Links, string> = {
        codex_traegerkarte:
            'Codex: Schulträgerkarte mit Auswahl (stabiler Link)',
        codex_karte: 'Codex: Standorte und Schulträgergebiet (stabiler Link)',
        schultraegerkarte: 'Schulträgerkarte Gemeindeamt (ohne Direktauswahl)',
        schulverzeichnis: 'Schulverzeichnis Bildungsdirektion',
        website: 'Website',
        map_geo_admin: 'Verwaltung auf map.geo.admin.ch',
    };
    return (
        <section className="karte">
            <h2>{titel}</h2>
            <ul className="small">
                {(Object.keys(namen) as (keyof Links)[]).map((k) => {
                    const url = l[k];
                    return url ? (
                        <li key={k}>
                            <Extern url={url} text={`${namen[k]} ↗`} />{' '}
                            <Kopieren text={url} />
                        </li>
                    ) : null;
                })}
            </ul>
            <p className="small muted">
                Die Schulträgerkarte des Gemeindeamts kennt keine Direktlinks je
                Schulträger; der Codex-Link zeigt das Gebiet aus derselben
                Quelle. Links sind beim Schulträger gespeichert (API-Feld
                links).
            </p>
        </section>
    );
}

/** Knopf «Kopieren» mit Rückmeldung. */
export function Kopieren({ text }: { text: string }) {
    const [stand, setStand] = useState('Kopieren');
    return (
        <Button
            variant="outline"
            size="sm"
            onClick={() => {
                navigator.clipboard
                    .writeText(text)
                    .then(() => setStand('Kopiert'))
                    .catch(() => setStand('nicht möglich'));
            }}
        >
            <span aria-live="polite">{stand}</span>
        </Button>
    );
}

export function TraegerKarte({
    info,
}: {
    info: TraegerKarteDaten | null | undefined;
}) {
    if (!info) return null;
    const zeile = (st: string, t: TraegerKurz) => (
        <tr key={st + t.code}>
            <th scope="row">{st}</th>
            <td>{t.code}</td>
            <td>{t.name}</td>
            <td>
                {t.typ + (t.anschlussvertrag ? ` · ${t.anschlussvertrag}` : '')}
            </td>
            <td className="small">{t.schulgebiet}</td>
        </tr>
    );
    return (
        <Tabellenrahmen>
            <table className="kompakt">
                <thead>
                    <tr>
                        {[
                            'Stufe',
                            'Code',
                            'Schulträger',
                            'Art',
                            'Schulgebiet',
                        ].map((x, i) => (
                            <th key={i} scope="col">
                                {x}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {info.P.map((t) => zeile('Primar', t))}
                    {info.S.map((t) => zeile('Sekundar', t))}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}
