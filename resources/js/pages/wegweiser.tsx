import { Alert } from '@eduksx/ui';
import { Kopf } from '@/components/bausteine';
import Themenliste from '@/components/themenliste';
import Titel from '@/components/titel';
import { D, ORG } from '@/lib/bestand';

/** Elternwegweiser: häufige Fragen von Eltern. */
export default function Wegweiser({ org: id }: { org: string | null }) {
    const org = id ? ORG[id] : null;
    return (
        <>
            <Titel>Elternwegweiser</Titel>
            <Kopf
                titel={`Elternwegweiser${org ? ` · ${org.kurz}` : ''}`}
                unter="Häufige Fragen von Eltern – mit den einschlägigen Bestimmungen aus Bund und Kanton und den Regelungen der gewählten Gemeinde."
            />
            <Alert className="mb-4">
                Übersicht, keine Rechtsauskunft. Massgebend sind die amtlichen
                Erlasse; im Einzelfall gibt die Schule bzw. die Schulpflege
                Auskunft.
            </Alert>
            <Themenliste
                seite="wegweiser"
                org={org}
                themen={D.elternwegweiser}
                ueberStellen="Was gilt? – Bund und Kanton"
                keinDokument="In der erfassten Rechtssammlung nicht gefunden – bei der Schule nachfragen."
                ohneWahl="Meist kantonal abschliessend geregelt oder nur als interne Richtlinie vorhanden."
            />
        </>
    );
}
