import { type ReactNode, useEffect, useRef } from 'react';

/** Dialogfenster über der Seite. Esc und «Schliessen» schliessen es, der Fokus kehrt danach zum Auslöser zurück. */
export default function Fenster({
    titel,
    unter,
    aktionen,
    className = '',
    onSchliessen,
    children,
}: {
    titel: string;
    unter?: string;
    aktionen?: ReactNode;
    className?: string;
    onSchliessen: () => void;
    children: ReactNode;
}) {
    const dialog = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const element = dialog.current;
        element?.showModal();
        return () => element?.close();
    }, []);

    return (
        <dialog
            ref={dialog}
            className={`vorschau-dialog ${className}`}
            aria-label={titel}
            onCancel={(e) => {
                e.preventDefault();
                onSchliessen();
            }}
        >
            <div className="seitenkopf">
                <div>
                    <strong>{titel}</strong>
                    {unter ? <div className="small muted">{unter}</div> : null}
                </div>
                <div className="aktionen">
                    {aktionen}
                    <button
                        type="button"
                        className="btn"
                        onClick={onSchliessen}
                    >
                        Schliessen
                    </button>
                </div>
            </div>
            {children}
        </dialog>
    );
}
