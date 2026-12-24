import { Alert } from '@eduksx/ui';
import { Link, router } from '@inertiajs/react';
import { useReducer } from 'react';
import {
    Badge,
    Extern,
    Kopf,
    StufeBadge,
    TypBadge,
    TypLegende,
} from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import OrgWahl from '@/components/org-wahl';
import {
    pflichtStand,
    RelevanzFeld,
    useDarfPflegen,
} from '@/components/relevanz';
import Titel from '@/components/titel';
import { D, ORG } from '@/lib/bestand';
import { letzteFassung, link, SYM } from '@/lib/hilfen';
import type { Katalogeintrag, Organisation } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';
import Zuordnen from '@/components/zuordnen';

const STUFEN = ['P', 'B', 'O'];

/** Pflichtkatalog mit Abgleich; für eine Organisation lässt sich «keine Relevanz» erfassen. */
export default function Pflicht({
    org: id,
    notizen,
}: {
    org: string | null;
    /** Bemerkungen der Redaktion je Katalogeintrag, nur mit Recht zur Pflege. */
    notizen: Record<string, string>;
}) {
    const PK = D.pflichtkatalog;
    const org = id ? ORG[id] : null;
    const pflegen = useDarfPflegen(id);
    // keine_relevanz steht in D; nach dem Speichern neu zeichnen
    const [, neuZeichnen] = useReducer((n: number) => n + 1, 0);
    const gesetz = D.texte.erlasse[PK.grundlage.ls];
    const anwendbar = D.organisationen.filter(
        (o) => D.matrix.pflicht[o.id].relevanz === 'ja',
    );
    return (
        <>
            <Titel>{`Pflichtkatalog${org ? ` · ${org.kurz}` : ''}`}</Titel>
            <Kopf
                titel={`Pflichtkatalog Schulgemeinde${org ? ` · ${org.kurz}` : ''}`}
                unter="Welche Dokumente gehören in die systematische Rechtssammlung einer Zürcher Schulgemeinde? Einstufung Pflicht / bedingte Pflicht / optional und Abgleich mit den erfassten Rechtssammlungen."
            />
            <Alert variant="warning" className="mb-4">
                <strong>{`Status: ${PK.status}. `}</strong>
                {`Quelle: ${PK.quelle} – `}
                <Extern
                    url="https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/main/prototypen/rechtssammlung/quellen/pflichtdokumente_schulgemeinde_zh.md"
                    text="Recherche ansehen ↗"
                />
                .
            </Alert>
            <section className="karte">
                <h2>Grundlage</h2>
                <p>
                    {PK.grundlage.text}{' '}
                    {gesetz ? (
                        <Link
                            href={link(
                                'text',
                                PK.grundlage.ls,
                                letzteFassung(PK.grundlage.ls),
                            )}
                        >
                            Gemeindegesetz (Textfassung) →
                        </Link>
                    ) : null}
                </p>
                <ul className="small">
                    {STUFEN.map((stufe) => (
                        <li key={stufe}>
                            <StufeBadge st={stufe} /> {PK.stufen[stufe]}
                        </li>
                    ))}
                </ul>
                <ul className="small">
                    {PK.hinweise.map((x) => (
                        <li key={x}>{x}</li>
                    ))}
                </ul>
                <p className="small">
                    <Extern
                        url={PK.vsa_pdf}
                        text="Volksschulamt – Rechtsgrundlagen für Schulbehörden (PDF) ↗"
                    />
                </p>
            </section>
            <div className="filterzeile">
                <span className="small">Für Organisation: </span>
                <OrgWahl
                    wert={id}
                    leer="– alle (Übersicht) –"
                    onWahl={(wahl) =>
                        router.visit(link('pflicht', wahl), {
                            preserveScroll: true,
                        })
                    }
                />
                {org ? (
                    <Link
                        className="small"
                        href={link('org', org.id)}
                    >{`Rechtssammlung ${org.kurz} →`}</Link>
                ) : null}
            </div>
            {org ? (
                <Alert className="mb-4">
                    <strong>Keine Relevanz: </strong>
                    {`Bei Dokumenten, die bei ${org.name} nicht vorhanden sind, setzt die Redaktion «keine Relevanz» – mit Grund (gibt es nicht, muss nicht geregelt werden, anderswo geregelt). Solche Einträge zählen nicht zur Vollständigkeit.`}
                    {pflegen
                        ? ''
                        : ' Zum Erfassen als Redaktion dieser Organisation anmelden.'}
                </Alert>
            ) : null}
            <TypLegende />
            <Vollstaendigkeit pflegen={pflegen} />
            {PK.kategorien.map((k) => (
                <section key={k.nr} className="karte">
                    <h2>{`${k.nr}. ${k.titel}`}</h2>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    {[
                                        'Dokument',
                                        'Einstufung',
                                        'Typ (Vorschlag)',
                                        'Aufnahme in die Rechtssammlung',
                                        'Grundlage / Quelle',
                                        org ? `Bei ${org.kurz}` : 'Vorhanden',
                                    ].map((x) => (
                                        <th key={x} scope="col">
                                            {x}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {k.eintraege.map((e) => (
                                    <tr key={e.id}>
                                        <th scope="row">{e.dokument}</th>
                                        <td>
                                            <StufeBadge st={e.stufe} />
                                        </td>
                                        <td>
                                            <TypBadge t={e.typ} />
                                        </td>
                                        <td>{e.aufnahme}</td>
                                        <td>
                                            <Extern
                                                url={e.quelle_url}
                                                text={`${e.quelle} ↗`}
                                            />
                                            {e.bemerkung ? (
                                                <div className="small muted">
                                                    {e.bemerkung}
                                                </div>
                                            ) : null}
                                        </td>
                                        {org ? (
                                            <td className="bei-org">
                                                <BeiOrganisation
                                                    o={org}
                                                    e={e}
                                                />
                                                {pflegen ? (
                                                    <div>
                                                        <Zuordnen
                                                            o={org}
                                                            zeile={e.id}
                                                        />
                                                    </div>
                                                ) : null}
                                                {D.matrix.zellen[e.id]?.[org.id]
                                                    ?.status === 'ja' ? null : (
                                                    <RelevanzFeld
                                                        key={org.id}
                                                        o={org}
                                                        e={e}
                                                        notiz={
                                                            notizen[e.id] ?? ''
                                                        }
                                                        pflegen={pflegen}
                                                        nachher={neuZeichnen}
                                                    />
                                                )}
                                            </td>
                                        ) : (
                                            <td className="nowrap">
                                                <Anteil
                                                    teil={
                                                        anwendbar.filter(
                                                            (o) =>
                                                                D.matrix.zellen[
                                                                    e.id
                                                                ]?.[o.id]
                                                                    ?.status ===
                                                                'ja',
                                                        ).length
                                                    }
                                                    ganz={anwendbar.length}
                                                />
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
            ))}
        </>
    );
}

function Anteil({ teil, ganz }: { teil: number; ganz: number }) {
    return (
        <>
            <span className="balken klein" aria-hidden="true">
                <span
                    style={{
                        width: `${Math.round((100 * teil) / Math.max(1, ganz))}%`,
                    }}
                />
            </span>
            {` ${teil} / ${ganz}`}
        </>
    );
}

function BeiOrganisation({ o, e }: { o: Organisation; e: Katalogeintrag }) {
    const zelle = D.matrix.zellen[e.id]?.[o.id];
    const [zeichen, ton, wort] = SYM[zelle?.status ?? 'nein'];
    return (
        <Badge
            cls={ton}
            sym={zeichen}
            text={wort}
            title={zelle?.docs.map((d) => d.titel).join('; ') || wort}
        />
    );
}

function Vollstaendigkeit({ pflegen }: { pflegen: boolean }) {
    return (
        <section className="karte">
            <h2>Vollständigkeit je Organisation</h2>
            <p className="small muted">
                Gezählt sind Dokumente, deren Titel eindeutig zum Katalogeintrag
                passt (✓). Bedingte und optionale Dokumente fehlen oft zu Recht
                – massgebend ist, ob die Gemeinde die Aufgabe wahrnimmt.
            </p>
            <Tabellenrahmen>
                <table className="kompakt">
                    <thead>
                        <tr>
                            {[
                                'Organisation',
                                'Anwendbar',
                                'Pflicht (P)',
                                'Bedingt (B)',
                                'Optional (O)',
                                'Keine Relevanz',
                                'Ansichten',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {D.organisationen.map((o) => {
                            const { relevanz, grund } = D.matrix.pflicht[o.id];
                            const stand = pflichtStand(o);
                            return (
                                <tr key={o.id}>
                                    <th scope="row">
                                        <Link href={link('org', o.id)}>
                                            {o.kurz}
                                        </Link>
                                        <div className="small muted">
                                            {o.typ}
                                        </div>
                                    </th>
                                    <td className="small" title={grund}>
                                        {relevanz}
                                    </td>
                                    {STUFEN.map((stufe) => (
                                        <td key={stufe} className="nowrap">
                                            <Anteil
                                                teil={stand.stufen[stufe][0]}
                                                ganz={stand.stufen[stufe][1]}
                                            />
                                        </td>
                                    ))}
                                    <td className="zahlrechts">
                                        {stand.keineRelevanz || '–'}
                                    </td>
                                    <td className="nowrap">
                                        <Link
                                            className={knopf('outline', 'sm')}
                                            href={link('pflicht', o.id)}
                                        >
                                            {pflegen ? 'Erfassen' : 'Katalog'}
                                        </Link>{' '}
                                        <Link
                                            className={knopf('outline', 'sm')}
                                            href={link('matrix', o.id)}
                                        >
                                            Matrix
                                        </Link>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </section>
    );
}
