import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';

export default function PasswortVergessen() {
    const form = useForm({ email: '' });
    return (
        <div className="schmal">
            <Head title="Passwort vergessen" />
            <h1>Passwort vergessen</h1>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/passwort-vergessen');
                }}
            >
                <Feld name="E-Mail" fehler={form.errors.email}>
                    {(m) => (
                        <input
                            {...m}
                            type="email"
                            autoComplete="username"
                            required
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing}
                >
                    Link anfordern
                </button>
                <Link href="/anmelden">Zurück zur Anmeldung</Link>
            </form>
        </div>
    );
}
