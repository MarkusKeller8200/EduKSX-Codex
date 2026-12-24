import { Alert, Button } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import { Badge, Extern, Kopf, TypBadge } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import PdfVorschau from '@/components/pdf-vorschau';
import Titel from '@/components/titel';
import { VersionKnopf } from '@/components/versionen';
import { D, ORG } from '@/lib/bestand';
import { link, zaehle } from '@/lib/hilfen';
import type { Dokument, Rubrik } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

/** Rubrik einer Rechtssammlung mit Unterordnern und Dokumenten. */
export default function RubrikSeite({
    org,
    pfad,
}: {
    org: string;
    pfad: number[];
}) {
    const o = ORG[org];
    const weg: Rubrik[] = [];
    let kinder = o.sections;
    for (const i of pfad) {
        weg.push(kinder[i]);
        kinder = kinder[i].kinder;
    }
    const n = weg[weg.length - 1];
    const umfang = zaehle(n);

    return (
        <>
            <Titel>{`${n.titel} – ${o.kurz}`}</Titel>
            <nav className="small muted" aria-label="Pfad">
                <Link href={link('org', o.id)}>{o.name}</Link>
                {weg.map((r, x) => (
                    <Fragment key={x}>
                        {' '}
                        ›{' '}
                        {x === weg.length - 1 ? (
                            <strong aria-current="page">{r.titel}</strong>
                        ) : (
                            <Link
                                href={link(
                                    'org',
                                    o.id,
                                    pfad.slice(0, x + 1).join('-'),
                                )}
                            >
                                {r.titel}
                            </Link>
                        )}
                    </Fragment>
                ))}
            </nav>
            <Kopf
                titel={n.titel}
                unter={`${umfang} Dokumente`}
                aktionen={
                    <Link className={knopf()} href={link('org', o.id)}>
                        ← Struktur
                    </Link>
                }
            />
            {n.dokumente.length ? <Dokumente dokumente={n.dokumente} /> : null}
            {n.kinder.map((k, i) => (
                <Abschnitt key={i} k={k} ebene={2} />
            ))}
            {umfang ? null : (
                <Alert className="mb-4">
                    Diese Rubrik ist in der Original-Rechtssammlung leer.
                </Alert>
            )}
        </>
    );
}

function Abschnitt({ k, ebene }: { k: Rubrik; ebene: 2 | 3 }) {
    const Ueberschrift = ebene === 2 ? 'h2' : 'h3';
    const umfang = zaehle(k);
    return (
        <>
            <Ueberschrift>{`${k.titel} (${umfang})`}</Ueberschrift>
            {k.dokumente.length ? <Dokumente dokumente={k.dokumente} /> : null}
            {k.kinder.map((kk, i) => (
                <Abschnitt key={i} k={kk} ebene={3} />
            ))}
            {umfang ? null : <p className="muted">Keine Dokumente.</p>}
        </>
    );
}

function Dokumente({ dokumente }: { dokumente: Dokument[] }) {
    const [vorschau, setVorschau] = useState<Dokument | null>(null);
    const gueltig = dokumente.some((d) => d.gueltig_seit);
    return (
        <Tabellenrahmen>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Dokument</th>
                        <th
                            scope="col"
                            title={`Dokumenttyp A/B/C – Vorschlag, ${D.pflichtkatalog.doktyp_status}`}
                        >
                            Typ
                        </th>
                        {gueltig ? <th scope="col">Gültig seit</th> : null}
                        <th scope="col">Veröffentlicht</th>
                        <th scope="col">Version</th>
                        <th scope="col">Grösse</th>
                    </tr>
                </thead>
                <tbody>
                    {dokumente.map((d) => (
                        <tr key={d.vid}>
                            <td>
                                {d.url ? (
                                    <>
                                        <Extern url={d.url} text={d.titel} />{' '}
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`Vorschau ${d.titel}`}
                                            onClick={() => setVorschau(d)}
                                        >
                                            Vorschau
                                        </Button>{' '}
                                        {d.text ? (
                                            <Link
                                                className={knopf(
                                                    'outline',
                                                    'sm',
                                                )}
                                                aria-label={`Text ${d.titel}`}
                                                href={link('dokument', d.vid)}
                                            >
                                                Text
                                            </Link>
                                        ) : null}
                                    </>
                                ) : (
                                    <>
                                        {d.titel}{' '}
                                        <Badge
                                            cls="warnung"
                                            sym="!"
                                            text="kein Link"
                                        />
                                    </>
                                )}
                            </td>
                            <td>{d.typ ? <TypBadge t={d.typ} /> : null}</td>
                            {gueltig ? (
                                <td className="nowrap">
                                    {d.gueltig_seit || '–'}
                                </td>
                            ) : null}
                            <td className="nowrap">
                                {d.veroeffentlicht || '–'}
                                {d.datum_herkunft ? (
                                    <div className="small muted">
                                        {d.datum_herkunft === 'Datei'
                                            ? 'aus Datei'
                                            : 'laut Website'}
                                    </div>
                                ) : null}
                            </td>
                            <td>
                                <div className="nowrap">{d.version || '–'}</div>
                                <VersionKnopf
                                    titel={d.titel}
                                    versionen={d.versionen}
                                />
                            </td>
                            <td className="nowrap">{d.groesse}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
            {vorschau?.url ? (
                <PdfVorschau
                    titel={vorschau.titel}
                    url={vorschau.url}
                    rahmen={link('vorschau', vorschau.vid)}
                    onSchliessen={() => setVorschau(null)}
                />
            ) : null}
        </Tabellenrahmen>
    );
}
