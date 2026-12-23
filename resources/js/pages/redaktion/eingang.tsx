import { router, useForm } from '@inertiajs/react';
import { type DragEvent, useRef, useState } from 'react';
import { Badge, type Ton } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import { anzahl } from '@/lib/hilfen';

type Offen = {
    id: string;
    file_name: string;
    reason: string | null;
    title: string;
    order_number: string | null;
    section_id: string | null;
    act_type: string;
    document_class: string;
    valid_from: string | null;
    resolved_on: string | null;
    issuer: string | null;
    legal_act_id: string | null;
    template_entry_id: string | null;
    text: 'geliefert' | 'ausgelesen' | null;
    unterschied: { neu: number; gestrichen: number; geaendert: number } | null;
};
type Eingeordnet = {
    id: string;
    file_name: string;
    reason: string | null;
    title: string;
    auto_filed: boolean;
    status: string;
    fassung: string | null;
};
type Rubrik = {
    id: string;
    parent_id: string | null;
    number: string | null;
    title: string;
};
type Wahl = { id: string; titel: string };
type Seite = {
    sammlung: {
        key: string;
        name: string;
        modus: 'file' | 'publish';
        hinweis: boolean;
    };
    offen: Offen[];
    eingeordnet: Eingeordnet[];
    rubriken: Rubrik[];
    erlasse: Wahl[];
    muster: Wahl[];
    arten: Record<string, string>;
    klassen: Record<string, string>;
};
type Ergebnis = { name: string; ergebnis: string; text: string };

const ERGEBNIS: Record<string, [Ton, string, string]> = {
    doppelt: ['neutral', '○', 'schon vorhanden'],
    vorschlag: ['warnung', '!', 'bitte bestätigen'],
    eingeordnet: ['erfolg', '✓', 'eingeordnet'],
    publiziert: ['erfolg', '✓', 'publiziert'],
    abgelehnt: ['fehler', '✗', 'nicht angenommen'],
};

const datum = (iso: string) => iso.split('-').reverse().join('.');

function mitTiefe(
    rubriken: Rubrik[],
    eltern: string | null = null,
    tiefe = 0,
): Wahl[] {
    return rubriken
        .filter((r) => r.parent_id === eltern)
        .flatMap((r) => [
            {
                id: r.id,
                titel:
                    '\u2003'.repeat(tiefe) +
                    [r.number, r.title].filter(Boolean).join(' '),
            },
            ...mitTiefe(rubriken, r.id, tiefe + 1),
        ]);
}

