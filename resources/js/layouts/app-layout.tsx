import {
    AppFooter,
    AppHeader,
    Banner,
    ColorSchemeToggle,
    useColorScheme,
} from '@eduksx/ui';
import { Link, usePage } from '@inertiajs/react';
import {
    Component,
    type ReactNode,
    Suspense,
    use,
    useEffect,
    useRef,
} from 'react';
import Navigation from '@/components/navigation';
import { type Bereich, D, laden } from '@/lib/bestand';

/** Rahmen aller Seiten: Kopf, Menü nach Bezirk, Inhalt und Fuss mit den Pflichtlinks. */
export default function AppLayout({ children }: { children: ReactNode }) {
    const { appVersion, auth, bereiche, errors, flash, links, stand } =
        usePage().props;
    const [schema, setSchema] = useColorScheme();
    const pfad = usePage().url.split('?')[0];

    return (
        <div className="flex min-h-screen flex-col">
            <a href="#inhalt" className="sprunglink">
                Zum Inhalt
            </a>
            <AppHeader
                product="Codex"
                brand="education"
                homeUrl="/"
                currentModule="codex"
            >
                <span className="muted small hidden desk:inline">
                    Systematische Rechtssammlungen
                </span>
                {auth.can.edit ? (
                    <Link className="btn klein" href="/redaktion">
                        Redaktion
                    </Link>
                ) : null}
                {auth.can.administration ? (
                    <Link className="btn klein" href="/admin">
                        Administration
                    </Link>
                ) : null}
                <Link
                    className="btn klein"
                    href={auth.user ? '/konto' : '/anmelden'}
                >
                    {auth.user ? auth.user.name : 'Anmelden'}
                </Link>
                <ColorSchemeToggle
                    value={schema}
                    onChange={setSchema}
                    label="Farbschema"
                />
            </AppHeader>
            {appVersion.prototype ? (
                <div className="hinweis-band" role="note">
                    <strong>Beta</strong> – öffentlich zugängliche
                    Rechtssammlungen, erfasst und ausgewertet. Nachgebaute
                    Seiten sind keine offiziellen Seiten; Downloads führen zu
                    den Originaldokumenten.
                </div>
            ) : null}
            {errors.sitzung ? (
                <Banner variant="warning">{errors.sitzung}</Banner>
            ) : null}
            {flash.status ? (
                <Banner variant="success">{flash.status}</Banner>
            ) : null}
            {bereiche ? (
                <Fehlergrenze key={`${stand}:${pfad}`}>
                    <Suspense
                        fallback={
                            <p className="p-8" role="status">
                                Rechtssammlung wird geladen …
                            </p>
                        }
                    >
                        <Sammlung
                            key={stand}
                            stand={stand}
                            bereiche={bereiche}
                            pfad={pfad}
                        >
                            {children}
                        </Sammlung>
                    </Suspense>
                </Fehlergrenze>
            ) : (
                <main id="inhalt" tabIndex={-1} className="flex-1">
                    {children}
                </main>
            )}
            <AppFooter
                version={appVersion.version}
                stage={appVersion.stufe}
                build={appVersion.build ?? undefined}
                versionHref="/versionen"
                helpHref="/hilfe"
                privacyHref="/datenschutz"
                legalHref="/rechtliches"
                sourceUrl={links.quellcode}
                issuesUrl={`${links.repository}/issues/new/choose`}
                links={[
                    { label: 'API', href: '/api/docs' },
                    { label: 'Entwickler', href: '/entwickler' },
                    { label: 'KI-Hinweise', href: '/ki-hinweise' },
                    { label: 'Impressum', href: '/impressum' },
                    {
                        label: `Daten ${links.datenlizenz.name}`,
                        href: links.datenlizenz.url,
                        external: true,
                    },
                    {
                        label: 'Projektseite',
                        href: links.pages,
                        external: true,
                    },
                    {
                        label: 'Unterstützen',
                        href: links.support,
                        external: true,
                    },
                    { label: 'Sitemap', href: '/sitemap' },
                ].filter((l) => l.href)}
                sticky={false}
                widthClassName="max-w-none"
            />
        </div>
    );
}

function Sammlung({
    stand,
    bereiche,
    pfad,
    children,
}: {
    stand: string;
    bereiche: Bereich[];
    pfad: string;
    children: ReactNode;
}) {
    use(laden(stand, bereiche));
    const inhalt = useRef<HTMLElement>(null);
    const erste = useRef(true);

    // Nach einem Wechsel der Seite steht der Fokus am Anfang des Inhalts (Tastatur, Bildschirmleser)
    useEffect(() => {
        if (!erste.current) {
            inhalt.current?.focus({ preventScroll: true });
        }
        erste.current = false;
    }, [pfad]);

    return (
        <div className="rahmen flex-1">
            <Navigation pfad={pfad} />
            <main id="inhalt" tabIndex={-1} ref={inhalt}>
                {children}
                <p className="small muted mt-8">Stand der Daten: {D.stand}</p>
            </main>
        </div>
    );
}

/** Zeigt eine Meldung, wenn die Daten nicht geladen werden konnten. */
class Fehlergrenze extends Component<
    { children: ReactNode },
    { fehler: boolean }
> {
    state = { fehler: false };

    static getDerivedStateFromError() {
        return { fehler: true };
    }

    render() {
        return this.state.fehler ? (
            <main id="inhalt" className="flex-1">
                <p className="meldung fehler" role="alert">
                    Die Seite konnte nicht geladen werden. Bitte die Verbindung
                    prüfen und{' '}
                    <button
                        type="button"
                        className="btn klein"
                        onClick={() => window.location.reload()}
                    >
                        neu laden
                    </button>
                </p>
            </main>
        ) : (
            this.props.children
        );
    }
}
