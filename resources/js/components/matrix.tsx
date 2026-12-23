import { Link } from '@inertiajs/react';
import { Fragment, useMemo, useState } from 'react';
import {
    Badge,
    Extern,
    PflichtKurz,
    StufeBadge,
    TypBadge,
} from '@/components/bausteine';
import {
    keineRelevanz,
    NR_GRUENDE,
    useDarfPflegen,
} from '@/components/relevanz';
import { D } from '@/lib/bestand';
import { link, SYM } from '@/lib/hilfen';
import type { Matrixzeile, Organisation } from '@/types/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';
import Zuordnen from '@/components/zuordnen';

const kurz = (titel: string): string =>
    titel.length > 46 ? `${titel.slice(0, 44)}…` : titel;

/** Struktur-Matrix: je Zeile ein Dokument, je Spalte eine Organisation. */
export default function MatrixTabelle({ ids }: { ids: string[] }) {
    const M = D.matrix;
    const orgs = D.organisationen.filter((o) => ids.includes(o.id));
    const [text, setText] = useState('');
    const [nurTreffer, setNurTreffer] = useState(false);
    const [mitFremden, setMitFremden] = useState(true);
    const [nurPflicht, setNurPflicht] = useState(false);

    const auswahl = ids.join(',');
    const zeilen = useMemo(() => {
        const f = text.trim().toLowerCase();
        const gewaehlt = auswahl.split(',');
        return D.matrix.zeilen.filter((z) => {
            const treffer = gewaehlt.some((id) =>
                ['ja', 'unsicher'].includes(
                    D.matrix.zellen[z.key]?.[id]?.status,
                ),
            );
            return (
                (mitFremden || !z.menu.startsWith('Gehört nicht in die SR')) &&
                (!nurPflicht || z.pflicht) &&
                // ohne Treffer bleiben nur die Zeilen der Menüs 0 und 1 stehen (Behörden, Organisation)
                (treffer || (!nurTreffer && /^[01] /.test(z.menu))) &&
                (!f ||
                    `${z.menu} ${z.unter} ${z.dok}`.toLowerCase().includes(f))
            );
        });
    }, [auswahl, text, nurTreffer, mitFremden, nurPflicht]);
    const offen = orgs
        .map((o) => ({ o, dokumente: M.nicht_zugeordnet[o.id] ?? [] }))
        .filter((x) => x.dokumente.length);

    return (
        <>
            <div className="formzeile">
                <label className="feld">
                    Filtern{' '}
                    <input
                        type="text"
                        placeholder="Zeile filtern (z. B. Gebühren)"
                        value={text}
                        onChange={(e) => setText(e.target.value)}
                    />
                </label>
                <Schalter an={nurTreffer} setzen={setNurTreffer}>
                    nur Zeilen mit Treffern
                </Schalter>
                <Schalter an={mitFremden} setzen={setMitFremden}>
                    «Gehört nicht in die SR» zeigen
                </Schalter>
                <Schalter an={nurPflicht} setzen={setNurPflicht}>
                    nur Pflichtkatalog
                </Schalter>
            </div>
            <p className="small legende">
                <Badge cls="erfolg" sym="✓" text="vorhanden" />{' '}
                <Badge
                    cls="warnung"
                    sym="?"
                    text="unsicher (ähnlicher Titel, kombinierter Erlass, falscher Link …)"
                />{' '}
                <Badge cls="neutral" sym="–" text="fehlt" /> · Hinter dem Symbol
                der Link zum Dokument.
            </p>
            <Tabellenrahmen className="matrix-wrap">
                <table className="matrix">
                    <thead>
                        <tr>
                            <th scope="col">Menü</th>
                            <th scope="col">Untermenü</th>
                            <th scope="col">Dokument</th>
                            {orgs.map((o) => (
                                <th key={o.id} scope="col" className="mz-org">
                                    <Link href={link('org', o.id)}>
                                        {o.kurz}
                                    </Link>
                                    <PflichtKurz o={o} />
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {zeilen.map((z, i) => (
                            <Fragment key={z.key}>
                                {z.menu !== zeilen[i - 1]?.menu ? (
                                    <tr className="mz-menu">
                                        <th
                                            colSpan={3 + orgs.length}
                                            scope="colgroup"
                                        >
                                            {z.menu}
                                        </th>
                                    </tr>
                                ) : null}
                                <tr>
                                    <td className="muted small">
                                        {z.menu.replace(/^(\d) .*/, '$1')}
                                    </td>
                                    <td>{z.unter}</td>
                                    <Dokumentzeile z={z} />
                                    {orgs.map((o) => (
                                        <Zelle key={o.id} z={z} o={o} />
                                    ))}
                                </tr>
                            </Fragment>
                        ))}
                    </tbody>
                </table>
            </Tabellenrahmen>
            {offen.length ? (
                <details className="karte">
                    <summary>{`Nicht zugeordnete Dokumente (${offen.reduce((n, x) => n + x.dokumente.length, 0)})`}</summary>
                    {offen.map(({ o, dokumente }) => (
                        <Fragment key={o.id}>
                            <h3>{o.name}</h3>
                            <ul>
                                {dokumente.map((d, i) => (
                                    <li key={i}>
                                        {d.url ? (
                                            <Extern
                                                url={d.url}
                                                text={d.titel}
                                            />
                                        ) : (
                                            d.titel
                                        )}
                                        <span className="muted small">{` – ${d.pfad}`}</span>
                                    </li>
                                ))}
                            </ul>
                        </Fragment>
                    ))}
                </details>
            ) : null}
        </>
    );
}

function Schalter({
    an,
    setzen,
    children,
}: {
    an: boolean;
    setzen: (an: boolean) => void;
    children: string;
}) {
    return (
        <label>
            <input
                type="checkbox"
                checked={an}
                onChange={(e) => setzen(e.target.checked)}
            />{' '}
            {children}
        </label>
    );
}

function Dokumentzeile({ z }: { z: Matrixzeile }) {
    return (
        <th scope="row">
            {z.stufe ? (
                <>
                    <StufeBadge st={z.stufe} />{' '}
                    <TypBadge t={z.typ ?? ''} />{' '}
                </>
            ) : null}
            {z.dok + (z.sammel ? ' (Sammelzeile)' : '')}
            {z.aufnahme ? (
                <div className="small muted">{`Rechtssammlung: ${z.aufnahme}`}</div>
            ) : null}
        </th>
    );
}

function Zelle({ z, o }: { z: Matrixzeile; o: Organisation }) {
    const c = D.matrix.zellen[z.key]?.[o.id];
    const pflegen = useDarfPflegen(o.id);
    const ohne =
        z.pflicht && c?.status !== 'ja' ? keineRelevanz(o.id, z.key) : null;
    if (ohne) {
        return (
            <td
                className="mz mz-nr"
                title={`Keine Relevanz – ${NR_GRUENDE[ohne.grund]}`}
            >
                <span className="badge neutral" aria-hidden="true">
                    ∅
                </span>
                <div className="small muted">keine Relevanz</div>
            </td>
        );
    }
    const status = c?.status ?? 'nein';
    const [zeichen, ton, wort] = SYM[status];
    const hoechstens = z.sammel ? 3 : 4;
    return (
        <td
            className={`mz mz-${status}`}
            title={
                wort + (c?.hinweise.length ? ` – ${c.hinweise.join('; ')}` : '')
            }
        >
            <span className={`badge ${ton}`}>
                <span aria-hidden="true">{zeichen}</span>
                <span className="sr-only">{wort}</span>
            </span>
            {c ? (
                <ul className="mz-docs">
                    {c.docs.slice(0, hoechstens).map((d, i) => (
                        <li key={i}>
                            {d.url ? (
                                <a
                                    href={d.url}
                                    target="_blank"
                                    rel="noopener"
                                    title={d.titel}
                                >
                                    {kurz(d.titel)}
                                </a>
                            ) : (
                                kurz(d.titel)
                            )}
                        </li>
                    ))}
                    {c.docs.length > hoechstens ? (
                        <li className="muted">{`+ ${c.docs.length - hoechstens} weitere`}</li>
                    ) : null}
                </ul>
            ) : null}
            {pflegen ? <Zuordnen o={o} zeile={z.key} /> : null}
        </td>
    );
}
