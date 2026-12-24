import { Alert } from '@eduksx/ui';
import { Badge, Extern, Kopf } from '@/components/bausteine';
import Themenliste from '@/components/themenliste';
import Titel from '@/components/titel';
import { D, ORG } from '@/lib/bestand';
import type { Praxisthema } from '@/types/bestand';

/** Praxisthemen für Schulleitungen: Rechtsstellen, davon getrennt die Hinweise kantonaler Stellen. */
export default function Praxis({ org: id }: { org: string | null }) {
    const org = id ? ORG[id] : null;
    return (
        <>
            <Titel>Praxisthemen Schulleitung</Titel>
            <Kopf
                titel={`Praxisthemen für Schulleitungen${org ? ` · ${org.kurz}` : ''}`}
                unter="Häufige Fragen aus dem Schulalltag – mit den massgebenden Rechtsstellen, den Normenhierarchien, den Regelungen der Gemeinde und Hinweisen kantonaler Stellen."
            />
            <Alert className="mb-4">
                <strong>Rechtsstellen und Hinweise getrennt: </strong>
                Verbindlich sind die Rechtsstellen (Bund, Kanton). Die Hinweise
                kantonaler Stellen (Volksschulamt, Datenschutzbeauftragte,
                Fachstellen) sind ergänzende Quellen der Klasse C –
                Erläuterungen und Hilfsmittel, keine Rechtsgrundlage. Massgebend
                ist die verlinkte Originalquelle.
            </Alert>
            <Themenliste
                seite="praxis"
                org={org}
                themen={D.praxisthemen}
                ueberStellen="Was gilt? – Rechtsstellen"
                keinDokument="In der erfassten Rechtssammlung nicht gefunden – oft als internes Konzept geführt (Dokumenttyp B)."
                ohneWahl="In den erfassten Rechtssammlungen nicht gefunden – meist als internes Konzept oder Führungsdokument geregelt (Dokumenttyp B)."
                zusatz={(f) => <Hinweise hinweise={f.hinweise} />}
            />
        </>
    );
}

function Hinweise({ hinweise }: { hinweise: Praxisthema['hinweise'] }) {
    if (!hinweise.length) {
        return null;
    }
    return (
        <>
            <h3>Hinweise kantonaler Stellen</h3>
            <ul className="hinweise">
                {hinweise.map((x) => (
                    <li key={x.url}>
                        <Extern url={x.url} text={`${x.titel} ↗`} />{' '}
                        <Badge
                            cls="neutral"
                            sym="C"
                            text="Klasse C"
                            title="Ergänzende Quelle (Klasse C) – keine Rechtsgrundlage"
                        />
                        <div className="small muted">{x.herausgeber}</div>
                        <div className="small">{x.text}</div>
                    </li>
                ))}
            </ul>
        </>
    );
}
