import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Feld } from '@/components/formular';
import {
    BestaetigungNoetig,
    passkeyAnlegen,
    passkeyAnmelden,
    passkeysMoeglich,
} from '@/lib/passkey';

/** «2026-12-23» als «23.12.2026» */
const datum = (tag: string) => tag.split('-').reverse().join('.');

export type Passkey = {
    id: string;
    label: string;
    created_on: string;
    last_used_on: string | null;
};

const meldung = (fehler: unknown) =>
    fehler instanceof Error ? fehler.message : 'Das hat nicht geklappt.';

/** Anmelden ohne Passwort. Fehlt die Unterstützung im Browser, bleibt die Taste weg. */
export function MitPasskeyAnmelden() {
    const { errors } = usePage<{ errors: { passkey?: string } }>().props;
    const [fehler, setFehler] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    if (!passkeysMoeglich()) {
        return null;
    }
    const anmelden = async () => {
        setFehler('');
        setLaeuft(true);
        try {
            const antwort = await passkeyAnmelden();
            if (antwort === null) {
                setLaeuft(false);
                return;
            }
            router.post(
                '/anmelden/passkey',
                { antwort },
                { onFinish: () => setLaeuft(false) },
            );
        } catch (e) {
            setFehler(meldung(e));
            setLaeuft(false);
        }
    };
    const text = fehler || errors.passkey;
    return (
        <div className="mt-6 grid gap-2">
            <p className="muted">oder ohne Passwort</p>
            <button
                type="button"
                className="btn"
                disabled={laeuft}
                onClick={() => void anmelden()}
            >
                Mit Passkey anmelden
            </button>
            {text ? (
                <p className="fehlertext" role="alert">
                    {text}
                </p>
            ) : null}
        </div>
    );
}

/** Passkeys des eigenen Kontos: anlegen und entfernen. */
export function PasskeyVerwaltung({ passkeys }: { passkeys: Passkey[] }) {
    const { errors } = usePage<{
        errors: { passkey?: string; name?: string };
    }>().props;
    const [name, setName] = useState('');
    const [fehler, setFehler] = useState('');
    const [laeuft, setLaeuft] = useState(false);
    const anlegen = async () => {
        setFehler('');
        setLaeuft(true);
        try {
            const antwort = await passkeyAnlegen();
            if (antwort !== null) {
                router.post(
                    '/konto/passkeys',
                    { antwort, name: name.trim() },
                    { preserveScroll: true, onSuccess: () => setName('') },
                );
            }
        } catch (e) {
            if (e instanceof BestaetigungNoetig) {
                router.get('/konto/passkeys/bestaetigen');
                return;
            }
            setFehler(meldung(e));
        } finally {
            setLaeuft(false);
        }
    };
    return (
        <section className="karte" id="passkeys">
            <h2>Passkeys</h2>
            <p className="muted">
                Mit einem Passkey melden Sie sich ohne Passwort und Code an, zum
                Beispiel mit Fingerabdruck, Gesicht oder PIN des Geräts. Die
                Authenticator-App bleibt als zweiter Weg bestehen.
            </p>
            {passkeys.length ? (
                <ul className="mt-3 grid gap-2">
                    {passkeys.map((p) => (
                        <li
                            key={p.id}
                            className="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span>
                                <strong>{p.label}</strong>{' '}
                                <span className="small muted">
                                    eingerichtet am {datum(p.created_on)},{' '}
                                    {p.last_used_on
                                        ? `zuletzt verwendet am ${datum(p.last_used_on)}`
                                        : 'noch nicht verwendet'}
                                </span>
                            </span>
                            <button
                                type="button"
                                className="btn"
                                aria-label={`Passkey ${p.label} entfernen`}
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            `Passkey «${p.label}» entfernen?`,
                                        )
                                    ) {
                                        router.delete(
                                            `/konto/passkeys/${p.id}`,
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                Entfernen
                            </button>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="mt-3">Noch kein Passkey eingerichtet.</p>
            )}
            {passkeysMoeglich() ? (
                <form
                    className="formular mt-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        void anlegen();
                    }}
                >
                    <Feld
                        name="Bezeichnung"
                        fehler={errors.name}
                        hinweis="Damit Sie das Gerät wiedererkennen, zum Beispiel «Laptop Büro»."
                    >
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                required
                                maxLength={40}
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                            />
                        )}
                    </Feld>
                    <div>
                        <button
                            type="submit"
                            className="btn"
                            disabled={laeuft || name.trim() === ''}
                        >
                            Passkey einrichten
                        </button>
                    </div>
                </form>
            ) : (
                <p className="small muted mt-3">
                    Dieser Browser unterstützt keine Passkeys.
                </p>
            )}
            {fehler || errors.passkey ? (
                <p className="fehlertext" role="alert">
                    {fehler || errors.passkey}
                </p>
            ) : null}
        </section>
    );
}
