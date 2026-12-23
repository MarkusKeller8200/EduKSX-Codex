import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Extern, Fakten, ThemenLinks } from '@/components/bausteine';
import { beispiele } from '@/components/hierarchie-grafik';
import { D } from '@/lib/bestand';
import { letzteFassung, link } from '@/lib/hilfen';
import type {
    Erlass,
    Hierarchie,
    Kante,
    Knoten,
    Organisation,
} from '@/types/bestand';

/** Angaben zum gewählten Erlass: Fakten, Verbindungen mit Belegstellen, Beschlüsse, kommunale Dokumente. */
export default function HierarchieDetail({
    H,
    gewaehlt,
    org,
}: {
    H: Hierarchie;
    gewaehlt: string | null;
    org: Organisation | null;
}) {
    const k = H.knoten.find((x) => x.id === gewaehlt);
    if (!k) {
        return (
            <section className="karte hierarchie-detail" aria-live="polite">
                <p className="muted">
                    Erlass anklicken, um Grundlage, Belegstellen und Versionen
                    zu sehen. Die Verbindungen des gewählten Erlasses werden
                    hervorgehoben.
                </p>
            </section>
        );
    }
    const text = k.ls ? D.texte.erlasse[k.ls] : undefined;
    const hoch = H.kanten.filter((x) => x.von === k.id);
    const runter = H.kanten.filter((x) => x.nach === k.id);
    const titel = (id: string) => H.knoten.find((x) => x.id === id)?.titel;
    return (
        <section className="karte hierarchie-detail" aria-live="polite">
            <h2>{k.titel}</h2>
            <Fakten paare={fakten(k, text, H.id)} />
            {hoch.length ? (
                <>
                    <h3>Übergeordnet</h3>
                    <ul>
                        {hoch.map((x, i) => (
                            <Beziehung
                                key={i}
                                x={x}
                                text={`stützt sich auf ${titel(x.nach)}`}
                            />
                        ))}
                    </ul>
                </>
            ) : null}
            {runter.length ? (
                <>
                    <h3>Untergeordnet</h3>
                    <ul>
                        {runter.map((x, i) => (
                            <Beziehung
                                key={i}
                                x={x}
                                text={`Grundlage für ${titel(x.von)}`}
                            />
                        ))}
                    </ul>
                </>
            ) : null}
            {text?.verweise.length ? (
                <p className="small">
                    <strong>Verweist (Fussnoten) auf: </strong>
                    {text.verweise
                        .slice(0, 8)
                        .map(([ziel, zahl]) => `${ziel} (${zahl})`)
                        .join(', ')}
                </p>
            ) : null}
            {k.liste ? (
                <>
                    <h3>Beschlüsse und Erlasse</h3>
                    <ul>
                        {k.liste.map((b, i) => (
                            <li key={i}>
                                <Dokument titel={b.titel} url={b.url} />
                                {b.hinweis ? (
                                    <span className="small muted">{` – ${b.hinweis}`}</span>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
            <Beispiele k={k} org={org} />
        </section>
    );
}

function fakten(
    k: Knoten,
    text: Erlass | undefined,
    thema: string,
): [string, ReactNode][] {
    const paare: [string, ReactNode][] = [
        ['Fundstelle', k.fundstelle],
        ['Art', k.art],
        [
            'Amtliche Fassung',
            k.url ? (
                <Extern
                    url={k.url}
                    text={
                        /fedlex/.test(k.url)
                            ? 'Fedlex ↗'
                            : k.ls
                              ? 'ZH-Lex ↗'
                              : 'zh.ch ↗'
                    }
                />
            ) : (
                '–'
            ),
        ],
        [
            'Textfassung',
            text ? (
                <Link href={link('text', k.ls, letzteFassung(k.ls ?? ''))}>
                    {text.voll
                        ? `Text und Änderungen (${text.fassungen.length} Fassungen)`
                        : 'Text (geltende Fassung)'}
                </Link>
            ) : (
                '–'
            ),
        ],
    ];
    if (k.hinweis) {
        paare.push(['Hinweis', k.hinweis]);
    }
    if (k.themen && k.themen.length > 1) {
        paare.push([
            'Kommt vor in',
            <ThemenLinks key="themen" themen={k.themen} ausser={thema} />,
        ]);
    }
    return paare;
}

function Dokument({ titel, url }: { titel: string; url: string | null }) {
    return url ? <Extern url={url} text={`${titel} ↗`} /> : titel;
}

function Beziehung({ x, text }: { x: Kante; text: string }) {
    return (
        <li>
            <strong>{text}</strong>
            {` – ${x.art}`}
            {x.verweise ? (
                <span className="small muted">{` · ${x.verweise} Verweise in den Fussnoten`}</span>
            ) : null}
            {x.status === 'bestaetigt' && x.maschinell ? (
                <span
                    className="small ok-mark"
                    title="In der maschinellen Auswertung der Textfassung gefunden"
                >{` ✓ maschinell bestätigt (${x.maschinell.art})`}</span>
            ) : null}
            {x.status === 'nur_hand' ? (
                <span
                    className="small muted"
                    title="Weder im Ingress, in § 1 noch in den Fussnoten gefunden – Verbindung von Hand gesetzt"
                >
                    {' · nur von Hand'}
                </span>
            ) : null}
            {[x.beleg, ...(x.weitere_belege ?? [])].map((b, i) =>
                b?.text ? (
                    <details key={i}>
                        <summary>{`Belegstelle ${b.fundstelle} ${b.stelle}`}</summary>
                        <p className="beleg">{b.text}</p>
                    </details>
                ) : null,
            )}
        </li>
    );
}

function Beispiele({ k, org }: { k: Knoten; org: Organisation | null }) {
    const liste = beispiele(k, org);
    if (!liste) {
        return null;
    }
    return (
        <>
            <h3>
                {org
                    ? `Dokumente in ${org.name}`
                    : 'Beispiele aus den erfassten Rechtssammlungen'}
            </h3>
            {liste.length ? (
                <ul>
                    {liste.map((b, i) => (
                        <li key={i}>
                            <Dokument titel={b.titel} url={b.url} />
                            {org ? null : (
                                <>
                                    {' – '}
                                    <Link href={link('org', b.org)}>
                                        {b.orgname}
                                    </Link>
                                </>
                            )}
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="muted">
                    In der erfassten Rechtssammlung nicht gefunden (Suche über
                    Titelstichwörter).
                </p>
            )}
        </>
    );
}
