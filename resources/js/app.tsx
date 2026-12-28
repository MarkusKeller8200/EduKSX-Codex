import { createInertiaApp } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

const appName = import.meta.env.VITE_APP_NAME || 'EduKSX-Codex';

const pages = import.meta.glob('./pages/**/*.tsx');

/** Nonce der Content Security Policy, steht am ersten Skript der Seite. */
function cspNonce(): string | undefined {
    return (
        document.querySelector<HTMLScriptElement>('script[nonce]')?.nonce ||
        undefined
    );
}

function lesbar(teil: string): string {
    try {
        return decodeURIComponent(teil);
    } catch {
        return teil;
    }
}

// Adressen des Prototyps (#/org/…) weiterleiten: gleiche Pfade, nur ohne #. Über den Verlauf, weil der Browser dort nur
// Adressen der eigenen Website annimmt (#59).
const alt = /^#[\\/]+(\w.*)$/.exec(window.location.hash);
if (alt) {
    const teile = alt[1]
        .replace(/^eltern(?=\/|$)/, 'wegweiser')
        .split('/')
        .map((teil) => encodeURIComponent(lesbar(teil)));
    window.history.replaceState(null, '', `/${teile.join('/')}`);
    window.location.reload();
} else {
    // Nicht starten, solange neu geladen wird: Inertia schreibt selbst in den Verlauf
    void createInertiaApp({
        resolve: async (name: string) => {
            const loader = pages[`./pages/${name}.tsx`];
            if (!loader) {
                throw new Error(`Seite fehlt: ${name}`);
            }
            const module = (await loader()) as { default?: unknown };

            return (module.default ?? module) as never;
        },
        title: (title) => (title ? `${title} – ${appName}` : appName),
        layout: () => AppLayout,
        strictMode: true,
        nonce: cspNonce(),
        progress: { color: '#007EBB' },
    });
}
