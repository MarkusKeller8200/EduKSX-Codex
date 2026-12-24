import { Alert, Button } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Feld } from '@/components/formular';
import { knopf } from '@/components/knopf';
import QrCode from '@/components/qr-code';

export default function ZweiFaktor({
    eingerichtet,
    pflicht,
    schluessel,
    uri,
    codes,
    verbleibend,
}: {
    eingerichtet: boolean;
    pflicht: boolean;
    schluessel: string | null;
    uri: string | null;
    codes: string[] | null;
    verbleibend: number;
}) {
    const form = useForm({ code: '' });
    return (
        <div className="stapel">
            <Head title="Zweiter Faktor" />
            <h1>Zweiter Faktor</h1>
            {codes ? (
                <Alert variant="warning" className="mb-4">
                    <h2>Wiederherstellungscodes</h2>
                    <p>
                        Jetzt ausdrucken oder im Passwort-Manager ablegen. Jeder
                        Code gilt einmal, falls das Handy fehlt. Sie werden nur
                        dieses eine Mal gezeigt.
                    </p>
                    <ul className="grid grid-cols-2 gap-1">
                        {codes.map((c) => (
                            <li key={c}>
                                <code>{c}</code>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-3">
                        <Link className={knopf('default')} href="/redaktion">
                            Weiter zur Redaktion
                        </Link>
                    </p>
                </Alert>
            ) : null}
            {eingerichtet ? (
                <p>{`Der zweite Faktor ist eingerichtet. Noch ${verbleibend} Wiederherstellungscodes sind gültig.`}</p>
            ) : (
                <>
                    <p>
                        {pflicht
                            ? 'Redaktion und Administration brauchen einen zweiten Faktor. '
                            : ''}
                        Mit einer Authenticator-App, zum Beispiel Microsoft
                        Authenticator, Google Authenticator oder einem
                        Passwort-Manager, diesen Code scannen:
                    </p>
                    {uri ? (
                        <QrCode
                            value={uri}
                            label="QR-Code für die Authenticator-App"
                        />
                    ) : null}
                    <p>
                        Oder den Schlüssel von Hand eingeben:{' '}
                        <code>{schluessel}</code>
                    </p>
                </>
            )}
            <form
                className="formular karte mt-4"
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(
                        eingerichtet
                            ? '/konto/zwei-faktor/codes'
                            : '/konto/zwei-faktor',
                        { onFinish: () => form.reset('code') },
                    );
                }}
            >
                <Feld
                    name={
                        eingerichtet
                            ? 'Neue Wiederherstellungscodes: aktueller Code aus der App'
                            : 'Code aus der App'
                    }
                    fehler={form.errors.code}
                >
                    {(m) => (
                        <input
                            {...m}
                            type="text"
                            autoComplete="one-time-code"
                            required
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData('code', e.target.value)
                            }
                        />
                    )}
                </Feld>
                <div>
                    <Button
                        type="submit"
                        variant={eingerichtet ? 'outline' : 'default'}
                        disabled={form.processing}
                    >
                        {eingerichtet ? 'Neue Codes erzeugen' : 'Einrichten'}
                    </Button>
                </div>
            </form>
        </div>
    );
}
