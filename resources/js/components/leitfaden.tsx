import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { LfBadge, TypBadge } from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { anzahl, link } from '@/lib/hilfen';
import type { Organisation } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

export function LeitfadenKarte({ o }: { o: Organisation }) {
    const arten = Object.keys(o.arten).sort((a, b) => o.arten[b] - o.arten[a]);
    const n = D.monitoring.aenderungen.flatMap((a) =>
        a.dokumente.filter((d) => d.org === o.id),
    ).length;
    return (
        <>
            <h2>Leitfaden-Prüfung</h2>
            <div className="karte">
                <p className="small muted">
                    Automatische Prüfung gegen den{' '}
                    <Link href={link('grundlagen')}>
                        Leitfaden systematische Rechtssammlung
                    </Link>{' '}
                    – nur anhand von Titeln und Ablageorten. Ein Anhaltspunkt,
                    keine rechtliche Beurteilung.
                </p>
                <Tabellenrahmen>
                    <table>
                        <thead>
                            <tr>
                                {[
                                    'Ziff.',
                                    'Prüfpunkt',
                                    'Ergebnis',
                                    'Befund',
                                ].map((t, i) => (
                                    <th key={i} scope="col">
                                        {t}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {o.leitfaden.map((p, i) => (
                                <tr key={i}>
                                    <td>{p.ziffer}</td>
                                    <td>{p.titel}</td>
                                    <td>
                                        <LfBadge st={p.status} />
                                    </td>
                                    <td>{p.text}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Tabellenrahmen>
                <h3>Dokumentarten (Einordnung nach Leitfaden Ziff. 5–8)</h3>
                <ul>
                    {arten.map((a, i) => (
                        <li key={i}>
                            <strong>{o.arten[a]}</strong>
                            {` ${D.arten[a]}`}
                        </li>
                    ))}
                </ul>
                {n ? (
                    <p>
                        <Link
                            href={link('aenderungen', o.id, '0')}
                        >{`Rechtsänderungen: ${anzahl(n, 'Dokument', 'Dokumente')} zu prüfen →`}</Link>
                    </p>
                ) : null}
                <h3>{`Dokumenttyp A/B/C (Vorschlag, ${D.pflichtkatalog.doktyp_status})`}</h3>
                <p className="small">
                    {Object.keys(D.pflichtkatalog.doktypen)
                        .filter((t) => o.typen[t])
                        .map((t, i) => (
                            <Fragment key={i}>
                                <TypBadge t={t} />
                                {` ${o.typen[t]}  `}
                            </Fragment>
                        ))}{' '}
                    <Link href={link('pflicht')}>Erläuterung →</Link>
                </p>
            </div>
        </>
    );
}
