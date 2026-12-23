import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Kopf } from '@/components/bausteine';

/** Rahmen der Redaktionsseiten: Rückweg, Titel und Fehler, die zu keinem Feld gehören. */
export function RedaktionSeite({
    titel,
    unter,
    zurueck = { href: '/redaktion', text: 'Redaktion' },
    aktionen,
    children,
}: {
    titel: string;
    unter?: ReactNode;
    zurueck?: { href: string; text: string } | null;
    aktionen?: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="mx-auto max-w-6xl p-6">
            <Head title={titel} />
            {zurueck ? (
                <nav className="small" aria-label="Pfad">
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
        <div className="meldung fehler" role="alert">
            {texte.map((t) => (
                <p key={t}>{t}</p>
            ))}
        </div>
    ) : null;
}
