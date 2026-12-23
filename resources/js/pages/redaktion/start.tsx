import { Link, useForm } from '@inertiajs/react';
import { Badge, Kennzahl } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { RedaktionSeite } from '@/components/redaktion';

export default function Start({
    gemeinsam,
    teile,
    sammlungen,
    entwuerfe,
    korrekturen,
    fassungen,
    traeger,
}: {
    gemeinsam: boolean;
    teile: Record<string, string>;
    sammlungen: {
        key: string;
        name: string;
        entwuerfe: number;
        eingang: number;
    }[];
    entwuerfe: number;
    korrekturen: number;
    fassungen: number;
    traeger: { key: string; name: string }[];
}) {
    const form = useForm({ traeger: '', website: '' });
    return (
        <RedaktionSeite titel="Redaktion" zurueck={null}>
            {gemeinsam ? (
                <>
                    <div className="grid gap-4 md:grid-cols-3">
                        <Kennzahl
                            href="/redaktion/importe"
                            titel="Import und Freigabe"
                            zahl={entwuerfe}
                            unter="Entwürfe warten auf den Entscheid"
                        />
                        <Kennzahl
                            href="/redaktion/angaben"
                            titel="Prüfung der Angaben"
                            zahl={korrekturen}
                            unter="offene Korrekturen der Verwaltungen"
                        />
                        <Kennzahl
                            href="/redaktion/nachfuehrung"
                            titel="Bundes- und Kantonsrecht"
                            zahl={fassungen}
                            unter="neue Fassungen zur Freigabe"
                        />
                    </div>
                    <section className="karte mt-4">
                        <h2>Gemeinsame Inhalte</h2>
                        <ul>
                            {Object.entries(teile).map(([liste, name]) => (
                                <li key={liste}>
                                    <Link href={`/redaktion/inhalte/${liste}`}>
                                        {name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                </>
            ) : null}
            <section className="karte mt-4">
                <h2>Rechtssammlungen</h2>
                <ul>
                    {sammlungen.map((s) => (
                        <li key={s.key}>
                            <Link href={`/redaktion/sammlungen/${s.key}`}>
                                {s.name}
                            </Link>{' '}
                            {s.entwuerfe ? (
                                <Badge
                                    cls="warnung"
                                    sym="✎"
                                    text={
                                        s.entwuerfe === 1
                                            ? 'ein Entwurf'
                                            : `${s.entwuerfe} Entwürfe`
                                    }
                                />
                            ) : null}{' '}
                            {s.eingang ? (
                                <Link
                                    className="small"
                                    href={`/redaktion/sammlungen/${s.key}/eingang`}
                                >
                                    {`${s.eingang} im Eingangskorb`}
                                </Link>
                            ) : null}
                        </li>
                    ))}
                </ul>
                {gemeinsam ? (
                    <details className="mt-4">
                        <summary>Neue Sammlung anlegen</summary>
                        <form
                            className="formular mt-3"
                            noValidate
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post('/redaktion/sammlungen');
                            }}
                        >
                            <Feld
                                name="Schulträger"
                                fehler={form.errors.traeger}
                            >
                                {(m) => (
                                    <select
                                        {...m}
                                        value={form.data.traeger}
                                        onChange={(e) =>
                                            form.setData(
                                                'traeger',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Bitte wählen</option>
                                        {traeger.map((t) => (
                                            <option key={t.key} value={t.key}>
                                                {t.name}
                                            </option>
                                        ))}
                                    </select>
                                )}
                            </Feld>
                            <Feld
                                name="Website"
                                fehler={form.errors.website}
                                hinweis="Mit https://. Eigenes CSS darf nur Bilder dieser Website laden."
                            >
                                {(m) => (
                                    <input
                                        {...m}
                                        type="url"
                                        value={form.data.website}
                                        onChange={(e) =>
                                            form.setData(
                                                'website',
                                                e.target.value,
                                            )
                                        }
                                    />
                                )}
                            </Feld>
                            <div>
                                <button
                                    type="submit"
                                    className="btn primaer"
                                    disabled={form.processing}
                                >
                                    Sammlung anlegen
                                </button>
                            </div>
                        </form>
                    </details>
                ) : null}
            </section>
        </RedaktionSeite>
    );
}
