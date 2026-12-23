import { Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useRef, useState } from 'react';
import { Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import OrgWahl from '@/components/org-wahl';
import Titel from '@/components/titel';
import { xsrf } from '@/lib/xsrf';

type Zugang = {
    anbieter: string;
    name: string;
    ort: string;
    modell: string;
    /** letzte vier Zeichen des Schlüssels */
    ende: string;
};

type Anbieter = {
    id: string;
    name: string;
    ort: string;
    hinweis: string;
    schluessel: string;
    produkt: boolean;
};

type Quelle = {
    erlass: string;
    herausgeber: string;
    fassung: string | null;
    stelle: string | null;
    url: string | null;
    zitat: string;
};

type Antwort = {
    belegt: boolean;
    abschnitte: { text: string; quellen: Quelle[] }[];
    offen: string;
    suchen: string[];
    /** Abschnitte ohne geprüftes Zitat, nicht angezeigt */
    verworfen?: number;
};

type Eintrag = { frage: string; antwort: Antwort };

/** Fragen an die Rechtssammlung; das Modell antwortet nur aus Textstellen, die Codex gefunden hat. */
export default function Ki({
    zugang,
    anbieter,
    modelle,
}: {
    zugang: Zugang | null;
    anbieter: Anbieter[];
    modelle: string[] | null;
}) {
    return (
        <>
            <Titel>Fragen (KI)</Titel>
            <Kopf
                titel="Fragen (KI)"
                unter="Stellen Sie eine Frage zum Schulrecht. Codex sucht die passenden Textstellen, ein KI-Modell formuliert daraus die Antwort mit Zitaten."
            />
            <div className="grid gap-4">
                {zugang ? (
                    <>
                        <section className="karte flex flex-wrap items-center justify-between gap-2">
                            <span>
                                Ihr Zugang: <strong>{zugang.name}</strong> (
                                {zugang.ort}), Modell {zugang.modell}, Schlüssel
                                endet auf <code>{zugang.ende}</code>
                            </span>
                            <button
                                type="button"
                                className="btn klein"
                                onClick={() =>
                                    router.delete('/ki/schluessel', {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                Schlüssel entfernen
                            </button>
                        </section>
                        <Gespraech />
                    </>
                ) : (
                    <Hinterlegen anbieter={anbieter} modelle={modelle} />
                )}
                <section className="karte">
                    <h2>Gut zu wissen</h2>
                    <ul className="small">
                        <li>
                            <strong>Keine Personendaten eingeben.</strong> Codex
                            weist erkennbare Namen, Adressen und Nummern zurück,
                            erkennt aber nicht alle.
                        </li>
                        <li>
                            An den Anbieter gehen Ihre Frage, das bisherige
                            Gespräch und die gefundenen Textstellen. Codex
                            speichert Fragen und Antworten nicht.
                        </li>
                        <li>
                            Kosten entstehen direkt bei Ihrem Anbieter, zwei
                            Aufrufe je Frage.
                        </li>
                        <li>
                            Eine KI kann sich irren. Die Antwort ist keine
                            Rechtsauskunft; massgebend ist die verlinkte Quelle.
                            Mehr dazu unter{' '}
                            <Link href="/ki-hinweise">Hinweise zu KI</Link>.
                        </li>
                    </ul>
                </section>
            </div>
        </>
    );
}

function Hinterlegen({
    anbieter,
    modelle,
}: {
    anbieter: Anbieter[];
    modelle: string[] | null;
}) {
    const form = useForm({
        anbieter: anbieter[0].id,
        schluessel: '',
        produkt: '',
        modell: '',
    });
    const [liste, setListe] = useState(modelle);
    const gewaehlt = anbieter.find((a) => a.id === form.data.anbieter);
    // Andere Angaben: Modelle neu abfragen
    const aendern = (neu: Partial<typeof form.data>) => {
        form.setData({ ...form.data, modell: '', ...neu });
        if (!('modell' in neu)) {
            setListe(null);
        }
    };
    const senden = (e: FormEvent) => {
        e.preventDefault();
        form.post('/ki/schluessel', {
            preserveScroll: true,
            onSuccess: (seite) => {
                const neu = seite.props.modelle as string[] | null;
                setListe(neu);
                if (neu) {
                    form.setData('modell', neu[0]);
                }
            },
        });
    };
    return (
        <section className="karte">
            <h2>Eigenen Schlüssel hinterlegen</h2>
            <p className="small muted">
                Den Schlüssel erstellen Sie bei einem Anbieter Ihrer Wahl. Mit
                Konto speichert Codex ihn verschlüsselt, ohne Konto gilt er nur
                für diese Sitzung.
            </p>
            <form className="formular" noValidate onSubmit={senden}>
                <Feld
                    name="Anbieter"
                    fehler={form.errors.anbieter}
                    hinweis={
                        gewaehlt ? (
                            <>
                                {`${gewaehlt.hinweis} `}
                                <a
                                    href={gewaehlt.schluessel}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Schlüssel erstellen ↗
                                </a>
                            </>
                        ) : null
                    }
                >
                    {(m) => (
                        <select
                            {...m}
                            value={form.data.anbieter}
                            onChange={(e) =>
                                aendern({ anbieter: e.target.value })
                            }
                        >
                            {anbieter.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {`${a.name}, ${a.ort}`}
                                </option>
                            ))}
                        </select>
                    )}
                </Feld>
                {gewaehlt?.produkt ? (
                    <Feld name="Produkt-ID" fehler={form.errors.produkt}>
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                inputMode="numeric"
                                autoComplete="off"
                                className="max-w-64"
                                value={form.data.produkt}
                                onChange={(e) =>
                                    aendern({ produkt: e.target.value.trim() })
                                }
                            />
                        )}
                    </Feld>
                ) : null}
                <Feld name="Schlüssel" fehler={form.errors.schluessel}>
                    {(m) => (
                        <input
                            {...m}
                            type="password"
                            autoComplete="off"
                            spellCheck={false}
                            value={form.data.schluessel}
                            onChange={(e) =>
                                aendern({ schluessel: e.target.value.trim() })
                            }
                        />
                    )}
                </Feld>
                {liste ? (
                    <Feld name="Modell" fehler={form.errors.modell}>
                        {(m) => (
                            <select
                                {...m}
                                value={form.data.modell}
                                onChange={(e) =>
                                    aendern({ modell: e.target.value })
                                }
                            >
                                {liste.map((name) => (
                                    <option key={name}>{name}</option>
                                ))}
                            </select>
                        )}
                    </Feld>
                ) : null}
                <p role="status" className="small">
                    {liste
                        ? 'Der Schlüssel funktioniert. Bitte das Modell wählen und speichern.'
                        : ''}
                </p>
                <div>
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing || !form.data.schluessel}
                    >
                        {form.processing
                            ? 'Wird geprüft …'
                            : liste
                              ? 'Speichern'
                              : 'Schlüssel prüfen'}
                    </button>
                </div>
            </form>
        </section>
    );
}