/** Eingangskorb: Dateien ablegen, Vorschläge bestätigen, Entwürfe gesammelt freigeben. */
export default function Eingangskorb(p: Seite) {
    const zurueck = `/redaktion/sammlungen/${p.sammlung.key}`;
    const adresse = `${zurueck}/eingang`;
    const entwuerfe = p.eingeordnet.filter((e) => e.status === 'draft').length;
    const teile = { ...p, adresse };
    return (
        <RedaktionSeite
            titel="Eingangskorb"
            unter={`${p.sammlung.name}: ${p.offen.length ? `${anzahl(p.offen.length, 'Dokument wartet', 'Dokumente warten')} auf Ihren Entscheid` : 'nichts zu entscheiden'}`}
            zurueck={{ href: zurueck, text: p.sammlung.name }}
        >
            <Fehlermeldung felder={['eingang', 'fassung', 'gueltig_seit']} />
            <Ablegen adresse={adresse} />
            {p.offen.length ? <h2 className="mt-6">Bitte bestätigen</h2> : null}
            {p.offen.map((e) => (
                <Vorschlag key={e.id} e={e} {...teile} />
            ))}
            {p.eingeordnet.length ? (
                <section className="karte mt-6">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="mr-auto">In den letzten 30 Tagen</h2>
                        {entwuerfe ? (
                            <button
                                type="button"
                                className="btn primaer"
                                onClick={() =>
                                    router.put(
                                        `${adresse}/freigeben`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {entwuerfe === 1
                                    ? 'Den Entwurf publizieren'
                                    : `Alle ${entwuerfe} Entwürfe publizieren`}
                            </button>
                        ) : null}
                    </div>
                    <ul className="mt-3 grid list-none grid-cols-[minmax(0,1fr)] gap-3 pl-0">
                        {p.eingeordnet.map((e) => (
                            <Eingeordnetes key={e.id} e={e} adresse={adresse} />
                        ))}
                    </ul>
                </section>
            ) : null}
            <Einstellung {...teile} />
        </RedaktionSeite>
    );
}

/** Ablagefläche: eine Anfrage je Datei, Markdown mit gleichem Namen geht mit dem PDF mit. */
function Ablegen({ adresse }: { adresse: string }) {
    const eingabe = useRef<HTMLInputElement>(null);
    const [ueber, setUeber] = useState(false);
    const [stand, setStand] = useState<{
        ist: number;
        soll: number;
        name: string;
    } | null>(null);
    const [ergebnisse, setErgebnisse] = useState<Ergebnis[]>([]);

    const aufnehmen = async (dateien: File[]) => {
        if (!dateien.length || stand) {
            return;
        }
        const basis = (d: File) =>
            d.name.replace(/\.(pdf|md|markdown)$/i, '').toLowerCase();
        const istText = (d: File) => /\.(md|markdown)$/i.test(d.name);
        const haupt = dateien.filter((d) => !istText(d));
        const namen = new Set(haupt.map(basis));
        const fertig: Ergebnis[] = dateien
            .filter((d) => istText(d) && !namen.has(basis(d)))
            .map((d) => ({
                name: d.name,
                ergebnis: 'abgelehnt',
                text: 'Zu dieser Markdown-Datei fehlt das PDF mit gleichem Namen.',
            }));
        for (const [i, datei] of haupt.entries()) {
            setStand({ ist: i + 1, soll: haupt.length, name: datei.name });
            fertig.push(
                ...(await senden(
                    adresse,
                    datei,
                    dateien.find(
                        (d) => istText(d) && basis(d) === basis(datei),
                    ),
                )),
            );
        }
        setStand(null);
        setErgebnisse(fertig);
        if (eingabe.current) {
            eingabe.current.value = '';
        }
        router.reload();
    };
    const fallen = (e: DragEvent) => {
        e.preventDefault();
        setUeber(false);
        void aufnehmen([...e.dataTransfer.files]);
    };
    return (
        <>
            <div
                className={`grid justify-items-center gap-3 rounded-lg border-2 border-dashed p-8 text-center ${ueber ? 'border-primary bg-muted' : ''}`}
                onDragOver={(e) => {
                    e.preventDefault();
                    setUeber(true);
                }}
                onDragLeave={() => setUeber(false)}
                onDrop={fallen}
            >
                <p>
                    <strong>PDF oder ZIP hierher ziehen</strong>
                    <br />
                    <span className="small muted">
                        Mehrere auf einmal möglich, je Datei höchstens 25 MB.
                        Eine Markdown-Datei mit gleichem Namen wird als Text
                        übernommen.
                    </span>
                </p>
                <button
                    type="button"
                    className="btn primaer"
                    disabled={stand !== null}
                    onClick={() => eingabe.current?.click()}
                >
                    Dateien wählen
                </button>
                <input
                    ref={eingabe}
                    type="file"
                    multiple
                    hidden
                    aria-label="Dateien für den Eingangskorb"
                    accept=".pdf,.zip,.md,.markdown"
                    onChange={(e) =>
                        void aufnehmen([...(e.target.files ?? [])])
                    }
                />
                <p role="status" className="small">
                    {stand
                        ? `Datei ${stand.ist} von ${stand.soll} wird geprüft: ${stand.name}`
                        : ''}
                </p>
            </div>
            {ergebnisse.length ? (
                <section className="karte mt-4" aria-live="polite">
                    <h2>Aufgenommen</h2>
                    <ul className="mt-2 grid list-none gap-2 pl-0">
                        {ergebnisse.map((e, i) => {
                            const [cls, sym, text] =
                                ERGEBNIS[e.ergebnis] ?? ERGEBNIS.abgelehnt;
                            return (
                                <li key={i}>
                                    <Badge cls={cls} sym={sym} text={text} />{' '}
                                    <strong className="break-all">
                                        {e.name}
                                    </strong>
                                    <div className="small">{e.text}</div>
                                </li>
                            );
                        })}
                    </ul>
                </section>
            ) : null}
        </>
    );
}

async function senden(
    adresse: string,
    datei: File,
    text: File | undefined,
): Promise<Ergebnis[]> {
    const daten = new FormData();
    daten.set('datei', datei);
    if (text) {
        daten.set('text', text);
    }
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];
    const fehler = (grund: string) => [
        { name: datei.name, ergebnis: 'abgelehnt', text: grund },
    ];
    try {
        const antwort = await fetch(adresse, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
            },
            body: daten,
        });
        if (antwort.ok) {
            return ((await antwort.json()) as { dateien: Ergebnis[] }).dateien;
        }
        if (antwort.status === 422) {
            return fehler(
                ((await antwort.json()) as { message?: string }).message ??
                    'Die Datei wurde nicht angenommen.',
            );
        }
        return fehler(
            antwort.status === 413
                ? 'Die Datei ist zu gross.'
                : antwort.status === 419 || antwort.status === 401
                  ? 'Die Anmeldung ist abgelaufen. Bitte neu anmelden.'
                  : 'Die Datei konnte nicht verarbeitet werden. Bitte nochmals versuchen.',
        );
    } catch {
        return fehler('Keine Verbindung. Bitte nochmals versuchen.');
    }
}

