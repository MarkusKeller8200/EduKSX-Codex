import { Link, usePage } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import Titel from '@/components/titel';

/** Kein Zugriff, nicht gefunden, zu viele Anfragen */
export default function Fehler({
    status,
    titel,
    text,
    nummer,
}: {
    status: number;
    titel: string;
    text: string;
    nummer: string;
}) {
    const { auth } = usePage().props;
    return (
        <>
            <Titel>{titel}</Titel>
            <Kopf titel={titel} unter={text} />
            <p className="flex flex-wrap gap-2">
                <Link className="btn primaer" href="/">
                    Zur Startseite
                </Link>
                <Link className="btn" href="/suche">
                    Suchen
                </Link>
                {status === 403 && auth.user ? (
                    <Link className="btn" href="/konto">
                        Mein Konto
                    </Link>
                ) : null}
            </p>
            <p className="small muted mt-6">
                {`Fehler ${status}, Fehlernummer `}
                <code className="break-all">{nummer}</code>. Bitte bei einer
                Rückfrage angeben.
            </p>
        </>
    );
}
