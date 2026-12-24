import { Alert } from '@eduksx/ui';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Badge, Kopf } from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { link, rang } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Texte() {
    const E = D.texte.erlasse;
    const nrs = Object.keys(E).sort((a, b) => {
        const A = E[a].fundstelle;
        const B = E[b].fundstelle;
        return rang(A) - rang(B) || A.localeCompare(B, 'de', { numeric: true });
    });
    return (
        <>
            <Titel>{'Textfassungen & Änderungen'}</Titel>
            <Kopf
                titel="Textfassungen & Änderungen"
                unter="Rechtstexte als Markdown (KI-lesbar), maschinell aus den amtlichen PDF erzeugt. Für vollständig aufbereitete Erlasse sind die Änderungen zwischen aufeinanderfolgenden Fassungen farbig markiert."
            />
            <Alert className="mb-4">
                Aufbereitung vorab mit <code>tools/texte.py</code> (ZH-Lex-PDF,
                pdfplumber und Regeln) und <code>tools/fedlex.py</code>{' '}
                (Bundesrecht, amtliche HTML-Fassung aus Fedlex); keine KI zur
                Laufzeit. Massgebend ist die amtliche Fassung. Grenzen: Tabellen
                (z. B. Lohnskalen im Anhang der LPVO) werden noch nicht als
                Tabelle erkannt.
            </Alert>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Erlass',
                                'Fundstelle',
                                'Aufbereitet',
                                'Geltende Fassung',
                                'Letzte Änderung',
                                'Verweise auf',
                            ].map((x, i) => (
                                <th key={i} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {nrs.map((nr, i) => {
                            const e = E[nr];
                            const f = e.fassungen;
                            const akt = f[f.length - 1];
                            const d = akt.delta;
                            return (
                                <tr key={i}>
                                    <th scope="row">
                                        <Link
                                            href={link(
                                                'text',
                                                nr,
                                                akt.nachtrag,
                                            )}
                                        >
                                            {e.titel}
                                        </Link>
                                    </th>
                                    <td className="nowrap">{e.fundstelle}</td>
                                    <td>
                                        {(e.voll
                                            ? `${f.length} Fassungen`
                                            : 'nur geltende Fassung') +
                                            (e.fassungen_gesamt &&
                                            e.fassungen_gesamt > f.length
                                                ? ` von ${e.fassungen_gesamt}`
                                                : '')}
                                    </td>
                                    <td className="nowrap">
                                        {(e.quelle === 'Fedlex'
                                            ? 'Stand '
                                            : `Nachtrag ${akt.nachtrag} · `) +
                                            akt.veroeffentlicht}
                                    </td>
                                    <td>
                                        {d ? (
                                            <span className="small">
                                                <Badge
                                                    cls="erfolg"
                                                    sym="+"
                                                    text={d.neu}
                                                />{' '}
                                                <Badge
                                                    cls="fehler"
                                                    sym="–"
                                                    text={d.gestrichen}
                                                />{' '}
                                                <Badge
                                                    cls="warnung"
                                                    sym="~"
                                                    text={d.geaendert}
                                                />
                                            </span>
                                        ) : (
                                            <span className="muted">–</span>
                                        )}
                                    </td>
                                    <td className="small">
                                        {e.verweise
                                            .slice(0, 4)
                                            .map((v) => `${v[0]} (${v[1]})`)
                                            .join(', ')}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}
