import { nachName } from '@/lib/hilfen';

/** Auswahl einer erfassten Organisation, alphabetisch. */
export default function OrgWahl({
    wert,
    leer,
    beschriftung = 'Organisation wählen',
    mitTyp = true,
    zusatz,
    onWahl,
}: {
    wert: string | null;
    /** Text des leeren Eintrags. */
    leer: string;
    beschriftung?: string;
    mitTyp?: boolean;
    zusatz?: (id: string) => string;
    onWahl: (id: string | null) => void;
}) {
    return (
        <select
            aria-label={beschriftung}
            value={wert ?? ''}
            onChange={(e) => onWahl(e.target.value || null)}
        >
            <option value="">{leer}</option>
            {nachName().map((o) => (
                <option key={o.id} value={o.id}>
                    {o.kurz}
                    {mitTyp ? ` (${o.typ})` : ''}
                    {zusatz?.(o.id)}
                </option>
            ))}
        </select>
    );
}
