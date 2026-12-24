import {
    AlertDialog,
    Button,
    buttonClasses,
    type ButtonProps,
    type ButtonSize,
    type ButtonVariant,
    cn,
} from '@eduksx/ui';
import { useState } from 'react';

/** Klassen für einen Link, der wie ein Knopf aussieht. */
export function knopf(
    variant: ButtonVariant = 'outline',
    size: ButtonSize = 'default',
    className?: string,
): string {
    return buttonClasses({
        variant,
        size,
        className: cn('no-underline print:hidden', className),
    });
}

/** Knopf mit Rückfrage vor einem Schritt, der etwas löscht oder zurücknimmt. Ohne `frage` wirkt er sofort. */
export function KnopfMitRueckfrage({
    frage,
    erklaerung,
    ja,
    onJa,
    variant = 'outline',
    ...rest
}: Omit<ButtonProps, 'onClick'> & {
    frage: string | null;
    erklaerung?: string;
    /** Text des bestätigenden Knopfs, als Verb */
    ja: string;
    onJa: () => void;
}) {
    const [offen, setOffen] = useState(false);
    return (
        <>
            <Button
                variant={variant}
                {...rest}
                onClick={() => (frage ? setOffen(true) : onJa())}
            />
            <AlertDialog
                open={offen}
                onOpenChange={setOffen}
                title={frage ?? ''}
                description={erklaerung}
                confirmLabel={ja}
                onConfirm={onJa}
            />
        </>
    );
}
