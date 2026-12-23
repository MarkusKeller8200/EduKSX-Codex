import { useState } from 'react';
import { speichern } from '@/lib/speichern';
import type { Organisation } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

export type Empfaenger = { aktiv: boolean; email: string; anlass: string };

export const ROLLEN: Record<string, string> = {
    school_administration: 'Schulverwaltung',
    school_board: 'Schulpflege',
    school_management: 'Schulleitung',
    municipal_clerk: 'Gemeindeschreiber/in',
};

/** Wer bei Rechtsänderungen informiert wird; sichtbar nur für die Redaktion der Organisation. */
export default function EmpfaengerKarte({
    o,
    empfaenger,
}: {
    o: Organisation;
    empfaenger: Record<string, Empfaenger>;
}) {
    return (
        <section className="karte">
            <h2>{`Mitteilung bei Rechtsänderungen – ${o.kurz}`}</h2>
            <p className="small muted">
                Wer informiert wird, wenn kommunale Dokumente zu prüfen sind.
                Vorgabe: alle vier Rollen. Diese Angaben sind nur für die
                Redaktion sichtbar.
            </p>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Rolle',
                                'Mitteilen',
                                'E-Mail (leer = Funktionsadresse)',
                                'Anlass',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {Object.keys(ROLLEN).map((rolle) => (
                            <Zeile
                                key={rolle}
                                adresse={`/redaktion/empfaenger/${o.id}/${rolle}`}
                                name={ROLLEN[rolle]}
                                anfang={empfaenger[rolle]}
                            />
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </section>
    );
}

function Zeile({
    adresse,
    name,
    anfang,
}: {
    adresse: string;
    name: string;
    anfang: Empfaenger;
}) {
    const [wert, setWert] = useState(anfang);
    const [gesichert, setGesichert] = useState(anfang);
    const [fehler, setFehler] = useState('');
    const sichern = async (neu: Empfaenger) => {
        setWert(neu);
        setFehler('');
        try {
            await speichern(adresse, neu);
            setGesichert(neu);
        } catch (x) {
            setFehler(x instanceof Error ? x.message : String(x));
        }
    };
    return (
        <tr>
            <th scope="row">{name}</th>
            <td>
                <input
                    type="checkbox"
                    aria-label={`${name} mitteilen`}
                    checked={wert.aktiv}
                    onChange={(e) =>
                        void sichern({ ...wert, aktiv: e.target.checked })
                    }
                />
            </td>
            <td>
                <input
                    type="email"
                    className="klein"
                    placeholder="z. B. schulverwaltung@…"
                    aria-label={`E-Mail ${name}`}
                    value={wert.email}
                    onChange={(e) =>
                        setWert({ ...wert, email: e.target.value })
                    }
                    onBlur={() => {
                        if (wert.email.trim() !== gesichert.email) {
                            void sichern({
                                ...wert,
                                email: wert.email.trim(),
                            });
                        }
                    }}
                />
                {fehler ? (
                    <p className="small fehlertext" role="alert">
                        {fehler}
                    </p>
                ) : null}
            </td>
            <td>
                <select
                    className="klein"
                    aria-label={`Anlass ${name}`}
                    value={wert.anlass}
                    onChange={(e) =>
                        void sichern({ ...wert, anlass: e.target.value })
                    }
                >
                    <option value="evidence_changed">nur Prüfaufträge</option>
                    <option value="all">auch «zur Kenntnis»</option>
                </select>
            </td>
        </tr>
    );
}
