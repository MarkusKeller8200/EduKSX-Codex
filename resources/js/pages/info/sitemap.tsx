import { Link, usePage } from '@inertiajs/react';
import Titel from '@/components/titel';
import { D } from '@/lib/bestand';

type Seite = [adresse: string, titel: string, ausserhalb?: boolean];

const RECHT: Seite[] = [
    ['/suche', 'Suche in Titeln und Texten'],
    ['/ki', 'Fragen mit KI und eigenem Schlüssel'],
    ['/herkunft', 'Publikationsquellen'],
    ['/rechtsgrundlagen', 'Rechtsgrundlagen Volksschule'],
    ['/hierarchie', 'Normenhierarchien'],
    ['/texte', 'Textfassungen & Änderungen'],
    ['/aenderungen', 'Rechtsänderungen & Prüfliste'],
    ['/praxis', 'Praxisthemen Schulleitung'],
    ['/wegweiser', 'Elternwegweiser'],
];
const SAMMLUNGEN: Seite[] = [
    ['/', 'Übersicht'],
    ['/abgleich', 'Versionen & Abgleich'],
    ['/vergleich', 'Vergleich'],
    ['/gemeinden', 'Alle Gemeinden'],
    ['/schulgemeinden', 'Alle Schulgemeinden'],
    ['/standorte', 'Schulstandorte (Karte)'],
    ['/schultraeger', 'Schulträgerkarte'],
    ['/angaben-pruefen', 'Angaben prüfen (Beta, PIN)'],
    ['/matrix', 'Struktur-Matrix'],
    ['/pflicht', 'Pflichtkatalog Schulgemeinde'],
    ['/muster', 'Mustersystematik'],
    ['/grundlagen', 'Leitfaden Rechtssammlung'],
];
const INFORMATION: Seite[] = [
    ['/hilfe', 'Hilfe'],
    ['/entwickler', 'Schnittstelle & Einbindung'],
    ['/api/docs', 'API-Dokumentation', true],
    ['/versionen', 'Versionen'],
    ['/ki-hinweise', 'Hinweise zu KI'],
    ['/rechtliches', 'Rechtliches und Lizenzen'],
    ['/datenschutz', 'Datenschutz'],
    ['/impressum', 'Impressum'],
];
const KONTO: Seite[] = [
    ['/konto', 'Mein Konto'],
    ['/konto/zwei-faktor', 'Zweiter Faktor'],
];
const VERWALTUNG: Seite[] = [
    ['/redaktion', 'Redaktion: Inhalte'],
    ['/redaktion/importe', 'Import und Export'],
    ['/redaktion/angaben', 'Prüfung der Angaben (PIN)'],
    ['/redaktion/nachfuehrung', 'Bundes- und Kantonsrecht: neue Fassungen'],
];
const ADMIN: Seite[] = [
    ['/admin', 'Administration'],
    ['/admin/konten', 'Konten und Rechte'],
    ['/admin/dienstkonten', 'Dienstkonten der API'],
    ['/admin/protokoll', 'Änderungsprotokoll'],
    ['/admin/betrieb', 'Betrieb: Mitteilungen und Löschfristen'],
];

/** Sitemap für Menschen: alle Seiten, die diese Person öffnen darf. Für Suchmaschinen gibt es /sitemap.xml. */
export default function Sitemap() {
    const { auth } = usePage().props;

    return (
        <>
            <Titel>Sitemap</Titel>
            <article className="lesetext">
                <h1>Sitemap</h1>
                <Liste titel="Gesetzestexte & Verordnungen" seiten={RECHT} />
                <Liste titel="Gemeinde-Sammlungen" seiten={SAMMLUNGEN} />
                <Liste
                    titel="Erfasste Rechtssammlungen"
                    seiten={D.organisationen.map((o) => [
                        `/org/${o.id}`,
                        o.name,
                    ])}
                />
                <Liste
                    titel="Bezirke"
                    seiten={D.bezirke.map((b) => [
                        `/bezirk/${encodeURIComponent(b)}`,
                        `Bezirk ${b}`,
                    ])}
                />
                <Liste titel="Information" seiten={INFORMATION} />
                <Liste
                    titel="Konto"
                    seiten={auth.user ? KONTO : [['/anmelden', 'Anmelden']]}
                />
                {auth.can.edit ? (
                    <Liste titel="Redaktion" seiten={VERWALTUNG} />
                ) : null}
                {auth.can.administration ? (
                    <Liste titel="Administration" seiten={ADMIN} />
                ) : null}
            </article>
        </>
    );
}

function Liste({ titel, seiten }: { titel: string; seiten: Seite[] }) {
    return (
        <section>
            <h2>{titel}</h2>
            <ul>
                {seiten.map(([adresse, name, ausserhalb]) => (
                    <li key={adresse}>
                        {ausserhalb ? (
                            <a href={adresse}>{name}</a>
                        ) : (
                            <Link href={adresse}>{name}</Link>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}
