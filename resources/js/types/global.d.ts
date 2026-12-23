import type { Bereich } from '@/lib/bestand';

export type Auth = {
    user: { id: string; name: string; email: string; role: string } | null;
    can: { edit: boolean; editShared: boolean; administration: boolean };
    /** Zugeteilte Organisationen; leer bei Redaktion der ganzen Sammlung. */
    publishers: string[];
};

export type AppVersion = {
    version: string;
    build: string | null;
    build_date: string | null;
    prototype: boolean;
    stufe: string;
    label: string;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            stand: string;
            auth: Auth;
            appVersion: AppVersion;
            links: {
                quellcode: string;
                repository: string;
                pages: string;
                support: string;
                datenlizenz: { name: string; url: string; attribution: string };
            };
            /** «Fragen (KI)» ist eingeschaltet. */
            ki: boolean;
            karte: { kacheln: string };
            flash: { status: string | null };
            /** Bereiche der Daten, welche die Seite braucht. */
            bereiche?: Bereich[];
        };
    }
}
