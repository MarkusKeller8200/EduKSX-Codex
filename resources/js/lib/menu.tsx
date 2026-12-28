import type { NavGroup } from '@eduksx/ui';
import {
    Activity,
    BookOpen,
    Building2,
    ClipboardCheck,
    Code,
    Columns3,
    FileDiff,
    FileUp,
    FolderTree,
    GitCompare,
    GraduationCap,
    History,
    KeyRound,
    Landmark,
    LayoutDashboard,
    ListChecks,
    type LucideIcon,
    Map as Karte,
    MapPin,
    Network,
    Pencil,
    RefreshCw,
    Scale,
    School,
    ScrollText,
    Search,
    Settings,
    Signpost,
    Sparkles,
    Table2,
    Users,
} from '@eduksx/ui/lucide';
import { D, ORG } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import type { Auth } from '@/types/global';

/** Punkt im Menü, in der Suche (Ctrl K) und im Pfad über dem Inhalt. */
export type Menuepunkt = {
    href: string;
    titel: string;
    icon: LucideIcon;
    /** Schlüssel in D.zahlen für den Zähler hinter dem Titel */
    zahl?: string;
    /** Worum es geht; als Suchwörter in der Suche */
    hinweis?: string;
};

export type Menuegruppe = {
    id: string;
    titel: string;
    /** Kurzwort in der eingeklappten Seitenleiste, höchstens etwa 11 Zeichen */
    kurz: string;
    icon: LucideIcon;
    /** Token der Farbe */
    farbe: string;
    punkte: Menuepunkt[];
};

const RECHT: Menuepunkt[] = [
    {
        href: '/suche',
        titel: 'Suche',
        icon: Search,
        hinweis:
            'In Titeln und Texten aller Erlasse, auch nach Fundstelle und Stichtag',
    },
    {
        href: '/ki',
        titel: 'Fragen (KI)',
        icon: Sparkles,
        hinweis:
            'Fragen zum Schulrecht, beantwortet aus den Texten im Codex, mit eigenem Schlüssel bei einem KI-Anbieter',
    },
    {
        href: '/herkunft',
        titel: 'Publikationsquellen',
        icon: Landmark,
        hinweis:
            'Woher die Erlasse stammen: Bund, Kanton, Bildungsrat, Volksschulamt, Gemeindeamt, Gemeinde',
    },
    {
        href: '/rechtsgrundlagen',
        titel: 'Rechtsgrundlagen Volksschule',
        icon: Scale,
        zahl: 'rechtsgrundlagen',
    },
    {
        href: '/hierarchie',
        titel: 'Normenhierarchien',
        icon: Network,
        zahl: 'hierarchien',
        hinweis: 'Je Thema vom Bundesrecht bis zum Erlass der Gemeinde',
    },
    {
        href: '/texte',
        titel: 'Textfassungen & Änderungen',
        icon: FileDiff,
        zahl: 'texte',
    },
    {
        href: '/aenderungen',
        titel: 'Rechtsänderungen & Prüfliste',
        icon: History,
        zahl: 'aenderungen',
        hinweis:
            'Was sich in den Erlassen geändert hat und welche kommunalen Dokumente zu prüfen sind',
    },
    {
        href: '/praxis',
        titel: 'Praxisthemen Schulleitung',
        icon: GraduationCap,
        zahl: 'praxisthemen',
        hinweis:
            'KI, Prävention, Notfall, Kommunikation, Partizipation: Rechtsstellen und Hinweise kantonaler Stellen',
    },
    {
        href: '/wegweiser',
        titel: 'Elternwegweiser',
        icon: Signpost,
        zahl: 'elternwegweiser',
    },
];

