import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import {
    Badge,
    Kopf,
    Kennzahl,
    Balken,
    LfZusammenfassung,
} from '@/components/bausteine';
import { D } from '@/lib/bestand';
import { gemeindenIn, sgIn, orgZuGemeinde, link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

export default function Uebersicht() {
    const orgs = D.organisationen;
    const pgErf = D.gemeinden.filter((g) => g.org).length;
    const sgErf = D.schulgemeinden.filter((s) => s.org).length;
    const schulenEg = orgs.filter(
        (o) => o.typ === 'Schule der Einheitsgemeinde',
    ).length;
    const dokumente = orgs.reduce((n, o) => n + o.anzahl_dokumente, 0);
    const punkte: Record<string, number> = { ja: 0, unsicher: 0, nein: 0 };
    orgs.forEach((o) => {
        o.leitfaden.forEach((p) => {
            punkte[p.status]++;
        });
    });
    const arten: Record<string, number> = {};
    orgs.forEach((o) => {
        Object.keys(o.arten).forEach((a) => {
            arten[a] = (arten[a] || 0) + o.arten[a];
        });
    });
    const vorbildlich = orgs.filter(
        (o) =>
            !o.leitfaden.some((p) => p.status === 'nein') &&
            o.leitfaden.filter((p) => p.status === 'unsicher').length <= 2,
    );
    const handlungOrg = orgs
        .map((o) => ({
            o,
            nein: o.leitfaden.filter((p) => p.status === 'nein'),
        }))
        .filter((x) => x.nein.length)
        .sort(
            (a, b) =>
                b.nein.length - a.nein.length ||
                b.o.anzahl_dokumente - a.o.anzahl_dokumente,
        );
    const handlung = handlungOrg.flatMap((x) => x.nein);
    const cms: Record<string, number> = {};
    orgs.forEach((o) => {
        const k = o.cms.split(' (')[0];
        cms[k] = (cms[k] || 0) + 1;
    });
    const bezirke = D.bezirke.map((b) => {
        const g = gemeindenIn(b);
        return {
            b: b,
            n: g.length,
            erf: g.filter(orgZuGemeinde).length,
            sg: sgIn(b).length,
            sgErf: sgIn(b).filter((s) => s.org).length,
        };
    });
    const orgsSortiert = orgs
        .slice()
        .sort((a, b) => b.anzahl_dokumente - a.anzahl_dokumente);

    return (
        <>
            <Titel>Übersicht</Titel>
            <Kopf
                titel="Übersicht"
                unter="Gemeinden und Schulgemeinden veröffentlichen ihr geltendes Recht in einer systematisch aufgebauten Rechtssammlung (§ 7 Abs. 2 GG). EduKSX-Codex erfasst, wie diese heute aufgebaut sind, prüft sie gegen den kantonalen Leitfaden und bereitet eine einheitliche Rechtssammlung vor."
                aktionen={
                    <>
                        <Link className={knopf()} href={link('grundlagen')}>
                            Leitfaden
                        </Link>
                        <Link
                            className={knopf('default')}
                            href={link('matrix')}
                        >
                            Struktur-Matrix
                        </Link>
                    </>
                }
            />
            <div className="karten">
                <Kennzahl
                    href={link('gemeinden')}
                    titel="Politische Gemeinden erfasst"
                    zahl={
                        <>
                            {pgErf}
                            <span className="von">{` / ${D.gemeinden.length}`}</span>
                        </>
                    }
                    unter={`in ${bezirke.filter((x) => x.erf).length} von ${D.bezirke.length} Bezirken`}
                />
                <Kennzahl
                    href={link('schulgemeinden')}
                    titel="Schulgemeinden erfasst"
                    zahl={
                        <>
                            {sgErf}
                            <span className="von">{` / ${D.schulgemeinden.length}`}</span>
                        </>
                    }
                    unter={`dazu ${schulenEg} Schulen von Einheitsgemeinden`}
                />
                <Kennzahl
                    href={link('vergleich')}
                    titel="Dokumente erfasst"
                    zahl={dokumente}
                    unter={`aus ${orgs.length} Rechtssammlungen`}
                />
                <Kennzahl
                    href={link('grundlagen')}
                    titel="Leitfaden-Prüfung"
                    zahl={
                        <>
                            <Badge cls="erfolg" sym="✓" text={punkte.ja} />{' '}
                            <Badge
                                cls="warnung"
                                sym="?"
                                text={punkte.unsicher}
                            />{' '}
                            <Badge cls="fehler" sym="✗" text={punkte.nein} />
                        </>
                    }
                    unter={`${handlung.length} Prüfpunkte nicht erfüllt`}
                />
            </div>
            <div className="spalten">
                <section className="karte">
                    <h2>Fortschritt je Bezirk</h2>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th scope="col">Bezirk</th>
                                    <th scope="col">Politische Gemeinden</th>
                                    <th scope="col">Schulgemeinden</th>
                                </tr>
                            </thead>
                            <tbody>
                                {bezirke.map((x, i) => (
                                    <tr key={i}>
                                        <th scope="row">
                                            <Link href={link('bezirk', x.b)}>
                                                {x.b}
                                            </Link>
                                        </th>
                                        <td>
                                            <Balken teil={x.erf} ganz={x.n} />
                                        </td>
                                        <td>
                                            {x.sg ? (
                                                <Balken
                                                    teil={x.sgErf}
                                                    ganz={x.sg}
                                                />
                                            ) : (
                                                <span className="small muted">
                                                    keine
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
                <section className="karte">
                    <h2>Handlungsbedarf nach Leitfaden</h2>
                    <p className="small muted">{`${handlungOrg.length} von ${orgs.length} Rechtssammlungen erfüllen mindestens einen Prüfpunkt nicht.`}</p>
                    {handlungOrg.length ? (
                        <ul className="infoliste">
                            {handlungOrg.slice(0, 6).map((x, i) => (
                                <li key={i}>
                                    <Link href={link('org', x.o.id)}>
                                        <strong>{x.o.kurz}</strong>
                                    </Link>{' '}
                                    <Badge
                                        cls="fehler"
                                        sym="✗"
                                        text={`${x.nein.length} nicht erfüllt`}
                                    />
                                    <ul className="small punkte">
                                        {x.nein.map((p, i) => (
                                            <li
                                                key={i}
                                                title={p.text}
                                            >{`${p.titel} (Ziff. ${p.ziffer})`}</li>
                                        ))}
                                    </ul>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="muted">Keine Prüfpunkte offen. ✓</p>
                    )}
                    {handlungOrg.length > 6 ? (
                        <p className="small">
                            <Link
                                href={link('grundlagen')}
                            >{`Alle ${handlung.length} Befunde in den Grundlagen ansehen →`}</Link>
                        </p>
                    ) : null}
                </section>
            </div>
            <div className="spalten">
                <section className="karte">
                    <h2>Erfasste Rechtssammlungen</h2>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    {[
                                        'Organisation',
                                        'Bezirk',
                                        'Dok.',
                                        'Analyse',
                                        'Leitfaden',
                                    ].map((t, i) => (
                                        <th key={i} scope="col">
                                            {t}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {orgsSortiert.map((o, i) => (
                                    <tr key={i}>
                                        <th scope="row">
                                            <Link href={link('org', o.id)}>
                                                {o.kurz}
                                            </Link>
                                            <div className="small muted">
                                                {o.typ}
                                            </div>
                                        </th>
                                        <td>{o.bezirk}</td>
                                        <td className="zahlrechts">
                                            {o.anzahl_dokumente}
                                        </td>
                                        <td className="nowrap small">{`v${o.analyse_version} · ${o.analysiert_am}`}</td>
                                        <td className="nowrap">
                                            <LfZusammenfassung o={o} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
                <section className="karte">
                    <h2>Dokumentarten (alle erfassten Dokumente)</h2>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <tbody>
                                {Object.keys(arten)
                                    .sort((a, b) => arten[b] - arten[a])
                                    .map((a, i) => (
                                        <tr key={i}>
                                            <th scope="row">{D.arten[a]}</th>
                                            <td>
                                                <Balken
                                                    teil={arten[a]}
                                                    ganz={dokumente}
                                                    text={`${arten[a]} · ${Math.round((arten[a] / dokumente) * 100)} %`}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                    <p className="small muted">
                        Einordnung nach Leitfaden Ziff. 5–8 anhand von Titel und
                        Ablageort – ein Anhaltspunkt, keine rechtliche Prüfung.
                    </p>
                    <h2>Vorbildliche Beispiele</h2>
                    <p className="small">
                        {vorbildlich.length
                            ? vorbildlich.map((o, i) => (
                                  <Fragment key={i}>
                                      {i ? ', ' : ''}
                                      <Link href={link('org', o.id)}>
                                          {o.kurz}
                                      </Link>
                                  </Fragment>
                              ))
                            : 'noch keine'}{' '}
                        – gegliedert nach Leitfaden, Erlassnummer mit
                        Sachgebietsziffer, kein Prüfpunkt «nicht erfüllt».
                        Musterbeispiele des Kantons: Meilen und Dürnten.
                    </p>
                    <h2>Plattformen der Websites</h2>
                    <ul>
                        {Object.keys(cms)
                            .sort((a, b) => cms[b] - cms[a])
                            .map((k, i) => (
                                <li key={i}>
                                    <strong>{cms[k]}</strong>
                                    {` ${k}`}
                                </li>
                            ))}
                    </ul>
                    <p className="small muted">{`Einbetten erlaubt nur ${orgs.filter((o) => o.einbettbar).length} von ${orgs.length} Websites; die übrigen verbieten die Anzeige im iFrame. Deshalb öffnen sich Original und Nachbau meist nebeneinander, und die PDF-Vorschau funktioniert erst mit der eigenen Dokumentenablage.`}</p>
                </section>
            </div>
            <section className="karte">
                <h2>So funktioniert EduKSX-Codex</h2>
                <ol>
                    <li>
                        <strong>Erfassen: </strong>Rechtssammlung einer Gemeinde
                        oder Schulgemeinde mit allen Rubriken und Dokumenten
                        übernehmen (Menü links: Bezirk › Gemeinde).
                    </li>
                    <li>
                        <strong>Vergleichen: </strong>
                        Struktur-Matrix ordnet ähnliche Dokumente einander zu (✓
                        vorhanden, ? unsicher, – fehlt); der{' '}
                        <Link href={link('vergleich')}>Vergleich</Link> zeigt
                        Aufbau und Nummerierung.
                    </li>
                    <li>
                        <strong>Prüfen: </strong>Leitfaden-Prüfung je
                        Organisation zeigt, was nach kantonalem Leitfaden fehlt
                        oder nicht in die Rechtssammlung gehört.
                    </li>
                    <li>
                        <strong>Veröffentlichen: </strong>Nachbau im Stil der
                        Gemeinde-Website und einbettbares Widget (iFrame) mit
                        Navigation, Suche und PDF-Vorschau.
                    </li>
                </ol>
            </section>
        </>
    );
}
