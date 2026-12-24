import { Alert, Button } from '@eduksx/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Kopf } from '@/components/bausteine';
import { Feld } from '@/components/formular';
import { anzahl } from '@/lib/hilfen';
import Tabellenrahmen from '@/components/tabellenrahmen';

type Einstellung = {
    key: string;
    typ: string;
    name: string;
    wert: boolean | number;
    von: number | null;
    bis: number | null;
    /** Name der Umgebungsvariable, die den Wert festlegt */
    gesperrt: string | null;
};
type Seite = {
    einstellungen: Einstellung[];
    versand: boolean;
    mitteilungen: {
        name: string;
        organisation: string;
        ohneAdresse: boolean;
        adressen: { email: string; pruefen: number; kenntnis: number }[];
    }[];
    loeschen: { was: string; frist: string; anzahl: number }[];
};

/** Betrieb: Was läuft von selbst, und was täte der nächste Lauf? */
export default function Betrieb({
    einstellungen,
    versand,
    mitteilungen,
    loeschen,
}: Seite) {
    const form = useForm<{ werte: Record<string, boolean | number | string> }>({
        werte: Object.fromEntries(einstellungen.map((e) => [e.key, e.wert])),
    });
    const setzen = (key: string, wert: boolean | string) =>
        form.setData('werte', { ...form.data.werte, [key]: wert });
    const schalter = (key: string) => {
        const e = einstellungen.find((x) => x.key === key)!;
        return (
            <label className="haken">
                <input
                    type="checkbox"
                    checked={Boolean(form.data.werte[key])}
                    disabled={e.gesperrt !== null}
                    onChange={(x) => setzen(key, x.target.checked)}
                />
                {e.name}
                {e.gesperrt ? ` (festgelegt durch ${e.gesperrt})` : ''}
            </label>
        );
    };
    const mails = mitteilungen.reduce((n, m) => n + m.adressen.length, 0);
    return (
        <div className="stapel">
            <Head title="Betrieb" />
            <Link href="/admin">← Administration</Link>
            <Kopf
                titel="Betrieb"
                unter="Aufgaben, die von selbst laufen. Mitteilungen und Löschfristen sind ab Werk ausgeschaltet."
            />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/admin/betrieb', { preserveScroll: true });
                }}
            >
                <section className="karte">
                    <h2>Mitteilungen bei Rechtsänderungen</h2>
                    <p className="small muted">
                        An Werktagen um 7.10 Uhr eine gesammelte E-Mail je
                        Adresse. Jede Änderung wird nur einmal gemeldet. Die
                        Empfänger stellt die Redaktion je Organisation auf der
                        Seite Rechtsänderungen ein.
                    </p>
                    {versand ? null : (
                        <Alert variant="warning" className="mb-4">
                            Der E-Mail-Versand ist nicht eingerichtet. Bis dahin
                            wird nichts verschickt.
                        </Alert>
                    )}
                    <div className="my-3">{schalter('mitteilungen.aktiv')}</div>
                    <details>
                        <summary>
                            {`Der nächste Lauf ${mails === 1 ? 'verschickt eine E-Mail' : `verschickt ${mails} E-Mails`}`}
                        </summary>
                        <ul className="mt-2 grid list-none gap-2 pl-0">
                            {mitteilungen.map((m) => (
                                <li key={m.organisation}>
                                    <Link
                                        href={`/aenderungen/${m.organisation}`}
                                    >
                                        {m.name}
                                    </Link>
                                    {m.ohneAdresse ? (
                                        <div className="small">
                                            Niemand erreichbar: Es ist keine
                                            Adresse hinterlegt.
                                        </div>
                                    ) : null}
                                    {m.adressen.map((a) => (
                                        <div
                                            key={a.email}
                                            className="small wrap-anywhere"
                                        >
                                            {`${a.email}: ${anzahl(a.pruefen, 'Änderung', 'Änderungen')} zu prüfen${a.kenntnis ? `, ${a.kenntnis} zur Kenntnis` : ''}`}
                                        </div>
                                    ))}
                                </li>
                            ))}
                        </ul>
                    </details>
                </section>
                <section className="karte">
                    <h2>Löschfristen</h2>
                    <p className="small muted">
                        Täglich um 3.15 Uhr. Die Fristen sind ein Vorschlag und
                        vor dem Einschalten zu bestätigen. Gelöschtes lässt sich
                        nicht zurückholen.
                    </p>
                    <div className="my-3">
                        {schalter('loeschfristen.aktiv')}
                    </div>
                    <div className="formular">
                        <div className="zeile">
                            {einstellungen
                                .filter((e) => e.typ === 'int')
                                .map((e) => (
                                    <Feld
                                        key={e.key}
                                        name={`${e.name} (Monate)`}
                                    >
                                        {(m) => (
                                            <input
                                                {...m}
                                                type="number"
                                                min={e.von ?? undefined}
                                                max={e.bis ?? undefined}
                                                value={String(
                                                    form.data.werte[e.key],
                                                )}
                                                onChange={(x) =>
                                                    setzen(
                                                        e.key,
                                                        x.target.value,
                                                    )
                                                }
                                            />
                                        )}
                                    </Feld>
                                ))}
                        </div>
                    </div>
                    <h3 className="mt-4">
                        Das löscht der nächste Lauf nach den gespeicherten
                        Fristen
                    </h3>
                    <Tabellenrahmen>
                        <table className="kompakt">
                            <thead>
                                <tr>
                                    <th scope="col">Was</th>
                                    <th scope="col">Frist</th>
                                    <th scope="col">Anzahl</th>
                                </tr>
                            </thead>
                            <tbody>
                                {loeschen.map((l) => (
                                    <tr key={l.was}>
                                        <th scope="row">{l.was}</th>
                                        <td>{l.frist}</td>
                                        <td className="zahlrechts">
                                            {l.anzahl}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tabellenrahmen>
                </section>
                <section className="karte">
                    <h2>Bundes- und Kantonsrecht</h2>
                    <p className="small muted">
                        Montags um 4.30 Uhr. Neue Fassungen liegen danach als
                        Entwurf in der Redaktion und werden erst mit der
                        Freigabe öffentlich.
                    </p>
                    <div className="my-3">{schalter('nachfuehrung.aktiv')}</div>
                </section>
                <section className="karte">
                    <h2>Schnittstelle für KI-Assistenten</h2>
                    <p className="small muted">
                        Assistenten fragen damit Erlasse ab, mit denselben
                        öffentlichen Daten wie die Schnittstelle. Schreiben ist
                        nicht möglich, Fragen werden nicht gespeichert.
                    </p>
                    <div className="my-3">{schalter('mcp.aktiv')}</div>
                </section>
                <section className="karte">
                    <h2>Fragen mit KI</h2>
                    <p className="small muted">
                        Besucher:innen stellen Fragen mit dem eigenen Schlüssel
                        bei einem KI-Anbieter. Codex hat keinen eigenen
                        Schlüssel und speichert keine Fragen. Ausgeschaltet
                        verschwindet die Seite; hinterlegte Schlüssel bleiben.
                    </p>
                    <div className="my-3">{schalter('ki.aktiv')}</div>
                </section>
                {form.errors.werte ? (
                    <p className="fehlertext" role="alert">
                        {form.errors.werte}
                    </p>
                ) : null}
                <Button
                    type="submit"
                    className="mt-4"
                    disabled={form.processing}
                >
                    Speichern
                </Button>
            </form>
        </div>
    );
}
