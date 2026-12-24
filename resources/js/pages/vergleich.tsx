import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import type { ReactNode } from 'react';
import type { Organisation } from '@/types/bestand';
import { Link } from '@inertiajs/react';
import { Badge, Kopf, Fakten, LfZusammenfassung } from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Vergleich() {
    const karten = D.organisationen.map((o, i) => (
        <article key={i} className="karte org">
            <h2>
                <Link href={link('org', o.id)}>{o.name}</Link>
            </h2>
            <p className="small">
                <Badge cls="neutral" sym="" text={o.typ} />{' '}
                <Badge cls="neutral" sym="" text={`Bezirk ${o.bezirk}`} />{' '}
                <Badge
                    cls="violett"
                    sym=""
                    text={`${o.anzahl_dokumente} Dokumente`}
                />
            </p>
            <Fakten
                paare={[
                    ['Menüpfad', o.menu_pfad.join(' › ')],
                    ['CMS', o.cms],
                    ['Aufbau', o.struktur],
                ]}
            />
            <div className="formzeile">
                <Link className={knopf('default')} href={link('org', o.id)}>
                    Struktur ansehen
                </Link>
                <Link
                    className={knopf()}
                    href={link('org', o.id, 'ansicht-vergleich')}
                >
                    Original ⟷ Nachbau
                </Link>
            </div>
        </article>
    ));
    const zeilen: [string, (o: Organisation) => ReactNode][] = [
        ['CMS', (o) => o.cms],
        ['Menüpfad', (o) => o.menu_pfad.join(' › ')],
        [
            'Rubriken / Dokumente',
            (o) => `${o.anzahl_rubriken} / ${o.anzahl_dokumente}`,
        ],
        ['Leitfaden-Prüfung', (o) => <LfZusammenfassung o={o} />],
        ['Analyse', (o) => `Version ${o.analyse_version} · ${o.analysiert_am}`],
        ['Ordnertiefe', (o) => o.max_tiefe],
        ['Nummerierung', (o) => o.nummerierung],
    ];
    const erfasst = D.gemeinden.filter((g) => g.org).length;
    const schulAufgaben = D.gemeinden.filter((g) =>
        g.einheit?.startsWith('Einheitsgemeinde'),
    ).length;
    return (
        <>
            <Titel>Vergleich</Titel>
            <Kopf
                titel="Vergleich der erfassten Rechtssammlungen"
                unter="Aufbau, Menüpfad, Umfang und Nummerierung je Organisation – Grundlage für eine einheitliche Codex-Normalform."
            />
            <div className="karten kennzahlen">
                {[
                    ['Bezirke', D.bezirke.length],
                    ['Politische Gemeinden', D.gemeinden.length],
                    ['davon erfasst', erfasst],
                    ['Schulgemeinden', D.schulgemeinden.length],
                    ['Organisationen erfasst', D.organisationen.length],
                    [
                        'mit Schulaufgaben (Herleitung)',
                        `${schulAufgaben} / 114`,
                    ],
                ].map((k) => (
                    <div key={k[0]} className="karte">
                        <div className="titel muted small">{k[0]}</div>
                        <div className="zahl">{k[1]}</div>
                    </div>
                ))}
            </div>
            <p className="small muted">
                «mit Schulaufgaben»: aus dem Gemeindeverzeichnis hergeleitet
                (Einheitsgemeinde ganz oder für eine Stufe); amtlich sind es
                114. Abweichungen entstehen, wo die Mitglieder einer
                Schulgemeinde noch nicht bekannt sind (Vermerk «EG ?» im Menü,
                EG = Einheitsgemeinde).
            </p>
            <h2>{`Erfasst: ${D.organisationen.length} Organisationen`}</h2>
            <div className="gitter">{karten}</div>
            <h2>Vergleichstabelle</h2>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Organisation</th>
                            {zeilen.map((z, i) => (
                                <th key={i} scope="col">
                                    {z[0]}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {D.organisationen.map((o, i) => (
                            <tr key={i}>
                                <th scope="row">
                                    <Link href={link('org', o.id)}>
                                        {o.kurz}
                                    </Link>
                                </th>
                                {zeilen.map(([name, wert]) => (
                                    <td key={name}>{wert(o)}</td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}
