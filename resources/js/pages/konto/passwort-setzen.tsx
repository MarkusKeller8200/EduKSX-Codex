import { Head, useForm } from '@inertiajs/react';
import NeuesPasswort from '@/components/neues-passwort';

export default function PasswortSetzen({
    token,
    email,
    einladung,
}: {
    token: string;
    email: string;
    einladung: boolean;
}) {
    const form = useForm({
        token,
        email,
        einladung,
        password: '',
        password_confirmation: '',
    });
    return (
        <div className="schmal">
            <Head title="Passwort setzen" />
            <h1>Passwort setzen</h1>
            <p className="muted">{`Konto ${email}`}</p>
            <form
                className="formular mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/passwort-setzen', {
                        onError: () =>
                            form.reset('password', 'password_confirmation'),
                    });
                }}
            >
                <NeuesPasswort
                    werte={form.data}
                    fehler={form.errors}
                    setzen={(name, wert) => form.setData(name, wert)}
                />
                {form.errors.email ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.email}
                    </p>
                ) : null}
                <button
                    type="submit"
                    className="btn primaer"
                    disabled={form.processing}
                >
                    Speichern
                </button>
            </form>
        </div>
    );
}
