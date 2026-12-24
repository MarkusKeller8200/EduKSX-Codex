import { Alert } from '@eduksx/ui';
import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Status, Extern, Kopf, Fakten } from '@/components/bausteine';
import { LinksKarte, TraegerKarte } from '@/components/schultraeger';
import { D, VW } from '@/lib/bestand';
import { link } from '@/lib/hilfen';

export default function Gemeinde({
    bezirk: b,
    name,
}: {
    bezirk: string;
    name: string;
}) {
    const g = D.gemeinden.find((x) => x.bezirk === b && x.gemeinde === name);
    if (!g) return null;
    const schulen = D.organisationen.filter(
        (o) => o.gemeinden.includes(name) && o.typ !== 'Politische Gemeinde',
    );
    return (
        <>
            <Titel>{name}</Titel>
            <Kopf
                titel={name}
                unter={`Politische Gemeinde · Bezirk ${b}`}
                aktionen={
                    <Link
                        className={knopf()}
                        href={link('bezirk', b)}
                    >{`← Bezirk ${b}`}</Link>
                }
            />
            <Alert className="mb-4">
                Die Rechtssammlung von {name} ist noch nicht erfasst. Nächster
                Schritt: Website und CMS ermitteln, dann Menüpfad, Rubriken und
                Dateien aufnehmen.
            </Alert>
            <Fakten
                paare={[
                    ['Status', <Status erfasst={false} />],
                    [
                        'Website',
                        g.website ? (
                            <Extern url={g.website} text={g.website} />
                        ) : (
                            'noch nicht ermittelt'
                        ),
                    ],
                    [
                        'Schulträger Primarstufe',
                        g.schultraeger ? g.schultraeger.primar : '',
                    ],
                    [
                        'Schulträger Sekundarstufe',
                        g.schultraeger ? g.schultraeger.sek : '',
                    ],
                    [
                        'Vermerk',
                        (g.einheit || '') +
                            (g.einheit_sicher
                                ? ''
                                : ' – hergeleitet, Mitglieder der Schulgemeinden noch zu prüfen') +
                            (g.einheit_quelle
                                ? ` (Quelle: ${g.einheit_quelle})`
                                : '') +
                            (g.kuerzel_verzeichnis
                                ? ` – Schulverzeichnis ergibt ${g.kuerzel_verzeichnis}, zu prüfen`
                                : ''),
                    ],
                    [
                        'Schulverwaltung',
                        g.verwaltungen.length
                            ? g.verwaltungen.map((id, i) => {
                                  const v = VW[id];
                                  return v ? (
                                      <div key={i}>
                                          {[
                                              v.behoerde,
                                              v.kontaktstelle,
                                              v.adresse.join(', '),
                                              v.telefon,
                                          ]
                                              .filter(Boolean)
                                              .join(' · ')}
                                      </div>
                                  ) : null;
                              })
                            : 'über die Schulgemeinde',
                    ],
                ]}
            />
            <p>
                <Link className={knopf()} href={link('standorte', name)}>
                    Schulstandorte auf der Karte
                </Link>
            </p>
            {g.traeger_karte ? (
                <>
                    <h2>Schulträger laut Schulträgerkarte</h2>
                    <TraegerKarte info={g.traeger_karte} />
                </>
            ) : null}
            {g.kuerzel !== 'PG' ? (
                <LinksKarte titel="Links zum Schulträger" l={g.links} />
            ) : null}
            {schulen.length ? (
                <>
                    <h2>{`Erfasste Schulgemeinden mit ${name}`}</h2>
                    <ul>
                        {schulen.map((o, i) => (
                            <li key={i}>
                                <Link href={link('org', o.id)}>{o.name}</Link>
                            </li>
                        ))}
                    </ul>
                </>
            ) : null}
        </>
    );
}
