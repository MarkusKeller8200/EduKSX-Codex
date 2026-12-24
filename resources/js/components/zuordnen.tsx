import { Button } from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import Fenster from '@/components/fenster';
import type { Organisation } from '@/types/bestand';

type Stand = {
    dokument: string;
    status: string;
    hand: boolean;
    katalog: boolean;
    dokumente: { id: string; titel: string; gewaehlt: boolean }[];
};

/** Zelle der Matrix oder des Pflichtkatalogs von Hand zuordnen. Nur zeigen, wenn das Konto die Sammlung pflegen darf. */
export default function Zuordnen({
    o,
    zeile,
}: {
    o: Organisation;
    zeile: string;
}) {
    const [stand, setStand] = useState<Stand | null>(null);
    const [fehler, setFehler] = useState('');
    const [filter, setFilter] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    const adresse = `/redaktion/matrix/${o.id}/${encodeURIComponent(zeile)}`;

    const oeffnen = async () => {
        setFehler('');
        const antwort = await fetch(adresse, {
            headers: { Accept: 'application/json' },
        }).catch(() => null);
        if (!antwort?.ok) {
            setFehler('Nicht erreichbar. Bitte nochmals versuchen.');
            return;
        }
        const neu = (await antwort.json()) as Stand;
        setStand({ ...neu, status: neu.status === 'nein' ? 'ja' : neu.status });
    };
    const optionen = {
        preserveScroll: true,
        onStart: () => setLaeuft(true),
        onFinish: () => setLaeuft(false),
        onSuccess: () => setStand(null),
        onError: (e: Record<string, string>) =>
            setFehler(Object.values(e)[0] ?? ''),
    };
    const gewaehlt = stand?.dokumente.filter((d) => d.gewaehlt) ?? [];
    const f = filter.trim().toLowerCase();

    return (
        <>
            <Button
                variant="outline"
                size="sm"
                className="mt-1"
                aria-label={`${o.kurz}: Dokument zuordnen`}
                onClick={() => void oeffnen()}
            >
                Zuordnen
            </Button>
            {fehler && !stand ? (
                <p className="small fehlertext" role="alert">
                    {fehler}
                </p>
            ) : null}
            {stand ? (
                <Fenster
                    titel={stand.dokument}
                    unter={`${o.name}, ${stand.hand ? 'von Hand zugeordnet' : 'automatisch zugeordnet'}`}
                    onSchliessen={() => setStand(null)}
                >
                    <label className="feld">
                        Dokumente der Sammlung filtern{' '}
                        <input
                            type="search"
                            value={filter}
                            onChange={(e) => setFilter(e.target.value)}
                        />
                    </label>
                    <ul className="my-3 max-h-[45vh] list-none overflow-y-auto pl-0 wrap-anywhere">
                        {stand.dokumente
                            .filter(
                                (d) =>
                                    d.gewaehlt ||
                                    d.titel.toLowerCase().includes(f),
                            )
                            .map((d) => (
                                <li key={d.id}>
                                    <label className="haken">
                                        <input
                                            type="checkbox"
                                            checked={d.gewaehlt}
                                            onChange={(e) =>
                                                setStand({
                                                    ...stand,
                                                    dokumente:
                                                        stand.dokumente.map(
                                                            (x) =>
                                                                x.id === d.id
                                                                    ? {
                                                                          ...x,
                                                                          gewaehlt:
                                                                              e
                                                                                  .target
                                                                                  .checked,
                                                                      }
                                                                    : x,
                                                        ),
                                                })
                                            }
                                        />
                                        <span className="min-w-0">
                                            {d.titel}
                                        </span>
                                    </label>
                                </li>
                            ))}
                    </ul>
                    <label className="haken">
                        <input
                            type="checkbox"
                            checked={stand.status === 'unsicher'}
                            onChange={(e) =>
                                setStand({
                                    ...stand,
                                    status: e.target.checked
                                        ? 'unsicher'
                                        : 'ja',
                                })
                            }
                        />
                        Noch unsicher
                    </label>
                    {fehler ? (
                        <p className="small fehlertext" role="alert">
                            {fehler}
                        </p>
                    ) : null}
                    <div className="mt-3 flex flex-wrap gap-2">
                        <Button
                            disabled={laeuft || !gewaehlt.length}
                            onClick={() =>
                                router.put(
                                    adresse,
                                    {
                                        status: stand.status,
                                        dokumente: gewaehlt.map((d) => d.id),
                                    },
                                    optionen,
                                )
                            }
                        >
                            Zuordnen
                        </Button>
                        <Button
                            variant="outline"
                            disabled={laeuft}
                            onClick={() =>
                                router.put(
                                    adresse,
                                    { status: 'nein' },
                                    optionen,
                                )
                            }
                        >
                            Fehlt in der Sammlung
                        </Button>
                        {stand.hand && stand.katalog ? (
                            <Button
                                variant="outline"
                                disabled={laeuft}
                                onClick={() => router.delete(adresse, optionen)}
                            >
                                Wieder automatisch
                            </Button>
                        ) : null}
                    </div>
                </Fenster>
            ) : null}
        </>
    );
}
