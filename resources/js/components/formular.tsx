import { Alert, Button } from '@eduksx/ui';
import { type ReactNode, useId } from 'react';

type Eigenschaften = {
    id: string;
    'aria-invalid'?: true;
    'aria-describedby'?: string;
};

/** Beschriftetes Feld mit Hinweis und Fehlermeldung. Das Feld selbst bekommt die passenden Merkmale. */
export function Feld({
    name,
    fehler,
    hinweis,
    children,
}: {
    name: string;
    fehler?: string;
    hinweis?: ReactNode;
    children: (eigenschaften: Eigenschaften) => ReactNode;
}) {
    const id = useId();
    const beschreibung =
        [hinweis ? `${id}-hinweis` : '', fehler ? `${id}-fehler` : '']
            .filter(Boolean)
            .join(' ') || undefined;
    return (
        <div className="feld grid gap-1">
            <label htmlFor={id} className="font-medium">
                {name}
            </label>
            {children({
                id: id,
                'aria-invalid': fehler ? true : undefined,
                'aria-describedby': beschreibung,
            })}
            {hinweis ? (
                <span id={`${id}-hinweis`} className="small muted">
                    {hinweis}
                </span>
            ) : null}
            {fehler ? (
                <span id={`${id}-fehler`} className="fehlertext" role="alert">
                    {fehler}
                </span>
            ) : null}
        </div>
    );
}

/** Text, der nur einmal gezeigt wird (Schlüssel, Link), mit Taste zum Kopieren. */
export function Einmalig({
    titel,
    text,
    children,
}: {
    titel: string;
    text: string;
    children: ReactNode;
}) {
    return (
        <Alert variant="warning" className="mb-4" role="status">
            <strong>{titel}</strong>
            <p>{children}</p>
            <p>
                <code className="break-all">{text}</code>{' '}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => void navigator.clipboard?.writeText(text)}
                >
                    Kopieren
                </Button>
            </p>
        </Alert>
    );
}
