import { Button } from '@eduksx/ui';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Badge, Fakten, Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { knopf } from '@/components/knopf';
import NeuesPasswort from '@/components/neues-passwort';
import { type Passkey, PasskeyVerwaltung } from '@/components/passkeys';

export default function Konto({
    konto,
    passkeys,
    sammlungen,
    ki,
}: {
    konto: { name: string; email: string; rolle: string; zweiFaktor: boolean };
    /** null: zuerst den zweiten Faktor einrichten */
    passkeys: Passkey[] | null;
    sammlungen: string[];
    /** hinterlegter Zugang zu einem KI-Anbieter */
    ki: { name: string; ende: string } | null;
}) {
    const name = useForm({ name: konto.name });
    const passwort = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    return (
        <div className="stapel">
            <Head title="Konto" />
            <Kopf
                titel="Konto"
                aktionen={
                    <Link
                        href="/abmelden"
                        method="post"
                        as="button"
                        className={knopf()}
                    >
                        Abmelden
                    </Link>
                }
            />
            <section className="karte">
                <Fakten
                    paare={[
                        ['E-Mail', konto.email],
                        ['Rolle', konto.rolle],
                        [
                            'Zweiter Faktor',
                            <>
                                {konto.zweiFaktor ? (
                                    <Badge
                                        cls="erfolg"
                                        sym="✓"
                                        text="eingerichtet"
                                    />
                                ) : (
                                    <Badge
                                        cls="warnung"
                                        sym="!"
                                        text="nicht eingerichtet"
                                    />
                                )}{' '}
                                <Link href="/konto/zwei-faktor">
                                    {konto.zweiFaktor
                                        ? 'verwalten'
                                        : 'einrichten'}
                                </Link>
                            </>,
                        ],
                        ...(sammlungen.length
                            ? [
                                  [
                                      'Zugeteilte Sammlungen',
                                      sammlungen.join(', '),
                                  ] as [string, string],
                              ]
                            : []),
                    ]}
                />
            </section>
            {passkeys ? <PasskeyVerwaltung passkeys={passkeys} /> : null}
            <section className="karte">
                <h2>Name</h2>
                <form
                    className="formular"
                    onSubmit={(e) => {
                        e.preventDefault();
                        name.put('/konto', { preserveScroll: true });
                    }}
                >
                    <Feld name="Name" fehler={name.errors.name}>
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                autoComplete="name"
                                value={name.data.name}
                                onChange={(e) =>
                                    name.setData('name', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <div>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={name.processing}
                        >
                            Speichern
                        </Button>
                    </div>
                </form>
            </section>
            <section className="karte">
                <h2>Passwort ändern</h2>
                <form
                    className="formular"
                    onSubmit={(e) => {
                        e.preventDefault();
                        passwort.put('/konto/passwort', {
                            preserveScroll: true,
                            onFinish: () => passwort.reset(),
                        });
                    }}
                >
                    <Feld
                        name="Aktuelles Passwort"
                        fehler={passwort.errors.current_password}
                    >
                        {(m) => (
                            <input
                                {...m}
                                type="password"
                                autoComplete="current-password"
                                value={passwort.data.current_password}
                                onChange={(e) =>
                                    passwort.setData(
                                        'current_password',
                                        e.target.value,
                                    )
                                }
                            />
                        )}
                    </Feld>
                    <NeuesPasswort
                        werte={passwort.data}
                        fehler={passwort.errors}
                        setzen={(feld, wert) => passwort.setData(feld, wert)}
                    />
                    <div>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={passwort.processing}
                        >
                            Passwort ändern
                        </Button>
                    </div>
                </form>
            </section>
            {ki ? (
                <section className="karte">
                    <h2>Schlüssel für «Fragen (KI)»</h2>
                    <p>
                        {`${ki.name}, endet auf ${ki.ende}. Er ist verschlüsselt gespeichert und bleibt es, bis Sie ihn entfernen.`}
                    </p>
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.delete('/ki/schluessel', {
                                preserveScroll: true,
                            })
                        }
                    >
                        Schlüssel entfernen
                    </Button>
                </section>
            ) : null}
            <section className="karte">
                <h2>Meine Daten</h2>
                <p>
                    Alles, was Codex zu Ihrem Konto gespeichert hat, als
                    JSON-Datei. Passwort und Schlüssel sind nicht enthalten.
                </p>
                <a className={knopf()} href="/konto/meine-daten" download>
                    Herunterladen
                </a>
            </section>
        </div>
    );
}
