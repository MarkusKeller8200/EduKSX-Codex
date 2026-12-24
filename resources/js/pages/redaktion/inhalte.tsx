import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { knopf } from '@/components/knopf';
import { RedaktionSeite } from '@/components/redaktion';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Inhalte({
    liste,
    name,
    teile,
    eintraege,
}: {
    liste: string;
    name: string;
    teile: Record<string, string>;
    eintraege: { key: string; titel: string; zusatz: string }[];
}) {
    const [suche, setSuche] = useState('');
    const gesucht = suche.toLocaleLowerCase('de');
    const treffer = eintraege.filter((e) =>
        `${e.key} ${e.titel} ${e.zusatz}`
            .toLocaleLowerCase('de')
            .includes(gesucht),
    );
    return (
        <RedaktionSeite
            titel={name}
            unter={`${eintraege.length} Einträge`}
            aktionen={
                <Link
                    className={knopf('default')}
                    href={`/redaktion/inhalte/${liste}/eintrag`}
                >
                    Neuer Eintrag
                </Link>
            }
        >
            <nav aria-label="Gemeinsame Inhalte" className="mb-4">
                {Object.entries(teile).map(([l, t]) => (
                    <Link
                        key={l}
                        className={knopf(
                            l === liste ? 'default' : 'outline',
                            'sm',
                            'mr-2 mb-2',
                        )}
                        aria-current={l === liste ? 'page' : undefined}
                        href={`/redaktion/inhalte/${l}`}
                    >
                        {t}
                    </Link>
                ))}
            </nav>
            <label className="feld grid gap-1">
                Suchen
                <input
                    type="search"
                    value={suche}
                    onChange={(e) => setSuche(e.target.value)}
                />
            </label>
            <Tabellenrahmen className="mt-4">
                <table className="kompakt">
                    <thead>
                        <tr>
                            <th>Eintrag</th>
                            <th>Einordnung</th>
                            <th>Schlüssel</th>
                        </tr>
                    </thead>
                    <tbody>
                        {treffer.map((e) => (
                            <tr key={e.key}>
                                <td>
                                    <Link
                                        href={`/redaktion/inhalte/${liste}/eintrag?schluessel=${encodeURIComponent(e.key)}`}
                                    >
                                        {e.titel}
                                    </Link>
                                </td>
                                <td>{e.zusatz}</td>
                                <td>
                                    <code>{e.key}</code>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
            {treffer.length ? null : (
                <p className="muted">Kein Eintrag gefunden.</p>
            )}
        </RedaktionSeite>
    );
}
