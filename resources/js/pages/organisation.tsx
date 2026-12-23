import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Extern, Fakten, KopfOrg } from '@/components/bausteine';
import { LeitfadenKarte } from '@/components/leitfaden';
import { VersionKnopf } from '@/components/versionen';
import { ORG } from '@/lib/bestand';
import { link, zaehle } from '@/lib/hilfen';
import type { Organisation, Rubrik } from '@/types/bestand';

/** Rubriken bis zur dritten Ebene. */
function Baum({
    o,
    n,
    pfad,
    tiefe,
}: {
    o: Organisation;
    n: Rubrik;
    pfad: number[];
    tiefe: number;
}) {
    return (
        <li>
            <Link href={link('org', o.id, pfad.join('-'))}>{n.titel}</Link>{' '}
            <span className="muted small">{`(${zaehle(n)})`}</span>
            {tiefe < 3 && n.kinder.length ? (
                <ul>
                    {n.kinder.map((k, i) => (
                        <Baum
                            key={i}
                            o={o}
                            n={k}
                            pfad={pfad.concat(i)}
                            tiefe={tiefe + 1}
                        />
                    ))}
                </ul>
            ) : null}
        </li>
    );
}

/** Steckbrief, Befunde und Struktur einer erfassten Rechtssammlung. */
export default function OrganisationSeite({ org }: { org: string }) {
    const o = ORG[org];
    return (
        <>
            <Titel>{o.name}</Titel>
            <KopfOrg o={o} aktiv="" />
            <div className="spalten">
                <div className="karte">
                    <h2>Steckbrief</h2>
                    <Fakten
                        paare={[
                            [
                                'Website',
                                <Extern url={o.website} text={o.website} />,
                            ],
                            ['Menüpfad', o.menu_pfad.join(' › ')],
                            [
                                'Weitere Einstiege',
                                o.weitere_einstiege.join('; '),
                            ],
                            ['CMS', o.cms],
                            ['Aufbau', o.struktur],
                            ['Nummerierung', o.nummerierung],
                            [
                                'Umfang',
                                `${o.anzahl_rubriken} Rubriken · ${o.anzahl_dokumente} Dokumente · Ordnertiefe ${o.max_tiefe}`,
                            ],
                            [
                                'Analyse',
                                <span>
                                    {`Version ${o.analyse_version} · zuletzt analysiert und katalogisiert am ${o.analysiert_am} `}
                                    <VersionKnopf
                                        titel={`Analysen ${o.name}`}
                                        versionen={o.analysen
                                            .slice()
                                            .reverse()
                                            .map((a) => ({
                                                version: `Analyse ${a.version}`,
                                                veroeffentlicht: '',
                                                erfasst: a.datum,
                                                quelle: `${a.art} – ${a.rubriken} Rubriken, ${a.dokumente} Dokumente`,
                                            }))}
                                    />
                                </span>,
                            ],
                        ]}
                    />
                </div>
                <div className="karte">
                    <h2>Befunde</h2>
                    <ul>
                        {o.befunde.map((b, i) => (
                            <li key={i}>{b}</li>
                        ))}
                    </ul>
                </div>
            </div>
            <LeitfadenKarte o={o} />
            <h2>Struktur der Rechtssammlung</h2>
            <div className="karte">
                <ul className="struktur">
                    {o.sections.map((s, i) => (
                        <Baum key={i} o={o} n={s} pfad={[i]} tiefe={1} />
                    ))}
                </ul>
            </div>
        </>
    );
}
