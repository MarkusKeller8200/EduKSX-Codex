import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Feld } from '@/components/formular';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';

/** s Text, i Zahl, a Liste mit einer Zeile je Wert, sonst Name einer Unterliste */
type Felder = Record<string, Record<string, string>>;
type Wert = string | number | string[] | Eintrag[] | undefined;
type Eintrag = { [feld: string]: Wert };
type Werte = Record<string, Record<string, string>>;

const NAMEN: Record<string, string> = {
    hierarchy_key: 'Schlüssel',
    topic_key: 'Schlüssel',
    document_key: 'Schlüssel',
    number: 'Nummer',
    title: 'Titel',
    short_title: 'Kurztitel',
    hierarchy_group: 'Gruppe',
    levels: 'Ebenen',
    note: 'Hinweis',
    position: 'Reihenfolge',
    nodes: 'Erlasse in der Hierarchie',
    edges: 'Verbindungen',
    node_key: 'Kürzel',
    level_index: 'Ebene (0 = oberste)',
    citation: 'Fundstelle',
    act_kind: 'Art des Erlasses',
    external_url: 'Adresse',
    match_pattern: 'Suchmuster',
    exclusion_pattern: 'Ausschlussmuster',
    uncertain_pattern: 'Muster «unsicher»',
    links: 'Beschlüsse und weitere Links',
    url: 'Adresse',
    from_node_key: 'Von (Kürzel)',
    to_node_key: 'Nach (Kürzel)',
    relation: 'Beschreibung',
    relation_type: 'Art der Verbindung',
    evidences: 'Belegstellen',
    location: 'Stelle',
    side: 'Seite des Belegs',
    audience: 'Zielgruppe',
    questions: 'Fragen',
    hierarchy_keys: 'Hierarchien (Schlüssel)',
    provisions: 'Gesetzesstellen',
    notes: 'Hinweise kantonaler Stellen',
    publisher_name: 'Herausgeber',
    retrieved_at: 'Abgerufen am',
    category_number: 'Nummer der Kategorie',
    category_title: 'Kategorie',
    document: 'Dokument',
    obligation: 'Pflicht',
    intake: 'Aufnahme',
    document_class: 'Dokumenttyp',
    source: 'Quelle',
    source_url: 'Adresse der Quelle',
    remark: 'Bemerkung',
    legal_area_number: 'Nummer des Rechtsgebiets',
    relevance: 'Relevanz',
};
const LANG = ['note', 'remark', 'relevance', 'relation'];

export default function Inhalt({
    liste,
    name,
    schluesselfeld,
    eintrag,
    neu,
    felder,
    werte,
}: {
    liste: string;
    name: string;
    schluesselfeld: string;
    eintrag: Eintrag;
    neu: boolean;
    felder: Felder;
    werte: Werte;
}) {
    const [daten, setDaten] = useState(eintrag);
    const [notiz, setNotiz] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    const adresse = `/redaktion/inhalte/${liste}/eintrag`;
    const ablauf = {
        preserveScroll: 'errors' as const,
        onStart: () => setLaeuft(true),
        onFinish: () => setLaeuft(false),
    };
    return (
        <RedaktionSeite
            titel={
                neu
                    ? 'Neuer Eintrag'
                    : text(eintrag.title ?? eintrag.document) || name
            }
            unter={name}
            zurueck={{ href: `/redaktion/inhalte/${liste}`, text: name }}
        >
            <Fehlermeldung felder={['eintrag']} />
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    router.post(
                        adresse,
                        { eintrag: daten, notiz } as never,
                        ablauf,
                    );
                }}
            >
                <Felderblock
                    typ={liste}
                    felder={felder}
                    werte={werte}
                    daten={daten}
                    fest={neu ? undefined : schluesselfeld}
                    aendern={setDaten}
                />
                <Feld
                    name="Notiz zur Änderung"
                    hinweis="Anlass und Quelle, nur für die Redaktion sichtbar"
                >
                    {(m) => (
                        <textarea
                            {...m}
                            rows={2}
                            value={notiz}
                            onChange={(e) => setNotiz(e.target.value)}
                        />
                    )}
                </Feld>
                <div>
                    <button
                        type="submit"
                        className="btn primaer"
                        disabled={laeuft}
                    >
                        Als Entwurf speichern
                    </button>{' '}
                    {neu ? null : (
                        <button
                            type="button"
                            className="btn gefahr"
                            disabled={laeuft}
                            onClick={() =>
                                router.delete(adresse, {
                                    ...ablauf,
                                    data: {
                                        schluessel: text(
                                            eintrag[schluesselfeld],
                                        ),
                                    },
                                })
                            }
                        >
                            Zum Löschen vormerken
                        </button>
                    )}
                </div>
            </form>
        </RedaktionSeite>
    );
}

