import { cn, Dialog } from '@eduksx/ui';
import type { ReactNode } from 'react';

/** Breites Dialogfenster für Vorschau, Historik und Zuordnung. Esc, «Schliessen» und ein Klick daneben schliessen es. */
export default function Fenster({
    titel,
    unter,
    aktionen,
    className,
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
    return (
        <Dialog
            open
            onOpenChange={(offen) => {
                if (!offen) {
                    onSchliessen();
                }
            }}
            title={titel}
            description={unter}
            className={cn('sm:max-w-5xl!', className)}
        >
            {aktionen ? (
                <div className="flex flex-wrap items-center gap-2">
                    {aktionen}
                </div>
            ) : null}
            <div className="min-w-0">{children}</div>
        </Dialog>
    );
}
