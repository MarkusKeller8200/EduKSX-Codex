import Titel from '@/components/titel';

/** Informationsseite aus einer Markdown-Datei unter resources/inhalt (auf dem Server ohne HTML-Eingaben umgewandelt). */
export default function Text({ titel, html }: { titel: string; html: string }) {
    return (
        <>
            <Titel>{titel}</Titel>
            <article
                className="lesetext"
                dangerouslySetInnerHTML={{ __html: html }}
            />
        </>
    );
}
