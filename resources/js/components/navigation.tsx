import { SearchField, useSidebar } from '@eduksx/ui';
import { ChevronRight } from '@eduksx/ui/lucide';
import { Link } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';
import { D, ORG } from '@/lib/bestand';
import {
    artTitel,
    egTitel,
    eschulen,
    gemeindenIn,
    link,
    orgZuGemeinde,
    sgIn,
    sgKurz,
    vermerk,
    zaehle,
} from '@/lib/hilfen';
import type { Organisation } from '@/types/bestand';

type Ort = { art: string; a: string; b: string };

/** Bezirke mit Gemeinden, Schulgemeinden und Rubriken; steht in der Seitenleiste unter dem Hauptmenü. */
export default function Gemeindebaum({ pfad }: { pfad: string }) {
    const [art = '', a = '', b = ''] = pfad
        .split('/')
        .slice(1)
        .map(decodeURIComponent);
    const ort = { art, a, b };
    const [suche, setSuche] = useState('');
    const f = suche.trim().toLowerCase();
    const leiste = useSidebar();
    // Eingeklappt zeigt die Leiste nur Symbole
    if (leiste?.collapsed && !leiste.sheet) {
        return null;
    }

    return (
        <nav className="navi" aria-label="Bezirke und Gemeinden">
            <p className="gruppe" aria-hidden="true">
                Bezirke und Gemeinden
            </p>
            <div className="px-1 pb-2">
                <SearchField
                    placeholder="Gemeinde suchen"
                    aria-label="Gemeinde im Menü suchen"
                    value={suche}
                    onValueChange={setSuche}
                />
            </div>
            <ul className="baum">
                {D.bezirke.map((bezirk) => (
                    <Bezirk key={bezirk} b={bezirk} ort={ort} f={f} />
                ))}
            </ul>
        </nav>
    );
}

function Eintrag({
    href,
    aktiv,
    titel,
    extra,
    children,
}: {
    href: string;
    aktiv: boolean;
    titel?: string;
    extra?: ReactNode;
    children: ReactNode;
}) {
    const leiste = useSidebar();
    return (
        <Link
            href={href}
            onClick={() => leiste?.setOpenSheet(false)}
            title={titel || undefined}
            aria-current={aktiv ? 'page' : undefined}
        >
            <span className="nl">{children}</span>
            {extra}
        </Link>
    );
}

function bezirkVon({ art, a }: Ort): string {
    if (art === 'bezirk' || art === 'gemeinde') {
        return a;
    }
    if (art === 'org') {
        return ORG[a]?.bezirk ?? '';
    }
    return art === 'sg'
        ? (D.schulgemeinden.find((s) => s.name === a)?.bezirk ?? '')
        : '';
}

