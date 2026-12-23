import { Link, router } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import MatrixTabelle from '@/components/matrix';
import OrgWahl from '@/components/org-wahl';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';

const SPALTEN = [0, 1, 2];

/** Vergleich von bis zu drei Rechtssammlungen; ohne Auswahl die ersten mit Pflichtkatalog. */
export default function Matrix({ auswahl }: { auswahl: string[] }) {
    const ids = auswahl.length
        ? auswahl
        : D.organisationen
              .filter((o) => D.matrix.pflicht[o.id]?.relevanz === 'ja')
              .slice(0, SPALTEN.length)
              .map((o) => o.id);
    const hinweis = (id: string): string => {
        const relevanz = D.matrix.pflicht[id]?.relevanz ?? 'ja';
        return relevanz === 'ja'
            ? ''
            : ` – Pflichtkatalog ${relevanz === 'nein' ? 'nicht anwendbar' : 'teilweise'}`;
    };
    const waehlen = (spalte: number, id: string | null) => {
        const neu = SPALTEN.map((i) => (i === spalte ? id : ids[i])).filter(
            Boolean,
        );
        router.visit(link('matrix', [...new Set(neu)].join(',')), {
            preserveScroll: true,
        });
    };
    return (
        <>
            <Titel>Struktur-Matrix</Titel>
            <Kopf
                titel="Struktur-Matrix"
                unter="Je Zeile ein Dokument – oben der Pflichtkatalog für Schulgemeinden, darunter die Codex-Struktur (Menü › Untermenü › Dokument) –, je Spalte eine Organisation. Bis zu drei Organisationen nebeneinander vergleichen."
            />
            <div className="filterzeile">
                <span className="small">Vergleichen: </span>
                {SPALTEN.map((i) => (
                    <OrgWahl
                        key={i}
                        wert={ids[i] ?? null}
                        leer={i ? '– keine –' : 'Organisation wählen'}
                        beschriftung={`Organisation ${i + 1}`}
                        zusatz={hinweis}
                        onWahl={(id) => waehlen(i, id)}
                    />
                ))}
                <Link className="small" href={link('pflicht')}>
                    Vollständigkeit aller Organisationen →
                </Link>
            </div>
            <MatrixTabelle ids={ids} />
        </>
    );
}
