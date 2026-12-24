import { Button } from '@eduksx/ui';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import Diagramm, { type Tabelle } from '@/components/datenmodell';
import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';
import Tabellenrahmen from '@/components/tabellenrahmen';

/** Schnittstelle und Einbindung: Baustein für die Website der Gemeinde, API und Datenmodell. */
export default function Entwickler({
    tabellen,
    adresse,
}: {
    tabellen: Tabelle[];
    adresse: string;
}) {
    const { links } = usePage().props;
    const [org, setOrg] = useState(D.organisationen[0]?.id ?? '');
    const [art, setArt] = useState<'baustein' | 'rahmen'>('baustein');
    const [kopiert, setKopiert] = useState(false);
    const [filter, setFilter] = useState('');
    const name = D.organisationen.find((o) => o.id === org)?.name ?? '';
    const code =
        art === 'baustein'
            ? `<script src="${adresse}/embed/v1/codex.js" defer></script>\n<eduksx-codex gemeinde="${org}"></eduksx-codex>`
            : `<iframe id="codex" src="${adresse}/embed/${org}" title="Rechtssammlung ${name}" style="width:100%;height:600px;border:0"></iframe>\n<script>\naddEventListener('message', (e) => {\n  if (e.origin === '${adresse}' && e.data?.cxHoehe) document.getElementById('codex').style.height = e.data.cxHoehe + 'px';\n});\n</script>`;
    const f = filter.trim().toLowerCase();
    const sichtbar = tabellen.filter(
        (t) =>
            !f ||
            `${t.name} ${t.text} ${t.spalten.map((s) => `${s.name} ${s.text}`).join(' ')}`
                .toLowerCase()
                .includes(f),
    );

    return (
        <>
            <Titel>Schnittstelle & Einbindung</Titel>
            <h1>Schnittstelle &amp; Einbindung</h1>
            <p className="muted">
                Die Rechtssammlung auf der eigenen Website anzeigen, Daten über
                die API beziehen und das Datenmodell nachschlagen.
            </p>

            <section className="karte">
                <h2>Auf der Website der Gemeinde einbinden</h2>
                <div className="filterzeile">
                    <label>
                        Organisation{' '}
                        <select
                            value={org}
                            onChange={(e) => setOrg(e.target.value)}
                        >
                            {D.organisationen.map((o) => (
                                <option key={o.id} value={o.id}>
                                    {o.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Art{' '}
                        <select
                            value={art}
                            onChange={(e) =>
                                setArt(e.target.value as 'baustein' | 'rahmen')
                            }
                        >
                            <option value="baustein">
                                JavaScript-Baustein (empfohlen)
                            </option>
                            <option value="rahmen">iFrame</option>
                        </select>
                    </label>
                </div>
                <pre className="code-block" tabIndex={0}>
                    {code}
                </pre>
                <p>
                    <Button
                        onClick={() =>
                            void navigator.clipboard
                                .writeText(code)
                                .then(() => setKopiert(true))
                        }
                    >
                        Code kopieren
                    </Button>{' '}
                    <a
                        className={knopf()}
                        href={`/embed/${encodeURIComponent(org)}`}
                        target="_blank"
                        rel="noopener"
                    >
                        Vorschau ↗
                    </a>{' '}
                    <a
                        className={knopf()}
                        href={`/demo/${encodeURIComponent(org)}/iframe`}
                        target="_blank"
                        rel="noopener"
                    >
                        Beispiel auf nachgebauter Website ↗
                    </a>{' '}
                    <span role="status">{kopiert ? 'Kopiert.' : ''}</span>
                </p>
                <ul className="small">
                    <li>
                        Der Baustein übernimmt die Schrift der Website und hält
                        seine Gestaltung getrennt. Rubriken und Dokumente haben
                        eigene Adressen auf Ihrer Seite.
                    </li>
                    <li>
                        Verbietet Ihr Website-System fremde Skripte, nehmen Sie
                        den iFrame.
                    </li>
                    <li>
                        Bei einer Content Security Policy braucht der Baustein{' '}
                        <code>script-src</code> und <code>connect-src</code> für{' '}
                        <code>{adresse}</code>, der iFrame{' '}
                        <code>frame-src</code>.
                    </li>
                    <li>Es werden keine Cookies gesetzt.</li>
                </ul>
            </section>

            <section className="karte">
                <h2>API</h2>
                <p>
                    Öffentliche Lese-API ohne Schlüssel unter{' '}
                    <code>{adresse}/api/v1</code>, beschrieben mit OpenAPI 3.1.
                    Schreiben (Import und Entwürfe) geht nur mit dem Schlüssel
                    eines Dienstkontos aus der Verwaltung.
                </p>
                <p>
                    <a className={knopf('default')} href="/api/docs">
                        Dokumentation öffnen
                    </a>{' '}
                    <a className={knopf()} href="/api/openapi.json">
                        OpenAPI (JSON)
                    </a>{' '}
                    <a
                        className={knopf()}
                        href="/api/v1/content-exports?format=json"
                    >
                        Inhalte (JSON)
                    </a>{' '}
                    <a
                        className={knopf()}
                        href="/api/v1/content-exports?format=xlsx"
                    >
                        Inhalte (Excel)
                    </a>
                </p>
            </section>

            <section className="karte">
                <h2>KI-Assistenten (MCP)</h2>
                <p>
                    Ein Assistent mit Unterstützung für das Model Context
                    Protocol findet, zitiert und vergleicht Erlasse über{' '}
                    <code>{adresse}/mcp</code>. Es braucht kein Konto, die
                    Werkzeuge lesen nur öffentliche Daten.
                </p>
                <p className="small muted">
                    Bitte keine Personendaten eingeben und jede Antwort am
                    verlinkten Original prüfen. Massgebend sind die amtlichen
                    Fassungen.
                </p>
            </section>

            <section>
                <h2>Datenmodell</h2>
                <p>
                    PostgreSQL, Schema <code>codex</code>,{' '}
                    {tabellen.filter((t) => !t.ansicht).length} Tabellen und{' '}
                    {tabellen.filter((t) => t.ansicht).length} Ansichten,
                    gelesen aus der laufenden Datenbank.{' '}
                    <a
                        className={knopf('outline', 'sm')}
                        href="/entwickler/datenmodell.sql"
                    >
                        SQL herunterladen
                    </a>{' '}
                    <a href={links.quellcode}>Quellcode dieser Version ↗</a>
                </p>
                <Diagramm tabellen={tabellen} />
                <div className="filterzeile">
                    <input
                        type="search"
                        placeholder="Tabelle oder Spalte suchen"
                        aria-label="Tabelle oder Spalte suchen"
                        value={filter}
                        onChange={(e) => setFilter(e.target.value)}
                    />
                    <span className="small muted" role="status">
                        {sichtbar.length} von {tabellen.length}
                    </span>
                </div>
                {sichtbar.map((t) => (
                    <details key={t.name} id={`t-${t.name}`} className="karte">
                        <summary>
                            <strong>{t.name}</strong>
                            {t.ansicht ? ' (Ansicht)' : ''}{' '}
                            <span className="muted">{t.text}</span>
                        </summary>
                        <Tabellenrahmen>
                            <table className="kompakt">
                                <thead>
                                    <tr>
                                        <th scope="col">Spalte</th>
                                        <th scope="col">Typ</th>
                                        <th scope="col">Pflicht</th>
                                        <th scope="col">Beschreibung</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {t.spalten.map((s) => (
                                        <tr key={s.name}>
                                            <td>
                                                <code>{s.name}</code>
                                                {s.schluessel ? ' 🔑' : ''}
                                            </td>
                                            <td className="small">{s.typ}</td>
                                            <td>{s.pflicht ? 'ja' : ''}</td>
                                            <td className="small">
                                                {s.text}
                                                {s.verweis ? (
                                                    <>
                                                        {' → '}
                                                        <a
                                                            href={`#t-${s.verweis}`}
                                                        >
                                                            {s.verweis}
                                                        </a>
                                                    </>
                                                ) : null}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </Tabellenrahmen>
                    </details>
                ))}
            </section>
        </>
    );
}
