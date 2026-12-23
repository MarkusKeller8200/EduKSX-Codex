import { D, GEM_BEZ, ORG, SG_BEZ } from '@/lib/bestand';
import type { Ton } from '@/components/bausteine';
import type {
    Anlage,
    Gemeinde,
    Organisation,
    Rechtsgrundlage,
    Rubrik,
    Schulgemeinde,
    Verwaltung,
} from '@/types/bestand';

/** Adresse einer Ansicht, z. B. link('org', 'pg-hoeri', '0-1') → /org/pg-hoeri/0-1 */
export function link(
    art: string,
    a?: string | null,
    b?: string | null,
): string {
    return `/${[art, a, b]
        .filter((teil): teil is string => Boolean(teil))
        .map(encodeURIComponent)
        .join('/')}`;
}

/** Lange Adressen nie ausschreiben: sichtbar ist die Domain, «› …» bei weiterem Pfad; die volle Adresse steht im Tooltip. */
export function kurzUrl(url: string): string {
    const m = /^(?:https?:\/\/)?(?:www\.)?([^/?#]+)([^?#]*)/i.exec(url);
    if (!m) {
        return url;
    }
    return m[1] + (m[2].replace(/\/+$/, '') ? ' › …' : '');
}

export function istUrl(text: string): boolean {
    return /^(https?:\/\/|www\.)\S+$/i.test(text.trim());
}

/** Anzahl Dokumente einer Rubrik mit allen Unterordnern. */
export function zaehle(n: Pick<Rubrik, 'dokumente' | 'kinder'>): number {
    return n.dokumente.length + n.kinder.reduce((s, k) => s + zaehle(k), 0);
}

export function alleDokumente(rubriken: Rubrik[]): Rubrik['dokumente'] {
    return rubriken.flatMap((r) => [
        ...r.dokumente,
        ...alleDokumente(r.kinder),
    ]);
}

export function gemeindenIn(bezirk: string): Gemeinde[] {
    return D.gemeinden.filter((g) => g.bezirk === bezirk);
}

export function sgIn(bezirk: string): Schulgemeinde[] {
    return D.schulgemeinden.filter((s) => s.bezirk === bezirk);
}

export function eschulen(bezirk: string): Organisation[] {
    return D.organisationen.filter(
        (o) => o.bezirk === bezirk && o.typ === 'Schule der Einheitsgemeinde',
    );
}

export function nachName(): Organisation[] {
    return [...D.organisationen].sort((a, b) =>
        a.kurz.localeCompare(b.kurz, 'de'),
    );
}

export function orgZuGemeinde(g: Gemeinde): Organisation | null {
    return g.org ? (ORG[g.org] ?? null) : null;
}

/** Kürzel der Gemeindeart (PG, EG, EG-P, SG-…, KSG-…); «?» = hergeleitet, nicht gesichert. */
export function egKurz(einheit: string | null, kuerzel?: string): string {
    if (!einheit && !kuerzel) {
        return '';
    }
    const art = kuerzel || (einheit?.startsWith('keine') ? 'PG' : 'EG');
    return art + (/\?\s*$/.test(einheit ?? '') ? ' ?' : '');
}

export function egTitel(einheit: string | null): string {
    return (einheit ?? '').replace(/\s*\?\s*$/, ' (nicht gesichert)');
}

export function vermerk(g: Gemeinde): string {
    return g.einheit ? ` (${egKurz(g.einheit, g.kuerzel)})` : '';
}

/** Kürzel einer Schulgemeinde mit Vermerk, ob die Mitglieder gesichert sind. */
export function sgKurz(s: Schulgemeinde): string {
    return s.kuerzel + (s.mitglieder_sicher ? '' : ' ?');
}

export function artTitel(kuerzel: string): string {
    const rein = kuerzel.replace(/\s*\?$/, '');
    const [art, stufe] = rein.split('-');
    const a = D.gemeindearten[art] ?? D.gemeindearten[rein];
    if (!a) {
        return '';
    }
    const zusatz =
        stufe && D.schulstufen[stufe] && art !== 'EG'
            ? `, ${D.schulstufen[stufe]}`
            : '';
    return `${a[0]}${zusatz} – ${a[1]}`;
}

/** Zeichen, Farbe und Wort zum Stand eines Dokuments in Matrix und Pflichtkatalog. */
export const SYM: Record<string, [string, Ton, string]> = {
    ja: ['✓', 'erfolg', 'vorhanden'],
    unsicher: ['?', 'warnung', 'unsicher'],
    nein: ['–', 'neutral', 'fehlt'],
};

/** Staatliche Ebenen; Bildungsrat, Volksschulamt und Gemeindeamt sind kantonale Behörden, keine Ebenen. */
export const EBENEN = [
    'International',
    'Interkantonal',
    'Bund',
    'Kanton',
    'Bezirk',
    'Gemeinde',
];

/** Reihenfolge immer von oben nach unten: International, Bund, Interkantonal, Kanton (nach Behörde), Bezirk, Gemeinde. */
const RANG: [RegExp, number][] = [
    [/^(International|UNO|SR 0\.)/, -1],
    [/^(SR\b|Bund|Fedlex|Bundes)/, 0],
    [/^(Interkantonal|EDK)/, 1],
    [/^Bildungsrat|^BRB/, 3],
    [/^Volksschul|Volksschulamt/, 4],
    [/^Gemeindeamt/, 5],
    [/^Bezirk/, 6],
    [
        /^(Gemeinde|Kommunal|kommunal|Schule|Rechtssammlung der|Amtliches Publikationsorgan)/,
        7,
    ],
    [/^(LS\b|Kanton|ZH-Lex)/, 2],
];

export function rang(...werte: (string | undefined)[]): number {
    for (const wert of werte) {
        const treffer = RANG.find(([muster]) => muster.test(wert ?? ''));
        if (treffer) {
            return treffer[1];
        }
    }
    return 2;
}

export function nachEbene<T>(
    liste: T[],
    wert: (x: T) => (string | undefined)[],
): T[] {
    return liste.toSorted((a, b) => rang(...wert(a)) - rang(...wert(b)));
}

const BEHOERDEN = [
    'Stimmberechtigte',
    'Kantonsrat',
    'Kantonsrat / Regierungsrat',
    'Regierungsrat',
    'Bildungsrat',
    'Bildungsdirektion',
    'Volksschulamt',
    'Gemeindeamt',
];

export function behoerdenRang(name: string): number {
    const i = BEHOERDEN.indexOf(name);
    return i < 0 ? BEHOERDEN.length : i;
}

export function nachEbeneBehoerde(liste: Rechtsgrundlage[]): Rechtsgrundlage[] {
    const wert = (e: Rechtsgrundlage): number =>
        e.ebene === 'Kanton' ? behoerdenRang(e.herausgeber) : 0;
    return liste.toSorted(
        (a, b) => rang(a.ebene) - rang(b.ebene) || wert(a) - wert(b),
    );
}

export function vwBezirk(v: Verwaltung): string {
    const t = v.traeger;
    return t.art === 'SG'
        ? SG_BEZ[t.name]
        : GEM_BEZ[t.name] ||
              GEM_BEZ[t.gemeinden?.[0] ?? ''] ||
              GEM_BEZ[v.gemeinde_adresse ?? ''] ||
              '';
}

export function traegerText(a: Anlage): string {
    if (!a.traeger) {
        return '–';
    }
    return a.traeger_alt
        ? `${a.traeger} oder ${a.traeger_alt} (Stufe zu prüfen)`
        : a.traeger + (a.traeger_hergeleitet ? ' (hergeleitet)' : '');
}

/** Name des Schulträgers bzw. der Gemeinde zu einer Organisation, für die Karte der Standorte. */
export function orgTraeger(o: Organisation): string | null {
    const sg = D.schulgemeinden.find((s) => s.org === o.id);
    if (sg) {
        return sg.name;
    }
    return (
        D.gemeinden.find(
            (g) => g.gemeinde === o.sitz || g.gemeinde === `${o.sitz} (ZH)`,
        )?.gemeinde ?? null
    );
}

export function stufeText(stufe: string): string {
    const namen: Record<string, string> = {
        P: 'Primarstufe',
        S: 'Sekundarstufe',
        V: 'Volksschule',
    };
    return namen[stufe] ?? '';
}

/** Letzte aufbereitete Fassung eines Erlasses, z. B. für den Link «Text». */
export function letzteFassung(ls: string): string | undefined {
    return D.texte.erlasse[ls]?.fassungen.at(-1)?.nachtrag;
}

/** Datum «22.11.2026» als Zeitpunkt, unbekannt = Beginn der Zeitrechnung des Browsers. */
export function datumWert(text: string): Date {
    const [tag, monat, jahr] = text.split('.').map(Number);
    return jahr ? new Date(jahr, monat - 1, tag) : new Date(0);
}

/** «1 Dokument», «3 Dokumente» */
export function anzahl(n: number, eins: string, mehrere: string): string {
    return `${n} ${n === 1 ? eins : mehrere}`;
}