function Vorschlag({ e, ...p }: Seite & { e: Offen; adresse: string }) {
    const form = useForm({
        legal_act_id: e.legal_act_id ?? '',
        title: e.title,
        order_number: e.order_number ?? '',
        section_id: e.section_id ?? '',
        act_type: e.act_type,
        document_class: e.document_class,
        valid_from: e.valid_from ?? '',
        template_entry_id: e.template_entry_id ?? '',
        trotzdem: false,
    });
    const fehler = form.errors as Record<string, string | undefined>;
    const neu = !form.data.legal_act_id;
    const senden = (publizieren: boolean) => {
        form.transform((d) => ({ ...d, publizieren }));
        form.put(`${p.adresse}/${e.id}`, { preserveScroll: true });
    };
    const gelesen = [
        e.issuer ? `erlassen durch ${e.issuer}` : '',
        e.resolved_on ? `beschlossen am ${datum(e.resolved_on)}` : '',
        e.text === 'geliefert'
            ? 'mit Text der Gemeinde'
            : e.text
              ? 'Text ausgelesen'
              : 'kein Text, vermutlich ein Scan',
    ].filter(Boolean);
    return (
        <form
            className="formular karte mt-3"
            noValidate
            onSubmit={(x) => {
                x.preventDefault();
                senden(false);
            }}
        >
            <div>
                <h3 className="break-all">{e.file_name}</h3>
                <p className="small">
                    {e.reason ? `${e.reason}. ` : ''}
                    <span className="muted">{gelesen.join(', ')}</span>{' '}
                    <a href={`${p.adresse}/${e.id}/pdf`} target="_blank">
                        PDF ansehen ↗
                    </a>
                </p>
                {e.unterschied ? (
                    <p className="small">
                        {`Gegenüber der geltenden Fassung: ${e.unterschied.neu} Absätze neu, ${e.unterschied.geaendert} geändert, ${e.unterschied.gestrichen} gestrichen.`}
                    </p>
                ) : null}
            </div>
            <Feld
                name="Was ist das?"
                fehler={fehler.legal_act_id}
                hinweis={
                    neu
                        ? undefined
                        : 'Titel, Nummer und Rubrik bleiben. Mit dem Publizieren gilt die bisherige Fassung als ersetzt.'
                }
            >
                {(m) => (
                    <select
                        {...m}
                        value={form.data.legal_act_id}
                        onChange={(x) =>
                            form.setData('legal_act_id', x.target.value)
                        }
                    >
                        <option value="">Ein neuer Erlass</option>
                        <optgroup label="Neue Fassung von">
                            {p.erlasse.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.titel}
                                </option>
                            ))}
                        </optgroup>
                    </select>
                )}
            </Feld>
            {neu ? (
                <>
                    <div className="zeile">
                        <Feld name="Titel" fehler={fehler.title}>
                            {(m) => (
                                <input
                                    {...m}
                                    type="text"
                                    value={form.data.title}
                                    onChange={(x) =>
                                        form.setData('title', x.target.value)
                                    }
                                />
                            )}
                        </Feld>
                        <Feld
                            name="Ordnungsnummer"
                            fehler={fehler.order_number}
                        >
                            {(m) => (
                                <input
                                    {...m}
                                    type="text"
                                    value={form.data.order_number}
                                    onChange={(x) =>
                                        form.setData(
                                            'order_number',
                                            x.target.value,
                                        )
                                    }
                                />
                            )}
                        </Feld>
                    </div>
                    <div className="zeile">
                        <Auswahl
                            name="Rubrik"
                            fehler={fehler.section_id}
                            leer="Bitte wählen"
                            werte={mitTiefe(p.rubriken)}
                            wert={form.data.section_id}
                            aendern={(w) => form.setData('section_id', w)}
                        />
                        <Auswahl
                            name="Mustersystematik (freiwillig)"
                            fehler={fehler.template_entry_id}
                            leer="Keine Zuordnung"
                            werte={p.muster}
                            wert={form.data.template_entry_id}
                            aendern={(w) =>
                                form.setData('template_entry_id', w)
                            }
                        />
                    </div>
                    <div className="zeile">
                        <Auswahl
                            name="Art"
                            fehler={fehler.act_type}
                            werte={Object.entries(p.arten).map(
                                ([id, titel]) => ({ id, titel }),
                            )}
                            wert={form.data.act_type}
                            aendern={(w) => form.setData('act_type', w)}
                        />
                        <Auswahl
                            name="Dokumenttyp"
                            fehler={fehler.document_class}
                            werte={Object.entries(p.klassen).map(
                                ([id, titel]) => ({ id, titel }),
                            )}
                            wert={form.data.document_class}
                            aendern={(w) => form.setData('document_class', w)}
                        />
                    </div>
                </>
            ) : null}
            <Feld name="In Kraft seit" fehler={fehler.valid_from}>
                {(m) => (
                    <input
                        {...m}
                        type="date"
                        className="max-w-52"
                        value={form.data.valid_from}
                        onChange={(x) =>
                            form.setData('valid_from', x.target.value)
                        }
                    />
                )}
            </Feld>
            {fehler.aehnlich ? (
                <div className="meldung warnung" role="alert">
                    <p>{fehler.aehnlich}</p>
                    <label className="haken">
                        <input
                            type="checkbox"
                            checked={form.data.trotzdem}
                            onChange={(x) =>
                                form.setData('trotzdem', x.target.checked)
                            }
                        />
                        Es ist ein anderer Erlass, bitte trotzdem anlegen
                    </label>
                </div>
            ) : null}
            {fehler.datei ? (
                <p className="fehlertext" role="alert">
                    {fehler.datei}
                </p>
            ) : null}
            <div className="flex flex-wrap gap-2">
                <button
                    type="submit"
                    className="btn"
                    disabled={form.processing}
                    aria-label={`${e.file_name}: als Entwurf einordnen`}
                >
                    Als Entwurf einordnen
                </button>
                <button
                    type="button"
                    className="btn primaer"
                    disabled={form.processing}
                    aria-label={`${e.file_name}: einordnen und publizieren`}
                    onClick={() => senden(true)}
                >
                    Einordnen und publizieren
                </button>
                <button
                    type="button"
                    className="btn gefahr"
                    disabled={form.processing}
                    aria-label={`${e.file_name}: verwerfen`}
                    onClick={() => {
                        if (window.confirm(`«${e.file_name}» verwerfen?`)) {
                            router.delete(`${p.adresse}/${e.id}`, {
                                preserveScroll: true,
                            });
                        }
                    }}
                >
                    Verwerfen
                </button>
            </div>
        </form>
    );
}

