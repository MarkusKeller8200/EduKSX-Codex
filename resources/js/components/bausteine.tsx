import { Alert, Badge as Kennzeichen, type BadgeVariant, cn } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';
import { knopf } from '@/components/knopf';
import { D } from '@/lib/bestand';
import {
    artTitel,
    egKurz,
    egTitel,
    istUrl,
    kurzUrl,
    link,
    orgTraeger,
} from '@/lib/hilfen';
import type { Organisation } from '@/types/bestand';

export type Ton =
    | 'neutral'
    | 'info'
    | 'violett'
    | 'erfolg'
    | 'warnung'
    | 'fehler';

const BADGE: Record<Ton, BadgeVariant> = {
    neutral: 'outline',
    info: 'info',
    violett: 'outline',
    erfolg: 'success',
    warnung: 'warning',
    fehler: 'destructive',
};

const VIOLETT =
    'border-value-violet-border bg-value-violet-soft text-value-violet-foreground';

export function Badge({
    cls,
    sym,
    text,
    title,
}: {
    cls: Ton;
    sym: string;
    text: ReactNode;
    title?: string;
}) {
    return (
        <Kennzeichen
            variant={BADGE[cls]}
            title={title}
            className={cn(
                'max-w-full max-sm:whitespace-normal',
                cls === 'violett' && VIOLETT,
            )}
        >
            <span aria-hidden="true">{sym}</span>
            {text}
        </Kennzeichen>
    );
}

export function Status({ erfasst }: { erfasst: boolean }) {
    return erfasst ? (
        <Badge cls="erfolg" sym="✓" text="erfasst" />
    ) : (
        <Badge cls="neutral" sym="○" text="offen" />
    );
}

/** Link nach aussen. Ohne Text oder mit einer Adresse als Text steht die gekürzte Adresse. */
export function Extern({
    url,
    text,
    className,
}: {
    url: string;
    text?: string;
    className?: string;
}) {
    const roh = (text ?? url).replace(/ ↗$/, '');
    return (
        <a
            href={url}
            target="_blank"
            rel="noopener"
            title={url}
            className={className}
        >
            {istUrl(roh) ? `${kurzUrl(roh)} ↗` : text}
        </a>
    );
}

export function ArtBadge({ k }: { k: string | null | undefined }) {
    return k ? (
        <Kennzeichen variant="outline" title={artTitel(k)}>
            {k}
        </Kennzeichen>
    ) : null;
}

export function Kopf({
    titel,
    unter,
    aktionen,
}: {
    titel: string;
    unter?: ReactNode;
    aktionen?: ReactNode;
}) {
    return (
        <div className="seitenkopf">
            <div>
                <h1>{titel}</h1>
                {unter ? <p className="muted">{unter}</p> : null}
            </div>
            {aktionen ? <div className="aktionen">{aktionen}</div> : null}
        </div>
    );
}

export function Fakten({ paare }: { paare: [string, ReactNode][] }) {
    return (
        <dl className="fakten">
            {paare.map((p, i) => (
                <Fragment key={i}>
                    <dt>{p[0]}</dt>
                    <dd>{p[1]}</dd>
                </Fragment>
            ))}
        </dl>
    );
}

export function Kennzahl({
    href,
    titel,
    zahl,
    unter,
}: {
    href: string;
    titel: string;
    zahl: ReactNode;
    unter: ReactNode;
}) {
    return (
        <Link className="karte kachel" href={href}>
            <div className="titel">{titel}</div>
            <div className="zahl">{zahl}</div>
            <div className="small muted">{unter}</div>
        </Link>
    );
}

export function Balken({
    teil,
    ganz,
    text,
}: {
    teil: number;
    ganz: number;
    text?: string;
}) {
    const anteil = ganz ? Math.round((teil / ganz) * 100) : 0;
    return (
        <span className="fortschritt">
            <span
                className="balken"
                role="img"
                aria-label={text || `${teil} von ${ganz}`}
            >
                <span style={{ width: `${anteil}%` }} />
            </span>
            <span className="small muted">{text || `${teil} / ${ganz}`}</span>
        </span>
    );
}

const KLASSEN: Record<string, Ton> = {
    A: 'violett',
    B: 'info',
    C: 'neutral',
    D: 'neutral',
    E: 'warnung',
    F: 'neutral',
};

export function KlasseBadge({ k }: { k: string }) {
    const titel =
        D.rechtsgrundlagen.quellenklassen.find((q) => q.klasse === k)?.titel ??
        '';
    return <Badge cls={KLASSEN[k] ?? 'neutral'} sym={k} text={titel} />;
}

const EBENE_BADGE: Record<string, [Ton, string]> = {
    International: ['neutral', 'INT'],
    Interkantonal: ['info', 'IK'],
    Bund: ['info', 'CH'],
    Kanton: ['violett', 'ZH'],
    Bezirk: ['neutral', 'BZ'],
    Gemeinde: ['warnung', 'G'],
};

export function EbeneBadge({ e }: { e: string }) {
    const b = EBENE_BADGE[e] ?? ['neutral', ''];
    return <Badge cls={b[0]} sym={b[1]} text={e} />;
}

export function ThemenLinks({
    themen,
    ausser,
}: {
    themen: string[][];
    ausser?: string;
}) {
    const t = themen.filter((x) => x[0] !== ausser);
    if (!t.length) return null;
    return (
        <span>
            {t.map((x, i) => (
                <Fragment key={i}>
                    {i ? ', ' : ''}
                    <Link href={link('hierarchie', x[0])}>{x[1]}</Link>
                </Fragment>
            ))}
        </span>
    );
}

