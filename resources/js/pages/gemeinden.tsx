import Titel from '@/components/titel';
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { Status, ArtBadge, Kopf } from '@/components/bausteine';
import { EckwerteAbgleich, ArtLegende } from '@/components/gemeindeart';
import { D } from '@/lib/bestand';
import { orgZuGemeinde, link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Gemeinden() {
    const [suche, setSuche] = useState('');
    const f = suche.trim().toLowerCase();
    const treffer = D.gemeinden.filter((g) =>
        [g.gemeinde, g.bezirk, g.kuerzel, g.einheit, g.cms]
            .join(' ')
            .toLowerCase()
            .includes(f),
    );
    const body = (
        <tbody>
            {treffer.map((g, i) => {
                const o = orgZuGemeinde(g);
                return (
                    <tr key={i}>
                        <td>
                            <Link href={link('bezirk', g.bezirk)}>
                                {g.bezirk}
                            </Link>
                        </td>
                        <td>
                            <Link
                                href={
                                    o
                                        ? link('org', o.id)
                                        : link('gemeinde', g.bezirk, g.gemeinde)
                                }
                            >
                                {g.gemeinde}
                            </Link>
                        </td>
                        <td>
                            <ArtBadge
                                k={g.kuerzel + (g.einheit_sicher ? '' : ' ?')}
                            />{' '}
                            <span className="small muted">
                                {g.einheit || ''}
                            </span>
                        </td>
                        <td>{g.cms || ''}</td>
                        <td>
                            <Status erfasst={!!o} />
                        </td>
                    </tr>
                );
            })}
        </tbody>
    );
    return (
        <>
            <Titel>Alle Gemeinden</Titel>
            <Kopf
                titel={`Alle ${D.gemeinden.length} politischen Gemeinden`}
                unter="Stand gemäss Gemeindeverzeichnis Kanton Zürich."
            />
            <details className="karte">
                <summary>
                    <strong>Gemeindeart – Erläuterung der Kürzel</strong>
                </summary>
                <ArtLegende />
            </details>
            <EckwerteAbgleich />
            <div className="formzeile">
                <label className="feld">
                    Filtern{' '}
                    <input
                        type="search"
                        placeholder="Gemeinde oder Bezirk"
                        value={suche}
                        onChange={(e) => setSuche(e.target.value)}
                    />
                </label>
            </div>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            {[
                                'Bezirk',
                                'Gemeinde',
                                'Schulträger',
                                'CMS',
                                'Status',
                            ].map((t, i) => (
                                <th key={i}>{t}</th>
                            ))}
                        </tr>
                    </thead>
                    {body}
                </table>
            </Tabellenrahmen>
        </>
    );
}
