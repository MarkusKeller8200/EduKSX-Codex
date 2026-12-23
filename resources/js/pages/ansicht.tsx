import { useState } from 'react';
import { Extern, KopfOrg } from '@/components/bausteine';
import MatrixTabelle from '@/components/matrix';
import Titel from '@/components/titel';
import { ORG } from '@/lib/bestand';
import type { Organisation } from '@/types/bestand';

type Art =
    | 'ansicht-nachbau'
    | 'ansicht-iframe'
    | 'ansicht-vergleich'
    | 'ansicht-matrix';

const NAMEN: Record<Art, string> = {
    'ansicht-nachbau': 'Nachbau',
    'ansicht-iframe': 'iFrame-Variante',
    'ansicht-vergleich': 'Original und Nachbau',
    'ansicht-matrix': 'Struktur-Matrix',
};

/** Rechtssammlung im Kleid der Website: Nachbau, Einbettung, Vergleich mit dem Original, Matrix. */
export default function Ansicht({ org, art }: { org: string; art: Art }) {
    const o = ORG[org];
    return (
        <>
            <Titel>{`${NAMEN[art]} · ${o.name}`}</Titel>
            <KopfOrg o={o} aktiv={art} />
            {art === 'ansicht-nachbau' ? <Nachbau o={o} /> : null}
            {art === 'ansicht-iframe' ? <Einbettung o={o} /> : null}
            {art === 'ansicht-vergleich' ? <Vergleich o={o} /> : null}
            {art === 'ansicht-matrix' ? <MatrixTabelle ids={[o.id]} /> : null}
        </>
    );
}

function Rahmen({
    src,
    titel,
    split = false,
}: {
    src: string;
    titel: string;
    split?: boolean;
}) {
    return (
        <iframe
            src={src}
            title={titel}
            className={`vollframe${split ? ' split' : ''}`}
            loading="lazy"
        />
    );
}

function Nachbau({ o }: { o: Organisation }) {
    return (
        <>
            <p className="small muted">
                Nachbau der Original-Seite (Schrift, Farben, Aufbau) mit den
                erfassten Daten. Logos bewusst nicht übernommen.
            </p>
            <Rahmen src={`/demo/${o.id}`} titel={`Nachbau ${o.name}`} />
        </>
    );
}

function Einbettung({ o }: { o: Organisation }) {
    const basis = window.location.origin;
    const code = `<iframe src="${basis}/embed/${o.id}"
        title="Rechtssammlung ${o.name}" style="width:100%;min-height:600px;border:0"></iframe>
<script>
window.addEventListener("message", function (e) {
  if (e.origin === "${basis}" && e.data && e.data.cxHoehe) {
    document.querySelector('iframe[src^="${basis}/embed/"]').style.height = (e.data.cxHoehe + 20) + "px";
  }
});
</script>`;
    return (
        <>
            <p className="small muted">
                So kann die Gemeinde die Rechtssammlung einbauen: ihre Seite
                (hier nachgebaut) mit EduKSX-Codex im iFrame – navigierbar, mit
                Suche und PDF-Vorschau.
            </p>
            <details className="karte">
                <summary>Einbettungscode für die Gemeinde-Website</summary>
                <pre className="code" tabIndex={0}>
                    {code}
                </pre>
            </details>
            <Rahmen
                src={`/demo/${o.id}/iframe`}
                titel={`iFrame-Variante ${o.name}`}
            />
        </>
    );
}

function nebeneinander(o: Organisation): void {
    const breite = Math.floor(screen.availWidth / 2);
    const masse = `top=0,width=${breite},height=${screen.availHeight}`;
    window.open(o.rs_url, 'cx_original', `left=0,${masse}`);
    window.open(`/demo/${o.id}`, 'cx_nachbau', `left=${breite},${masse}`);
}

function Vergleich({ o }: { o: Organisation }) {
    const [iframe, setIframe] = useState(false);
    return (
        <div className="split">
            <div className="split-teil">
                <div className="split-kopf">
                    <strong>Original</strong>{' '}
                    <Extern url={o.rs_url} text="in neuem Fenster ↗" />
                </div>
                {o.einbettbar ? (
                    <Rahmen src={o.rs_url} titel={`Original ${o.name}`} split />
                ) : (
                    <div className="split-ersatz">
                        <p>
                            <strong>
                                Die Original-Website lässt sich nicht einbetten.
                            </strong>{' '}
                            Sie verbietet die Anzeige in fremden Seiten
                            (Sicherheitseinstellung X-Frame-Options bzw.
                            frame-ancestors).
                        </p>
                        <p>
                            Alternative: beide Seiten als Fenster nebeneinander
                            öffnen.
                        </p>
                        <button
                            type="button"
                            className="btn primaer"
                            onClick={() => nebeneinander(o)}
                        >
                            Original und Nachbau nebeneinander öffnen
                        </button>
                        <p className="small muted">
                            Der Browser kann Fenster blockieren – dann Pop-ups
                            für diese Seite erlauben.
                        </p>
                    </div>
                )}
            </div>
            <div className="split-teil">
                <div className="split-kopf">
                    <strong>{iframe ? 'iFrame-Variante' : 'Nachbau'}</strong>{' '}
                    <button
                        type="button"
                        className="btn klein"
                        onClick={() => setIframe(!iframe)}
                    >
                        {iframe
                            ? '→ Nachbau zeigen'
                            : '→ iFrame-Variante zeigen'}
                    </button>
                </div>
                <Rahmen
                    src={`/demo/${o.id}${iframe ? '/iframe' : ''}`}
                    titel={`${iframe ? 'iFrame-Variante' : 'Nachbau'} ${o.name}`}
                    split
                />
            </div>
        </div>
    );
}