/** Ein Bezirk zum Aufklappen. Der Inhalt wird erst gezeichnet, wenn er offen ist. */
function Bezirk({ b, ort, f }: { b: string; ort: Ort; f: string }) {
    const aktiv = bezirkVon(ort) === b;
    const [wahl, setWahl] = useState<{ offen: boolean; aktiv: boolean }>({
        offen: aktiv,
        aktiv,
    });
    // Wechselt die Seite in diesen Bezirk, klappt er auf; sonst gilt die Wahl der Person
    if (wahl.aktiv !== aktiv) {
        setWahl({ offen: aktiv || wahl.offen, aktiv });
    }

    const gem = gemeindenIn(b);
    const sgs = sgIn(b);
    const schulen = eschulen(b);
    const ganz = f !== '' && b.toLowerCase().includes(f);
    const passt = (...texte: string[]) =>
        f === '' ||
        ganz ||
        texte.some((text) => text.toLowerCase().includes(f));
    const gemTreffer = gem.filter((g) => passt(g.gemeinde + vermerk(g)));
    const sgTreffer = sgs.filter((s) => passt(`${s.name} (${sgKurz(s)})`));
    const schulTreffer = schulen.filter((o) => passt(o.kurz));
    if (f && gemTreffer.length + sgTreffer.length + schulTreffer.length === 0) {
        return null;
    }
    const erfasst = gem.filter(orgZuGemeinde).length;
    const orgs = D.organisationen.filter((o) => o.bezirk === b).length;
    const offen = f !== '' || wahl.offen;

    return (
        <li>
            <details open={offen}>
                <summary
                    onClick={(e) => {
                        e.preventDefault();
                        setWahl({ offen: !wahl.offen, aktiv });
                    }}
                >
                    <ChevronRight className="pfeil" aria-hidden />
                    <span className="nl">Bezirk {b}</span>
                    <span
                        className="anz"
                        title={`${erfasst} von ${gem.length} Gemeinden analysiert`}
                    >
                        {erfasst} / <strong>{gem.length}</strong>
                    </span>
                </summary>
                {offen ? (
                    <ul>
                        <li>
                            <Eintrag
                                href={link('bezirk', b)}
                                aktiv={ort.art === 'bezirk' && ort.a === b}
                                extra={
                                    orgs ? (
                                        <span className="anz">{orgs} ✓</span>
                                    ) : null
                                }
                            >
                                Übersicht Bezirk
                            </Eintrag>
                        </li>
                        <li className="zweig" aria-hidden="true">
                            Politische Gemeinden
                        </li>
                        {gemTreffer.map((g) => {
                            const o = orgZuGemeinde(g);
                            const text = g.gemeinde + vermerk(g);
                            return o ? (
                                <OrgEintrag
                                    key={g.gemeinde}
                                    o={o}
                                    ort={ort}
                                    text={text}
                                    titel={egTitel(g.einheit)}
                                />
                            ) : (
                                <li key={g.gemeinde}>
                                    <Eintrag
                                        href={link('gemeinde', b, g.gemeinde)}
                                        aktiv={
                                            ort.art === 'gemeinde' &&
                                            ort.b === g.gemeinde
                                        }
                                        titel={egTitel(g.einheit)}
                                    >
                                        {text}
                                    </Eintrag>
                                </li>
                            );
                        })}
                        <li className="zweig" aria-hidden="true">
                            Schulgemeinden
                        </li>
                        {sgs.length === 0 ? (
                            <li className="leer">
                                keine Schulgemeinden (alle Einheitsgemeinden)
                            </li>
                        ) : null}
                        {sgTreffer.map((s) => {
                            const o = s.org ? ORG[s.org] : null;
                            const text = `${s.name} (${sgKurz(s)})`;
                            return o ? (
                                <OrgEintrag
                                    key={s.name}
                                    o={o}
                                    ort={ort}
                                    text={text}
                                    titel={artTitel(s.kuerzel)}
                                />
                            ) : (
                                <li key={s.name}>
                                    <Eintrag
                                        href={link('sg', s.name)}
                                        aktiv={
                                            ort.art === 'sg' && ort.a === s.name
                                        }
                                        titel={artTitel(s.kuerzel)}
                                    >
                                        {text}
                                    </Eintrag>
                                </li>
                            );
                        })}
                        {schulTreffer.length ? (
                            <li className="zweig" aria-hidden="true">
                                Schulen der Einheitsgemeinden
                            </li>
                        ) : null}
                        {schulTreffer.map((o) => (
                            <OrgEintrag
                                key={o.id}
                                o={o}
                                ort={ort}
                                text={`${o.kurz} (${o.kuerzel || 'EG'})`}
                                titel={`Schule der Einheitsgemeinde – ${artTitel(o.kuerzel || 'EG')}`}
                            />
                        ))}
                    </ul>
                ) : null}
            </details>
        </li>
    );
}

/** Erfasste Organisation; ist sie offen, folgen ihre Rubriken. */
function OrgEintrag({
    o,
    ort,
    text,
    titel,
}: {
    o: Organisation;
    ort: Ort;
    text: string;
    titel: string;
}) {
    const aktiv = ort.art === 'org' && ort.a === o.id;
    return (
        <li>
            <Eintrag
                href={link('org', o.id)}
                aktiv={aktiv && !ort.b}
                titel={titel}
                extra={
                    <span className="ok" title="erfasst">
                        ✓
                    </span>
                }
            >
                {text}
            </Eintrag>
            {aktiv ? (
                <ul className="rubriken">
                    {o.sections.map((s, i) => (
                        <li key={i}>
                            <Eintrag
                                href={link('org', o.id, String(i))}
                                aktiv={ort.b.split('-')[0] === String(i)}
                                extra={<span className="anz">{zaehle(s)}</span>}
                            >
                                {s.titel}
                            </Eintrag>
                        </li>
                    ))}
                </ul>
            ) : null}
        </li>
    );
}
