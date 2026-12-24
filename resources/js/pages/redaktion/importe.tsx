import { Button } from '@eduksx/ui';
import { Link, useForm } from '@inertiajs/react';
import { Badge } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { knopf } from '@/components/knopf';
import { Fehlermeldung, RedaktionSeite } from '@/components/redaktion';
import Tabellenrahmen from '@/components/tabellenrahmen';

export type Import = {
    id: string;
    herkunft: string;
    datei: string | null;
    modus: 'dry_run' | 'apply';
    status: string;
    statustext: string;
    am: string;
    summe: Record<string, Record<string, number>> | null;
};

export function ImportStatus({ i }: { i: Import }) {
    return (
        <Badge
            cls={
                i.status === 'failed'
                    ? 'fehler'
                    : i.status === 'applied'
                      ? 'erfolg'
                      : 'info'
            }
            sym={i.status === 'failed' ? '✗' : '✓'}
            text={i.status === 'validated' ? 'Probelauf' : i.statustext}
        />
    );
}

export default function Importe({
    importe,
    teile,
}: {
    importe: {
        data: (Import & { entwuerfe: number; von: string | null })[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    teile: Record<string, string>;
}) {
    const form = useForm<{ datei: File | null; art: string; notiz: string }>({
        datei: null,
        art: 'datei',
        notiz: '',
    });
    return (
        <RedaktionSeite
            titel="Import und Freigabe"
            unter="Jede Datei läuft zuerst zur Probe. Öffentlich wird nur, was ein Mensch veröffentlicht."
        >
            <div className="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
                <section className="karte">
                    <h2>Datei prüfen</h2>
                    <Fehlermeldung felder={['bundle', 'file']} />
                    <form
                        className="formular"
                        noValidate
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/redaktion/importe');
                        }}
                    >
                        <Feld
                            name="Datei"
                            fehler={form.errors.datei}
                            hinweis="Excel, CSV als ZIP oder JSON, höchstens 20 MB"
                        >
                            {(m) => (
                                <input
                                    {...m}
                                    type="file"
                                    accept=".xlsx,.zip,.csv,.json"
                                    onChange={(e) =>
                                        form.setData(
                                            'datei',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            )}
                        </Feld>
                        <Feld name="Herkunft">
                            {(m) => (
                                <select
                                    {...m}
                                    value={form.data.art}
                                    onChange={(e) =>
                                        form.setData('art', e.target.value)
                                    }
                                >
                                    <option value="datei">
                                        Von Hand gepflegt
                                    </option>
                                    <option value="ai_research">
                                        KI-Recherche
                                    </option>
                                </select>
                            )}
                        </Feld>
                        <Feld
                            name="Notiz zur Recherche"
                            fehler={form.errors.notiz}
                            hinweis="Auftrag, Vorgehen und Quellen. Keine Personendaten."
                        >
                            {(m) => (
                                <textarea
                                    {...m}
                                    rows={3}
                                    value={form.data.notiz}
                                    onChange={(e) =>
                                        form.setData('notiz', e.target.value)
                                    }
                                />
                            )}
                        </Feld>
                        <div>
                            <Button
                                type="submit"

                                disabled={form.processing || !form.data.datei}
                            >
                                Zur Probe einlesen
                            </Button>
                        </div>
                    </form>
                </section>
                <section className="karte">
                    <h2>Heutiger Stand als Datei</h2>
                    <p>
                        Exportieren, bearbeiten und hier wieder einlesen. Der
                        Probelauf zeigt danach genau die Unterschiede.
                    </p>
                    <p>
                        {['xlsx', 'csv', 'json'].map((f) => (
                            <a
                                key={f}
                                className={knopf('outline', 'default', 'mr-2')}
                                href={`/api/v1/content-exports?format=${f}`}
                                download={`codex-inhalte.${f === 'csv' ? 'zip' : f}`}
                            >
                                {{ xlsx: 'Excel', csv: 'CSV', json: 'JSON' }[f]}
                            </a>
                        ))}
                    </p>
                    <p className="small muted">
                        Enthalten sind {Object.values(teile).join(', ')}.
                    </p>
                </section>
            </div>
            <h2 className="mt-6">Bisherige Importe</h2>
            {importe.data.length ? (
                <Tabellenrahmen>
                    <table>
                        <thead>
                            <tr>
                                <th>Zeitpunkt</th>
                                <th>Herkunft</th>
                                <th>Datei</th>
                                <th>Von</th>
                                <th>Status</th>
                                <th>Offene Entwürfe</th>
                            </tr>
                        </thead>
                        <tbody>
                            {importe.data.map((i) => (
                                <tr key={i.id}>
                                    <td>
                                        <Link
                                            href={`/redaktion/importe/${i.id}`}
                                        >
                                            {i.am}
                                        </Link>
                                    </td>
                                    <td>{i.herkunft}</td>
                                    <td>{i.datei ?? '–'}</td>
                                    <td>{i.von ?? 'Dienstkonto'}</td>
                                    <td>
                                        <ImportStatus i={i} />
                                    </td>
                                    <td>{i.entwuerfe || '–'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Tabellenrahmen>
            ) : (
                <p className="muted">Noch keine Importe.</p>
            )}
            <p>
                {importe.prev_page_url ? (
                    <Link
                        className={knopf('outline', 'sm')}
                        href={importe.prev_page_url}
                    >
                        Neuere
                    </Link>
                ) : null}{' '}
                {importe.next_page_url ? (
                    <Link
                        className={knopf('outline', 'sm')}
                        href={importe.next_page_url}
                    >
                        Ältere
                    </Link>
                ) : null}
            </p>
        </RedaktionSeite>
    );
}
