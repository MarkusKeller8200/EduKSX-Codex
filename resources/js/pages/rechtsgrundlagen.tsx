import { Alert } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import {
    EbeneBadge,
    Extern,
    KlasseBadge,
    Kopf,
    ThemenLinks,
} from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { VersionKnopf } from '@/components/versionen';
import { D } from '@/lib/bestand';
import {
    behoerdenRang,
    EBENEN,
    letzteFassung,
    link,
    nachEbeneBehoerde,
} from '@/lib/hilfen';
import type { Rechtsgrundlage } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

/** Rechtsgrundlagen der Volksschule nach Sachbereich, mit Suche und Filter. */
export default function Rechtsgrundlagen() {
    const R = D.rechtsgrundlagen;
    const E = R.eintraege;
    const [suche, setSuche] = useState('');
    const [sachbereich, setSachbereich] = useState('');
    const [ebene, setEbene] = useState('');
    const f = suche.trim().toLowerCase();
    const treffer = E.filter(
        (e) =>
            (!sachbereich || String(e.sachbereich) === sachbereich) &&
            (!ebene ||
                (ebene === 'BR'
                    ? e.herausgeber === 'Bildungsrat'
                    : e.ebene === ebene)) &&
            [e.titel, e.abk, e.fundstelle, e.stelle, e.relevanz]
                .join(' ')
                .toLowerCase()
                .includes(f),
    );
    const ebenen = EBENEN.filter((x) => E.some((e) => e.ebene === x));
    const kantonal = E.filter((e) => e.ebene === 'Kanton');
    const erlassgeber = [...new Set(kantonal.map((e) => e.herausgeber))].sort(
        (a, b) => behoerdenRang(a) - behoerdenRang(b),
    );
    return (
        <>
            <Titel>Rechtsgrundlagen Volksschule</Titel>
            <Kopf
                titel="Rechtsgrundlagen Volksschule"
                unter={`Gesetze, Verordnungen und Beschlüsse für die Volksschule im Kanton Zürich, je Sachbereich von Bund über Kanton und Bildungsrat bis zur Gemeinde. Stand der Recherche ${R.stand}.`}
                aktionen={
                    <>
                        <Link className={knopf()} href={link('herkunft')}>
                            Publikationsquellen
                        </Link>
                        <a
                            className={knopf()}
                            href="https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/main/prototypen/rechtssammlung/quellen/rechtsgrundlagen_schulen_zh.md"
                            target="_blank"
                            rel="noopener"
                        >
                            Ausgangsliste ↗
                        </a>
                    </>
                }
            />
            <div className="karten">
                <div className="karte">
                    <div className="titel">Einträge</div>
                    <div className="zahl">{E.length}</div>
                    <div className="small muted">{`in ${R.sachbereiche.length} Sachbereichen`}</div>
                </div>
                <div className="karte">
                    <div className="titel">Verschiedene Erlasse</div>
                    <div className="zahl">{R.erlasse.length}</div>
                    <div className="small muted">mit LS- oder SR-Nummer</div>
                </div>
                <div className="karte">
                    <div className="titel">Nach Ebene</div>
                    <div className="small">
                        {ebenen.map((x) => (
                            <Fragment key={x}>
                                <EbeneBadge e={x} />
                                {` ${E.filter((e) => e.ebene === x).length}  `}
                            </Fragment>
                        ))}
                    </div>
                    <div
                        className="small muted"
                        style={{ marginTop: '.35rem' }}
                    >{`Kanton nach Erlassgeber: ${erlassgeber.map((x) => `${x} ${kantonal.filter((e) => e.herausgeber === x).length}`).join(' · ')}`}</div>
                </div>
                <div className="karte">
                    <div className="titel">Fundstelle geprüft</div>
                    <div className="zahl">
                        {E.filter((e) => e.geprueft).length}
                    </div>
                    <div className="small muted">übrige noch zu prüfen</div>
                </div>
            </div>
            <details className="karte">
                <summary>
                    <strong>Ebenen und Behörden – was ist was?</strong>
                </summary>
                <p className="small">
                    «Ebene» meint die staatliche Ebene, von der eine Regel
                    stammt: International (Staatsverträge, SR 0.x), Bund,
                    Interkantonal (Konkordate, z. B. IVöB, HarmoS), Kanton,
                    Bezirk und Gemeinde (politische Gemeinde, Schulgemeinde).
                    Innerhalb des Kantons wird nach Behörde unterschieden:
                </p>
                <ul className="small">
                    <li>
                        <strong>Kantonsrat, Regierungsrat</strong> – Gesetze und
                        Verordnungen (ZH-Lex, Klasse A).
                    </li>
                    <li>
                        <strong>Bildungsrat</strong> – kantonale Behörde mit
                        eigener Rechtsetzung für die Volksschule: Lehrplan,
                        Lektionentafel, Lehrmittel, Zeugnisreglement (BRB,
                        Klasse B). Keine eigene Ebene, aber eigener Erlassgeber.
                    </li>
                    <li>
                        <strong>Volksschulamt</strong> (Bildungsdirektion) –
                        Vollzug und Aufsicht: Weisungen, Merkblätter,
                        Handreichungen (Klasse C, keine Rechtsetzung).
                    </li>
                    <li>
                        <strong>Gemeindeamt</strong> (Direktion der Justiz und
                        des Innern) – Aufsicht über Gemeinden und
                        Schulgemeinden, Gemeindeart, Finanzhaushalt:
                        Kreisschreiben, Handbücher (Klasse C).
                    </li>
                    <li>
                        <strong>Bezirksrat</strong> – Rekursinstanz gegen
                        Entscheide der Schulpflege und Aufsicht über die
                        Gemeinden; erlässt keine Rechtsgrundlagen, seine
                        Entscheide sind Rechtsprechung (Klasse E).
                    </li>
                </ul>
            </details>
            <Alert variant="warning" className="mb-4">
                <strong>
                    Ausgangsliste, noch nicht juristisch validiert.{' '}
                </strong>
                Vor der Übernahme die konsolidierte Fassung, die genauen
                Paragrafen und die Anwendbarkeit auf die jeweilige Schulgemeinde
                prüfen. «Erlasstext» führt über den dauerhaften ZH-Lex-Link
                (Ordnungsnummer) bzw. Fedlex auf die aktuelle Fassung;
                «(allgemein)» heisst: die Quelle in der Ausgangsliste zeigt nur
                auf eine allgemeine Seite.
            </Alert>
            <div className="filterzeile">
                <input
                    type="search"
                    placeholder="Erlass, Paragraf oder Thema suchen"
                    aria-label="Rechtsgrundlagen durchsuchen"
                    value={suche}
                    onChange={(e) => setSuche(e.target.value)}
                />
                <select
                    aria-label="Sachbereich"
                    value={sachbereich}
                    onChange={(e) => setSachbereich(e.target.value)}
                >
                    <option value="">Alle Sachbereiche</option>
                    {R.sachbereiche.map((s) => (
                        <option
                            key={s.nr}
                            value={s.nr}
                        >{`${s.nr} ${s.titel}`}</option>
                    ))}
                </select>
                <select
                    aria-label="Ebene"
                    value={ebene}
                    onChange={(e) => setEbene(e.target.value)}
                >
                    <option value="">Alle Ebenen</option>
                    {ebenen.map((e) => (
                        <option key={e} value={e}>
                            {e}
                        </option>
                    ))}
                    <option value="BR">Kanton – nur Bildungsrat</option>
                </select>
                <p
                    className="small muted"
                    aria-live="polite"
                >{`${treffer.length} von ${E.length} Einträgen`}</p>
            </div>
            {R.sachbereiche.map((s) => (
                <Sachbereich
                    key={s.nr}
                    titel={`${s.nr}. ${s.titel}`}
                    eintraege={treffer.filter((e) => e.sachbereich === s.nr)}
                />
            ))}
            {treffer.length ? null : (
                <p className="muted">Keine Einträge gefunden.</p>
            )}
            <section className="karte" style={{ marginTop: '1rem' }}>
                <h2>Geplantes Datenmodell (Rechtskataster)</h2>
                <p className="small">
                    Zwei Ebenen: Erlass (Erlass-ID z. B. ZH-412.100, Titel,
                    Abkürzung, Ebene, Erlasstyp, Fundstelle, Direktlink,
                    Rechtsstatus, gültig ab/bis, letzte Rechtsprüfung) und
                    darunter einzelne Artikel/Paragrafen (Sachgebiet,
                    Kurzbeschreibung, zuständige Stelle, verknüpfte Verordnung).
                    Ergänzt um die kommunalen Erlasse der Schulgemeinden
                    (Gemeindeordnung, Organisationsstatut, Geschäftsordnung,
                    Personalreglement, Finanzkompetenzen) aus den erfassten
                    Rechtssammlungen.
                </p>
            </section>
        </>
    );
}

