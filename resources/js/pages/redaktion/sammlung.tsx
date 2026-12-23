import { Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Badge, type Ton } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';

type Rubrik = {
    id: string;
    parent_id: string | null;
    number: string | null;
    title: string;
};
type Fassung = {
    id: string;
    label: string;
    status: string;
    valid_from: string | null;
    valid_until: string | null;
    file_url: string | null;
    /** entwurf: ausgelesen, noch nicht freigegeben */
    text: 'ja' | 'entwurf' | null;
    pdf: boolean;
};
type Erlass = {
    id: string;
    section_id: string | null;
    title: string;
    order_number: string | null;
    act_type: string;
    document_class: string | null;
    fassungen: Fassung[];
};
type Auswahl = Record<string, string>;
type Eigenschaften = {
    sammlung: {
        key: string;
        name: string;
        website: string | null;
        css: string;
    };
    rubriken: Rubrik[];
    erlasse: Erlass[];
    arten: Auswahl;
    klassen: Auswahl;
    stufen: Auswahl;
    hinweise: string[];
    /** Dokumente im Eingangskorb, die auf einen Entscheid warten */
    eingang: number;
};

const FARBE: Record<string, [Ton, string]> = {
    draft: ['warnung', '✎'],
    current: ['erfolg', '✓'],
    superseded: ['neutral', '○'],
    repealed: ['fehler', '✗'],
};

const datum = (iso: string | null) =>
    iso ? iso.split('-').reverse().join('.') : '';
const rubrikName = (r: Rubrik) => [r.number, r.title].filter(Boolean).join(' ');

/** Rubriken in der Reihenfolge des Baums mit ihrer Tiefe */
function baum(
    rubriken: Rubrik[],
    eltern: string | null = null,
    tiefe = 0,
): (Rubrik & { tiefe: number })[] {
    return rubriken
        .filter((r) => r.parent_id === eltern)
        .flatMap((r) => [{ ...r, tiefe }, ...baum(rubriken, r.id, tiefe + 1)]);
}

export default function Sammlung(p: Eigenschaften) {
    const [offen, setOffen] = useState<string | null>(null);
    const adresse = `/redaktion/sammlungen/${p.sammlung.key}`;
    const reihe = baum(p.rubriken);
    const zu = () => setOffen(null);
    const teile = { ...p, adresse, reihe, offen, setOffen, zu };
    return (
        <RedaktionSeite
            titel={p.sammlung.name}
            unter="Rubriken, Erlasse und Fassungen dieser Rechtssammlung"
            aktionen={
                <>
                    <a className="btn" href={`/org/${p.sammlung.key}`}>
                        Öffentliche Ansicht
                    </a>{' '}
                    <Link className="btn" href={`${adresse}/eingang`}>
                        Eingangskorb
                        {p.eingang ? ` (${p.eingang})` : ''}
                    </Link>{' '}
                    <Link className="btn" href={`${adresse}/muster`}>
                        Mustersystematik
                    </Link>{' '}
                    <button
                        type="button"
                        className="btn"
                        onClick={() => setOffen('rubrik')}
                    >
                        Rubrik anlegen
                    </button>{' '}
                    <button
                        type="button"
                        className="btn primaer"
                        disabled={!reihe.length}
                        onClick={() => setOffen('erlass')}
                    >
                        Erlass anlegen
                    </button>
                </>
            }
        >
            <Fehlermeldung felder={['rubrik', 'erlass', 'fassung', 'text']} />
            {offen === 'rubrik' ? (
                <RubrikFormular adresse={adresse} reihe={reihe} fertig={zu} />
            ) : null}
            {offen === 'erlass' ? (
                <ErlassFormular {...teile} fertig={zu} />
            ) : null}
            {reihe.length ? null : (
                <p className="meldung info">
                    Die Sammlung ist noch leer. Bitte zuerst eine Rubrik
                    anlegen.
                </p>
            )}
            {reihe.map((r) => (
                <RubrikBlock key={r.id} {...teile} r={r} />
            ))}
            <RubrikBlock {...teile} r={null} />
            <Css {...p} adresse={adresse} />
        </RedaktionSeite>
    );
}

