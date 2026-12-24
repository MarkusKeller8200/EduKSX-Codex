import { Alert, Button } from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, type Ton } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';

type Eintrag = {
    id: string;
    nummer: string | null;
    titel: string;
    bereich: string;
    stufe: string | null;
    bemerkung: string | null;
    stand: 'zugeordnet' | 'fehlt' | 'offen';
    erlasse: string[];
    vorschlag: string[];
};
type Erlass = { id: string; titel: string; frei: boolean };

const STAND: Record<Eintrag['stand'], [Ton, string, string]> = {
    zugeordnet: ['erfolg', '✓', 'zugeordnet'],
    fehlt: ['neutral', '○', 'haben wir nicht'],
    offen: ['warnung', '!', 'noch nicht entschieden'],
};

/** Liste der Muster-Einträge für eine Sammlung: je Eintrag zuordnen oder «haben wir nicht». */
export default function MusterZuordnen({
    sammlung,
    eintraege,
    erlasse,
}: {
    sammlung: { key: string; name: string };
    eintraege: Eintrag[];
    erlasse: Erlass[];
}) {
    const zurueck = `/redaktion/sammlungen/${sammlung.key}`;
    const adresse = `${zurueck}/muster`;
    const [nurOffen, setNurOffen] = useState(false);
    const offen = eintraege.filter((e) => e.stand === 'offen');
    const eindeutig = offen.filter((e) => e.vorschlag.length === 1).length;
    const bereiche = [...new Set(eintraege.map((e) => e.bereich))];
    return (
        <RedaktionSeite
            titel="Mustersystematik"
            unter={`${sammlung.name}: ${eintraege.length - offen.length} von ${eintraege.length} Einträgen entschieden`}
            zurueck={{ href: zurueck, text: sammlung.name }}
            aktionen={
                <>
                    <a className={knopf()} href="/muster">
                        Gegenüberstellung
                    </a>{' '}
                    {eindeutig ? (
                        <Button
                            onClick={() =>
                                router.post(`${adresse}/vorschlaege`)
                            }
                        >
                            {eindeutig === 1
                                ? 'Den eindeutigen Vorschlag übernehmen'
                                : `${eindeutig} eindeutige Vorschläge übernehmen`}
                        </Button>
                    ) : null}
                </>
            }
        >
            <Fehlermeldung felder={['erlass']} />
            <Alert className="mb-4">
                Die Nutzung ist freiwillig. Ihre eigenen Nummern und
                Bezeichnungen bleiben, ausser Sie wählen «Nummer und Titel
                übernehmen». Was Sie nicht haben, erscheint in der
                Gegenüberstellung als «kein Erlass».
            </Alert>
            <label className="haken mt-3">
                <input
                    type="checkbox"
                    checked={nurOffen}
                    onChange={(e) => setNurOffen(e.target.checked)}
                />
                Nur Einträge ohne Entscheid zeigen
            </label>
            {bereiche.map((b) => {
                const zeilen = eintraege.filter(
                    (e) =>
                        e.bereich === b && (!nurOffen || e.stand === 'offen'),
                );
                return zeilen.length ? (
                    <section key={b} className="karte">
                        <h2>{b}</h2>
                        <ul className="grid grid-cols-[minmax(0,1fr)] gap-4">
                            {zeilen.map((e) => (
                                <Zeile
                                    key={`${e.id}:${e.stand}:${e.erlasse.length}`}
                                    e={e}
                                    erlasse={erlasse}
                                    adresse={adresse}
                                />
                            ))}
                        </ul>
                    </section>
                ) : null;
            })}
        </RedaktionSeite>
    );
}

function Zeile({
    e,
    erlasse,
    adresse,
}: {
    e: Eintrag;
    erlasse: Erlass[];
    adresse: string;
}) {
    const [wahl, setWahl] = useState(e.vorschlag[0] ?? '');
    const [uebernehmen, setUebernehmen] = useState(false);
    const [weiterer, setWeiterer] = useState(false);
    const [cls, sym, text] = STAND[e.stand];
    const name = [e.nummer, e.titel].filter(Boolean).join(' ');
    const optionen = { preserveScroll: true };
    const waehlen = e.stand === 'offen' || weiterer;
    return (
        <li className="grid grid-cols-[minmax(0,1fr)] gap-2 border-t pt-3 first:border-0 first:pt-0">
            <div className="flex flex-wrap items-center gap-2">
                <strong className="mr-auto">{name}</strong>
                <Badge cls={cls} sym={sym} text={text} />
            </div>
            {e.bemerkung ? <p className="small muted">{e.bemerkung}</p> : null}
            {e.erlasse.length ? (
                <ul className="list-disc pl-5">
                    {e.erlasse.map((id) => (
                        <li key={id}>
                            {erlasse.find((x) => x.id === id)?.titel}
                        </li>
                    ))}
                </ul>
            ) : null}
            {waehlen ? (
                <div className="flex flex-wrap items-center gap-2">
                    <select
                        className="max-w-full"
                        aria-label={`Erlass zu ${name}`}
                        value={wahl}
                        onChange={(x) => setWahl(x.target.value)}
                    >
                        <option value="">Erlass wählen</option>
                        {e.vorschlag.length ? (
                            <optgroup label="Vorschlag">
                                {erlasse
                                    .filter((x) => e.vorschlag.includes(x.id))
                                    .map((x) => (
                                        <option key={x.id} value={x.id}>
                                            {x.titel}
                                        </option>
                                    ))}
                            </optgroup>
                        ) : null}
                        <optgroup label="Alle noch nicht zugeordneten">
                            {erlasse
                                .filter(
                                    (x) =>
                                        x.frei && !e.vorschlag.includes(x.id),
                                )
                                .map((x) => (
                                    <option key={x.id} value={x.id}>
                                        {x.titel}
                                    </option>
                                ))}
                        </optgroup>
                    </select>
                    <label className="haken">
                        <input
                            type="checkbox"
                            checked={uebernehmen}
                            onChange={(x) => setUebernehmen(x.target.checked)}
                        />
                        {e.nummer
                            ? 'Nummer und Titel übernehmen'
                            : 'Titel übernehmen'}
                    </label>
                    <Button
                        size="sm"
                        disabled={!wahl}
                        aria-label={`${name}: zuordnen`}
                        onClick={() =>
                            router.put(
                                `${adresse}/${e.id}`,
                                { erlass: wahl, uebernehmen },
                                optionen,
                            )
                        }
                    >
                        Zuordnen
                    </Button>
                    {e.stand === 'offen' ? (
                        <Button
                            variant="outline"
                            size="sm"
                            aria-label={`${name}: haben wir nicht`}
                            onClick={() =>
                                router.put(
                                    `${adresse}/${e.id}/fehlt`,
                                    {},
                                    optionen,
                                )
                            }
                        >
                            Haben wir nicht
                        </Button>
                    ) : null}
                </div>
            ) : (
                <div className="flex gap-2">
                    {e.stand === 'zugeordnet' ? (
                        <Button
                            variant="outline"
                            size="sm"
                            aria-label={`${name}: weiteren Erlass zuordnen`}
                            onClick={() => setWeiterer(true)}
                        >
                            Weiteren Erlass zuordnen
                        </Button>
                    ) : null}
                    <Button
                        variant="outline"
                        size="sm"
                        aria-label={`${name}: Entscheid zurücknehmen`}
                        onClick={() =>
                            router.delete(`${adresse}/${e.id}`, optionen)
                        }
                    >
                        Entscheid zurücknehmen
                    </Button>
                </div>
            )}
        </li>
    );
}