/** Felder eines Eintrags nach dem Importformat; Unterlisten zeigen dieselben Felder nochmals eine Stufe tiefer. */
function Felderblock({
    typ,
    felder,
    werte,
    daten,
    fest,
    aendern,
}: {
    typ: string;
    felder: Felder;
    werte: Werte;
    daten: Eintrag;
    fest?: string;
    aendern: (neu: Eintrag) => void;
}) {
    return Object.entries(felder[typ]).map(([feld, art]) => {
        const name = NAMEN[feld] ?? feld;
        const setzen = (wert: Wert) => aendern({ ...daten, [feld]: wert });
        if (felder[art]) {
            return (
                <Unterliste
                    key={feld}
                    name={name}
                    typ={art}
                    felder={felder}
                    werte={werte}
                    eintraege={(daten[feld] as Eintrag[] | undefined) ?? []}
                    aendern={setzen}
                />
            );
        }
        const wert = daten[feld];
        return (
            <Feld
                key={feld}
                name={name}
                hinweis={
                    art === 'a'
                        ? 'Eine Zeile je Wert'
                        : feld === fest
                          ? 'Der Schlüssel bleibt, weil andere Inhalte darauf verweisen.'
                          : undefined
                }
            >
                {(m) =>
                    werte[feld] ? (
                        <select
                            {...m}
                            value={text(wert)}
                            onChange={(e) => setzen(e.target.value)}
                        >
                            <option value="">Nicht angegeben</option>
                            {Object.entries(werte[feld]).map(([w, t]) => (
                                <option key={w} value={w}>
                                    {t}
                                </option>
                            ))}
                        </select>
                    ) : art === 'a' ? (
                        <textarea
                            {...m}
                            rows={Math.min(
                                8,
                                Math.max(2, (wert as string[])?.length ?? 0),
                            )}
                            value={((wert as string[]) ?? []).join('\n')}
                            onChange={(e) => setzen(e.target.value.split('\n'))}
                        />
                    ) : LANG.includes(feld) ? (
                        <textarea
                            {...m}
                            rows={3}
                            value={text(wert)}
                            onChange={(e) => setzen(e.target.value)}
                        />
                    ) : (
                        <input
                            {...m}
                            type={art === 'i' ? 'number' : 'text'}
                            readOnly={feld === fest}
                            value={text(wert)}
                            onChange={(e) => setzen(e.target.value)}
                        />
                    )
                }
            </Feld>
        );
    });
}

function Unterliste({
    name,
    typ,
    felder,
    werte,
    eintraege,
    aendern,
}: {
    name: string;
    typ: string;
    felder: Felder;
    werte: Werte;
    eintraege: Eintrag[];
    aendern: (neu: Eintrag[]) => void;
}) {
    return (
        <fieldset className="karte">
            <legend>{`${name} (${eintraege.length})`}</legend>
            {eintraege.map((e, i) => (
                <details key={i} open={!Object.keys(e).length}>
                    <summary>{ueberschrift(e) || 'Neuer Eintrag'}</summary>
                    <div className="grid gap-3 py-3 pl-4">
                        <Felderblock
                            typ={typ}
                            felder={felder}
                            werte={werte}
                            daten={e}
                            aendern={(neu) =>
                                aendern(
                                    eintraege.map((x, j) =>
                                        j === i ? neu : x,
                                    ),
                                )
                            }
                        />
                        <div>
                            <button
                                type="button"
                                className="btn klein"
                                aria-label={`${ueberschrift(e) || 'Neuer Eintrag'} entfernen`}
                                onClick={() =>
                                    aendern(eintraege.filter((_, j) => j !== i))
                                }
                            >
                                Entfernen
                            </button>
                        </div>
                    </div>
                </details>
            ))}
            <button
                type="button"
                className="btn klein mt-2"
                onClick={() => aendern([...eintraege, {}])}
            >
                Hinzufügen
            </button>
        </fieldset>
    );
}

function ueberschrift(e: Eintrag): string {
    const [von, nach, fundstelle, titel, stelle] = [
        e.from_node_key,
        e.to_node_key,
        e.citation,
        e.title,
        e.location,
    ].map(text);
    return von || nach
        ? `${von || '?'} → ${nach || '?'}`
        : [fundstelle, titel || stelle].filter(Boolean).join(' – ');
}

function text(wert: Wert): string {
    return typeof wert === 'string' || typeof wert === 'number'
        ? String(wert)
        : '';
}
