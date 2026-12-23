import { usePage } from '@inertiajs/react';
import { useId, useState } from 'react';
import { D } from '@/lib/bestand';
import { speichern } from '@/lib/speichern';
import type { Katalogeintrag, Organisation } from '@/types/bestand';

export const NR_GRUENDE: Record<string, string> = {
    does_not_exist: 'Gibt es bei uns nicht',
    not_to_regulate: 'Muss nicht geregelt werden',
    regulated_elsewhere: 'Anderswo geregelt',
    other: 'Anderer Grund',
};

/** «Keine Relevanz» eines Pflichtdokuments für eine Organisation. */
export function keineRelevanz(org: string, eintrag: string) {
    return D.matrix.pflicht[org]?.keine_relevanz[eintrag] ?? null;
}

/** Vollständigkeit: gefundene und gezählte Dokumente je Stufe; Einträge ohne Relevanz zählen nicht. */
export function pflichtStand(o: Organisation): {
    stufen: Record<string, [number, number]>;
    keineRelevanz: number;
} {
    const stufen: Record<string, [number, number]> = {
        P: [0, 0],
        B: [0, 0],
        O: [0, 0],
    };
    let ohne = 0;
    for (const e of D.pflichtkatalog.kategorien.flatMap((k) => k.eintraege)) {
        if (keineRelevanz(o.id, e.id)) {
            ohne++;
            continue;
        }
        stufen[e.stufe][1]++;
        if (D.matrix.zellen[e.id]?.[o.id]?.status === 'ja') {
            stufen[e.stufe][0]++;
        }
    }
    return { stufen, keineRelevanz: ohne };
}

/** Darf das angemeldete Konto Angaben dieser Organisation pflegen? Geprüft wird auf dem Server. */
export function useDarfPflegen(org: string | null): boolean {
    const { auth } = usePage().props;
    return (
        org !== null &&
        auth.can.edit &&
        (auth.publishers.length === 0 || auth.publishers.includes(org))
    );
}

/** «Keine Relevanz» mit Grund und Bemerkung; ohne Recht zur Pflege nur die Anzeige. */
export function RelevanzFeld({
    o,
    e,
    notiz: gespeicherteNotiz,
    pflegen,
    nachher,
}: {
    o: Organisation;
    e: Katalogeintrag;
    notiz: string;
    pflegen: boolean;
    nachher: () => void;
}) {
    const id = useId();
    const stand = keineRelevanz(o.id, e.id);
    const [notiz, setNotiz] = useState(gespeicherteNotiz);
    const [fehler, setFehler] = useState('');

    const sichern = async (gesetzt: boolean, grund: string) => {
        setFehler('');
        try {
            await speichern(`/redaktion/relevanz/${o.id}/${e.id}`, {
                keine_relevanz: gesetzt,
                grund,
                notiz: notiz.trim(),
            });
        } catch (x) {
            setFehler(x instanceof Error ? x.message : String(x));
            return;
        }
        const ziel = D.matrix.pflicht[o.id];
        const { [e.id]: _alt, ...rest } = ziel.keine_relevanz;
        ziel.keine_relevanz = gesetzt
            ? {
                  ...rest,
                  [e.id]: { grund, am: new Date().toISOString().slice(0, 10) },
              }
            : rest;
        nachher();
    };

    if (!pflegen) {
        return stand ? (
            <p className="small muted">{`keine Relevanz – ${NR_GRUENDE[stand.grund]}`}</p>
        ) : null;
    }
    const grund = stand?.grund ?? 'does_not_exist';
    return (
        <div className="nr-feld">
            <label className="small">
                <input
                    type="checkbox"
                    aria-label={`Keine Relevanz für ${o.kurz}: ${e.dokument}`}
                    checked={stand !== null}
                    onChange={(x) => void sichern(x.target.checked, grund)}
                />{' '}
                keine Relevanz
            </label>
            {stand ? (
                <div className="nr-details">
                    <select
                        className="klein"
                        aria-label="Grund"
                        value={grund}
                        onChange={(x) => void sichern(true, x.target.value)}
                    >
                        {Object.entries(NR_GRUENDE).map(([wert, text]) => (
                            <option key={wert} value={wert}>
                                {text}
                            </option>
                        ))}
                    </select>
                    <input
                        type="text"
                        className="klein"
                        id={`${id}-notiz`}
                        placeholder="Bemerkung (freiwillig)"
                        aria-label="Bemerkung"
                        maxLength={500}
                        value={notiz}
                        onChange={(x) => setNotiz(x.target.value)}
                        onBlur={() => {
                            if (notiz.trim() !== gespeicherteNotiz) {
                                void sichern(true, grund);
                            }
                        }}
                    />
                </div>
            ) : null}
            {fehler ? (
                <p className="small fehlertext" role="alert">
                    {fehler}
                </p>
            ) : null}
        </div>
    );
}
