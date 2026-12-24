import { router } from '@inertiajs/react';
import type { MouseEvent, ReactNode } from 'react';

/** Adressen ausserhalb der Oberfläche: Der Browser öffnet sie selbst. */
const AUSSERHALB = /^\/(api|demo|embed|vorschau)\//;

/**
 * Bausteine aus @eduksx/ui zeichnen gewöhnliche Links. In diesem Rahmen wechselt ein Klick die Seite ohne Neuladen;
 * neue Tabs, Downloads, fremde Adressen und alle Links im Inhalt bleiben, wie sie sind.
 */
export default function InterneLinks({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    const klick = (e: MouseEvent<HTMLDivElement>) => {
        const a = e.target instanceof Element ? e.target.closest('a') : null;
        if (
            !a?.href ||
            e.defaultPrevented ||
            a.closest('main') ||
            e.button !== 0 ||
            e.metaKey ||
            e.ctrlKey ||
            e.shiftKey ||
            e.altKey ||
            a.target ||
            a.hasAttribute('download') ||
            a.origin !== window.location.origin ||
            AUSSERHALB.test(a.pathname)
        ) {
            return;
        }
        e.preventDefault();
        router.visit(a.href);
    };

    return (
        // Tastatur: Enter auf einem Link löst denselben Klick aus
        <div className={className} onClick={klick} role="presentation">
            {children}
        </div>
    );
}
