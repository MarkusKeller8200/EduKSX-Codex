import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { MitPasskeyAnmelden } from '@/components/passkeys';

export default function Anmelden({
    passwortVergessen,
}: {
    passwortVergessen: boolean;
}) {
    const form = useForm({ email: '', password: '' });
    return (
        <div className="schmal">
            <Head title="Anmelden" />
            <h1>Anmelden</h1>
            <p className="muted">
                Lesen geht ohne Konto. Ein Konto brauchen nur die Redaktion und
                die Administration.
            </p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/anmelden', {
                        onFinish: () => form.reset('password'),
                    });
                }}
            >
                <Feld name="E-Mail" fehler={form.errors.email}>
                    {(m) => (
                        <input
                            {...m}
                            type="email"
                            autoComplete="username"
                            required
                            autoFocus
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <Feld name="Passwort" fehler={form.errors.password}>
                    {(m) => (
                        <input
                            {...m}
                            type="password"
                            autoComplete="current-password"
                            required
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing}
                >
                    Anmelden
                </button>
                {passwortVergessen ? (
                    <Link href="/passwort-vergessen">Passwort vergessen?</Link>
                ) : (
                    <p className="small muted">
                        Passwort vergessen? Die Administration stellt einen
                        neuen Link aus.
                    </p>
                )}
            </form>
            <MitPasskeyAnmelden />
        </div>
    );
}
