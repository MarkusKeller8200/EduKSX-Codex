import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';

/** Zweiter Schritt der Anmeldung */
export default function Code({ konto }: { konto: string }) {
    const form = useForm({ code: '' });
    return (
        <div className="schmal">
            <Head title="Code eingeben" />
            <h1>Code eingeben</h1>
            <p className="muted">{`Anmeldung als ${konto}`}</p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/anmelden/code', {
                        onError: () => form.reset('code'),
                    });
                }}
            >
                <Feld
                    name="Code"
                    fehler={form.errors.code}
                    hinweis="Aus der Authenticator-App oder ein Wiederherstellungscode"
                >
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            autoComplete="one-time-code"
                            required
                            autoFocus
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData('code', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing}
                >
                    Weiter
                </button>
                <Link href="/anmelden">Mit einem anderen Konto anmelden</Link>
            </form>
        </div>
    );
}