function Sachbereich({
    titel,
    eintraege,
}: {
    titel: string;
    eintraege: Rechtsgrundlage[];
}) {
    if (!eintraege.length) {
        return null;
    }
    return (
        <>
            <h2>{`${titel} (${eintraege.length})`}</h2>
            <Tabellenrahmen>
                <table className="rg">
                    <thead>
                        <tr>
                            {[
                                'Nr.',
                                'Erlass / Rechtsgrundlage',
                                'Fundstelle',
                                'Artikel / Paragraf',
                                'Relevanz im Schulumfeld',
                                'Ebene / Klasse',
                                'Veröffentlicht',
                                'Version',
                                'Erlasstext',
                            ].map((x) => (
                                <th key={x} scope="col">
                                    {x}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {nachEbeneBehoerde(eintraege).map((e) => (
                            <Eintrag key={e.nr} e={e} />
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}

/** Zeile eines Erlasses. */
function Eintrag({ e }: { e: Rechtsgrundlage }) {
    const m = /(LS|SR) ([\d.]+)/.exec(e.fundstelle);
    const ls = m ? (m[1] === 'SR' ? 'sr-' : '') + m[2] : '';
    const text = D.texte.erlasse[ls];
    return (
        <tr>
            <td className="zahlrechts">{e.nr}</td>
            <td>
                <strong>{e.titel}</strong>
                <div className="small muted">{e.herausgeber}</div>
                {e.abk &&
                e.titel.includes(`(${e.abk})`) === false &&
                e.titel !== e.abk ? (
                    <span className="muted">{` (${e.abk})`}</span>
                ) : null}
            </td>
            <td className="nowrap">
                {e.fundstelle || <span className="muted">–</span>}
                {e.geprueft ? (
                    <span
                        className="ok-mark"
                        title="Ordnungsnummer am 20.11.2026 in ZH-Lex geprüft"
                    >
                        {' '}
                        ✓
                    </span>
                ) : null}
            </td>
            <td>{e.stelle}</td>
            <td>
                {e.relevanz}
                {e.themen.length ? (
                    <div className="small">
                        <span className="muted">Normenhierarchie: </span>
                        <ThemenLinks themen={e.themen} />
                    </div>
                ) : null}
            </td>
            <td>
                <EbeneBadge e={e.ebene} />
                {e.ebene === 'Kanton' ? (
                    <div className="small muted">{e.herausgeber}</div>
                ) : null}
                <div style={{ marginTop: '.25rem' }}>
                    <KlasseBadge k={e.klasse} />
                </div>
            </td>
            <td className="nowrap">{e.veroeffentlicht || '–'}</td>
            <td>
                <div className="nowrap">{e.version || '–'}</div>
                {e.anzahl_versionen ? (
                    <VersionKnopf
                        titel={e.titel_amtlich || e.titel}
                        versionen={e.versionen}
                        info={[
                            ['Herausgebende Behörde', e.herausgeber],
                            [
                                'Massgebende Publikationsstelle',
                                e.publikationsstelle,
                            ],
                            [
                                'Downloadort',
                                e.downloadort ? (
                                    <Extern
                                        url={e.downloadort}
                                        text="aktuelle Fassung ↗"
                                    />
                                ) : null,
                            ],
                            ['Fundstelle', e.fundstelle],
                        ]}
                    />
                ) : e.version_hinweis ? (
                    <div className="small muted">{e.version_hinweis}</div>
                ) : null}
            </td>
            <td>
                {text ? (
                    <>
                        <Link
                            className={knopf('outline', 'sm')}
                            href={link('text', ls, letzteFassung(ls))}
                        >{`Text${text.voll ? ' & Änderungen' : ''}`}</Link>
                        <br />
                    </>
                ) : null}
                {e.direkt.map((d, i) => (
                    <Fragment key={i}>
                        {i ? <br /> : null}
                        <Extern url={d.url} text={`${d.text} ↗`} />
                    </Fragment>
                ))}
                {e.quelle_url ? (
                    <>
                        {e.direkt.length ? <br /> : null}
                        <span className="small muted">
                            Quelle:{' '}
                            <Extern url={e.quelle_url} text={e.quelle} />
                            {e.quelle_generisch ? (
                                <span title="Link führt auf eine allgemeine Seite, nicht direkt auf den Erlass">
                                    {' '}
                                    (allgemein)
                                </span>
                            ) : null}
                        </span>
                    </>
                ) : null}
            </td>
        </tr>
    );
}
