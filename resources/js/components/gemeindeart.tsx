import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { Badge, Status, Extern, ArtBadge } from '@/components/bausteine';
import { D, ORG, VW } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import type { Schulgemeinde } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

export function EckwerteAbgleich() {
    const E = D.gemeindeamt_eckwerte;
    const G = D.gemeinden;
    const S = D.schulgemeinden;
    const mitSchule = G.filter((g) => g.kuerzel !== 'PG');
    const gesichert = mitSchule.filter((g) => g.einheit_sicher).length;
    const sgSicher = S.filter((s) => s.mitglieder_sicher).length;
    const vsg = S.filter((s) => s.stufe === 'V').length;
    const zeile = (t: string, amt: number, codex: string, ok: boolean) => (
        <tr>
            <th scope="row">{t}</th>
            <td className="zahlrechts">{amt}</td>
            <td>{codex}</td>
            <td>
                {ok ? (
                    <Badge cls="erfolg" sym="✓" text="stimmt" />
                ) : (
                    <Badge
                        cls="warnung"
                        sym="?"
                        text="abweichend – Mitglieder prüfen"
                    />
                )}
            </td>
        </tr>
    );
    return (
        <section className="karte">
            <h2>Abgleich mit dem Gemeindeamt</h2>
            <p className="small muted">
                Amtliche Eckwerte (
                <Extern
                    url={E.quelle}
                    text={`Gemeindeamt, Stand ${E.stand} ↗`}
                />
                ) gegenüber der Herleitung in Codex. Gesichert ist eine
                Einordnung, wenn die Mitglieder der Schulgemeinden belegt sind
                (Liste <code>data/schulgemeinden-mitglieder.csv</code>, mit
                Quelle je Zeile).
            </p>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {['', 'Gemeindeamt', 'Codex', ''].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {zeile(
                            'Politische Gemeinden',
                            E.politische_gemeinden,
                            String(G.length),
                            G.length === E.politische_gemeinden,
                        )}
                        {zeile(
                            'davon mit Schulaufgaben (EG, EG-P, EG-S)',
                            E.mit_schulaufgaben,
                            `${mitSchule.length} (${gesichert} gesichert, ${mitSchule.length - gesichert} hergeleitet)`,
                            mitSchule.length === E.mit_schulaufgaben,
                        )}
                        {zeile(
                            'Schulgemeinden',
                            E.schulgemeinden,
                            `${S.length} (Mitglieder belegt: ${sgSicher})`,
                            S.length === E.schulgemeinden,
                        )}
                        {zeile(
                            'davon Volksschulgemeinden (alle Aufgaben)',
                            E.volksschulgemeinden,
                            String(vsg),
                            vsg === E.volksschulgemeinden,
                        )}
                    </tbody>
                </table>
            </Tabellenrahmen>
            <p className="small">
                Gemeindeart seit 22.11.2026 aus dem{' '}
                <Link href={link('standorte')}>
                    Schulverzeichnis der Bildungsdirektion
                </Link>{' '}
                abgeleitet: eigene Primar- bzw. Sekundarbehörde → EG, EG-P;
                sonst PG. Offen bleibt bei einzelnen Schulgemeinden die
                vollständige Liste der Mitgliedgemeinden.
            </p>
        </section>
    );
}

export function ArtLegende() {
    return (
        <ul className="small">
            {Object.keys(D.gemeindearten).map((k, i) => (
                <li key={i}>
                    <strong>{k}</strong>
                    {` – ${D.gemeindearten[k][0]}: ${D.gemeindearten[k][1]}`}
                </li>
            ))}
            <li>
                Stufe bei Schulgemeinden:{' '}
                {Object.keys(D.schulstufen).map((s, i) => (
                    <Fragment key={i}>
                        {i ? ', ' : ''}
                        <strong>{`-${s}`}</strong>
                        {` ${D.schulstufen[s]}`}
                    </Fragment>
                ))}{' '}
                – z. B. <strong>KSG-S</strong> = Kreissekundarschule
            </li>
            <li>
                <strong>?</strong> = aus dem Gemeindeverzeichnis hergeleitet,
                Zugehörigkeit nicht gesichert
            </li>
        </ul>
    );
}

export function SgTabelle({ liste }: { liste: Schulgemeinde[] }) {
    return (
        <Tabellenrahmen>
            <table>
                <thead>
                    <tr>
                        {[
                            'Schulgemeinde',
                            'Art',
                            'Bezirk',
                            'Sitz',
                            'Mitglieder (bekannt)',
                            'Schulverwaltung',
                            'Status',
                        ].map((t, i) => (
                            <th key={i} scope="col">
                                {t}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {liste.map((s, i) => {
                        const o = s.org ? ORG[s.org] : null;
                        return (
                            <tr key={i}>
                                <td>
                                    <Link
                                        href={
                                            o
                                                ? link('org', o.id)
                                                : link('sg', s.name)
                                        }
                                    >
                                        {s.name}
                                    </Link>
                                </td>
                                <td>
                                    <ArtBadge
                                        k={
                                            s.kuerzel +
                                            (s.mitglieder_sicher ? '' : ' ?')
                                        }
                                    />
                                </td>
                                <td>{s.bezirk}</td>
                                <td>{s.sitz}</td>
                                <td
                                    title={
                                        s.mitglieder_quelle
                                            ? `Quelle: ${s.mitglieder_quelle}`
                                            : undefined
                                    }
                                >
                                    {s.mitglieder.join(', ') +
                                        (s.mitglieder_sicher
                                            ? ''
                                            : ' (nur Sitz bekannt)') +
                                        (s.mitglieder_unsicher.length
                                            ? `; vermutet: ${s.mitglieder_unsicher.join(', ')}`
                                            : '')}
                                </td>
                                <td className="small">
                                    {VW[s.verwaltungen[0]] ? (
                                        <>
                                            <div>
                                                {VW[
                                                    s.verwaltungen[0]
                                                ].adresse.join(', ')}
                                            </div>
                                            <Link
                                                href={link('standorte', s.name)}
                                            >
                                                Karte
                                            </Link>
                                        </>
                                    ) : null}
                                </td>
                                <td>
                                    <Status erfasst={!!o} />
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}
