import { Alert, Button } from '@eduksx/ui';
import { router, useForm } from '@inertiajs/react';
import { useDeferredValue, useState } from 'react';
import { Badge } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { KnopfMitRueckfrage } from '@/components/knopf';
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
    texterkennung: boolean;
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
    const auslesen = (texterkennung: boolean) =>
        router.post(
            adresse,
            { texterkennung },
            {
                onSuccess: (seite) =>
                    form.setData('text', String(seite.props.text)),
            },
        );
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
                    <KnopfMitRueckfrage
                        frage={p.stand === 'entwurf' ? 'Neu auslesen?' : null}
                        erklaerung="Ihre Korrekturen am Entwurf gehen verloren."
                        ja="Neu auslesen"
                        onJa={() => auslesen(false)}
                    >
                        Neu aus PDF auslesen
                    </KnopfMitRueckfrage>{' '}
                    {p.texterkennung ? (
                        <KnopfMitRueckfrage
                            frage="Mit Texterkennung neu lesen?"
                            erklaerung="Nur nötig, wenn im Text Ziffern oder Zeichen fehlen. Dauert bis 90 Sekunden; Ihre Korrekturen am Entwurf gehen verloren."
                            ja="Neu lesen"
                            onJa={() => auslesen(true)}
                        >
                            Mit Texterkennung lesen
                        </KnopfMitRueckfrage>
                    ) : null}{' '}
                    {p.stand === 'ohne' ? null : (
                        <KnopfMitRueckfrage
                            variant="destructive"
                            frage={
                                p.stand === 'entwurf'
                                    ? 'Diesen Entwurf verwerfen?'
                                    : 'Den Text zurückziehen?'
                            }
                            erklaerung={
                                p.stand === 'entwurf'
                                    ? undefined
                                    : 'Das PDF bleibt öffentlich.'
                            }
                            ja={
                                p.stand === 'entwurf'
                                    ? 'Verwerfen'
                                    : 'Zurückziehen'
                            }
                            onJa={() => router.delete(adresse)}
                        >
                            {p.stand === 'entwurf'
                                ? 'Entwurf verwerfen'
                                : 'Text zurückziehen'}
                        </KnopfMitRueckfrage>
                    )}
                </>
            }
        >
            <Fehlermeldung felder={['text']} />
            <Alert className="mb-4">
                Massgebend bleibt das PDF. Bitte Titel, Nummern der Artikel und
                Absätze sowie Tabellen vergleichen. Titel beginnen mit «##»,
                Artikel mit «###», Aufzählungen mit «-», Tabellenzeilen mit «|».
                Zwischen zwei Absätzen steht eine Leerzeile.
            </Alert>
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
                            <Button
                                key={a}
                                variant="outline"
                                size="sm"
                                aria-pressed={ansicht === a}
                                onClick={() => setAnsicht(a)}
                            >
                                {a === 'text' ? 'Bearbeiten' : 'Vorschau'}
                            </Button>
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
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={form.processing || !form.data.text.trim()}
                        >
                            Als Entwurf speichern
                        </Button>
                        <Button
                            disabled={form.processing || !form.data.text.trim()}
                            onClick={() => senden(true)}
                        >
                            Geprüft, freigeben
                        </Button>
                    </div>
                </form>
            </div>
        </RedaktionSeite>
    );
}
