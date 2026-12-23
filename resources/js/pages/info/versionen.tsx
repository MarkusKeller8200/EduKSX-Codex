import { usePage } from '@inertiajs/react';
import Titel from '@/components/titel';

type Version = {
    version: string;
    date: string | null;
    sections: { title: string; items: string[] }[];
};

const ohneAuszeichnung = (text: string) =>
    text
        .replace(/\*\*(.+?)\*\*/g, '$1')
        .replace(/`([^`]+)`/g, '$1')
        .replace(/\[([^\]]+)\]\([^)]+\)/g, '$1');

/** Versionen aus CHANGELOG.md, neueste zuerst. */
export default function Versionen({ versionen }: { versionen: Version[] }) {
    const { appVersion, links } = usePage().props;

    return (
        <>
            <Titel>Versionen</Titel>
            <article className="lesetext">
                <h1>Versionen</h1>
                <p>
                    Diese Seite läuft mit <strong>{appVersion.label}</strong>.{' '}
                    <a href={`${links.repository}/issues/new/choose`}>
                        Fehler melden oder Idee vorschlagen
                    </a>
                </p>
                {versionen.map((v) => (
                    <section key={v.version}>
                        <h2>
                            {v.version}{' '}
                            {v.date ? (
                                <span className="small muted">{v.date}</span>
                            ) : null}
                        </h2>
                        {v.sections.map((s) => (
                            <section key={s.title}>
                                <h3>{s.title}</h3>
                                <ul>
                                    {s.items.map((text) => (
                                        <li key={text}>
                                            {ohneAuszeichnung(text)}
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </section>
                ))}
            </article>
        </>
    );
}
