import type { Bestand, Organisation, Verwaltung } from '@/types/bestand';

/**
 * Daten der Rechtssammlung im Browser. Der Rahmen lädt die Bereiche, die eine Seite nennt, bevor sie gezeichnet wird;
 * danach liest jede Seite sie hier. Die Adresse trägt den Stand der Inhalte, darum genügt der Zwischenspeicher des
 * Browsers. Ändert sich der Stand, wird alles neu geladen und die Seite neu gezeichnet (key im Rahmen).
 */
export const D = {} as Bestand;

/** Organisation nach Kennung. */
export const ORG: Record<string, Organisation> = {};
/** Schulverwaltung nach Kennung. */
export const VW: Record<string, Verwaltung> = {};
/** Bezirk nach Name der Gemeinde bzw. Schulgemeinde. */
export const GEM_BEZ: Record<string, string> = {};
export const SG_BEZ: Record<string, string> = {};

export type Bereich =
    | 'grund'
    | 'gemeinden'
    | 'schulgemeinden'
    | 'organisationen'
    | 'schulstandorte'
    | 'rechtsgrundlagen'
    | 'pflichtkatalog'
    | 'matrix'
    | 'elternwegweiser'
    | 'praxisthemen'
    | 'texte'
    | 'hierarchien'
    | 'monitoring';

let stand = '';
const geladen = new Map<Bereich, Promise<void>>();
const seiten = new Map<string, Promise<void>>();

function leeren(ziel: Record<string, unknown>): void {
    for (const schluessel of Object.keys(ziel)) {
        delete ziel[schluessel];
    }
}

function uebernehmen(bereich: Bereich, wert: unknown): void {
    if (bereich === 'grund') {
        Object.assign(D, wert);
        return;
    }
    Object.assign(D, {
        [bereich === 'schulstandorte' ? 'standorte' : bereich]: wert,
    });
    if (bereich === 'organisationen') {
        D.organisationen.forEach((o) => (ORG[o.id] = o));
    } else if (bereich === 'schulstandorte') {
        D.standorte.verwaltungen.forEach((v) => (VW[v.id] = v));
    } else if (bereich === 'gemeinden') {
        D.gemeinden.forEach((g) => (GEM_BEZ[g.gemeinde] = g.bezirk));
    } else if (bereich === 'schulgemeinden') {
        D.schulgemeinden.forEach((s) => (SG_BEZ[s.name] = s.bezirk));
    }
}

async function holen(bereich: Bereich, version: string): Promise<void> {
    const antwort = await fetch(`/daten/${bereich}?v=${version}`, {
        headers: { Accept: 'application/json' },
    });
    if (!antwort.ok) {
        geladen.delete(bereich);
        throw new Error(`${bereich}: ${antwort.status}`);
    }
    const wert: unknown = await antwort.json();
    if (version === stand) {
        uebernehmen(bereich, wert);
    }
}

/** Bereiche laden; dieselbe Anfrage gibt dasselbe Versprechen zurück (für `use` von React). */
export function laden(version: string, bereiche: Bereich[]): Promise<void> {
    if (version !== stand) {
        stand = version;
        geladen.clear();
        seiten.clear();
        [D, ORG, VW, GEM_BEZ, SG_BEZ].forEach((ziel) =>
            leeren(ziel as Record<string, unknown>),
        );
    }
    const schluessel = [...bereiche].sort().join(',');
    let alle = seiten.get(schluessel);
    if (!alle) {
        alle = Promise.all(
            bereiche.map((bereich) => {
                let eins = geladen.get(bereich);
                if (!eins) {
                    eins = holen(bereich, version);
                    geladen.set(bereich, eins);
                }
                return eins;
            }),
        ).then(() => undefined);
        alle.catch(() => seiten.delete(schluessel));
        seiten.set(schluessel, alle);
    }
    return alle;
}
