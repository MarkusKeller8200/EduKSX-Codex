import {
    Alert,
    AppearanceButton,
    AppFooter,
    AppHeader,
    Banner,
    Breadcrumbs,
    Button,
    buttonClasses,
    cn,
    type ColorScheme,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    DropdownMenu,
    FullscreenButton,
    NewVersionNotice,
    SidebarLayout,
    SideNav,
    SideNavVersion,
    useColorScheme,
    useContrast,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    ViewAlignToggle,
    type ViewWidth,
    viewWidthClass,
    ViewWidthToggle,
} from '@eduksx/ui';
import {
    CircleHelp,
    LogIn,
    LogOut,
    Map as SitemapSymbol,
    Pencil,
    Settings,
    UserRound,
} from '@eduksx/ui/lucide';
import { Link, router, usePage } from '@inertiajs/react';
import {
    Component,
    type ReactNode,
    Suspense,
    use,
    useEffect,
    useRef,
    useState,
} from 'react';
import InterneLinks from '@/components/interne-links';
import Gemeindebaum from '@/components/navigation';
import { befehle } from '@/lib/befehle';
import { type Bereich, D, laden } from '@/lib/bestand';
import {
    brotkrumen,
    type Menuegruppe,
    menue,
    punktZu,
    seitenleiste,
} from '@/lib/menu';

/** Anmeldung und Passwort: ohne Menü */
const OHNE_MENUE =
    /^konto\/(anmelden|code|passwort-setzen|passwort-vergessen)$/;

const STUFEN: Record<string, string> = {
    dev: 'Developer Release',
    beta: 'Beta',
    rc: 'RC',
};

/**
 * Breite des Inhalts nach Seitenart (KONZEPT-DESIGN DS15): Informationsseiten höchstens «Breit», Anmeldung und Konto
 * immer darstellungsoptimiert, alle anderen Seiten bis «Voll».
 */
function seitenbreite(component: string, view: ViewWidth): string {
    if (component.startsWith('konto/')) {
        return viewWidthClass(view, true);
    }
    return viewWidthClass(
        component.startsWith('info/') && view === 'full' ? 'wide' : view,
    );
}