type Teile = Eigenschaften & {
    adresse: string;
    reihe: (Rubrik & { tiefe: number })[];
    offen: string | null;
    setOffen: (was: string | null) => void;
    zu: () => void;
};

function RubrikBlock({
    r,
    ...t
}: Teile & { r: (Rubrik & { tiefe: number }) | null }) {
    const erlasse = t.erlasse.filter((e) => e.section_id === (r?.id ?? null));
    if (!r && !erlasse.length) {
        return null;
    }
    const name = r ? rubrikName(r) : 'Ohne Rubrik';
    const bewegen = (richtung: number) =>
        router.put(
            `${t.adresse}/rubriken/${r?.id}/reihenfolge`,
            { richtung },
            { preserveScroll: true },
        );
    return (
        <section
            className="karte"
            style={{ marginInlineStart: `${(r?.tiefe ?? 0) * 1.5}rem` }}
        >
            <div className="flex flex-wrap items-center gap-2">
                <h2 className="mr-auto">{name}</h2>
                {r ? (
                    <>
                        <button
                            type="button"
                            className="btn klein"
                            aria-label={`${name} nach oben`}
                            onClick={() => bewegen(-1)}
                        >
                            ↑
                        </button>
                        <button
                            type="button"
                            className="btn klein"
                            aria-label={`${name} nach unten`}
                            onClick={() => bewegen(1)}
                        >
                            ↓
                        </button>
                        <button
                            type="button"
                            className="btn klein"
                            aria-label={`Rubrik ${name} bearbeiten`}
                            onClick={() => t.setOffen(r.id)}
                        >
                            Bearbeiten
                        </button>
                    </>
                ) : null}
            </div>
            {r && t.offen === r.id ? (
                <RubrikFormular
                    adresse={t.adresse}
                    reihe={t.reihe}
                    rubrik={r}
                    fertig={t.zu}
                />
            ) : null}
            {erlasse.map((e) => (
                <ErlassBlock key={e.id} {...t} e={e} />
            ))}
        </section>
    );
}

function RubrikFormular({
    adresse,
    reihe,
    rubrik,
    fertig,
}: {
    adresse: string;
    reihe: Teile['reihe'];
    rubrik?: Rubrik;
    fertig: () => void;
}) {
    const form = useForm({
        title: rubrik?.title ?? '',
        number: rubrik?.number ?? '',
        parent_id: rubrik?.parent_id ?? '',
    });
    const optionen = { preserveScroll: true, onSuccess: fertig };
    return (
        <form
            className="formular karte"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                if (rubrik) {
                    form.put(`${adresse}/rubriken/${rubrik.id}`, optionen);
                } else {
                    form.post(`${adresse}/rubriken`, optionen);
                }
            }}
        >
            <h3>{rubrik ? 'Rubrik bearbeiten' : 'Neue Rubrik'}</h3>
            <div className="zeile">
                <Feld name="Nummer" fehler={form.errors.number}>
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={form.data.number}
                            onChange={(e) =>
                                form.setData('number', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Feld name="Titel" fehler={form.errors.title}>
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                    )}
                </Feld>
            </div>
            <Feld name="Liegt in" fehler={form.errors.parent_id}>
                {(m) => (
                    <RubrikWahl
                        m={m}
                        reihe={reihe.filter((r) => r.id !== rubrik?.id)}
                        leer="Oberste Ebene"
                        wert={form.data.parent_id}
                        aendern={(w) => form.setData('parent_id', w)}
                    />
                )}
            </Feld>
            <div>
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing}
                >
                    Speichern
                </button>{' '}
                <button type="button" className="btn" onClick={fertig}>
                    Abbrechen
                </button>{' '}
                {rubrik ? (
                    <button
                        type="button"
                        className="btn gefahr"
                        onClick={() =>
                            router.delete(
                                `${adresse}/rubriken/${rubrik.id}`,
                                optionen,
                            )
                        }
                    >
                        Leere Rubrik löschen
                    </button>
                ) : null}
            </div>
        </form>
    );
}