function Auswahl({
    name,
    fehler,
    leer,
    werte,
    wert,
    aendern,
}: {
    name: string;
    fehler?: string;
    leer?: string;
    werte: Wahl[];
    wert: string;
    aendern: (wert: string) => void;
}) {
    return (
        <Feld name={name} fehler={fehler}>
            {(m) => (
                <select
                    {...m}
                    value={wert}
                    onChange={(e) => aendern(e.target.value)}
                >
                    {leer ? <option value="">{leer}</option> : null}
                    {werte.map((w) => (
                        <option key={w.id} value={w.id}>
                            {w.titel}
                        </option>
                    ))}
                </select>
            )}
        </Feld>
    );
}

function Eingeordnetes({ e, adresse }: { e: Eingeordnet; adresse: string }) {
    const entwurf = e.status === 'draft';
    const optionen = { preserveScroll: true };
    return (
        <li className="flex flex-wrap items-center gap-2">
            <span className="mr-auto min-w-0 wrap-anywhere">
                <strong>{e.title}</strong>
                {e.fassung ? `, ${e.fassung}` : ''}{' '}
                <Badge
                    cls={entwurf ? 'warnung' : 'erfolg'}
                    sym={entwurf ? '✎' : '✓'}
                    text={entwurf ? 'Entwurf' : 'publiziert'}
                />
                <span className="small muted block">
                    {`${e.file_name}${e.auto_filed ? `, automatisch eingeordnet: ${e.reason}` : ''}`}
                </span>
            </span>
            {entwurf ? (
                <button
                    type="button"
                    className="btn klein primaer"
                    aria-label={`${e.title}: publizieren`}
                    onClick={() =>
                        router.put(
                            `${adresse}/${e.id}/publizieren`,
                            {},
                            optionen,
                        )
                    }
                >
                    Publizieren
                </button>
            ) : null}
            {['draft', 'current'].includes(e.status) ? (
                <button
                    type="button"
                    className="btn klein"
                    aria-label={`${e.title}: Einordnung zurücknehmen`}
                    onClick={() => {
                        if (
                            entwurf ||
                            window.confirm(
                                `«${e.title}» ist publiziert. Trotzdem zurücknehmen? Die Fassung davor gilt dann wieder.`,
                            )
                        ) {
                            router.put(
                                `${adresse}/${e.id}/zuruecknehmen`,
                                {},
                                optionen,
                            );
                        }
                    }}
                >
                    Zurücknehmen
                </button>
            ) : null}
        </li>
    );
}

