import { Button } from '@eduksx/ui';
import { Link } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';
import { Badge, Extern, Fakten } from '@/components/bausteine';
import Fenster from '@/components/fenster';
import { D } from '@/lib/bestand';
import { link } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

/** Fassung eines Erlasses, eines Dokuments oder einer Analyse. */
export type Eintrag = {
    version: string | null;
    url?: string | null;
    veroeffentlicht?: string | null;
    inkraft?: string;
    in_kraft_bis?: string;
    gueltig_seit?: string;
    kuenftig?: boolean;
    erlass_neu?: boolean;
    erlassdatum?: string;
    erfasst?: string;
    quelle?: string | null;
    text_key?: string;
    text_nachtrag?: string;
};

/** Knopf «⟲ n», öffnet die Historik. */
export function VersionKnopf({
    titel,
    versionen,
    info,
}: {
    titel: string;
    versionen: Eintrag[];
    info?: [string, ReactNode][];
}) {
    const [offen, setOffen] = useState(false);
    const n = versionen.length;
    if (!n) {
        return <span className="muted small">–</span>;
    }
    return (
        <>
            <Button
                variant="outline"
                size="sm"
                className="mt-1 tabular-nums"
                title="Historik anzeigen"
                aria-label={`${n} Versionen von ${titel} – Historik anzeigen`}
                onClick={() => setOffen(true)}
            >
                <span aria-hidden="true">⟲ </span>
                {n}
            </Button>
            {offen ? (
                <Fenster
                    titel={titel}
                    unter={`${n} Versionen · neueste zuerst · alte Versionen bleiben erhalten`}
                    className="historik"
                    onSchliessen={() => setOffen(false)}
                >
                    {info ? (
                        <Fakten paare={info.filter(([, wert]) => wert)} />
                    ) : null}
                    <Historik versionen={versionen} />
                </Fenster>
            ) : null}
        </>
    );
}

function Historik({ versionen }: { versionen: Eintrag[] }) {
    return (
        <Tabellenrahmen>
            <table className="kompakt">
                <thead>
                    <tr>
                        {[
                            'Version',
                            'Status',
                            'Veröffentlicht',
                            'In Kraft seit',
                            'Hinweis',
                            'Quelle',
                        ].map((x) => (
                            <th key={x} scope="col">
                                {x}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {versionen.map((v, i) => (
                        <tr key={i}>
                            <td>
                                {v.url ? (
                                    <Extern
                                        url={v.url}
                                        text={`${v.version} ↗`}
                                    />
                                ) : (
                                    v.version
                                )}
                            </td>
                            <td>
                                <Geltung v={v} neueste={i === 0} />
                            </td>
                            <td>{v.veroeffentlicht || '–'}</td>
                            <td>{v.inkraft || v.gueltig_seit || '–'}</td>
                            <td>
                                {v.erlass_neu
                                    ? `früherer Erlass vom ${v.erlassdatum} `
                                    : v.erfasst
                                      ? `erfasst ${v.erfasst} `
                                      : ''}
                                <TextLink v={v} />
                            </td>
                            <td>{v.quelle}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Tabellenrahmen>
    );
}

function Geltung({ v, neueste }: { v: Eintrag; neueste: boolean }) {
    if (v.kuenftig) {
        return <Badge cls="warnung" sym="◔" text="künftig" />;
    }
    return neueste ? (
        <Badge cls="erfolg" sym="●" text="aktuell" />
    ) : (
        <Badge
            cls="neutral"
            sym="○"
            text={
                v.in_kraft_bis ? `in Kraft bis ${v.in_kraft_bis}` : 'abgelöst'
            }
        />
    );
}

/** Link auf die aufbereitete Textfassung, sofern es sie gibt (Kennung der Fassung oder aus der Adresse in ZH-Lex). */
function TextLink({ v }: { v: Eintrag }) {
    const ls =
        v.text_key ??
        /erlass-([\d_]+)-/.exec(v.url ?? '')?.[1].replace(/_/g, '.');
    const nachtrag =
        v.text_nachtrag ?? /Nachtrag (\S+)/.exec(v.version ?? '')?.[1];
    const erlass = ls ? D.texte?.erlasse[ls] : undefined;
    return erlass?.fassungen.some((f) => f.nachtrag === nachtrag) ? (
        <Link href={link('text', ls, nachtrag)}>Text und Änderungen</Link>
    ) : null;
}
