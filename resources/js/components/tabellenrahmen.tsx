import { type ReactNode, useEffect, useRef, useState } from 'react';

/**
 * Rahmen um eine breite Tabelle. Ist sie seitlich verschiebbar, erreicht man sie auch mit der Tastatur
 * (WCAG 2.1.1); passt sie ganz hinein, bleibt sie aus der Tabulatorfolge.
 */
export default function Tabellenrahmen({
    className = '',
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    const rahmen = useRef<HTMLDivElement>(null);
    const [rollt, setRollt] = useState(false);
    useEffect(() => {
        const el = rahmen.current;
        if (!el) {
            return;
        }
        const messen = () => setRollt(el.scrollWidth > el.clientWidth + 1);
        const waechter = new ResizeObserver(messen);
        waechter.observe(el);
        if (el.firstElementChild) {
            waechter.observe(el.firstElementChild);
        }
        return () => waechter.disconnect();
    }, []);

    return (
        <div
            ref={rahmen}
            className={`tabelle-wrap ${className}`.trim()}
            {...(rollt
                ? {
                      tabIndex: 0,
                      role: 'group',
                      'aria-label': 'Tabelle, seitlich verschiebbar',
                  }
                : {})}
        >
            {children}
        </div>
    );
}
