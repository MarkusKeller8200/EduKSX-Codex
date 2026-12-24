import { Alert } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { RedaktionSeite } from '@/components/redaktion';
import { anzahl } from '@/lib/hilfen';

export type NeueFassung = {
    id: string;
    fundstelle: string;
    titel: string;
    fassung: string;
    ab: string;
    original: string;
    gefunden: string;
    unterschied: { neu: number; gestrichen: number; geaendert: number } | null;
    text: 'amtlich' | 'ausgelesen' | null;
};

/** Umfang der Änderung in Worten */
export function umfang(u: NeueFassung['unterschied']): string {
    if (!u) {
        return 'ohne Vergleich';
    }
    return u.neu + u.gestrichen + u.geaendert
        ? `${anzahl(u.neu, 'Absatz', 'Absätze')} neu, ${u.geaendert} geändert, ${u.gestrichen} gestrichen`
        : 'kein Unterschied im Text';
}

/** Neue Fassungen von Fedlex und ZH-Lex, die auf die Freigabe warten */
export default function Nachfuehrung({
    fassungen,
    lauf,
}: {
    fassungen: NeueFassung[];
    lauf: {
        am: string;
        geprueft: number;
        neu: number;
        fehler: string[];
    } | null;
}) {
    return (
        <RedaktionSeite
            titel="Bundes- und Kantonsrecht"
            unter={
                fassungen.length
                    ? `${anzahl(fassungen.length, 'neue Fassung wartet', 'neue Fassungen warten')} auf die Freigabe`
                    : 'Keine neuen Fassungen'
            }
        >
            <p>
                {lauf
                    ? `Zuletzt geprüft am ${new Date(lauf.am).toLocaleString('de-CH', { dateStyle: 'medium', timeStyle: 'short' })}: ${anzahl(lauf.geprueft, 'Erlass', 'Erlasse')}, ${lauf.neu} neu.`
                    : 'Noch nie geprüft. Der Abgleich mit Fedlex und ZH-Lex läuft montags früh.'}
            </p>
            {lauf?.fehler.length ? (
                <Alert variant="warning" className="mb-4">
                    <details>
                        <summary>
                            {anzahl(
                                lauf.fehler.length,
                                'Abruf gescheitert',
                                'Abrufe gescheitert',
                            )}
                        </summary>
                        <ul>
                            {lauf.fehler.map((f) => (
                                <li key={f} className="small wrap-anywhere">
                                    {f}
                                </li>
                            ))}
                        </ul>
                    </details>
                </Alert>
            ) : null}
            <ul className="mt-4 grid list-none gap-3 pl-0">
                {fassungen.map((f) => (
                    <li key={f.id} className="karte m-0">
                        <h2>
                            <Link href={`/redaktion/nachfuehrung/${f.id}`}>
                                {`${f.titel}, ${f.fassung}`}
                            </Link>
                        </h2>
                        <p className="small muted">
                            {`${f.fundstelle}, gilt ab ${f.ab}: ${umfang(f.unterschied)}`}
                        </p>
                    </li>
                ))}
            </ul>
        </RedaktionSeite>
    );
}