function Einstellung({ sammlung, adresse }: Seite & { adresse: string }) {
    const form = useForm({ modus: sammlung.modus, hinweis: sammlung.hinweis });
    return (
        <details className="karte mt-6">
            <summary>
                <strong>Einstellungen</strong>
            </summary>
            <form
                className="formular mt-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(`${adresse}/einstellung`, {
                        preserveScroll: true,
                    });
                }}
            >
                <fieldset className="grid gap-2">
                    <legend className="font-medium">
                        Was genau zur Systematik passt, wird direkt eingeordnet
                        und …
                    </legend>
                    {(
                        [
                            ['file', 'wartet als Entwurf auf die Publikation'],
                            ['publish', 'sofort publiziert'],
                        ] as const
                    ).map(([wert, text]) => (
                        <label key={wert} className="haken">
                            <input
                                type="radio"
                                name="modus"
                                checked={form.data.modus === wert}
                                onChange={() => form.setData('modus', wert)}
                            />
                            {text}
                        </label>
                    ))}
                </fieldset>
                <label className="haken">
                    <input
                        type="checkbox"
                        checked={form.data.hinweis}
                        onChange={(e) =>
                            form.setData('hinweis', e.target.checked)
                        }
                    />
                    Auch bei Texten der Gemeinde auf das massgebende PDF
                    hinweisen
                </label>
                <div>
                    <button
                        type="submit"
                        className="btn"
                        disabled={form.processing}
                    >
                        Speichern
                    </button>
                </div>
            </form>
        </details>
    );
}
