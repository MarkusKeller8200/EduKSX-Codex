/**
 * Geometrie der Verbindungslinien einer Normenhierarchie: Andockpunkte verteilen, Kurven legen und die Beschriftungen an
 * freie Stellen setzen. Rechnet nur mit den gemessenen Massen der Kästchen.
 */
export type Kasten = {
    links: number;
    rechts: number;
    oben: number;
    unten: number;
};

export type Verbindung = {
    von: string;
    nach: string;
    art: string;
    vorschlag: boolean;
};

export type Linie = Verbindung & {
    pfad: string;
    /** gehört zum gewählten Erlass */
    an: boolean;
    /** ein anderer Erlass ist gewählt */
    aus: boolean;
    beschriftung: { x: number; y: number } | null;
};

type Punkt = [number, number];
type Flaeche = { l: number; r: number; o: number; u: number };

const mitteX = (k: Kasten): number => (k.links + k.rechts) / 2;
const mitteY = (k: Kasten): number => (k.oben + k.unten) / 2;
const trifft = (a: Flaeche, b: Flaeche): boolean =>
    a.r > b.l && a.l < b.r && a.u > b.o && a.o < b.u;

/** Seitlicher Versatz je Verbindung, damit sich Linien am selben Kasten nicht überdecken. */
function versatz(
    verbindungen: Verbindung[],
    kaesten: Record<string, Kasten>,
    seite: 'von' | 'nach',
): Map<Verbindung, number> {
    const gegen = seite === 'von' ? 'nach' : 'von';
    const out = new Map<Verbindung, number>();
    for (const id of new Set(verbindungen.map((v) => v[seite]))) {
        const liste = verbindungen
            .filter((v) => v[seite] === id)
            .sort(
                (a, b) => mitteX(kaesten[a[gegen]]) - mitteX(kaesten[b[gegen]]),
            );
        const breite = kaesten[id].rechts - kaesten[id].links;
        const abstand = Math.min(
            14,
            (breite - 30) / Math.max(1, liste.length - 1),
        );
        liste.forEach((v, i) =>
            out.set(v, (i - (liste.length - 1) / 2) * abstand),
        );
    }
    return out;
}

export function linienLegen(
    verbindungen: Verbindung[],
    kaesten: Record<string, Kasten>,
    ebene: (id: string) => number,
    gewaehlt: string | null,
): Linie[] {
    const alle = verbindungen.filter((v) => kaesten[v.von] && kaesten[v.nach]);
    const ab = versatz(alle, kaesten, 'von');
    const an = versatz(alle, kaesten, 'nach');
    const gelegt = alle.map((v) => {
        const a = kaesten[v.von];
        const b = kaesten[v.nach];
        const beteiligt =
            gewaehlt !== null && (v.von === gewaehlt || v.nach === gewaehlt);
        const linie: Linie = {
            ...v,
            pfad: '',
            an: beteiligt,
            aus: gewaehlt !== null && !beteiligt,
            beschriftung: null,
        };
        if (ebene(v.von) === ebene(v.nach)) {
            const nachRechts = mitteX(b) > mitteX(a);
            const [x1, x2] = nachRechts
                ? [a.rechts, b.links]
                : [a.links, b.rechts];
            const [y1, y2] = [mitteY(a) + 10, mitteY(b) + 10];
            linie.pfad = `M${x1},${y1} L${x2},${y2}`;
            return {
                linie,
                punkt: (t: number): Punkt => [
                    x1 + (x2 - x1) * t,
                    y1 + (y2 - y1) * t,
                ],
            };
        }
        const [x1, y1] = [mitteX(a) + (ab.get(v) ?? 0), a.oben];
        const [x2, y2] = [mitteX(b) + (an.get(v) ?? 0), b.unten];
        const my = (y1 + y2) / 2;
        linie.pfad = `M${x1},${y1} C${x1},${my} ${x2},${my} ${x2},${y2}`;
        return {
            linie,
            punkt: (t: number): Punkt => {
                const u = 1 - t;
                const [w0, w1, w2, w3] = [
                    u * u * u,
                    3 * u * u * t,
                    3 * u * t * t,
                    t * t * t,
                ];
                return [
                    (w0 + w1) * x1 + (w2 + w3) * x2,
                    w0 * y1 + (w1 + w2) * my + w3 * y2,
                ];
            },
        };
    });

    // Beschriftungen: erst die hervorgehobenen, dann die übrigen, nur an freien Stellen
    const flaechen = Object.values(kaesten).map((k): Flaeche => ({
        l: k.links,
        r: k.rechts,
        o: k.oben,
        u: k.unten,
    }));
    const belegt: Flaeche[] = [];
    for (const { linie, punkt } of gelegt.toSorted(
        (a, b) => Number(b.linie.an) - Number(a.linie.an),
    )) {
        if (linie.aus) {
            continue;
        }
        const breite = linie.art.length * 5.6 + 4;
        for (const t of [0.5, 0.4, 0.6, 0.3, 0.7, 0.22, 0.78]) {
            const [px, py] = punkt(t);
            const [x, y] = [px - breite / 2, py + 4];
            const f = { l: x - 2, r: x + breite + 2, o: y - 11, u: y + 3 };
            if (
                (linie.an || !flaechen.some((k) => trifft(f, k))) &&
                !belegt.some((k) => trifft(f, k))
            ) {
                belegt.push(f);
                linie.beschriftung = { x, y };
                break;
            }
        }
    }
    return gelegt.map((g) => g.linie);
}
