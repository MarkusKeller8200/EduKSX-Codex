import { Alert, Button } from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, type Ton } from '@/components/bausteine';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import { feldname } from '@/lib/felder';
import { type Import, ImportStatus } from '@/pages/redaktion/importe';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Eintrag = {
    id: string;
    art: string;
    schluessel: string;
    titel: string;
    aktion: 'create' | 'update' | 'delete' | 'unchanged';
    ergebnis: 'ok' | 'warning' | 'error';
    meldungen: string[];
    aenderungen: Record<string, { old: unknown; new: unknown }> | null;
    stand: 'none' | 'draft' | 'published' | 'rejected';
    entschieden: string | null;
    von: string | null;
};

const AKTION: Record<Eintrag['aktion'], [Ton, string, string]> = {
    create: ['erfolg', '+', 'neu'],
    update: ['info', '✎', 'geändert'],
    delete: ['fehler', '−', 'gelöscht'],
    unchanged: ['neutral', '=', 'unverändert'],
};

export default function ImportSeite({
    import: i,
    eintraege,
    unveraendert,
}: {
    import: Import & { notiz: string | null; pruefsumme: string | null };
    eintraege: Eintrag[];
    unveraendert: number;
}) {
    const offen = eintraege.filter((e) => e.stand === 'draft');
    const [gewaehlt, setGewaehlt] = useState<string[]>(() =>
        offen.map((e) => e.id),
    );
    const [notiz, setNotiz] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    const auswahl = gewaehlt.filter((id) => offen.some((e) => e.id === id));
    const senden = (adresse: string, daten = {}) =>
        router.post(adresse, daten, {
            preserveScroll: true,
            onStart: () => setLaeuft(true),
            onFinish: () => setLaeuft(false),
        });
    const entscheiden = (entscheid: string) =>
        senden(`/redaktion/importe/${i.id}/entscheid`, {
            entscheid,
            notiz,
            eintraege: auswahl,
        });

    return (
        <RedaktionSeite
            titel={
                i.modus === 'dry_run' ? 'Ergebnis des Probelaufs' : 'Entwürfe'
            }
            unter={[i.herkunft, i.datei, i.am].filter(Boolean).join(' · ')}
            zurueck={{
                href: '/redaktion/importe',
                text: 'Import und Freigabe',
            }}
        >
            <p>
                <ImportStatus i={i} />{' '}
                {unveraendert
                    ? `${unveraendert} Einträge sind unverändert und hier nicht aufgeführt.`
                    : ''}
            </p>
            {i.notiz ? <Alert className="mb-4">{i.notiz}</Alert> : null}
            <Fehlermeldung felder={['item', 'import', 'eintraege']} />
            {i.modus === 'dry_run' && i.status === 'validated' ? (
                eintraege.some((e) => e.aktion !== 'unchanged') ? (
                    <p>
                        <Button
                            disabled={laeuft}
                            onClick={() =>
                                senden(`/redaktion/importe/${i.id}/uebernehmen`)
                            }
                        >
                            Als Entwurf übernehmen
                        </Button>
                    </p>
                ) : (
                    <Alert variant="success" className="mb-4">
                        Die Datei entspricht dem heutigen Stand.
                    </Alert>
                )
            ) : null}
            {i.status === 'failed' ? (
                <Alert variant="destructive" className="mb-4">
                    Mindestens ein Eintrag ist fehlerhaft. Bitte die Datei
                    korrigieren und nochmals einlesen. Es wurde nichts
                    übernommen.
                </Alert>
            ) : null}
            {offen.length ? (
                <section className="karte">
                    <h2>
                        {offen.length === 1
                            ? 'Ein Entwurf wartet auf Ihren Entscheid'
                            : `${offen.length} Entwürfe warten auf Ihren Entscheid`}
                    </h2>
                    <label className="feld grid gap-1">
                        Notiz zur Fassung (freiwillig)
                        <input
                            type="text"
                            value={notiz}
                            maxLength={500}
                            onChange={(e) => setNotiz(e.target.value)}
                        />
                    </label>
                    <p className="mt-3">
                        <Button
                            disabled={laeuft || !auswahl.length}
                            onClick={() => entscheiden('veroeffentlichen')}
                        >
                            {`${auswahl.length} veröffentlichen`}
                        </Button>{' '}
                        <Button
                            variant="outline"
                            disabled={laeuft || !auswahl.length}
                            onClick={() => entscheiden('ablehnen')}
                        >
                            {`${auswahl.length} ablehnen`}
                        </Button>
                    </p>
                </section>
            ) : null}
            {eintraege.map((e) => (
                <section className="karte" key={e.id}>
                    <h3>
                        {e.stand === 'draft' ? (
                            <label className="haken">
                                <input
                                    type="checkbox"
                                    checked={auswahl.includes(e.id)}
                                    onChange={(x) =>
                                        setGewaehlt(
                                            x.target.checked
                                                ? [...auswahl, e.id]
                                                : auswahl.filter(
                                                      (id) => id !== e.id,
                                                  ),
                                        )
                                    }
                                />
                                {e.titel}
                            </label>
                        ) : (
                            e.titel
                        )}
                    </h3>
                    <p className="small">
                        <Badge
                            cls={AKTION[e.aktion][0]}
                            sym={AKTION[e.aktion][1]}
                            text={AKTION[e.aktion][2]}
                        />{' '}
                        {e.art} · <code>{e.schluessel}</code>
                        {e.stand === 'published'
                            ? ` · veröffentlicht ${e.entschieden}, ${e.von ?? 'gelöschtes Konto'}`
                            : e.stand === 'rejected'
                              ? ` · abgelehnt ${e.entschieden}, ${e.von ?? 'gelöschtes Konto'}`
                              : ''}
                    </p>
                    {e.meldungen.length ? (
                        <Alert
                            variant={
                                e.ergebnis === 'error'
                                    ? 'destructive'
                                    : 'warning'
                            }
                            className="mb-4"
                        >
                            <ul>
                                {e.meldungen.map((m) => (
                                    <li key={m}>{m}</li>
                                ))}
                            </ul>
                        </Alert>
                    ) : null}
                    {e.aenderungen ? <Unterschiede u={e.aenderungen} /> : null}
                </section>
            ))}
        </RedaktionSeite>
    );
}

function Unterschiede({ u }: { u: NonNullable<Eintrag['aenderungen']> }) {
    return (
        <Tabellenrahmen>
            <table className="kompakt">
                <thead>
                    <tr>
                        <th>Feld</th>
                        <th>Bisher</th>
                        <th>Neu</th>
                    </tr>
                </thead>
                <tbody>
                    {Object.entries(u).map(([feld, w]) => (
                        <tr key={feld}>
                            <th scope="row">{feldname(feld)}</th>
                            <td className="break-words">{lesbar(w.old)}</td>
                            <td className="break-words">{lesbar(w.new)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}

function lesbar(wert: unknown): string {
    if (typeof wert === 'string' || typeof wert === 'number') {
        return String(wert) || '–';
    }
    if (Array.isArray(wert)) {
        return wert.map(lesbar).join('; ');
    }
    return wert && typeof wert === 'object'
        ? Object.values(wert).map(lesbar).join(', ')
        : '–';
}