const LF_SYM: Record<string, [Ton, string, string]> = {
    ja: ['erfolg', '✓', 'erfüllt'],
    unsicher: ['warnung', '?', 'prüfen'],
    nein: ['fehler', '✗', 'nicht erfüllt'],
    info: ['info', 'ℹ', 'Hinweis'],
};

export function LfBadge({ st }: { st: string }) {
    const x = LF_SYM[st];
    return <Badge cls={x[0]} sym={x[1]} text={x[2]} />;
}

export function LfZusammenfassung({ o }: { o: Organisation }) {
    const zahl = (status: string) =>
        o.leitfaden.filter((p) => p.status === status).length;
    return (
        <span>
            <Badge cls="erfolg" sym="✓" text={zahl('ja')} />{' '}
            <Badge cls="warnung" sym="?" text={zahl('unsicher')} />{' '}
            <Badge cls="fehler" sym="✗" text={zahl('nein')} />
        </span>
    );
}

export function TypBadge({ t }: { t: string }) {
    const T = D.pflichtkatalog.doktypen[t] ?? ['', ''];
    return (
        <Kennzeichen
            variant="outline"
            className={`doktyp-${t === 'A/B' ? 'AB' : t === '–' ? 'x' : t === '?' ? 'q' : t}`}
            title={`Typ ${t}: ${T[0]} – ${T[1]} (Vorschlag, ${D.pflichtkatalog.doktyp_status})`}
        >{`Typ ${t}`}</Kennzeichen>
    );
}

export function TypLegende() {
    const PK = D.pflichtkatalog;
    return (
        <section className="karte">
            <h2>Dokumenttyp A/B/C</h2>
            <Alert variant="warning" className="mb-4">
                <strong>{`Vorschlag – ${PK.doktyp_status}. `}</strong>Die
                Einstufung ist aus Stufe, Aufnahmeregel und Titel abgeleitet und
                noch nicht fachlich abgenommen. Massgebend ist, ob ein Dokument
                rechtsetzend ist (generell-abstrakt, allgemein verbindlich).
            </Alert>
            <ul className="small">
                {Object.keys(PK.doktypen).map((t, i) => (
                    <li key={i}>
                        <TypBadge t={t} /> <strong>{PK.doktypen[t][0]}</strong>
                        {` – ${PK.doktypen[t][1]}`}
                    </li>
                ))}
            </ul>
        </section>
    );
}

const STUFE: Record<string, BadgeVariant> = {
    P: 'destructive',
    B: 'warning',
    O: 'outline',
};

export function StufeBadge({ st }: { st: string }) {
    return (
        <Kennzeichen
            variant={STUFE[st]}
            className="min-w-6 justify-center font-semibold"
            title={D.pflichtkatalog.stufen[st]}
        >
            {st}
        </Kennzeichen>
    );
}

export function PflichtKurz({ o }: { o: Organisation }) {
    const z = D.matrix.pflicht[o.id];
    if (!z) return null;
    return (
        <div className="small mz-pflicht" title={z.grund}>
            {['P', 'B', 'O'].map((st, i) => (
                <span
                    key={i}
                    className="nowrap"
                >{`${st} ${z.stufen[st][0]}/${z.stufen[st][1]} `}</span>
            ))}
            {z.relevanz !== 'ja' ? (
                <div className="muted">
                    {z.relevanz === 'nein'
                        ? 'Katalog nicht anwendbar'
                        : 'teilweise anwendbar'}
                </div>
            ) : null}
        </div>
    );
}

export function Reiter({ o, aktiv }: { o: Organisation; aktiv: string }) {
    const r = [
        ['', 'Steckbrief und Struktur'],
        ['ansicht-nachbau', 'Demoseite (Nachbau)'],
        ['ansicht-iframe', 'iFrame-Variante'],
        ['ansicht-vergleich', 'Original ⟷ Nachbau'],
        ['ansicht-matrix', 'Matrix-Spalte'],
    ];
    return (
        <nav className="reiter" aria-label="Ansicht wählen">
            {r.map((x, i) => (
                <Link
                    key={i}
                    href={link('org', o.id, x[0])}
                    aria-current={aktiv === x[0] ? 'page' : undefined}
                    className="reiterlink"
                >
                    {x[1]}
                </Link>
            ))}
        </nav>
    );
}

export function KopfOrg({ o, aktiv }: { o: Organisation; aktiv: string }) {
    return (
        <>
            <Kopf
                titel={
                    o.name +
                    (o.kuerzel
                        ? ` (${o.kuerzel}${o.kuerzel_sicher === false ? ' ?' : ''})`
                        : o.einheit
                          ? ` (${egKurz(o.einheit)})`
                          : '')
                }
                unter={`${o.typ + (o.einheit ? ` · ${egTitel(o.einheit)}` : '')} · Bezirk ${o.bezirk}${o.sitz ? ` · Sitz ${o.sitz}` : ''}`}
                aktionen={
                    <>
                        <a
                            className={knopf()}
                            href={`/demo/${o.id}`}
                            target="_blank"
                            rel="noopener"
                        >
                            Demoseite ↗
                        </a>{' '}
                        <Extern url={o.rs_url} text="Original ↗" />
                        {orgTraeger(o) ? (
                            <>
                                {' '}
                                <Link
                                    className={knopf()}
                                    href={link('standorte', orgTraeger(o))}
                                >
                                    Standorte
                                </Link>
                            </>
                        ) : null}
                    </>
                }
            />
            <Reiter o={o} aktiv={aktiv} />
        </>
    );
}
