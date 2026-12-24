import { Alert } from '@eduksx/ui';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Status, Extern, Kopf } from '@/components/bausteine';
import { SgTabelle } from '@/components/gemeindeart';
import {
    gemeindenIn,
    sgIn,
    eschulen,
    vermerk,
    orgZuGemeinde,
    link,
} from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Bezirk({ bezirk: b }: { bezirk: string }) {
    const gem = gemeindenIn(b);
    return (
        <>
            <Titel>{`Bezirk ${b}`}</Titel>
            <Kopf
                titel={`Bezirk ${b}`}
                unter={`${gem.length} politische Gemeinden · ${sgIn(b).length} Schulgemeinden`}
            />
            <h2>Politische Gemeinden</h2>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            {[
                                'Gemeinde',
                                'CMS',
                                'Rechtssammlung',
                                'Status',
                            ].map((t, i) => (
                                <th key={i}>{t}</th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {gem.map((g, i) => {
                            const o = orgZuGemeinde(g);
                            return (
                                <tr key={i}>
                                    <td>
                                        <Link
                                            href={
                                                o
                                                    ? link('org', o.id)
                                                    : link(
                                                          'gemeinde',
                                                          b,
                                                          g.gemeinde,
                                                      )
                                            }
                                        >
                                            {g.gemeinde}
                                        </Link>
                                        <span className="muted small">
                                            {vermerk(g)}
                                        </span>
                                    </td>
                                    <td>{g.cms || ''}</td>
                                    <td>
                                        {g.rechtssammlung_url ? (
                                            <Extern
                                                url={g.rechtssammlung_url}
                                                text="Original ↗"
                                            />
                                        ) : (
                                            ''
                                        )}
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
            <h2>Schulgemeinden</h2>
            {sgIn(b).length ? (
                <SgTabelle liste={sgIn(b)} />
            ) : (
                <Alert className="mb-4">
                    Im Bezirk gibt es keine Schulgemeinden – alle politischen
                    Gemeinden sind Einheitsgemeinden.
                </Alert>
            )}
            {eschulen(b).length ? (
                <>
                    <h2>Schulen der Einheitsgemeinden (erfasst)</h2>
                    <ul>
                        {eschulen(b).map((o, i) => (
                            <li key={i}>
                                <Link href={link('org', o.id)}>{o.name}</Link>
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
        </>
    );
}
