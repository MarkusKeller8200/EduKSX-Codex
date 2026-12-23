import Titel from '@/components/titel';
import { Fragment } from 'react';
import { Kopf } from '@/components/bausteine';
import {
    EckwerteAbgleich,
    ArtLegende,
    SgTabelle,
} from '@/components/gemeindeart';
import { D } from '@/lib/bestand';

export default function Schulgemeinden() {
    const typen = [
        'Volksschulgemeinde',
        'Primarschulgemeinde',
        'Sekundarschulgemeinde',
    ];
    return (
        <>
            <Titel>Alle Schulgemeinden</Titel>
            <Kopf
                titel={`Alle ${D.schulgemeinden.length} Schulgemeinden`}
                unter={D.quelle_sg}
            />
            <section className="karte">
                <h2>Gemeindeart – Kürzel in Klammer im Menü</h2>
                <ArtLegende />
            </section>
            <EckwerteAbgleich />
            {typen.map((t, i) => {
                const l = D.schulgemeinden.filter((s) => s.typ === t);
                return (
                    <Fragment key={i}>
                        <h2>{`${t}n (${l.length})`}</h2>
                        <SgTabelle liste={l} />
                    </Fragment>
                );
            })}
        </>
    );
}