function RubrikWahl({
    m,
    reihe,
    leer,
    wert,
    aendern,
}: {
    m: object;
    reihe: Teile['reihe'];
    leer: string;
    wert: string;
    aendern: (wert: string) => void;
}) {
    return (
        <select {...m} value={wert} onChange={(e) => aendern(e.target.value)}>
            <option value="">{leer}</option>
            {reihe.map((r) => (
                <option key={r.id} value={r.id}>
                    {'\u2003'.repeat(r.tiefe) + rubrikName(r)}
                </option>
            ))}
        </select>
    );
}

function ErlassFormular({
    erlass,
    fertig,
    ...t
}: Teile & { erlass?: Erlass; fertig: () => void }) {
    const form = useForm({
        title: erlass?.title ?? '',
        order_number: erlass?.order_number ?? '',
        section_id: erlass?.section_id ?? '',
        act_type: erlass?.act_type ?? 'authority_act',
        document_class: erlass?.document_class ?? 'unclear',
        ...NEUE_FASSUNG,
        trotzdem: false,
        publizieren: false,
    });
    const fehler = form.errors as Record<string, string | undefined>;
    const senden = (publizieren: boolean) => {
        const optionen = { preserveScroll: true, onSuccess: fertig };
        if (erlass) {
            form.put(`${t.adresse}/erlasse/${erlass.id}`, optionen);
        } else {
            form.transform((d) => ({ ...d, publizieren }));
            form.post(`${t.adresse}/erlasse`, optionen);
        }
    };
    return (
        <form
            className="formular karte"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                senden(false);
            }}
        >
            <h3>{erlass ? 'Angaben bearbeiten' : 'Neuer Erlass'}</h3>
            <div className="zeile">
                <Feld name="Titel" fehler={fehler.title}>
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Feld name="Ordnungsnummer" fehler={fehler.order_number}>
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={form.data.order_number}
                            onChange={(e) =>
                                form.setData('order_number', e.target.value)
                            }
                        />
                    )}
                </Feld>
            </div>
            <Feld name="Rubrik" fehler={fehler.section_id}>
                {(m) => (
                    <RubrikWahl
                        m={m}
                        reihe={t.reihe}
                        leer="Bitte wählen"
                        wert={form.data.section_id}
                        aendern={(w) => form.setData('section_id', w)}
                    />
                )}
            </Feld>
            <div className="zeile">
                <Feld name="Art" fehler={fehler.act_type}>
                    {(m) => (
                        <Wahl
                            m={m}
                            werte={t.arten}
                            wert={form.data.act_type}
                            aendern={(w) => form.setData('act_type', w)}
                        />
                    )}
                </Feld>
                <Feld name="Dokumenttyp" fehler={fehler.document_class}>
                    {(m) => (
                        <Wahl
                            m={m}
                            werte={t.klassen}
                            wert={form.data.document_class}
                            aendern={(w) => form.setData('document_class', w)}
                        />
                    )}
                </Feld>
            </div>
            {erlass ? null : (
                <FassungFelder
                    daten={form.data}
                    fehler={fehler}
                    aendern={(neu) => form.setData((d) => ({ ...d, ...neu }))}
                />
            )}
            {fehler.aehnlich ? (
                <div className="meldung warnung" role="alert">
                    <p>{fehler.aehnlich}</p>
                    <label className="haken">
                        <input
                            type="checkbox"
                            checked={form.data.trotzdem}
                            onChange={(e) =>
                                form.setData('trotzdem', e.target.checked)
                            }
                        />
                        Es ist ein anderer Erlass, bitte trotzdem anlegen
                    </label>
                </div>
            ) : null}
            <Speichern
                entwurf={!erlass}
                laeuft={form.processing}
                publizieren={() => senden(true)}
                abbrechen={fertig}
            />
        </form>
    );
}

