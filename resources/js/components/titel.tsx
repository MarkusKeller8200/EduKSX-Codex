import { Head } from '@inertiajs/react';

/** Titel der Seite im Browser. */
export default function Titel({ children }: { children: string }) {
    return <Head title={children} />;
}