const SAMMLUNGEN: Menuepunkt[] = [
    { href: '/abgleich', titel: 'Versionen & Abgleich', icon: GitCompare },
    { href: '/', titel: 'Übersicht', icon: LayoutDashboard },
    { href: '/vergleich', titel: 'Vergleich', icon: Columns3 },
    { href: '/gemeinden', titel: 'Alle Gemeinden', icon: Building2 },
    { href: '/schulgemeinden', titel: 'Alle Schulgemeinden', icon: School },
    {
        href: '/standorte',
        titel: 'Schulstandorte (Karte)',
        icon: MapPin,
        zahl: 'verwaltungen',
        hinweis: 'Schulträger, Verwaltungen und Schulanlagen mit Lage',
    },
    {
        href: '/schultraeger',
        titel: 'Schulträgerkarte',
        icon: Karte,
        hinweis: 'Primar- und Sekundarschulträger als Flächenkarte',
    },
    {
        href: '/angaben-pruefen',
        titel: 'Angaben prüfen (Beta, PIN)',
        icon: ClipboardCheck,
        hinweis:
            'Verwaltungen bestätigen oder korrigieren ihre Angaben mit einmaligem PIN',
    },
    { href: '/matrix', titel: 'Struktur-Matrix', icon: Table2 },
    {
        href: '/pflicht',
        titel: 'Pflichtkatalog Schulgemeinde',
        icon: ListChecks,
        zahl: 'pflicht',
    },
    {
        href: '/muster',
        titel: 'Mustersystematik',
        icon: FolderTree,
        hinweis:
            'Vorschlag für Nummer und Name der Dokumente, mit Gegenüberstellung',
    },
    {
        href: '/grundlagen',
        titel: 'Leitfaden Rechtssammlung (Gemeindeamt)',
        icon: BookOpen,
    },
    {
        href: '/entwickler',
        titel: 'Schnittstelle & Einbindung',
        icon: Code,
    },
];

const REDAKTION: Menuepunkt[] = [
    { href: '/redaktion', titel: 'Inhalte pflegen', icon: Pencil },
];
const REDAKTION_GEMEINSAM: Menuepunkt[] = [
    { href: '/redaktion/importe', titel: 'Import und Export', icon: FileUp },
    {
        href: '/redaktion/angaben',
        titel: 'Prüfung der Angaben (PIN)',
        icon: ClipboardCheck,
    },
    {
        href: '/redaktion/nachfuehrung',
        titel: 'Bundes- und Kantonsrecht',
        icon: RefreshCw,
        hinweis: 'Neue Fassungen prüfen und freigeben',
    },
];
const ADMINISTRATION: Menuepunkt[] = [
    { href: '/admin', titel: 'Übersicht Administration', icon: Settings },
    { href: '/admin/konten', titel: 'Konten und Rechte', icon: Users },
    {
        href: '/admin/dienstkonten',
        titel: 'Dienstkonten der API',
        icon: KeyRound,
    },
    {
        href: '/admin/protokoll',
        titel: 'Änderungsprotokoll',
        icon: ScrollText,
    },
    {
        href: '/admin/betrieb',
        titel: 'Mitteilungen und Löschfristen',
        icon: Activity,
    },
];

/** Menügruppen, die diese Person sehen darf. Geprüft wird das Recht immer auf dem Server. */
export function menue(can: Auth['can'], ki: boolean): Menuegruppe[] {
    return [
        {
            id: 'recht',
            titel: 'Gesetzestexte & Verordnungen',
            kurz: 'Recht',
            icon: Scale,
            farbe: 'var(--chart-2)',
            punkte: RECHT.filter((p) => ki || p.href !== '/ki'),
        },
        {
            id: 'sammlungen',
            titel: 'Gemeinde-Sammlungen',
            kurz: 'Sammlungen',
            icon: Building2,
            farbe: 'var(--chart-1)',
            punkte: SAMMLUNGEN,
        },
        ...(can.edit
            ? [
                  {
                      id: 'redaktion',
                      titel: 'Redaktion',
                      kurz: 'Redaktion',
                      icon: Pencil,
                      farbe: 'var(--chart-3)',
                      punkte: can.editShared
                          ? [...REDAKTION, ...REDAKTION_GEMEINSAM]
                          : REDAKTION,
                  },
              ]
            : []),
        ...(can.administration
            ? [
                  {
                      id: 'administration',
                      titel: 'Administration',
                      kurz: 'Admin',
                      icon: Settings,
                      farbe: 'var(--muted-foreground)',
                      punkte: ADMINISTRATION,
                  },
              ]
            : []),
    ];
}

/** Titel mit Zähler, sobald die Daten geladen sind (`geladen`). */
function mitZahl(p: Menuepunkt, geladen: boolean): string {
    if (!geladen) {
        return p.titel;
    }
    if (p.href === '/gemeinden') {
        return `Alle ${D.gemeinden.length} Gemeinden`;
    }
    if (p.href === '/schulgemeinden') {
        return `Alle ${D.schulgemeinden.length} Schulgemeinden`;
    }
    const n = p.zahl ? D.zahlen[p.zahl] : undefined;
    return n === undefined ? p.titel : `${p.titel} (${n})`;
}