const NEUE_FASSUNG = {
    datei: null as File | null,
    textdatei: null as File | null,
    label: '',
    valid_from: '',
};
type NeueFassung = typeof NEUE_FASSUNG;

function FassungFelder({
    daten,
    fehler,
    aendern,
}: {
    daten: NeueFassung;
    fehler: Record<string, string | undefined>;
    aendern: (neu: Partial<NeueFassung>) => void;
}) {
    return (
        <>
            <div className="zeile">
                <Feld
                    name="PDF"
                    fehler={fehler.datei}
                    hinweis="Massgebend ist diese Datei. Höchstens 25 MB."
                >
                    {(m) => (
                        <input
                            {...m}
                            type="file"
                            accept="application/pdf"
                            onChange={(e) =>
                                aendern({ datei: e.target.files?.[0] ?? null })
                            }
                        />
                    )}
                </Feld>
                <Feld
                    name="Textfassung (freiwillig)"
                    fehler={fehler.textdatei}
                    hinweis="Markdown, für Suche und Vergleich"
                >
                    {(m) => (
                        <input
                            {...m}
                            type="file"
                            accept=".md,.markdown,.txt"
                            onChange={(e) =>
                                aendern({
                                    textdatei: e.target.files?.[0] ?? null,
                                })
                            }
                        />
                    )}
                </Feld>
            </div>
            <div className="zeile">
                <Feld name="In Kraft seit" fehler={fehler.valid_from}>
                    {(m) => (
                        <input
                            {...m}
                            type="date"
                            value={daten.valid_from}
                            onChange={(e) =>
                                aendern({ valid_from: e.target.value })
                            }
                        />
                    )}
                </Feld>
                <Feld
                    name="Bezeichnung der Fassung"
                    fehler={fehler.label}
                    hinweis="Leer lassen für «Stand» mit Datum"
                >
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={daten.label}
                            onChange={(e) => aendern({ label: e.target.value })}
                        />
                    )}
                </Feld>
            </div>
        </>
    );
}

function Speichern({
    entwurf,
    laeuft,
    publizieren,
    abbrechen,
}: {
    entwurf: boolean;
    laeuft: boolean;
    publizieren: () => void;
    abbrechen: () => void;
}) {
    return (
        <div>
            <button
                type="submit"
                className={`btn ${entwurf ? '' : 'primaer'}`}
                disabled={laeuft}
            >
                {entwurf ? 'Als Entwurf speichern' : 'Speichern'}
            </button>{' '}
            {entwurf ? (
                <button
                    type="button"
                    className="btn primaer"
                    disabled={laeuft}
                    onClick={publizieren}
                >
                    Publizieren
                </button>
            ) : null}{' '}
            <button type="button" className="btn" onClick={abbrechen}>
                Abbrechen
            </button>
        </div>
    );
}

function Wahl({
    m,
    werte,
    wert,
    aendern,
}: {
    m: object;
    werte: Auswahl;
    wert: string;
    aendern: (wert: string) => void;
}) {
    return (
        <select {...m} value={wert} onChange={(e) => aendern(e.target.value)}>
            {Object.entries(werte).map(([w, t]) => (
                <option key={w} value={w}>
                    {t}
                </option>
            ))}
        </select>
    );
}

