import { Head, router, useForm } from '@inertiajs/react';
import { Badge, Kopf } from '@/components/bausteine';
import { Einmalig, Feld } from '@/components/formular';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Dienstkonto = {
    id: string;
    name: string;
    purpose: string;
    aktiv: boolean;
    scopes: string[];
    schluessel: {
        id: string;
        name: string;
        anfang: string;
        bis: string;
        zuletzt: string | null;
        gueltig: boolean;
    }[];
};

export default function Dienstkonten({
    konten,
    rechte,
    maxTage,
    neu,
}: {
    konten: Dienstkonto[];
    rechte: Record<string, string>;
    maxTage: number;
    neu: string | null;
}) {
    const form = useForm({
        name: '',
        purpose: '',
        scopes: Object.keys(rechte),
    });
    return (
        <div className="mx-auto max-w-6xl p-6">
            <Head title="Dienstkonten" />
            <Kopf
                titel="Dienstkonten"
                unter="Zugänge für Programme, zum Beispiel für die Recherche. Sie liefern nur Entwürfe, veröffentlicht wird immer durch die Redaktion."
            />
            {neu ? (
                <Einmalig titel="Neuer Schlüssel" text={neu}>
                    Bitte jetzt sicher ablegen. Er wird nur dieses eine Mal
                    gezeigt.
                </Einmalig>
            ) : null}
            {konten.map((k) => (
                <section key={k.id} className="karte">
                    <h2>
                        {k.name}{' '}
                        {k.aktiv ? (
                            <Badge cls="erfolg" sym="✓" text="aktiv" />
                        ) : (
                            <Badge cls="neutral" sym="○" text="gesperrt" />
                        )}
                    </h2>
                    <p>{k.purpose}</p>
                    <ul className="small muted">
                        {k.scopes.map((s) => (
                            <li key={s}>{rechte[s] ?? s}</li>
                        ))}
                    </ul>
                    {k.schluessel.length ? (
                        <Tabellenrahmen>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Schlüssel</th>
                                        <th>Anfang</th>
                                        <th>Gültig bis</th>
                                        <th>Zuletzt benutzt</th>
                                        <th>
                                            <span className="sr-only">
                                                Aktionen
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {k.schluessel.map((s) => (
                                        <tr key={s.id}>
                                            <td>{s.name}</td>
                                            <td>
                                                <code>{`${s.anfang}…`}</code>
                                            </td>
                                            <td>{s.bis}</td>
                                            <td>{s.zuletzt ?? 'nie'}</td>
                                            <td>
                                                {s.gueltig ? (
                                                    <button
                                                        type="button"
                                                        className="btn klein gefahr"
                                                        onClick={() =>
                                                            router.delete(
                                                                `/admin/dienstkonten/schluessel/${s.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Widerrufen
                                                    </button>
                                                ) : (
                                                    'ungültig'
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </Tabellenrahmen>
                    ) : null}
                    {k.aktiv ? (
                        <Schluessel konto={k} maxTage={maxTage} />
                    ) : null}
                    <button
                        type="button"
                        className="btn klein"
                        onClick={() =>
                            router.put(
                                `/admin/dienstkonten/${k.id}`,
                                { aktiv: !k.aktiv },
                                { preserveScroll: true },
                            )
                        }
                    >
                        {k.aktiv ? 'Sperren' : 'Entsperren'}
                    </button>
                </section>
            ))}
            <section className="karte">
                <h2>Dienstkonto anlegen</h2>
                <form
                    className="formular"
                    noValidate
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/admin/dienstkonten', {
                            preserveScroll: true,
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    <Feld name="Name" fehler={form.errors.name}>
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <Feld name="Zweck" fehler={form.errors.purpose}>
                        {(m) => (
                            <input
                                {...m}
                                type="text"
                                value={form.data.purpose}
                                onChange={(e) =>
                                    form.setData('purpose', e.target.value)
                                }
                            />
                        )}
                    </Feld>
                    <fieldset>
                        <legend className="font-medium">Rechte</legend>
                        {Object.entries(rechte).map(([wert, text]) => (
                            <label key={wert} className="haken">
                                <input
                                    type="checkbox"
                                    checked={form.data.scopes.includes(wert)}
                                    onChange={(e) =>
                                        form.setData(
                                            'scopes',
                                            e.target.checked
                                                ? [...form.data.scopes, wert]
                                                : form.data.scopes.filter(
                                                      (s) => s !== wert,
                                                  ),
                                        )
                                    }
                                />
                                {text}
                            </label>
                        ))}
                        {form.errors.scopes ? (
                            <p className="fehlertext" role="alert">
                                {form.errors.scopes}
                            </p>
                        ) : null}
                    </fieldset>
                    <div>
                        <button
                            type="submit"
                            className="btn primaer"
                            disabled={form.processing}
                        >
                            Anlegen
                        </button>
                    </div>
                </form>
            </section>
        </div>
    );
}

function Schluessel({
    konto,
    maxTage,
}: {
    konto: Dienstkonto;
    maxTage: number;
}) {
    const form = useForm({ name: '', days: 90 });
    return (
        <form
            className="formzeile mt-3"
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                form.post(`/admin/dienstkonten/${konto.id}/schluessel`, {
                    onSuccess: () => form.reset(),
                });
            }}
        >
            <Feld name="Neuer Schlüssel" fehler={form.errors.name}>
                {(m) => (
                    <input
                        {...m}
                        type="text"
                        placeholder="z. B. Recherche 2027"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                )}
            </Feld>
            <Feld name="Tage gültig" fehler={form.errors.days}>
                {(m) => (
                    <input
                        {...m}
                        type="number"
                        min={1}
                        max={maxTage}
                        value={form.data.days}
                        onChange={(e) =>
                            form.setData('days', Number(e.target.value))
                        }
                    />
                )}
            </Feld>
            <button type="submit" className="btn" disabled={form.processing}>
                Schlüssel ausstellen
            </button>
        </form>
    );
}
