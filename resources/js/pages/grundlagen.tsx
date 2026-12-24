import { Alert, Button } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { Extern, Kopf, LfBadge } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import PdfVorschau from '@/components/pdf-vorschau';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

/** Zuordnung der kommunalen Sachgebiete zu den Ordnern der Loseblattsammlung (Leitfaden Ziff. 9). */
const LS_ORDNER: Record<string, string> = {
    '1': '1–2 (101–184)',
    '2': '3–4 (211–351)',
    '3': '4 (281–351)',
    '4': '5–8 (410–440)',
    '5': '9 (511–554), 14 (861 Feuerpolizei)',
    '6': '10 (611–691)',
    '7': '11–12 (700–782)',
    '8': '13 (810–857)',
    '9': '14 (861–954)',
};

/** Leitfaden des Gemeindeamts und Vergleich aller Rechtssammlungen mit seinen Prüfpunkten. */
export default function Grundlagen() {
    const L = D.leitfaden;
    const [vorschau, setVorschau] = useState(false);
    const pruefpunkte = [
        ...new Set(
            D.organisationen.flatMap((o) => o.leitfaden.map((p) => p.titel)),
        ),
    ];
    return (
        <>
            <Titel>Leitfaden Rechtssammlung</Titel>
            <Kopf
                titel="Grundlagen"
                unter={`${L.titel} · ${L.herausgeber}`}
                aktionen={
                    <>
                        <Button
                            variant="outline"
                            onClick={() => setVorschau(true)}
                        >
                            Leitfaden ansehen
                        </Button>{' '}
                        <a
                            className={knopf()}
                            href={`/${L.ablage_docx}`}
                            download
                        >
                            Original (Word) herunterladen
                        </a>
                    </>
                }
            />
            {vorschau ? (
                <PdfVorschau
                    titel={L.titel}
                    url={`/${L.ablage_pdf}`}
                    rahmen={`/${L.ablage_pdf}`}
                    onSchliessen={() => setVorschau(false)}
                />
            ) : null}
            <Alert className="mb-4">
                Der Leitfaden ist hier abgelegt (unverändertes Original von
                zh.ch, dazu ein PDF für die Vorschau). Quelle:{' '}
                <Extern
                    url={L.quelle}
                    text="zh.ch › Gemeindeorganisation › Systematische Rechtssammlung"
                />
                .
            </Alert>
            <h2>Rechtsgrundlagen</h2>
            <ul>
                {L.rechtsgrundlagen.map((r) => (
                    <li key={r.ls + r.stelle}>
                        <Extern
                            url={r.url}
                            text={`${r.titel} (${r.kurz}, LS ${r.ls})`}
                        />
                        {` – ${r.stelle}`}
                    </li>
                ))}
                <li>
                    <Extern
                        url="https://www.zh.ch/de/politik-staat/gesetze-beschluesse/gesetzessammlung.html#zhlex_ls"
                        text="Zürcher Gesetzessammlung (ZH-Lex, Loseblattsammlung LS)"
                    />
                </li>
                <li>
                    <Extern
                        url={L.quelle}
                        text="Mustergemeindeordnungen für politische Gemeinden und Schulgemeinden"
                    />{' '}
                    (Gemeindeamt)
                </li>
            </ul>
            <h2>Anforderungen an die Rechtssammlung</h2>
            <Tabelle kopf={['Ziff.', 'Anforderung']} zeilen={L.anforderungen} />
            <h2>Systematik politische Gemeinden (Anhang 1)</h2>
            <Tabelle
                kopf={['Nr.', 'Sachgebiet', 'Beispiele', 'LS-Ordner Kanton']}
                zeilen={L.anhang1.map((a) => [
                    a[0],
                    a[1],
                    a[2],
                    LS_ORDNER[a[0]] ?? '',
                ])}
            />
            <h2>Systematik Schulgemeinden (Anhang 2)</h2>
            <Tabelle
                kopf={['Nr.', 'Sachgebiet', 'Beispiele']}
                zeilen={L.anhang2}
            />
            <p className="small muted">
                Für politische Gemeinden mit Schulaufgaben (Einheitsgemeinden)
                gehören die Schul-Erlasse ins Sachgebiet 4. Musterbeispiele
                gemäss Leitfaden: Gemeinden Meilen und Dürnten.
            </p>
            <h2>Kantonale Systematik: 14 Ordner der Loseblattsammlung (LS)</h2>
            <Tabelle
                kopf={['Ordner', 'LS-Nummern', 'Sachgebiete']}
                zeilen={L.ls_ordner}
            />
            <h2>Leitfaden-Prüfung im Vergleich</h2>
            <Tabellenrahmen>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Prüfpunkt</th>
                            {D.organisationen.map((o) => (
                                <th key={o.id} scope="col">
                                    <Link href={link('org', o.id)}>
                                        {o.kurz}
                                    </Link>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {pruefpunkte.map((t) => (
                            <tr key={t}>
                                <th scope="row">{t}</th>
                                {D.organisationen.map((o) => {
                                    const p = o.leitfaden.find(
                                        (x) => x.titel === t,
                                    );
                                    return (
                                        <td key={o.id} title={p?.text}>
                                            {p ? (
                                                <LfBadge st={p.status} />
                                            ) : (
                                                <span className="muted">–</span>
                                            )}
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
        </>
    );
}

function Tabelle({ kopf, zeilen }: { kopf: string[]; zeilen: string[][] }) {
    return (
        <Tabellenrahmen>
            <table>
                <thead>
                    <tr>
                        {kopf.map((t) => (
                            <th key={t} scope="col">
                                {t}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {zeilen.map((z, i) => (
                        <tr key={i}>
                            {z.map((c, j) =>
                                j ? (
                                    <td key={j}>{c}</td>
                                ) : (
                                    <th key={j} scope="row">
                                        {c}
                                    </th>
                                ),
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}