/** Rahmen aller Seiten: Kopf, Seitenleiste mit Menü und Gemeinden, Pfad, Inhalt und Fuss mit den Pflichtlinks. */
export default function AppLayout({ children }: { children: ReactNode }) {
    const { component, props, url } = usePage();
    const { appVersion, auth, bereiche, errors, flash, ki, links, stand } =
        props;
    const pfad = url.split(/[?#]/)[0];
    const [schema, setSchema] = useColorScheme();
    const [kontrast, setKontrast] = useContrast();
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();
    // Version, mit der diese Seite geladen wurde; die Angaben des Servers wandern bei jedem Seitenwechsel mit
    const [geladeneVersion] = useState(() => ({
        version: appVersion.version,
        stage: appVersion.stufe,
        build: appVersion.build ?? undefined,
    }));
    // Stand der Daten, die im Browser bereitliegen
    const [bereit, setBereit] = useState<string | null>(null);
    const geladen = bereit === stand;
    const gruppen = menue(auth.can, ki);
    const mitMenue = !OHNE_MENUE.test(component);
    const inhalt = useRef<HTMLElement>(null);
    const erste = useRef(true);
    const kopf = useKopfhoehe();

    // Nach einem Wechsel der Seite steht der Fokus am Anfang des Inhalts (Tastatur, Bildschirmleser)
    useEffect(() => {
        if (!erste.current) {
            inhalt.current?.focus({ preventScroll: true });
        }
        erste.current = false;
    }, [pfad]);

    const breite = seitenbreite(component, view);
    const rand = viewAlignClass(align, mitMenue);

    const seite = (
        <div className="seitenspalte">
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
            <main
                id="inhalt"
                tabIndex={-1}
                ref={inhalt}
                className={cn('w-full flex-1', breite, rand)}
            >
                {bereiche ? (
                    <Fehlergrenze key={`${stand}:${pfad}`}>
                        <Suspense
                            fallback={
                                <p role="status">
                                    Rechtssammlung wird geladen …
                                </p>
                            }
                        >
                            <Sammlung
                                key={stand}
                                stand={stand}
                                bereiche={bereiche}
                                onBereit={setBereit}
                            >
                                {children}
                            </Sammlung>
                        </Suspense>
                    </Fehlergrenze>
                ) : (
                    children
                )}
            </main>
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
                widthClassName={breite}
                alignClassName={rand}
            />
        </div>
    );

    return (
        <InterneLinks className="flex min-h-screen flex-col">
            <a href="#inhalt" className="sprunglink">
                Zum Inhalt
            </a>
            <NewVersionNotice current={geladeneVersion} url="/version.json" />
            <div ref={kopf} className="kopf">
                <AppHeader
                    product="Codex"
                    brand="education"
                    homeUrl="/"
                    currentModule="codex"
                >
                    <CommandPaletteButton
                        items={befehle({
                            gruppen,
                            geladen,
                            setSchema,
                            kontrast,
                            setKontrast,
                        })}
                    />
                    <div className="hidden items-center gap-2 desk:flex">
                        <ViewWidthToggle value={view} onChange={setView} />
                        <ViewAlignToggle sideNav={mitMenue} />
                        <FullscreenButton />
                        <Darstellung
                            schema={schema}
                            setSchema={setSchema}
                            kontrast={kontrast}
                            setKontrast={setKontrast}
                        />
                    </div>
                    <AppearanceButton />
                    <Person />
                </AppHeader>
            </div>
            {mitMenue ? (
                <SidebarLayout
                    top="var(--kopf-hoehe)"
                    height="calc(100dvh - var(--kopf-hoehe))"
                    className="flex-1"
                    nav={
                        <Menue
                            gruppen={gruppen}
                            pfad={pfad}
                            geladen={geladen}
                            mitBaum={geladen && bereiche !== undefined}
                        />
                    }
                    footer={
                        <>
                            <div className="flex items-center gap-2 desk:hidden">
                                <Darstellung
                                    schema={schema}
                                    setSchema={setSchema}
                                    kontrast={kontrast}
                                    setKontrast={setKontrast}
                                />
                            </div>
                            <SideNavVersion
                                version={appVersion.version}
                                build={appVersion.build ?? undefined}
                                stage={STUFEN[appVersion.stufe]}
                                href="/versionen"
                                current={pfad === '/versionen'}
                            />
                        </>
                    }
                    topbar={
                        <Breadcrumbs
                            items={brotkrumen(gruppen, pfad, geladen)}
                        />
                    }
                >
                    {seite}
                </SidebarLayout>
            ) : (
                seite
            )}
        </InterneLinks>
    );
}

/** Höhe der Kopfzeile als --kopf-hoehe: Seitenleiste, Pfad und Sprungziele stehen darunter. */
function useKopfhoehe() {
    const kopf = useRef<HTMLDivElement>(null);
    useEffect(() => {
        const el = kopf.current;
        if (!el) {
            return;
        }
        const waechter = new ResizeObserver(() =>
            document.documentElement.style.setProperty(
                '--kopf-hoehe',
                `${el.offsetHeight}px`,
            ),
        );
        waechter.observe(el);
        return () => waechter.disconnect();
    }, []);
    return kopf;
}

function Darstellung({
    schema,
    setSchema,
    kontrast,
    setKontrast,
}: {
    schema: ColorScheme;
    setSchema: (s: ColorScheme) => void;
    kontrast: boolean;
    setKontrast: (an: boolean) => void;
}) {
    return (
        <>
            <ColorSchemeToggle
                value={schema}
                onChange={setSchema}
                label="Farbschema"
            />
            <ContrastToggle value={kontrast} onChange={setKontrast} />
        </>
    );
}

/** Rechts in der Kopfzeile: Anmelden oder das Menü der angemeldeten Person. */
function Person() {
    const { user, can } = usePage().props.auth;
    if (!user) {
        return (
            <Link
                href="/anmelden"
                className={buttonClasses({
                    variant: 'outline',
                    className: 'no-underline max-sm:px-2.5',
                })}
            >
                <LogIn aria-hidden className="size-4" />
                <span className="max-sm:sr-only">Anmelden</span>
            </Link>
        );
    }
    const seite = (id: string, label: string, icon: ReactNode) => ({
        id,
        label,
        icon,
        onSelect: () => router.visit(id),
    });
    return (
        <DropdownMenu
            label={`Menü von ${user.name}`}
            align="end"
            trigger={
                <>
                    <UserRound aria-hidden className="size-4" />
                    <span className="sr-only desk:not-sr-only desk:max-w-40 desk:truncate">
                        {user.name}
                    </span>
                </>
            }
            items={[
                seite('/konto', 'Mein Konto', <UserRound />),
                ...(can.edit
                    ? [seite('/redaktion', 'Redaktion', <Pencil />)]
                    : []),
                ...(can.administration
                    ? [seite('/admin', 'Administration', <Settings />)]
                    : []),
                seite('/hilfe', 'Hilfe', <CircleHelp />),
                seite('/sitemap', 'Sitemap', <SitemapSymbol />),
                {
                    id: 'abmelden',
                    label: 'Abmelden',
                    icon: <LogOut />,
                    separatorBefore: true,
                    onSelect: () => router.post('/abmelden'),
                },
            ]}
        />
    );
}

function Menue({
    gruppen,
    pfad,
    geladen,
    mitBaum,
}: {
    gruppen: Menuegruppe[];
    pfad: string;
    geladen: boolean;
    mitBaum: boolean;
}) {
    return (
        <>
            <SideNav
                groups={seitenleiste(gruppen, geladen)}
                current={punktZu(gruppen, pfad)?.href}
                storageKey="codex"
                label="Rechtssammlung"
            />
            {mitBaum ? <Gemeindebaum pfad={pfad} /> : null}
        </>
    );
}

function Sammlung({
    stand,
    bereiche,
    onBereit,
    children,
}: {
    stand: string;
    bereiche: Bereich[];
    onBereit: (stand: string) => void;
    children: ReactNode;
}) {
    use(laden(stand, bereiche));
    useEffect(() => onBereit(stand), [onBereit, stand]);

    return (
        <>
            {children}
            <p className="small muted mt-8">Stand der Daten: {D.stand}</p>
        </>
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
            <Alert variant="destructive" className="mb-4" role="alert">
                Die Seite konnte nicht geladen werden. Bitte die Verbindung
                prüfen und{' '}
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => window.location.reload()}
                >
                    neu laden
                </Button>
            </Alert>
        ) : (
            this.props.children
        );
    }
}
