import { Alert, Button } from '@eduksx/ui';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, type Ton } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { knopf } from '@/components/knopf';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Kampagne = {
    id: string;
    name: string;
    starts_on: string;
    ends_on: string;
    status: string;
    statustext: string;
    auswahl: string | null;
};
type Traeger = { art: string; bezirk: string };
type Einladung = {
    id: string;
    name: string;
    art: string;
    email: string | null;
    kanal: string;
    status: string;
    statustext: string;
};
type Korrektur = {
    id: string;
    traeger: string;
    bereich: string;
    feld: string;
    alt: string | null;
    neu: string | null;
    status: string;
    statustext: string;
};

const FARBE: Record<string, [Ton, string]> = {
    prepared: ['neutral', '○'],
    sent: ['info', '✉'],
    redeemed: ['info', '✎'],
    confirmed: ['erfolg', '✓'],
    corrected: ['warnung', '!'],
    locked: ['fehler', '✗'],
    expired: ['neutral', '○'],
    revoked: ['neutral', '○'],
};
const datum = (iso: string) => iso.split('-').reverse().join('.');

export default function Angaben({
    kampagnen,
    traeger,
    gewaehlt,
    einladungen,
    korrekturen,
    versand,
    schub,
}: {
    kampagnen: Kampagne[];
    traeger: Traeger[];
    gewaehlt: string | null;
    einladungen: Einladung[];
    korrekturen: Korrektur[];
    versand: boolean;
    schub: number;
}) {
    const [nur, setNur] = useState('');
    const k = kampagnen.find((x) => x.id === gewaehlt);
    const laeuft = k && k.status !== 'closed';
    const anzahl = (...status: string[]) =>
        einladungen.filter((e) => status.includes(e.status)).length;
    const vorbereitet = einladungen.filter((e) => e.status === 'prepared');
    const mails = versand
        ? vorbereitet.filter((e) => e.kanal === 'E-Mail').length
        : 0;
    const briefe = vorbereitet.length - mails;
    const liste = einladungen.filter((e) => !nur || e.status === nur);
    return (
        <RedaktionSeite
            titel="Prüfung der Angaben"
            unter="Jede Schulverwaltung erhält einen einmaligen PIN und bestätigt oder korrigiert die Angaben ihres Schulträgers."
        >
            {kampagnen.length > 1 ? (
                <nav aria-label="Kampagnen">
                    {kampagnen.map((x) => (
                        <Link
                            key={x.id}
                            className={knopf(
                                x.id === gewaehlt ? 'default' : 'outline',
                                'sm',
                                'mr-2',
                            )}
                            aria-current={
                                x.id === gewaehlt ? 'page' : undefined
                            }
                            href={`/redaktion/angaben?kampagne=${x.id}`}
                        >
                            {x.name}
                        </Link>
                    ))}
                </nav>
            ) : null}
            {laeuft ? null : <NeueKampagne traeger={traeger} />}
            {k ? (
                <>
                    <section className="karte">
                        <h2>{k.name}</h2>
                        <p>
                            {`${datum(k.starts_on)} bis ${datum(k.ends_on)}, ${k.statustext}. Auswahl: ${k.auswahl ?? 'alle Schulträger'}. ${einladungen.length} Schulträger, ${anzahl('confirmed')} bestätigt, ${anzahl('corrected')} mit Korrekturen, ${anzahl('sent', 'redeemed')} ausstehend, ${vorbereitet.length} noch nicht eingeladen.`}
                        </p>
                        {versand ? null : (
                            <Alert className="mb-4">
                                Der E-Mail-Versand ist nicht eingerichtet. Alle
                                Einladungen gehen darum als Brief.
                            </Alert>
                        )}
                        <div className="flex flex-wrap gap-2">
                            {laeuft && mails ? (
                                <Button
                                    onClick={() =>
                                        router.post(
                                            `/redaktion/angaben/${k.id}/versand`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {`${Math.min(schub, mails)} E-Mails verschicken`}
                                </Button>
                            ) : null}
                            {laeuft && briefe ? (
                                <Drucken
                                    adresse={`/redaktion/angaben/${k.id}/briefe`}
                                    text={`${Math.min(schub, briefe)} Briefe mit PIN drucken`}
                                    primaer={!mails}
                                />
                            ) : null}
                            <a
                                className={knopf()}
                                href={`/redaktion/angaben/${k.id}/versandliste.csv`}
                            >
                                Versandliste als CSV (ohne PIN)
                            </a>
                            {laeuft ? (
                                <Button
                                    variant="destructive"
                                    onClick={() =>
                                        router.put(
                                            `/redaktion/angaben/${k.id}/abschluss`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Kampagne abschliessen
                                </Button>
                            ) : null}
                        </div>
                    </section>
                    <h2 className="mt-6">
                        {`Korrekturvorschläge (${korrekturen.length})`}
                    </h2>
                    <Fehlermeldung felder={['korrektur']} />
                    {korrekturen.length ? (
                        <Korrekturen korrekturen={korrekturen} />
                    ) : (
                        <p className="muted">
                            Noch keine Korrekturen eingereicht.
                        </p>
                    )}
                    <h2 className="mt-6">Einladungen</h2>
                    <label className="feld grid gap-1">
                        Status
                        <select
                            value={nur}
                            onChange={(e) => setNur(e.target.value)}
                        >
                            <option value="">Alle</option>
                            {[
                                ...new Map(
                                    einladungen.map((e) => [
                                        e.status,
                                        e.statustext,
                                    ]),
                                ),
                            ].map(([w, t]) => (
                                <option key={w} value={w}>
                                    {t}
                                </option>
                            ))}
                        </select>
                    </label>
                    <Tabellenrahmen className="mt-3">
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th>Schulträger</th>
                                    <th>Art</th>
                                    <th>Funktionsadresse</th>
                                    <th>Versand</th>
                                    <th>Status</th>
                                    <th>
                                        <span className="sr-only">
                                            Aktionen
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {liste.map((e) => (
                                    <tr key={e.id}>
                                        <td>{e.name}</td>
                                        <td>{e.art}</td>
                                        <td>{e.email ?? 'fehlt'}</td>
                                        <td>{e.kanal}</td>
                                        <td>
                                            <Badge
                                                cls={FARBE[e.status][0]}
                                                sym={FARBE[e.status][1]}
                                                text={e.statustext}
                                            />
                                        </td>
                                        <td>
                                            {laeuft ? (
                                                <Drucken
                                                    adresse={`/redaktion/angaben/${k.id}/einladungen/${e.id}/pin`}
                                                    text="Neuer PIN"
                                                    name={`Neuer PIN für ${e.name}`}
                                                    klein
                                                />
                                            ) : null}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </>
            ) : null}
        </RedaktionSeite>
    );
}

/** Öffnet die Druckseite in einem neuen Fenster. Die PIN stehen nur in dieser einen Antwort. */
function Drucken({
    adresse,
    text,
    name,
    primaer,
    klein,
}: {
    adresse: string;
    text: string;
    name?: string;
    primaer?: boolean;
    klein?: boolean;
}) {
    const { csrf } = usePage<{ csrf: string }>().props;
    return (
        <form method="post" action={adresse} target="_blank">
            <input type="hidden" name="_token" value={csrf} />
            <Button
                type="submit"
                aria-label={name}
                variant={primaer ? 'default' : 'outline'}
                size={klein ? 'sm' : 'default'}
            >
                {text}
            </Button>
        </form>
    );
}

/** Mehrfachauswahl mit Anzahl je Wert */
function Auswahl({
    titel,
    werte,
    gewaehlt,
    onWahl,
}: {
    titel: string;
    werte: string[];
    gewaehlt: string[];
    onWahl: (werte: string[]) => void;
}) {
    const zahl = Map.groupBy(werte, (w) => w);
    return (
        <fieldset>
            <legend>{titel}</legend>
            <div className="flex flex-wrap gap-x-4 gap-y-1">
                {[...zahl.keys()]
                    .sort((a, b) => a.localeCompare(b, 'de-CH'))
                    .map((w) => (
                        <label key={w} className="haken">
                            <input
                                type="checkbox"
                                checked={gewaehlt.includes(w)}
                                onChange={(e) =>
                                    onWahl(
                                        e.target.checked
                                            ? [...gewaehlt, w]
                                            : gewaehlt.filter((x) => x !== w),
                                    )
                                }
                            />
                            {`${w} (${zahl.get(w)?.length})`}
                        </label>
                    ))}
            </div>
        </fieldset>
    );
}

function NeueKampagne({ traeger }: { traeger: Traeger[] }) {
    const heute = new Date();
    const spaeter = new Date(heute.getTime() + 42 * 86400000);
    const form = useForm({
        name: 'Angaben prüfen',
        starts_on: heute.toISOString().slice(0, 10),
        ends_on: spaeter.toISOString().slice(0, 10),
        arten: [] as string[],
        bezirke: [] as string[],
    });
    const { arten, bezirke } = form.data;
    const passt = (liste: string[], wert: string) =>
        !liste.length || liste.includes(wert);
    const anzahl = traeger.filter(
        (t) => passt(arten, t.art) && passt(bezirke, t.bezirk),
    ).length;
    return (
        <section className="karte">
            <h2>Neue Kampagne</h2>
            <p>
                Beim Anlegen entsteht je Schulträger eine Einladung. Verschickt
                wird erst, wenn Sie das auslösen.
            </p>
            <form
                className="formular"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/redaktion/angaben');
                }}
            >
                <Feld name="Name" fehler={form.errors.name}>
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <div className="zeile">
                    <Feld name="Beginn" fehler={form.errors.starts_on}>
                        {(m) => (
                            <input
                                {...m}
                                type="date"
                                value={form.data.starts_on}
                                onChange={(e) =>
                                    form.setData('starts_on', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <Feld
                        name="Ende"
                        fehler={form.errors.ends_on}
                        hinweis="Danach gelten offene PIN nicht mehr."
                    >
                        {(m) => (
                            <input
                                {...m}
                                type="date"
                                value={form.data.ends_on}
                                onChange={(e) =>
                                    form.setData('ends_on', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                </div>
                <Auswahl
                    titel="Gemeindeart"
                    werte={traeger.map((t) => t.art)}
                    gewaehlt={arten}
                    onWahl={(w) => form.setData('arten', w)}
                />
                <p className="small muted">
                    EG Einheitsgemeinde, SG Schulgemeinde, KSG
                    Kreisschulgemeinde; P Primarstufe, S Sekundarstufe, V ganze
                    Volksschule
                </p>
                <Auswahl
                    titel="Bezirk"
                    werte={traeger.map((t) => t.bezirk)}
                    gewaehlt={bezirke}
                    onWahl={(w) => form.setData('bezirke', w)}
                />
                <p aria-live="polite">
                    {`${anzahl} von ${traeger.length} Schulträgern. Ohne Auswahl gehen die Einladungen an alle.`}
                </p>
                <Fehlermeldung felder={['arten', 'bezirke']} />
                <div>
                    <Button
                        type="submit"

                        disabled={form.processing || !anzahl}
                    >
                        Kampagne anlegen
                    </Button>
                </div>
            </form>
        </section>
    );
}

function Korrekturen({ korrekturen }: { korrekturen: Korrektur[] }) {
    const entscheiden = (id: string, uebernehmen: boolean) =>
        router.put(
            `/redaktion/angaben/korrekturen/${id}`,
            { uebernehmen },
            { preserveScroll: true },
        );
    return (
        <Tabellenrahmen>
            <table className="kompakt">
                <thead>
                    <tr>
                        <th>Schulträger</th>
                        <th>Bereich</th>
                        <th>Feld</th>
                        <th>Bisher</th>
                        <th>Neu</th>
                        <th>Entscheid</th>
                    </tr>
                </thead>
                <tbody>
                    {korrekturen.map((c) => (
                        <tr key={c.id}>
                            <td>{c.traeger}</td>
                            <td>{c.bereich}</td>
                            <td>{c.feld}</td>
                            <td>{c.alt ?? '–'}</td>
                            <td>{c.neu ?? '–'}</td>
                            <td>
                                {c.status === 'proposed' ? (
                                    <div className="flex gap-1">
                                        <Button
                                            size="sm"
                                            aria-label={`${c.traeger}, ${c.feld}: übernehmen`}
                                            onClick={() =>
                                                entscheiden(c.id, true)
                                            }
                                        >
                                            Übernehmen
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`${c.traeger}, ${c.feld}: ablehnen`}
                                            onClick={() =>
                                                entscheiden(c.id, false)
                                            }
                                        >
                                            Ablehnen
                                        </Button>
                                    </div>
                                ) : (
                                    <Badge
                                        cls={
                                            c.status === 'accepted'
                                                ? 'erfolg'
                                                : 'neutral'
                                        }
                                        sym={
                                            c.status === 'accepted' ? '✓' : '✗'
                                        }
                                        text={c.statustext}
                                    />
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}
