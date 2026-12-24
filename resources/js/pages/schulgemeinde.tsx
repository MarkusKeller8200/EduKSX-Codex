import { Alert } from '@eduksx/ui';
import { knopf } from '@/components/knopf';
import Titel from '@/components/titel';
import { Link } from '@inertiajs/react';
import { Kopf, Fakten } from '@/components/bausteine';
import { LinksKarte } from '@/components/schultraeger';
import { D, VW } from '@/lib/bestand';
import { link } from '@/lib/hilfen';

export default function Schulgemeinde({ name }: { name: string }) {
    const s = D.schulgemeinden.find((x) => x.name === name);
    if (!s) return null;
    return (
        <>
            <Titel>{s.name}</Titel>
            <Kopf
                titel={s.name}
                unter={`${s.typ} · Bezirk ${s.bezirk} · Sitz ${s.sitz}`}
                aktionen={
                    <Link
                        className={knopf()}
                        href={link('bezirk', s.bezirk)}
                    >{`← Bezirk ${s.bezirk}`}</Link>
                }
            />
            <Alert className="mb-4">
                Die Rechtssammlung dieser Schulgemeinde ist noch nicht erfasst.
            </Alert>
            <Fakten
                paare={[
                    [
                        'Mitglieder',
                        s.mitglieder.join(', ') +
                            (s.mitglieder_sicher
                                ? ''
                                : ' (nur Sitz bekannt – weitere Gemeinden zu prüfen)'),
                    ],
                    ['VSA-Nr.', s.vsa_nr || '–'],
                    [
                        'Schulverwaltung',
                        s.verwaltungen.map((id, i) => {
                            const v = VW[id];
                            return v ? (
                                <div key={i}>
                                    {[
                                        v.kontaktstelle,
                                        v.adresse.join(', '),
                                        v.telefon,
                                        v.email,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </div>
                            ) : null;
                        }),
                    ],
                    [
                        'Schulträger-Code',
                        (s.traeger_codes || []).join(', ') || '–',
                    ],
                    ['Schulgebiet', s.schulgebiet || '–'],
                    [
                        'Quelle',
                        (s.mitglieder_quelle
                            ? `${s.mitglieder_quelle}; `
                            : '') + D.quelle_sg,
                    ],
                ]}
            />
            <p>
                <Link className={knopf()} href={link('standorte', s.name)}>
                    Standorte auf der Karte
                </Link>
            </p>
            <LinksKarte titel="Links zu dieser Schulgemeinde" l={s.links} />
        </>
    );
}
