import { Alert, Button } from '@eduksx/ui';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Extern, Kopf } from '@/components/bausteine';
import { knopf } from '@/components/knopf';
import PdfVorschau from '@/components/pdf-vorschau';
import Textkoerper from '@/components/textkoerper';
import Titel from '@/components/titel';
import { link } from '@/lib/hilfen';
import type { Textdaten } from '@/lib/textfassung';

type Fassung = {
    id: string;
    label: string;
    status: string;
    seit: string | null;
    bis: string | null;
    veroeffentlicht: string | null;
    url: string | null;
    text: boolean;
};

const GELTUNG: Record<string, string> = {
    current: 'gilt',
    superseded: 'ersetzt',
    repealed: 'aufgehoben',
};

/** Dokument einer kommunalen Sammlung: Fassungen, Text und Änderungen gegenüber der Fassung davor. */
export default function Dokument({
    dokument,
    fassung,
    fassungen,
    text,
    hinweis,
    erstellt,
    vorher,
}: {
    dokument: {
        vid: string;
        titel: string;
        nummer: string | null;
        org: string;
        orgname: string;
    };
    fassung: string;
    fassungen: Fassung[];
    text: Textdaten | null;
    /** Hinweis auf das massgebende PDF zeigen */
    hinweis: boolean;
    erstellt: boolean;
    vorher: string | null;
}) {
    const [vorschau, setVorschau] = useState(false);
    const [markieren, setMarkieren] = useState(true);
    const [nur, setNur] = useState(false);
    const f = fassungen.find((x) => x.id === fassung) ?? fassungen[0];
    const delta = text?.delta ?? null;
    const zeit = [
        f.seit ? `in Kraft seit ${f.seit}` : '',
        f.bis ? `bis ${f.bis}` : '',
    ].filter(Boolean);
    return (
        <>
            <Titel>{dokument.titel}</Titel>
            <p className="small muted">
                <Link href={link('org', dokument.org)}>{dokument.orgname}</Link>
                {dokument.nummer ? ` › ${dokument.nummer}` : ''}
            </p>
            <Kopf
                titel={dokument.titel}
                unter={[f.label, GELTUNG[f.status] ?? f.status, ...zeit].join(
                    ' · ',
                )}
                aktionen={
                    <>
                        {f.url ? (
                            <>
                                <Extern url={f.url} text="PDF öffnen ↗" />{' '}
                                <Button
                                    variant="outline"
                                    onClick={() => setVorschau(true)}
                                >
                                    Vorschau
                                </Button>{' '}
                            </>
                        ) : null}
                        {text ? (
                            <a
                                className={knopf()}
                                href={`${link('dokument', dokument.vid, f.id)}.md`}
                                download
                            >
                                Markdown herunterladen
                            </a>
                        ) : null}
                    </>
                }
            />
            {text && hinweis ? (
                <Alert className="mb-4">
                    Massgebend ist die publizierte Originalfassung
                    {f.url ? (
                        <>
                            {' '}
                            (<a href={f.url}>PDF</a>)
                        </>
                    ) : null}
                    .
                    {erstellt
                        ? ' Dieser Text wurde aus dem PDF ausgelesen und von der Redaktion geprüft.'
                        : ''}
                </Alert>
            ) : null}
            <div className="filterzeile">
                {fassungen.length > 1 ? (
                    <select
                        aria-label="Fassung wählen"
                        value={f.id}
                        onChange={(e) =>
                            router.visit(
                                link('dokument', dokument.vid, e.target.value),
                            )
                        }
                    >
                        {fassungen.map((x) => (
                            <option key={x.id} value={x.id}>
                                {`${x.label} · ${GELTUNG[x.status] ?? x.status}`}
                            </option>
                        ))}
                    </select>
                ) : null}
                {delta ? (
                    <>
                        <label>
                            <input
                                type="checkbox"
                                checked={markieren}
                                onChange={(e) => setMarkieren(e.target.checked)}
                            />{' '}
                            Änderungen markieren
                        </label>
                        <label>
                            <input
                                type="checkbox"
                                checked={nur}
                                onChange={(e) => setNur(e.target.checked)}
                            />{' '}
                            nur Änderungen
                        </label>
                        <span className="small">
                            {`gegenüber ${vorher}: `}
                            <Badge
                                cls="erfolg"
                                sym="+"
                                text={`${delta.zusammenfassung.neu} neu`}
                            />{' '}
                            <Badge
                                cls="fehler"
                                sym="–"
                                text={`${delta.zusammenfassung.gestrichen} gestrichen`}
                            />{' '}
                            <Badge
                                cls="warnung"
                                sym="~"
                                text={`${delta.zusammenfassung.geaendert} geändert`}
                            />
                        </span>
                    </>
                ) : null}
            </div>
            {text ? (
                <Textkoerper
                    daten={text}
                    markieren={(markieren || nur) && delta !== null}
                    nur={nur && delta !== null}
                />
            ) : (
                <Alert className="mb-4">
                    Zu dieser Fassung gibt es nur das PDF.
                </Alert>
            )}
            {vorschau && f.url ? (
                <PdfVorschau
                    titel={dokument.titel}
                    url={f.url}
                    rahmen={`${link('vorschau', dokument.vid)}?fassung=${f.id}`}
                    onSchliessen={() => setVorschau(false)}
                />
            ) : null}
        </>
    );
}