function Gespraech() {
    const [frage, setFrage] = useState('');
    const [org, setOrg] = useState<string | null>(null);
    const [verlauf, setVerlauf] = useState<Eintrag[]>([]);
    const [schritt, setSchritt] = useState<string | null>(null);
    const [fehler, setFehler] = useState<string>();
    const abbruch = useRef<AbortController>(null);
    const antworten = useRef<HTMLDivElement>(null);
    const anzahl = verlauf.length;
    // Neue Antwort: Der Fokus geht auf ihre Überschrift, von dort liest auch ein Screenreader weiter
    useEffect(() => {
        if (anzahl > 0) {
            antworten.current
                ?.querySelector<HTMLElement>('section:last-of-type h2')
                ?.focus();
        }
    }, [anzahl]);

    const fragen = async (e: FormEvent) => {
        e.preventDefault();
        setFehler(undefined);
        setSchritt('Die Frage wird gesendet …');
        abbruch.current = new AbortController();
        const text = frage.trim();
        try {
            const antwort = await stellen(
                {
                    frage: text,
                    org,
                    verlauf: verlauf.slice(-3).map((v) => ({
                        frage: v.frage,
                        antwort:
                            v.antwort.abschnitte
                                .map((a) => a.text)
                                .join('\n')
                                .slice(0, 4000) || 'keine Antwort gefunden',
                    })),
                },
                setSchritt,
                abbruch.current.signal,
            );
            setVerlauf([...verlauf, { frage: text, antwort }]);
            setFrage('');
        } catch (grund) {
            if (!abbruch.current.signal.aborted) {
                setFehler(
                    grund instanceof Meldung
                        ? grund.message
                        : 'Keine Verbindung. Bitte nochmals versuchen.',
                );
            }
        } finally {
            setSchritt(null);
        }
    };
    return (
        <>
            <div ref={antworten} className="grid gap-4 empty:hidden">
                {verlauf.map((v, i) => (
                    <Beantwortet key={i} {...v} />
                ))}
            </div>
            <form className="karte formular" noValidate onSubmit={fragen}>
                <Feld
                    name={verlauf.length ? 'Weitere Frage' : 'Ihre Frage'}
                    fehler={fehler}
                    hinweis="Zum Beispiel: Wie viele Jokertage gibt es, und wer bewilligt eine längere Dispensation?"
                >
                    {(m) => (
                        <textarea
                            {...m}
                            rows={3}
                            maxLength={1000}
                            value={frage}
                            onChange={(e) => setFrage(e.target.value)}
                        />
                    )}
                </Feld>
                <div className="feld grid gap-1">
                    <span aria-hidden="true" className="font-medium">
                        Auch in den Erlassen dieser Organisation suchen
                    </span>
                    <OrgWahl
                        wert={org}
                        leer="nur Bund und Kanton"
                        beschriftung="Auch in den Erlassen dieser Organisation suchen"
                        onWahl={setOrg}
                    />
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={schritt !== null || frage.trim().length < 8}
                    >
                        Fragen
                    </button>
                    {schritt === null ? null : (
                        <button
                            type="button"
                            className="btn"
                            onClick={() => abbruch.current?.abort()}
                        >
                            Abbrechen
                        </button>
                    )}
                    {verlauf.length && schritt === null ? (
                        <button
                            type="button"
                            className="btn"
                            onClick={() => setVerlauf([])}
                        >
                            Neues Gespräch
                        </button>
                    ) : null}
                    <span role="status" className="small">
                        {schritt}
                    </span>
                </div>
            </form>
        </>
    );
}

