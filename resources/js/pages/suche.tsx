import { Alert, Button } from '@eduksx/ui';
import { Link, router } from '@inertiajs/react';
import { type FormEvent, Fragment, type ReactNode, useState } from 'react';
import { Kopf } from '@/components/bausteine';
import OrgWahl from '@/components/org-wahl';
import Titel from '@/components/titel';
import { anzahl } from '@/lib/hilfen';

type Treffer = {
    legal_act_id: string;
    title: string;
    publisher_name: string;
    version_label: string | null;
    location: string | null;
    excerpt: string;
    url: string | null;
};

type Filter = {
    org: string | null;
    ebene: string | null;
    thema: string | null;
    /** JJJJ-MM-TT; ohne Angabe gilt heute */
    stichtag: string | null;
};

const EBENEN: [string, string][] = [
    ['federal', 'Bund'],
    ['cantonal', 'Kanton'],
    ['municipal', 'Gemeinden'],
];

/** Suche in Titeln und Texten aller Erlasse. Fundstellen wie «LS 412.100 § 12» führen direkt zur Bestimmung. */
export default function Suche({
    q,
    filter,
    themen,
    ergebnis,
}: {
    q: string;
    filter: Filter;
    themen: { id: string; titel: string }[];
    /** null = noch nichts gesucht */
    ergebnis: {
        fundstelle: Treffer | null;
        ist_fundstelle: boolean;
        treffer: Treffer[];
        mehr: boolean;
        woerter: string[];
    } | null;
}) {
    const [text, setText] = useState(q);
    const [laedt, setLaedt] = useState(false);
    const suchen = (neu: Partial<Filter> = {}) => {
        const werte = Object.entries({ q: text.trim(), ...filter, ...neu });
        router.get(
            '/suche',
            Object.fromEntries(werte.filter(([, wert]) => wert)),
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLaedt(true),
                onFinish: () => setLaedt(false),
            },
        );
    };
    const absenden = (e: FormEvent) => {
        e.preventDefault();
        suchen();
    };
    return (
        <>
            <Titel>{q ? `Suche: ${q}` : 'Suche'}</Titel>
            <Kopf
                titel="Suche"
                unter="In Titeln und Texten von Bund, Kanton und Gemeinden. Alle Wörter müssen vorkommen. Eine Fundstelle wie «LS 412.100 § 12» führt direkt zur Bestimmung."
            />
            <form role="search" onSubmit={absenden}>
                <div className="filterzeile">
                    <input
                        type="search"
                        aria-label="Suchbegriff oder Fundstelle"
                        placeholder="z. B. Tagesstrukturen oder LS 412.100 § 28"
                        minLength={2}
                        maxLength={200}
                        required
                        value={text}
                        onChange={(e) => setText(e.target.value)}
                    />
                    <Button variant="outline" type="submit" disabled={laedt}>
                        {laedt ? 'Sucht …' : 'Suchen'}
                    </Button>
                </div>
                <div className="filterzeile">
                    <select
                        aria-label="Ebene"
                        value={filter.ebene ?? ''}
                        onChange={(e) =>
                            suchen({ ebene: e.target.value || null })
                        }
                    >
                        <option value="">alle Ebenen</option>
                        {EBENEN.map(([wert, name]) => (
                            <option key={wert} value={wert}>
                                {name}
                            </option>
                        ))}
                    </select>
                    <OrgWahl
                        wert={filter.org}
                        leer="alle Organisationen"
                        beschriftung="Organisation"
                        onWahl={(org) => suchen({ org })}
                    />
                    <select
                        aria-label="Thema"
                        value={filter.thema ?? ''}
                        onChange={(e) =>
                            suchen({ thema: e.target.value || null })
                        }
                    >
                        <option value="">alle Themen</option>
                        {themen.map((t) => (
                            <option key={t.id} value={t.id}>
                                {t.titel}
                            </option>
                        ))}
                    </select>
                    <label className="small">
                        Stichtag{' '}
                        <input
                            type="date"
                            key={filter.stichtag}
                            defaultValue={filter.stichtag ?? ''}
                            onBlur={(e) => {
                                const wert = e.target.value || null;
                                if (wert !== filter.stichtag) {
                                    suchen({ stichtag: wert });
                                }
                            }}
                        />
                    </label>
                </div>
            </form>
            {ergebnis ? <Ergebnis {...ergebnis} filter={filter} /> : null}
        </>
    );
}

function Ergebnis({
    fundstelle,
    ist_fundstelle,
    treffer,
    mehr,
    woerter,
    filter,
}: {
    fundstelle: Treffer | null;
    ist_fundstelle: boolean;
    treffer: Treffer[];
    mehr: boolean;
    woerter: string[];
    filter: Filter;
}) {
    const stand = filter.stichtag
        ? `, gültig am ${filter.stichtag.split('-').reverse().join('.')}`
        : '';
    return (
        <section aria-labelledby="ergebnis">
            <h2 id="ergebnis" role="status">
                {fundstelle
                    ? `Fundstelle${stand}`
                    : mehr
                      ? `Die ersten ${treffer.length} Treffer${stand}`
                      : `${treffer.length ? anzahl(treffer.length, 'Treffer', 'Treffer') : 'Keine Treffer'}${stand}`}
            </h2>
            {ist_fundstelle && !fundstelle ? (
                <Alert className="mb-4">
                    Diese Fundstelle ist in Codex nicht erfasst oder galt am
                    Stichtag nicht. Gesucht wurde darum im Text.
                </Alert>
            ) : null}
            {fundstelle ? <Karte t={fundstelle} woerter={[]} /> : null}
            {treffer.map((t) => (
                <Karte key={t.legal_act_id} t={t} woerter={woerter} />
            ))}
            {mehr ? (
                <p className="muted">
                    Es gibt weitere Treffer. Ein zusätzliches Wort oder ein
                    Filter grenzt sie ein.
                </p>
            ) : null}
        </section>
    );
}

function Karte({ t, woerter }: { t: Treffer; woerter: string[] }) {
    return (
        <article className="karte treffer">
            <h3>
                <Ziel url={t.url}>{hervorheben(t.title, woerter)}</Ziel>
            </h3>
            <p className="small muted">
                {[t.publisher_name, t.version_label, t.location]
                    .filter(Boolean)
                    .join(' · ')}
            </p>
            {t.excerpt ? (
                <p className="auszug">
                    {hervorheben(t.excerpt, woerter)}
                    {woerter.length && t.excerpt.length > 200 ? ' …' : ''}
                </p>
            ) : null}
        </article>
    );
}

/** Eigene Seiten öffnen in der Anwendung, Originale in einem neuen Fenster. */
function Ziel({ url, children }: { url: string | null; children: ReactNode }) {
    const ziel = url ? new URL(url, window.location.origin) : null;
    if (!ziel) {
        return children;
    }
    return ziel.origin === window.location.origin ? (
        <Link href={ziel.pathname + ziel.hash}>{children}</Link>
    ) : (
        <a href={ziel.href} target="_blank" rel="noopener">
            {children} ↗
        </a>
    );
}

function hervorheben(text: string, woerter: string[]): ReactNode {
    if (!woerter.length) {
        return text;
    }
    const muster = woerter.map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
    return text
        .split(new RegExp(`(${muster.join('|')})`, 'giu'))
        .map((teil, i) =>
            i % 2 ? (
                <mark key={i}>{teil}</mark>
            ) : (
                <Fragment key={i}>{teil}</Fragment>
            ),
        );
}
