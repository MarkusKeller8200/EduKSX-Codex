import { Head, Link } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import Tabellenrahmen from '@/components/tabellenrahmen';

const ZEIT = new Intl.DateTimeFormat('de-CH', {
    dateStyle: 'short',
    timeStyle: 'medium',
    timeZone: 'Europe/Zurich',
});

export default function Protokoll({
    art,
    seite,
    mehr,
    eintraege,
}: {
    art: 'sicherheit' | 'inhalte';
    seite: number;
    mehr: boolean;
    eintraege: {
        am: string;
        von: string;
        aktion: string;
        was: string;
        angaben: string;
    }[];
}) {
    return (
        <div className="stapel">
            <Head title="Protokoll" />
            <Kopf titel="Protokoll" />
            <nav className="reiter" aria-label="Art des Protokolls">
                {(
                    [
                        ['sicherheit', 'Anmeldung und Konten'],
                        ['inhalte', 'Änderungen an Inhalten'],
                    ] as const
                ).map(([wert, text]) => (
                    <Link
                        key={wert}
                        className="reiterlink"
                        href={`/admin/protokoll?art=${wert}`}
                        aria-current={art === wert ? 'page' : undefined}
                    >
                        {text}
                    </Link>
                ))}
            </nav>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            <th>Zeit</th>
                            <th>Von</th>
                            <th>Aktion</th>
                            <th>
                                {art === 'inhalte'
                                    ? 'Eintrag und Felder'
                                    : 'Angaben'}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {eintraege.map((e, i) => (
                            <tr key={i}>
                                <td className="nowrap">
                                    {ZEIT.format(
                                        new Date(
                                            e.am
                                                .replace(' ', 'T')
                                                .replace(
                                                    /([+-]\d\d)$/,
                                                    '$1:00',
                                                ),
                                        ),
                                    )}
                                </td>
                                <td>{e.von}</td>
                                <td>
                                    <code>{e.aktion}</code>
                                </td>
                                <td className="small">
                                    {[e.was, e.angaben]
                                        .filter(Boolean)
                                        .join(': ')}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
            {eintraege.length ? null : <p>Noch keine Einträge.</p>}
            <p className="aktionen mt-3">
                {seite > 1 ? (
                    <Link
                        className={knopf()}
                        href={`/admin/protokoll?art=${art}&seite=${seite - 1}`}
                    >
                        Neuere
                    </Link>
                ) : null}{' '}
                {mehr ? (
                    <Link
                        className={knopf()}
                        href={`/admin/protokoll?art=${art}&seite=${seite + 1}`}
                    >
                        Ältere
                    </Link>
                ) : null}
            </p>
        </div>
    );
}
