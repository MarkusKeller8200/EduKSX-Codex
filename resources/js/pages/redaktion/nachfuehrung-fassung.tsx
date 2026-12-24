import { Alert, Button } from '@eduksx/ui';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { KnopfMitRueckfrage } from '@/components/knopf';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import Textkoerper from '@/components/textkoerper';
import type { Textdaten } from '@/lib/textfassung';
import { type NeueFassung, umfang } from './nachfuehrung';

/** Eine neue Fassung prüfen: Änderungen gegenüber der geltenden, Original daneben öffnen, freigeben oder ablehnen */
export default function Fassung({
    fassung,
    text,
    davor,
    ausgelesen,
}: {
    fassung: NeueFassung;
    text: Textdaten | null;
    davor: string | null;
    ausgelesen: boolean;
}) {
    const [nur, setNur] = useState(davor !== null);
    const [mitText, setMitText] = useState(false);
    const [laeuft, setLaeuft] = useState(false);
    const adresse = `/redaktion/nachfuehrung/${fassung.id}`;
    const optionen = {
        onStart: () => setLaeuft(true),
        onFinish: () => setLaeuft(false),
    };
    return (
        <RedaktionSeite
            titel={`${fassung.titel}, ${fassung.fassung}`}
            unter={`${fassung.fundstelle}, gilt ab ${fassung.ab}`}
            zurueck={{
                href: '/redaktion/nachfuehrung',
                text: 'Bundes- und Kantonsrecht',
            }}
        >
            <Fehlermeldung felder={['fassung']} />
            <section className="karte">
                <p>
                    {davor
                        ? `Gegenüber ${davor}: ${umfang(fassung.unterschied)}. `
                        : ''}
                    <a href={fassung.original} target="_blank" rel="noopener">
                        Amtliche Fassung öffnen ↗
                    </a>
                </p>
                {ausgelesen ? (
                    <label className="haken my-3">
                        <input
                            type="checkbox"
                            checked={mitText}
                            onChange={(e) => setMitText(e.target.checked)}
                        />
                        Der ausgelesene Text stimmt mit dem Original überein und
                        wird übernommen
                    </label>
                ) : null}
                {text ? null : (
                    <Alert className="mb-4">
                        Zu dieser Fassung liegt kein Text vor. Freigegeben wird
                        nur der Eintrag mit dem Link zum Original.
                    </Alert>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button
                        disabled={laeuft}
                        onClick={() =>
                            router.put(adresse, { text: mitText }, optionen)
                        }
                    >
                        {ausgelesen && !mitText
                            ? 'Ohne Text freigeben'
                            : 'Freigeben'}
                    </Button>
                    <KnopfMitRueckfrage
                        variant="destructive"
                        disabled={laeuft}
                        frage="Diese Fassung ablehnen?"
                        erklaerung="Sie wird nicht mehr vorgeschlagen."
                        ja="Ablehnen"
                        onJa={() => router.delete(adresse, optionen)}
                    >
                        Ablehnen
                    </KnopfMitRueckfrage>
                </div>
            </section>
            {text ? (
                <section className="karte">
                    {davor ? (
                        <label className="haken">
                            <input
                                type="checkbox"
                                checked={nur}
                                onChange={(e) => setNur(e.target.checked)}
                            />
                            Nur Änderungen zeigen
                        </label>
                    ) : null}
                    <Textkoerper
                        daten={text}
                        markieren={davor !== null}
                        nur={nur && davor !== null}
                    />
                </section>
            ) : null}
        </RedaktionSeite>
    );
}
