export type Tabelle = {
    name: string;
    text: string;
    ansicht: boolean;
    spalten: {
        name: string;
        typ: string;
        pflicht: boolean;
        text: string;
        verweis: string | null;
        schluessel: boolean;
    }[];
};

const BREITE = 230;
const ZEILE = 15;
const ABSTAND_X = 70;
const ABSTAND_Y = 18;
const HOECHSTENS = 900;

/** Beziehungsdiagramm: links Tabellen ohne Verweise, rechts daneben die Tabellen, die darauf verweisen. */
export default function Diagramm({ tabellen }: { tabellen: Tabelle[] }) {
    const alle = new Map(
        tabellen.filter((t) => !t.ansicht).map((t) => [t.name, t]),
    );
    const verweise = (t: Tabelle) => t.spalten.filter((s) => s.verweis);
    const tiefe = new Map<string, number>();
    const bestimmen = (name: string, weg: string[]): number => {
        const fertig = tiefe.get(name);
        const t = alle.get(name);
        if (fertig !== undefined || !t || weg.includes(name)) {
            return fertig ?? 0;
        }
        const n = Math.max(
            0,
            ...verweise(t)
                .filter((s) => s.verweis !== name)
                .map((s) => bestimmen(s.verweis ?? '', [...weg, name]) + 1),
        );
        tiefe.set(name, n);
        return n;
    };
    for (const name of alle.keys()) {
        bestimmen(name, []);
    }

    const hoehe = (t: Tabelle) => 42 + ZEILE * (1 + verweise(t).length);
    const ort = new Map<string, { x: number; y: number }>();
    let x = 10;
    let unten = 0;
    for (let n = 0; n <= Math.max(0, ...tiefe.values()); n++) {
        let y = 10;
        for (const t of alle.values()) {
            if (tiefe.get(t.name) !== n) {
                continue;
            }
            if (y > 10 && y + hoehe(t) > HOECHSTENS) {
                x += BREITE + ABSTAND_X;
                y = 10;
            }
            ort.set(t.name, { x, y });
            y += hoehe(t) + ABSTAND_Y;
            unten = Math.max(unten, y);
        }
        x += BREITE + ABSTAND_X;
    }

    return (
        <div
            className="diagramm-wrap"
            tabIndex={0}
            role="region"
            aria-label="Beziehungsdiagramm"
        >
            <svg
                className="diagramm"
                width={x}
                height={unten}
                viewBox={`0 0 ${x} ${unten}`}
                role="group"
                aria-label={`Beziehungsdiagramm mit ${alle.size} Tabellen; die Liste darunter enthält dieselben Angaben`}
            >
                {[...alle.values()].flatMap((t) =>
                    verweise(t).map((s, i) => {
                        const von = ort.get(t.name);
                        const nach = ort.get(s.verweis ?? '');
                        if (!von || !nach) {
                            return null;
                        }
                        const y1 = von.y + 42 + ZEILE * (i + 1) + 4;
                        const y2 = nach.y + 48;
                        const x2 = nach.x + BREITE;
                        const m = (von.x + x2) / 2;

                        return (
                            <path
                                key={`${t.name}.${s.name}`}
                                className="kante"
                                d={
                                    s.verweis === t.name
                                        ? `M${x2} ${y1} c22 0 22 ${y2 - y1} 0 ${y2 - y1}`
                                        : `M${von.x} ${y1} C${m} ${y1} ${m} ${y2} ${x2} ${y2}`
                                }
                            />
                        );
                    }),
                )}
                {[...alle.values()].map((t) => {
                    const o = ort.get(t.name) ?? { x: 0, y: 0 };

                    return (
                        <a key={t.name} href={`#t-${t.name}`}>
                            <title>{`${t.name} – ${t.text}`}</title>
                            <rect
                                x={o.x}
                                y={o.y}
                                width={BREITE}
                                height={hoehe(t)}
                                rx="6"
                            />
                            <text className="name" x={o.x + 8} y={o.y + 16}>
                                {t.name}
                            </text>
                            <text x={o.x + 8} y={o.y + 30}>
                                {t.text.length > 36
                                    ? `${t.text.slice(0, 35)}…`
                                    : t.text}
                            </text>
                            {[{ name: 'id' }, ...verweise(t)].map((s, i) => (
                                <text
                                    key={s.name}
                                    x={o.x + 8}
                                    y={o.y + 42 + ZEILE * i + 8}
                                >
                                    {i === 0 ? '🔑 id' : `→ ${s.name}`}
                                </text>
                            ))}
                        </a>
                    );
                })}
            </svg>
        </div>
    );
}