function ErlassBlock({ e, ...t }: Teile & { e: Erlass }) {
    const adresse = `${t.adresse}/erlasse/${e.id}`;
    const nurEntwurf = e.fassungen.every((f) => f.status === 'draft');
    const gilt = e.fassungen.some((f) => f.status === 'current');
    const knopf = (was: string, text: string) => (
        <button
            type="button"
            className="btn klein"
            aria-label={`${e.title}: ${text}`}
            onClick={() => t.setOffen(`${was}:${e.id}`)}
        >
            {text}
        </button>
    );
    return (
        <details className="py-2" open={t.offen?.endsWith(e.id) || undefined}>
            <summary>
                {[e.order_number, e.title].filter(Boolean).join(' ')}{' '}
                {e.fassungen[0] && !gilt ? (
                    <Badge
                        cls={FARBE[e.fassungen[0].status][0]}
                        sym={FARBE[e.fassungen[0].status][1]}
                        text={t.stufen[e.fassungen[0].status]}
                    />
                ) : null}
            </summary>
            <div className="grid gap-3 py-3 pl-4">
                <div className="flex flex-wrap gap-2">
                    {knopf('bearbeiten', 'Bearbeiten')}
                    {knopf('fassung', 'Neue Fassung')}
                    {gilt ? knopf('aufheben', 'Aufheben') : null}
                    {nurEntwurf ? (
                        <button
                            type="button"
                            className="btn klein gefahr"
                            aria-label={`Entwurf ${e.title} löschen`}
                            onClick={() =>
                                router.delete(adresse, { preserveScroll: true })
                            }
                        >
                            Entwurf löschen
                        </button>
                    ) : null}
                </div>
                {t.offen === `bearbeiten:${e.id}` ? (
                    <ErlassFormular {...t} erlass={e} fertig={t.zu} />
                ) : null}
                {t.offen === `fassung:${e.id}` ? (
                    <FassungFormular adresse={adresse} fertig={t.zu} />
                ) : null}
                {t.offen === `aufheben:${e.id}` ? (
                    <Aufheben adresse={adresse} fertig={t.zu} />
                ) : null}
                <ul className="grid gap-1">
                    {e.fassungen.map((f) => (
                        <li key={f.id}>
                            <Badge
                                cls={FARBE[f.status][0]}
                                sym={FARBE[f.status][1]}
                                text={t.stufen[f.status]}
                            />{' '}
                            {f.file_url ? (
                                <a href={f.file_url}>{f.label}</a>
                            ) : (
                                f.label
                            )}
                            {f.valid_from
                                ? `, in Kraft seit ${datum(f.valid_from)}`
                                : ''}
                            {f.valid_until
                                ? ` bis ${datum(f.valid_until)}`
                                : ''}
                            {f.text === 'ja' ? ', mit Textfassung' : ''}{' '}
                            {f.text ? (
                                <Link
                                    className="btn klein"
                                    aria-label={`${e.title}, ${f.label}: ${f.text === 'ja' ? 'Text bearbeiten' : 'Text prüfen'}`}
                                    href={`${adresse}/fassungen/${f.id}/text`}
                                >
                                    {f.text === 'ja'
                                        ? 'Text bearbeiten'
                                        : 'Text prüfen'}
                                </Link>
                            ) : f.pdf ? (
                                <button
                                    type="button"
                                    className="btn klein"
                                    aria-label={`${e.title}, ${f.label}: Text aus PDF erstellen`}
                                    onClick={() =>
                                        router.post(
                                            `${adresse}/fassungen/${f.id}/text`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Text aus PDF erstellen
                                </button>
                            ) : null}{' '}
                            {f.status === 'draft' ? (
                                <>
                                    <button
                                        type="button"
                                        className="btn klein primaer"
                                        aria-label={`${e.title}, ${f.label} publizieren`}
                                        onClick={() =>
                                            router.put(
                                                `${adresse}/fassungen/${f.id}/publizieren`,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Publizieren
                                    </button>{' '}
                                    {e.fassungen.length > 1 ? (
                                        <button
                                            type="button"
                                            className="btn klein"
                                            aria-label={`${e.title}, Entwurf ${f.label} löschen`}
                                            onClick={() =>
                                                router.delete(
                                                    `${adresse}/fassungen/${f.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Löschen
                                        </button>
                                    ) : null}
                                </>
                            ) : null}
                        </li>
                    ))}
                </ul>
            </div>
        </details>
    );
}

function FassungFormular({
    adresse,
    fertig,
}: {
    adresse: string;
    fertig: () => void;
}) {
    const form = useForm({ ...NEUE_FASSUNG, publizieren: false });
    const senden = (publizieren: boolean) => {
        form.transform((d) => ({ ...d, publizieren }));
        form.post(`${adresse}/fassungen`, {
            preserveScroll: true,
            onSuccess: fertig,
        });
    };
    return (
        <form
            className="formular karte"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                senden(false);
            }}
        >
            <h3>Neue Fassung</h3>
            <p className="small">
                Mit dem Publizieren gilt die bisherige Fassung als ersetzt. Sie
                bleibt im Verlauf sichtbar.
            </p>
            <FassungFelder
                daten={form.data}
                fehler={form.errors as Record<string, string | undefined>}
                aendern={(neu) => form.setData((d) => ({ ...d, ...neu }))}
            />
            <Fehlermeldung felder={['gueltig_seit']} />
            <Speichern
                entwurf
                laeuft={form.processing}
                publizieren={() => senden(true)}
                abbrechen={fertig}
            />
        </form>
    );
}

function Aufheben({
    adresse,
    fertig,
}: {
    adresse: string;
    fertig: () => void;
}) {
    const form = useForm({
        aufgehoben_per: new Date().toISOString().slice(0, 10),
    });
    return (
        <form
            className="formular karte"
            noValidate
            onSubmit={(e: FormEvent) => {
                e.preventDefault();
                form.put(`${adresse}/aufheben`, {
                    preserveScroll: true,
                    onSuccess: fertig,
                });
            }}
        >
            <h3>Erlass aufheben</h3>
            <Feld
                name="Gilt noch bis"
                fehler={form.errors.aufgehoben_per}
                hinweis="Der Erlass verschwindet aus der Sammlung. Die Fassungen bleiben erhalten."
            >
                {(m) => (
                    <input
                        {...m}
                        type="date"
                        value={form.data.aufgehoben_per}
                        onChange={(e) =>
                            form.setData('aufgehoben_per', e.target.value)
                        }
                    />
                )}
            </Feld>
            <div>
                <button
                    type="submit"
                    className="btn gefahr"
                    disabled={form.processing}
                >
                    Aufheben
                </button>{' '}
                <button type="button" className="btn" onClick={fertig}>
                    Abbrechen
                </button>
            </div>
        </form>
    );
}

function Css({
    sammlung,
    hinweise,
    adresse,
}: Eigenschaften & { adresse: string }) {
    const form = useForm({ css: sammlung.css });
    return (
        <details className="karte mt-6">
            <summary>
                <strong>Eigenes CSS für die Einbettung</strong>
            </summary>
            <form
                className="formular mt-3"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(`${adresse}/css`, { preserveScroll: true });
                }}
            >
                <p className="small">
                    Wirkt nur im Baustein auf der Website der Gemeinde, nicht im
                    Codex. Bilder sind nur von{' '}
                    {sammlung.website ?? 'der eigenen Website'} erlaubt.{' '}
                    <a href={`/demo/${sammlung.key}`}>Vorschau öffnen</a>
                </p>
                <Feld name="CSS" fehler={form.errors.css}>
                    {(m) => (
                        <textarea
                            {...m}
                            rows={10}
                            className="font-mono"
                            spellCheck={false}
                            value={form.data.css}
                            onChange={(e) =>
                                form.setData('css', e.target.value)
                            }
                        />
                    )}
                </Feld>
                {hinweise.length ? (
                    <div className="meldung warnung" role="status">
                        <p>
                            Schwer lesbar für Menschen mit eingeschränktem
                            Sehvermögen:
                        </p>
                        <ul>
                            {hinweise.map((h) => (
                                <li key={h}>{h}</li>
                            ))}
                        </ul>
                    </div>
                ) : null}
                <div>
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={form.processing}
                    >
                        CSS speichern
                    </button>
                </div>
            </form>
        </details>
    );
}
