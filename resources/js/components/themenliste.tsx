import { Link, router } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';
import { Extern } from '@/components/bausteine';
import OrgWahl from '@/components/org-wahl';
import { D } from '@/lib/bestand';
import { link, nachEbene } from '@/lib/hilfen';
import type { Organisation, Stelle } from '@/types/bestand';

export type Thema = {
    id: string;
    titel: string;
    fragen: string[];
    stellen: Stelle[];
    themen: string[];
    dokumente: { org: string; titel: string; url: string | null }[];
};

/**
 * Fragen aus dem Schulalltag mit Rechtsstellen und Regelungen der gewählten Organisation; gemeinsamer Aufbau von
 * Elternwegweiser und Praxisthemen.
 */
export default function Themenliste<T extends Thema>({
    seite,
    org,
    themen,
    ueberStellen,
    keinDokument,
    ohneWahl,
    zusatz,
}: {
    seite: 'wegweiser' | 'praxis';
    org: Organisation | null;
    themen: T[];
    ueberStellen: string;
    /** Text, wenn die gewählte Organisation kein passendes Dokument hat. */
    keinDokument: string;
    /** Text ohne gewählte Organisation, wenn nirgends ein Dokument gefunden wurde. */
    ohneWahl: string;
    zusatz?: (thema: T) => ReactNode;
}) {
    return (
        <>
            <div className="filterzeile">
                <span className="small">Regelungen anzeigen für</span>
                <OrgWahl
                    wert={org?.id ?? null}
                    leer="Gemeinde oder Schule wählen …"
                    beschriftung="Gemeinde oder Schule wählen"
                    onWahl={(id) =>
                        router.visit(link(seite, id), { preserveScroll: true })
                    }
                />
                {org ? (
                    <Link
                        className="small"
                        href={link('org', org.id)}
                    >{`Rechtssammlung ${org.kurz} →`}</Link>
                ) : null}
            </div>
            <nav className="chips" aria-label="Themen">
                {themen.map((f) => (
                    <a key={f.id} className="chip" href={`#${seite}-${f.id}`}>
                        {f.titel}
                    </a>
                ))}
            </nav>
            {themen.map((f) => (
                <section
                    key={f.id}
                    className="karte eltern-frage"
                    id={`${seite}-${f.id}`}
                >
                    <h2>{f.titel}</h2>
                    <ul className="fragen">
                        {f.fragen.map((q) => (
                            <li key={q}>{q}</li>
                        ))}
                    </ul>
                    <h3>{ueberStellen}</h3>
                    {nachEbene(f.stellen, (st) => [st.fundstelle]).map(
                        (st, i) => (
                            <Rechtsstelle key={i} st={st} />
                        ),
                    )}
                    {zusatz?.(f)}
                    <h3>
                        {org
                            ? `Regelungen in ${org.name}`
                            : 'Regelungen der Gemeinden'}
                    </h3>
                    <Regelungen
                        thema={f}
                        org={org}
                        keinDokument={keinDokument}
                        ohneWahl={ohneWahl}
                    />
                    <p className="small">
                        <span className="muted">Normenhierarchie: </span>
                        {f.themen.map((t, i) => {
                            const h = D.hierarchien.find((x) => x.id === t);
                            return (
                                <Fragment key={t}>
                                    {i ? ', ' : ''}
                                    <Link href={link('hierarchie', t, org?.id)}>
                                        {(seite === 'praxis' && h?.kurz) ||
                                            h?.titel ||
                                            t}
                                    </Link>
                                </Fragment>
                            );
                        })}
                    </p>
                </section>
            ))}
        </>
    );
}

function Rechtsstelle({ st }: { st: Stelle }) {
    return (
        <details className="beleg-block">
            <summary>
                <strong>
                    {`${st.fundstelle} ${st.stelle.replace(/\.$/, '')}`}
                </strong>
                {` – ${st.titel}`}
            </summary>
            <p className="beleg">{st.text}</p>
            <p className="small">
                <Link href={link('text', st.ls, st.nachtrag)}>
                    Im Erlass lesen →
                </Link>
            </p>
        </details>
    );
}

function Regelungen({
    thema,
    org,
    keinDokument,
    ohneWahl,
}: {
    thema: Thema;
    org: Organisation | null;
    keinDokument: string;
    ohneWahl: string;
}) {
    if (!org) {
        const orgs = new Set(thema.dokumente.map((d) => d.org)).size;
        return (
            <p className="muted small">
                {orgs
                    ? `In ${orgs} der erfassten Organisationen gefunden – oben eine Gemeinde oder Schule wählen.`
                    : ohneWahl}
            </p>
        );
    }
    const dokumente = thema.dokumente.filter((d) => d.org === org.id);
    if (!dokumente.length) {
        return <p className="muted small">{keinDokument}</p>;
    }
    return (
        <ul>
            {dokumente.map((d, i) => (
                <li key={i}>
                    {d.url ? (
                        <Extern url={d.url} text={`${d.titel} ↗`} />
                    ) : (
                        d.titel
                    )}
                </li>
            ))}
        </ul>
    );
}
