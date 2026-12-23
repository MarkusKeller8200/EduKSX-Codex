import { router, useForm } from '@inertiajs/react';
import { useDeferredValue, useState } from 'react';
import { Badge } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import Textkoerper from '@/components/textkoerper';

const STAND = {
    ohne: ['neutral', '○', 'noch kein Text'],
    entwurf: ['warnung', '✎', 'Entwurf, nicht öffentlich'],
    erstellt: ['erfolg', '✓', 'freigegeben, aus dem PDF erstellt'],
    geliefert: ['erfolg', '✓', 'freigegeben, von der Gemeinde geliefert'],
} as const;

/** PDF und ausgelesener Text nebeneinander: vergleichen, korrigieren, freigeben. */
export default function TextPruefen(p: {
    sammlung: string;
    erlass: { id: string; title: string };
    fassung: { id: string; label: string; status: string };
    text: string;
    stand: keyof typeof STAND;
    rahmen: string;
    original: string | null;
}) {
    const zurueck = `/redaktion/sammlungen/${p.sammlung}`;
    const adresse = `${zurueck}/erlasse/${p.erlass.id}/fassungen/${p.fassung.id}/text`;
    const [ansicht, setAnsicht] = useState<'text' | 'vorschau'>('text');
    const form = useForm({ text: p.text });
    const anzeige = useDeferredValue(form.data.text);
    const [cls, sym, name] = STAND[p.stand];
    const senden = (freigeben: boolean) => {
        form.transform((d) => ({ ...d, freigeben }));
        form.put(adresse, { preserveScroll: true });
    };
    return (
        <RedaktionSeite
            titel={`Text prüfen: ${p.erlass.title}`}
            unter={
                <>
                    {p.fassung.label} <Badge cls={cls} sym={sym} text={name} />
                </>
            }
            zurueck={{ href: zurueck, text: 'Sammlung' }}
            aktionen={
                <>
                    <button
                        type="button"
                        className="btn"
                        onClick={() => {
                            if (
                                p.stand !== 'entwurf' ||
                                window.confirm(
                                    'Neu auslesen? Ihre Korrekturen am Entwurf gehen verloren.',
                                )
                            ) {
                                router.post(
                                    adresse,
                                    {},
                                    {
                                        onSuccess: (seite) =>
                                            form.setData(
                                                'text',
                                                String(seite.props.text),
                                            ),
                                    },
                                );
                            }
                        }}
                    >
                        Neu aus PDF auslesen
                    </button>{' '}
                    {p.stand === 'ohne' ? null : (
                        <button
                            type="button"
                            className="btn gefahr"
                            onClick={() => {
                                if (
                                    window.confirm(
                                        p.stand === 'entwurf'
                                            ? 'Diesen Entwurf verwerfen?'
                                            : 'Den Text zurückziehen? Das PDF bleibt öffentlich.',
                                    )
                                ) {
                                    router.delete(adresse);
                                }
                            }}
                        >
                            {p.stand === 'entwurf'
                                ? 'Entwurf verwerfen'
                                : 'Text zurückziehen'}
                        </button>
                    )}
                </>
            }
        >
            <Fehlermeldung felder={['text']} />
            <p className="meldung info">
                Massgebend bleibt das PDF. Bitte Titel, Nummern der Artikel und
                Absätze sowie Tabellen vergleichen. Titel beginnen mit «##»,
                Artikel mit «###», Aufzählungen mit «-». Zwischen zwei Absätzen
                steht eine Leerzeile.
            </p>
            <div className="mt-4 grid gap-4 lg:grid-cols-2">
                <iframe
                    src={p.rahmen}
                    title={`PDF ${p.erlass.title}`}
                    className="h-[75vh] w-full rounded border"
                />
                <form
                    className="grid content-start gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        senden(false);
                    }}
                >
                    <div className="flex gap-2">
                        {(['text', 'vorschau'] as const).map((a) => (
                            <button
                                key={a}
                                type="button"
                                className={`btn klein ${ansicht === a ? 'primaer' : ''}`}
                                aria-pressed={ansicht === a}
                                onClick={() => setAnsicht(a)}
                            >
                                {a === 'text' ? 'Bearbeiten' : 'Vorschau'}
                            </button>
                        ))}
                    </div>
                    {ansicht === 'text' ? (
                        <Feld name="Text" fehler={form.errors.text}>
                            {(m) => (
                                <textarea
                                    {...m}
                                    className="h-[60vh] font-mono"
                                    value={form.data.text}
                                    onChange={(e) =>
                                        form.setData('text', e.target.value)
                                    }
                                />
                            )}
                        </Feld>
                    ) : (
                        <div className="h-[64vh] overflow-auto rounded border p-4">
                            <Textkoerper
                                daten={{ text: anzeige, delta: null }}
                                markieren={false}
                                nur={false}
                            />
                        </div>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="submit"
                            className="btn"
                            disabled={form.processing || !form.data.text.trim()}
                        >
                            Als Entwurf speichern
                        </button>
                        <button
                            type="button"
                            className="btn primaer"
                            disabled={form.processing || !form.data.text.trim()}
                            onClick={() => senden(true)}
                        >
                            Geprüft, freigeben
                        </button>
                    </div>
                </form>
            </div>
        </RedaktionSeite>
    );
}