function Beantwortet({ frage, antwort }: Eintrag) {
    return (
        <section className="karte">
            <h2 tabIndex={-1}>{frage}</h2>
            <p className="small muted">
                Von einer KI formuliert, Zitate von Codex geprüft
            </p>
            {antwort.belegt ? (
                antwort.abschnitte.map((a, i) => (
                    <div key={i} className="mt-3">
                        <p className="whitespace-pre-line">{a.text}</p>
                        <ul className="small mt-1 grid list-none gap-1 border-l-2 pl-3">
                            {a.quellen.map((q, k) => (
                                <li key={k}>
                                    «{q.zitat}» <Herkunft quelle={q} />
                                </li>
                            ))}
                        </ul>
                    </div>
                ))
            ) : (
                <p className="mt-3">
                    Dazu hat Codex in den Texten keine belegte Antwort gefunden.
                    Andere Wörter helfen oft weiter, bei kommunalen Regeln die
                    Wahl der Organisation.
                </p>
            )}
            {antwort.offen ? (
                <p className="mt-3">Laut KI offen: {antwort.offen}</p>
            ) : null}
            {antwort.belegt && antwort.verworfen ? (
                <p className="small muted mt-3">
                    {antwort.verworfen === 1
                        ? 'Ein Abschnitt ohne überprüfbares Zitat wurde weggelassen.'
                        : `${antwort.verworfen} Abschnitte ohne überprüfbares Zitat wurden weggelassen.`}
                </p>
            ) : null}
            {antwort.suchen.length ? (
                <p className="small muted mt-3">
                    {`Gesucht nach: ${antwort.suchen.join(', ')}`}
                </p>
            ) : null}
        </section>
    );
}

function Herkunft({ quelle }: { quelle: Quelle }) {
    const text = [quelle.erlass, quelle.stelle, quelle.fassung]
        .filter(Boolean)
        .join(', ');
    return quelle.url ? (
        <a href={quelle.url} target="_blank" rel="noopener noreferrer">
            {`${text} (${quelle.herausgeber}) ↗`}
        </a>
    ) : (
        <span>{`${text} (${quelle.herausgeber})`}</span>
    );
}

/** Grund, den die fragende Person lesen soll */
class Meldung extends Error {}

/** Liest die Zeilen der Antwort, sobald sie eintreffen. */
async function stellen(
    daten: object,
    onSchritt: (text: string) => void,
    signal: AbortSignal,
): Promise<Antwort> {
    const r = await fetch('/ki/fragen', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...xsrf(),
        },
        body: JSON.stringify(daten),
        signal,
    });
    if (!r.ok || !r.body) {
        throw new Meldung(
            r.status === 422
                ? ((await r.json()) as { message: string }).message
                : r.status === 429
                  ? 'Zu viele Fragen in kurzer Zeit. Bitte eine Minute warten.'
                  : r.status === 419 || r.status === 401
                    ? 'Die Sitzung ist abgelaufen. Bitte die Seite neu laden.'
                    : 'Die Frage liess sich nicht beantworten. Bitte nochmals versuchen.',
        );
    }
    const leser = r.body.pipeThrough(new TextDecoderStream()).getReader();
    let rest = '';
    for (;;) {
        const { done, value } = await leser.read();
        rest += value ?? '';
        const zeilen = rest.split('\n');
        rest = zeilen.pop() ?? '';
        for (const zeile of zeilen) {
            const teil = JSON.parse(zeile) as {
                schritt?: string;
                antwort?: Antwort;
                fehler?: string;
            };
            if (teil.antwort) {
                return teil.antwort;
            }
            if (teil.fehler) {
                throw new Meldung(teil.fehler);
            }
            if (teil.schritt) {
                onSchritt(teil.schritt);
            }
        }
        if (done) {
            throw new Meldung(
                'Die Antwort ist abgebrochen. Bitte nochmals versuchen.',
            );
        }
    }
}
