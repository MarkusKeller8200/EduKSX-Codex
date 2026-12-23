import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { Fehlermeldung } from '@/components/redaktion';
import Titel from '@/components/titel';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Traeger = {
    name: string;
    art: string;
    mitglieder: string[] | null;
    verwaltungen: {
        id: string;
        vsa: string | null;
        werte: Record<string, string>;
    }[];
    anlagen: {
        id: string;
        name: string;
        ort: string | null;
        stufe: string | null;
    }[];
    felder: Record<string, string>;
};

export default function AngabenPruefen({
    traeger,
    abschluss,
}: {
    traeger: Traeger | null;
    abschluss: string | null;
}) {
    return (
        <>
            <Titel>Angaben prüfen</Titel>
            <Kopf
                titel="Angaben prüfen (Beta)"
                unter="Zum offiziellen Beta-Release erhält jede Schulverwaltung einen einmaligen PIN an ihre Funktionsadresse und kann die Angaben ihres Schulträgers bestätigen oder korrigieren."
            />
            {abschluss ? (
                <p className="meldung erfolg" role="status">
                    {abschluss}
                </p>
            ) : null}
            {traeger ? (
                <Formular key={traeger.name} t={traeger} />
            ) : (
                <>
                    <Eingabe />
                    <section className="karte">
                        <h2>Ablauf</h2>
                        <ol className="small">
                            <li>
                                Die Redaktion stellt je Schulträger einen
                                zufälligen PIN aus. Gespeichert ist nur ein
                                Prüfwert, nie der PIN selbst.
                            </li>
                            <li>
                                Der PIN geht per E-Mail oder Brief an die
                                Funktionsadresse aus dem Schulverzeichnis. Er
                                steht nie in einem Link.
                            </li>
                            <li>
                                Die Verwaltung löst den PIN ein, prüft
                                Verwaltungsstandort, Kontakt, Schulhäuser mit
                                Stufe und Mitgliedgemeinden und reicht ein.
                                Danach ist der PIN verbraucht.
                            </li>
                            <li>
                                Die Redaktion übernimmt jede Korrektur oder
                                lehnt sie ab. Übernommene Werte erhalten die
                                Quelle «Angabe der Verwaltung» und das Datum.
                            </li>
                        </ol>
                    </section>
                </>
            )}
        </>
    );
}

function Eingabe() {
    const form = useForm({ pin: '' });
    return (
        <section className="karte">
            <h2>Für Verwaltungen: PIN eingeben</h2>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/angaben-pruefen/pin', {
                        onError: () => form.reset('pin'),
                    });
                }}
            >
                <Feld
                    name="PIN"
                    fehler={form.errors.pin}
                    hinweis="Zum Beispiel ABCD-EFGH-JKLM, gross oder klein. Nach fünf falschen Eingaben ist der PIN gesperrt."
                >
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            autoComplete="one-time-code"
                            autoCapitalize="characters"
                            spellCheck={false}
                            className="max-w-64"
                            value={form.data.pin}
                            onChange={(e) =>
                                form.setData('pin', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <div>
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing || !form.data.pin.trim()}
                    >
                        PIN einlösen
                    </button>
                </div>
            </form>
        </section>
    );
}

