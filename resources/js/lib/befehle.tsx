import {
    APPEARANCE_COMMAND,
    type ColorScheme,
    type CommandItem,
} from '@eduksx/ui';
import {
    Building2,
    Contrast,
    FileText,
    Moon,
    School,
    Search,
    Sun,
    SunMoon,
} from '@eduksx/ui/lucide';
import { router } from '@inertiajs/react';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import { INFOSEITEN, type Menuegruppe } from '@/lib/menu';

/** Treffer für «Suchen oder Befehl» (Ctrl K): Aktionen, Seiten und, sobald geladen, Gemeinden und Schulgemeinden. */
export function befehle({
    gruppen,
    geladen,
    setSchema,
    kontrast,
    setKontrast,
}: {
    gruppen: Menuegruppe[];
    geladen: boolean;
    setSchema: (s: ColorScheme) => void;
    kontrast: boolean;
    setKontrast: (an: boolean) => void;
}): CommandItem[] {
    const seite = (
        group: string,
        href: string,
        label: string,
        rest: Partial<CommandItem> = {},
    ): CommandItem => ({
        id: `${group}:${href}`,
        group,
        label,
        onSelect: () => router.visit(href),
        ...rest,
    });

    return [
        seite('Aktionen', '/suche', 'In allen Texten suchen', {
            icon: <Search />,
            suggested: true,
            keywords: 'Volltext Erlass Gesetz Paragraf Fundstelle',
        }),
        {
            ...APPEARANCE_COMMAND,
            group: 'Aktionen',
        },
        ...(
            [
                ['light', 'Farbschema hell', <Sun key="s" />],
                ['dark', 'Farbschema dunkel', <Moon key="m" />],
                ['system', 'Farbschema wie System', <SunMoon key="w" />],
            ] as const
        ).map(([wert, label, icon]) => ({
            id: `schema:${wert}`,
            group: 'Aktionen',
            label,
            icon,
            onSelect: () => setSchema(wert),
        })),
        {
            id: 'kontrast',
            group: 'Aktionen',
            label: kontrast ? 'Kontrast normal' : 'Kontrast erhöhen',
            icon: <Contrast />,
            onSelect: () => setKontrast(!kontrast),
        },
        ...gruppen.flatMap((g) =>
            g.punkte.map((p) =>
                seite('Seiten', p.href, p.titel, {
                    icon: <p.icon />,
                    keywords: `${g.titel} ${p.hinweis ?? ''}`,
                    suggested: p.zahl !== undefined || p.href === '/',
                }),
            ),
        ),
        ...INFOSEITEN.map(([href, titel]) =>
            seite('Seiten', href, titel, { icon: <FileText /> }),
        ),
        ...(geladen
            ? [
                  ...D.gemeinden.map((g) =>
                      seite(
                          'Gemeinden',
                          g.org
                              ? link('org', g.org)
                              : link('gemeinde', g.bezirk, g.gemeinde),
                          g.gemeinde,
                          {
                              id: `gemeinde:${g.gemeinde}`,
                              hint: `Bezirk ${g.bezirk}`,
                              icon: <Building2 />,
                          },
                      ),
                  ),
                  ...D.schulgemeinden.map((s) =>
                      seite(
                          'Schulgemeinden',
                          s.org ? link('org', s.org) : link('sg', s.name),
                          s.name,
                          {
                              id: `sg:${s.name}`,
                              hint: `Bezirk ${s.bezirk}`,
                              icon: <School />,
                          },
                      ),
                  ),
                  ...D.organisationen
                      .filter((o) => o.typ === 'Schule der Einheitsgemeinde')
                      .map((o) =>
                          seite('Schulen', link('org', o.id), o.name, {
                              hint: `Bezirk ${o.bezirk}`,
                              icon: <School />,
                          }),
                      ),
              ]
            : []),
    ];
}
