import { Alert } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { Badge, Kopf, StufeBadge } from '@/components/bausteine';
import Titel from '@/components/titel';
import { link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Zelle = { vid: string; titel: string; nummer: string | null }[];
type Muster = {
    bereiche: {
        titel: string;
        eintraege: {
            id: string;
            nummer: string | null;
            gruppe: string;
            titel: string;
            stufe: string | null;
            bemerkung: string | null;
            zellen: Record<string, Zelle>;
        }[];
    }[];
    organisationen: { id: string; kurz: string; entschieden: number }[];
};

/** Mustersystematik: vorgeschlagene Nummern und Namen, daneben die Sammlungen, die damit arbeiten. */
export default function MusterSeite({ muster }: { muster: Muster }) {
    const orgs = muster.organisationen;
    const anzahl = muster.bereiche.reduce((n, b) => n + b.eintraege.length, 0);
    return (
        <>
            <Titel>Mustersystematik</Titel>
            <Kopf
                titel="Mustersystematik"
                unter={`Vorschlag für Nummer und Name von ${anzahl} Dokumenten einer Schulgemeinde. Die Nutzung ist freiwillig, eigene Nummern und Bezeichnungen bleiben möglich.`}
            />
            <Alert variant="warning" className="mb-4">
                <strong>Vorschlag, zu prüfen. </strong>
                Sachgebiete nach dem Leitfaden zum Aufbau einer systematischen
                Rechtssammlung (Anhang 2), Dokumente nach dem{' '}
                <Link href={link('pflicht')}>Pflichtkatalog</Link>. Nummern
                erhalten nur Erlasse; Führungsdokumente wie das Schulprogramm
                stehen ohne Nummer am Schluss des Sachgebiets.
            </Alert>
            {orgs.length ? (
                <p className="small">
                    «Kein Erlass» heisst: Die Gemeinde hat dieses Dokument
                    nicht. «–» heisst: noch nicht entschieden.
                </p>
            ) : (
                <Alert className="mb-4">
                    Noch arbeitet keine Sammlung mit dem Muster. Sobald eine
                    Gemeinde ihre Erlasse zuordnet, steht sie hier daneben.
                </Alert>
            )}
            {muster.bereiche.map((b) => (
                <section key={b.titel} className="karte">
                    <h2>{b.titel}</h2>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th scope="col">Nummer</th>
                                    <th scope="col">Dokument</th>
                                    <th scope="col">Einstufung</th>
                                    {orgs.map((o) => (
                                        <th key={o.id} scope="col">
                                            <Link href={link('org', o.id)}>
                                                {o.kurz}
                                            </Link>
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {b.eintraege.map((e, i) => (
                                    <Fragment key={e.id}>
                                        {e.gruppe !==
                                        b.eintraege[i - 1]?.gruppe ? (
                                            <tr>
                                                <th
                                                    scope="colgroup"
                                                    colSpan={3 + orgs.length}
                                                    className="text-left"
                                                >
                                                    {e.gruppe}
                                                </th>
                                            </tr>
                                        ) : null}
                                        <tr>
                                            <td className="nowrap">
                                                {e.nummer ?? (
                                                    <span className="muted">
                                                        –
                                                        <span className="sr-only">
                                                            {' '}
                                                            ohne Nummer
                                                        </span>
                                                    </span>
                                                )}
                                            </td>
                                            <th scope="row">
                                                {e.titel}
                                                {e.bemerkung ? (
                                                    <div className="small muted font-normal">
                                                        {e.bemerkung}
                                                    </div>
                                                ) : null}
                                            </th>
                                            <td>
                                                {e.stufe ? (
                                                    <StufeBadge st={e.stufe} />
                                                ) : null}
                                            </td>
                                            {orgs.map((o) => (
                                                <td key={o.id}>
                                                    <Inhalt
                                                        zelle={e.zellen[o.id]}
                                                    />
                                                </td>
                                            ))}
                                        </tr>
                                    </Fragment>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
            ))}
        </>
    );
}

function Inhalt({ zelle }: { zelle: Zelle | undefined }) {
    if (!zelle) {
        return (
            <span className="muted" title="noch nicht entschieden">
                –<span className="sr-only"> noch nicht entschieden</span>
            </span>
        );
    }
    if (!zelle.length) {
        return <Badge cls="neutral" sym="○" text="kein Erlass" />;
    }
    return zelle.map((d) => (
        <div key={d.vid}>
            <Link href={link('dokument', d.vid)}>
                {[d.nummer, d.titel].filter(Boolean).join(' ')}
            </Link>
        </div>
    ));
}