function Formular({ t }: { t: Traeger }) {
    const form = useForm({
        verwaltungen: Object.fromEntries(
            t.verwaltungen.map((v) => [v.id, v.werte]),
        ),
        anlagen: Object.fromEntries(
            t.anlagen.map((a) => [
                a.id,
                { belongs: true, school_level: a.stufe ?? '' },
            ]),
        ),
        fehlend: '',
        mitglieder: '',
        bemerkung: '',
    });
    const [start] = useState(() => JSON.stringify(form.data));
    const geaendert = JSON.stringify(form.data) !== start;
    const fehler = form.errors as Record<string, string | undefined>;
    const senden = (alles_stimmt: boolean) => {
        form.transform((d) => ({ ...d, alles_stimmt }));
        form.post('/angaben-pruefen', { preserveScroll: 'errors' });
    };
    return (
        <form
            className="formular"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                senden(false);
            }}
        >
            <h2>{`${t.name} (${t.art})`}</h2>
            {t.verwaltungen.length ? null : (
                <p className="meldung warnung">
                    Im Schulverzeichnis steht keine Verwaltung. Bitte unten
                    unter Bemerkung angeben.
                </p>
            )}
            {t.verwaltungen.map((v, i) => (
                <fieldset className="karte grid gap-3" key={v.id}>
                    <legend>
                        {`Verwaltung ${i + 1}${v.vsa ? ` · VSA-Nr. ${v.vsa}` : ''}`}
                    </legend>
                    {Object.keys(v.werte).map((f) => (
                        <Feld
                            key={f}
                            name={t.felder[f]}
                            fehler={fehler[`verwaltungen.${v.id}.${f}`]}
                        >
                            {(m) => (
                                <input
                                    {...m}
                                    type={f === 'email' ? 'email' : 'text'}
                                    value={form.data.verwaltungen[v.id][f]}
                                    onChange={(e) =>
                                        form.setData('verwaltungen', {
                                            ...form.data.verwaltungen,
                                            [v.id]: {
                                                ...form.data.verwaltungen[v.id],
                                                [f]: e.target.value,
                                            },
                                        })
                                    }
                                />
                            )}
                        </Feld>
                    ))}
                    <p className="small muted">
                        Bitte nur Angaben der Stelle eintragen, keine Namen oder
                        privaten Adressen.
                    </p>
                </fieldset>
            ))}
            <fieldset className="karte grid gap-3">
                <legend>{`Schulanlagen (${t.anlagen.length})`}</legend>
                {t.anlagen.length ? (
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th>Schulanlage</th>
                                    <th>Gehört zu uns</th>
                                    <th>Stufe</th>
                                </tr>
                            </thead>
                            <tbody>
                                {t.anlagen.map((a) => {
                                    const wert = form.data.anlagen[a.id];
                                    const setzen = (
                                        neu: Partial<typeof wert>,
                                    ) =>
                                        form.setData('anlagen', {
                                            ...form.data.anlagen,
                                            [a.id]: { ...wert, ...neu },
                                        });
                                    return (
                                        <tr key={a.id}>
                                            <td>
                                                {[a.name, a.ort]
                                                    .filter(Boolean)
                                                    .join(', ')}
                                            </td>
                                            <td>
                                                <input
                                                    type="checkbox"
                                                    aria-label={`${a.name} gehört zu uns`}
                                                    checked={wert.belongs}
                                                    onChange={(e) =>
                                                        setzen({
                                                            belongs:
                                                                e.target
                                                                    .checked,
                                                        })
                                                    }
                                                />
                                            </td>
                                            <td>
                                                <select
                                                    aria-label={`Stufe ${a.name}`}
                                                    value={wert.school_level}
                                                    onChange={(e) =>
                                                        setzen({
                                                            school_level:
                                                                e.target.value,
                                                        })
                                                    }
                                                >
                                                    <option value="">
                                                        Stufe wählen
                                                    </option>
                                                    <option value="P">
                                                        Primar (inkl. KG)
                                                    </option>
                                                    <option value="S">
                                                        Sekundar
                                                    </option>
                                                    <option value="V">
                                                        beide
                                                    </option>
                                                </select>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                ) : (
                    <p className="small muted">
                        Keine Schulanlagen zugeordnet.
                    </p>
                )}
                <Feld
                    name="Fehlende Schulhäuser"
                    fehler={fehler.fehlend}
                    hinweis="Je Zeile eines: Name, Strasse, PLZ Ort, Stufe"
                >
                    {(m) => (
                        <textarea
                            {...m}
                            rows={3}
                            value={form.data.fehlend}
                            onChange={(e) =>
                                form.setData('fehlend', e.target.value)
                            }
                        />
                    )}
                </Feld>
            </fieldset>
            {t.mitglieder ? (
                <fieldset className="karte grid gap-3">
                    <legend>Mitgliedgemeinden</legend>
                    <p>{t.mitglieder.join(', ') || 'Keine erfasst'}</p>
                    <Feld
                        name="Korrektur"
                        fehler={fehler.mitglieder}
                        hinweis="Falls etwas nicht stimmt: bitte alle Mitgliedgemeinden angeben, mit Komma getrennt."
                    >
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                value={form.data.mitglieder}
                                onChange={(e) =>
                                    form.setData('mitglieder', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                </fieldset>
            ) : null}
            <Feld name="Bemerkung" fehler={fehler.bemerkung}>
                {(m) => (
                    <textarea
                        {...m}
                        rows={3}
                        value={form.data.bemerkung}
                        onChange={(e) =>
                            form.setData('bemerkung', e.target.value)
                        }
                    />
                )}
            </Feld>
            <Fehlermeldung felder={['alles_stimmt', 'pin']} />
            <div>
                <button
                    type="button"
                    className="btn"
                    disabled={form.processing || geaendert}
                    onClick={() => senden(true)}
                >
                    Alles stimmt – bestätigen
                </button>{' '}
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing || !geaendert}
                >
                    Korrekturen einreichen
                </button>{' '}
                <button
                    type="button"
                    className="btn"
                    onClick={() => router.delete('/angaben-pruefen')}
                >
                    Später weitermachen
                </button>
            </div>
        </form>
    );
}
