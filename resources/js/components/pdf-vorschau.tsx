import { Extern } from '@/components/bausteine';
import Fenster from '@/components/fenster';

/** Vorschau eines Dokuments. Der Rahmen lädt über den Codex, weil viele Websites die Anzeige in fremden Seiten verbieten. */
export default function PdfVorschau({
    titel,
    url,
    rahmen,
    onSchliessen,
}: {
    titel: string;
    url: string;
    rahmen: string;
    onSchliessen: () => void;
}) {
    return (
        <Fenster
            titel={titel}
            aktionen={<Extern url={url} text="Öffnen ↗" />}
            onSchliessen={onSchliessen}
        >
            <iframe
                src={rahmen}
                title={`Vorschau ${titel}`}
                className="vorschau-frame"
            />
        </Fenster>
    );
}
