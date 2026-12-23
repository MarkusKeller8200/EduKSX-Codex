import { Head } from '@inertiajs/react';
import { Kennzahl, Kopf } from '@/components/bausteine';

export default function Administration({
    zahlen,
    mail,
}: {
    zahlen: {
        konten: number;
        ohneZweitenFaktor: number;
        dienstkonten: number;
    };
    mail: boolean;
}) {
    return (
        <div className="mx-auto max-w-6xl p-6">
            <Head title="Administration" />
            <Kopf titel="Administration" />
            {mail ? null : (
                <p className="meldung info">
                    Der E-Mail-Versand ist nicht eingerichtet. Links für neue
                    Konten und neue Passwörter erscheinen darum hier, zum
                    persönlichen Weitergeben.
                </p>
            )}
            <div className="grid gap-4 md:grid-cols-3">
                <Kennzahl
                    href="/admin/konten"
                    titel="Konten"
                    zahl={zahlen.konten}
                    unter={
                        zahlen.ohneZweitenFaktor
                            ? `${zahlen.ohneZweitenFaktor} noch ohne zweiten Faktor`
                            : 'aktiv'
                    }
                />
                <Kennzahl
                    href="/admin/dienstkonten"
                    titel="Dienstkonten"
                    zahl={zahlen.dienstkonten}
                    unter="Zugänge für die Schnittstelle"
                />
                <Kennzahl
                    href="/admin/protokoll"
                    titel="Protokoll"
                    zahl="→"
                    unter="Sicherheit und Änderungen an Inhalten"
                />
            </div>
        </div>
    );
}