export function seitenleiste(
    gruppen: Menuegruppe[],
    geladen: boolean,
): NavGroup[] {
    return gruppen.map((g) => ({
        id: g.id,
        label: g.titel,
        short: g.kurz,
        color: g.farbe,
        icon: <g.icon />,
        items: g.punkte.map((p) => ({
            id: p.href,
            href: p.href,
            label: mitZahl(p, geladen),
            icon: <p.icon />,
        })),
    }));
}

/** Menüpunkt, zu dem eine Adresse gehört, z. B. /text/412.100 zu «Textfassungen & Änderungen». */
export function punktZu(
    gruppen: Menuegruppe[],
    pfad: string,
): Menuepunkt | undefined {
    const ziel = pfad.startsWith('/text/') ? '/texte' : pfad;
    return gruppen
        .flatMap((g) => g.punkte)
        .filter(
            (p) =>
                p.href === ziel ||
                (p.href !== '/' && ziel.startsWith(`${p.href}/`)),
        )
        .sort((a, b) => b.href.length - a.href.length)[0];
}

const INFORMATION: Record<string, string> = {
    '/hilfe': 'Hilfe',
    '/versionen': 'Versionen',
    '/ki-hinweise': 'Hinweise zu KI',
    '/rechtliches': 'Rechtliches und Lizenzen',
    '/datenschutz': 'Datenschutz',
    '/impressum': 'Impressum',
    '/sitemap': 'Sitemap',
    '/konto': 'Mein Konto',
    '/anmelden': 'Anmelden',
};
export const INFOSEITEN = Object.entries(INFORMATION);

type Krume = { label: string; href?: string };

/** Unterseiten einer Sammlung in der Redaktion */
const SAMMLUNG: Record<string, string> = {
    eingang: 'Eingangskorb',
    erlasse: 'Textfassung',
    muster: 'Mustersystematik',
};

/** Pfad über dem Inhalt: Übersicht › Bereich › Seite. */
export function brotkrumen(
    gruppen: Menuegruppe[],
    pfad: string,
    geladen: boolean,
): Krume[] {
    const start = { label: 'Übersicht', href: '/' };
    const [art, a = '', b = ''] = pfad.split('/').slice(1).map(lesbar);
    if (pfad === '/') {
        return [{ label: 'Übersicht' }];
    }
    if (geladen) {
        const bezirk = (name: string) => ({
            label: `Bezirk ${name}`,
            href: link('bezirk', name),
        });
        if (art === 'bezirk') {
            return [start, { label: `Bezirk ${a}` }];
        }
        if (art === 'gemeinde') {
            return [start, bezirk(a), { label: b }];
        }
        if (art === 'sg') {
            const s = D.schulgemeinden.find((x) => x.name === a);
            return [start, ...(s ? [bezirk(s.bezirk)] : []), { label: a }];
        }
        const o = art === 'org' ? ORG[a] : undefined;
        if (o) {
            const rubrik = o.sections[Number(b.split('-')[0])]?.titel;
            return [
                start,
                bezirk(o.bezirk),
                { label: o.kurz, href: b ? link('org', a) : undefined },
                ...(b ? [{ label: rubrik ?? 'Ansicht' }] : []),
            ];
        }
    }
    if (art === 'redaktion' && a === 'sammlungen' && b) {
        const adresse = `/redaktion/sammlungen/${b}`;
        const teil = SAMMLUNG[pfad.split('/')[4] ?? ''];
        return [
            start,
            { label: 'Inhalte pflegen', href: '/redaktion' },
            {
                label: (geladen && ORG[b]?.kurz) || 'Sammlung',
                href: teil ? adresse : undefined,
            },
            ...(teil ? [{ label: teil }] : []),
        ];
    }
    const punkt = punktZu(gruppen, pfad);
    if (punkt) {
        const genau =
            punkt.href === pfad ||
            !['redaktion', 'text', 'hierarchie'].includes(art);
        return genau
            ? [start, { label: punkt.titel }]
            : [
                  start,
                  { label: punkt.titel, href: punkt.href },
                  {
                      label:
                          art === 'text'
                              ? `LS ${a}`
                              : a === 'inhalte'
                                ? 'Gemeinsame Inhalte'
                                : 'Einzelansicht',
                  },
              ];
    }
    const info = INFORMATION[`/${art}`];
    return [start, { label: info ?? 'Seite' }];
}

function lesbar(teil: string): string {
    try {
        return decodeURIComponent(teil);
    } catch {
        return teil;
    }
}
