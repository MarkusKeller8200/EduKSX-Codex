import { Alert } from '@eduksx/ui';
import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Kopf } from '@/components/bausteine';

/** Rahmen der Redaktionsseiten: Titel, bei Bedarf Rückweg und Fehler, die zu keinem Feld gehören. */
export function RedaktionSeite({
    titel,
    unter,
    zurueck,
    aktionen,
    children,
}: {
    titel: string;
    unter?: ReactNode;
    zurueck?: { href: string; text: string };
    aktionen?: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="stapel">
            <Head title={titel} />
            {zurueck ? (
                <nav className="small" aria-label="Zurück">
                    <Link href={zurueck.href}>← {zurueck.text}</Link>
                </nav>
            ) : null}
            <Kopf titel={titel} unter={unter} aktionen={aktionen} />
            {children}
        </div>
    );
}

/** Meldungen des Servers zu Schritten ohne eigenes Feld. */
export function Fehlermeldung({ felder }: { felder: string[] }) {
    const errors = usePage().props.errors as Record<string, string | string[]>;
    const texte = felder.flatMap((f) => errors[f] ?? []);
    return texte.length ? (
        <Alert variant="destructive" className="mb-4" role="alert">
            {texte.map((t) => (
                <p key={t}>{t}</p>
            ))}
        </Alert>
    ) : null;
}
