/*
 * Formen der Daten für die Anzeige (Bereiche unter /daten). Die Schlüssel entsprechen dem Prototyp, geprüft in
 * tests/Feature/ParitaetTest.php.
 */
export type Koordinaten = number[][][] | number[][][][];

export interface Dokument {
    titel: string;
    url: string | null;
    groesse?: string;
    typ: string;
    original_titel?: string;
    art: string;
    veroeffentlicht: string | null;
    datum_herkunft: string | null;
    /** Es gibt mindestens eine Fassung mit Text */
    text?: boolean;
    version: null;
    vid: string;
    versionen: Version[];
    anzahl_versionen: number;
    datum?: string;
    nummer?: string;
    gueltig_seit?: string;
}

export interface Rubrik {
    titel: string;
    nummer?: string;
    kinder: Rubrik[];
    dokumente: Dokument[];
}

export interface TraegerKurz {
    code: string;
    typ: string;
    name: string;
    schulgebiet: string;
    anschlussvertrag: string | null;
}

export interface TraegerKarte {
    P: TraegerKurz[];
    S: TraegerKurz[];
}

export interface Links {
    codex_traegerkarte: string;
    codex_karte: string;
    schultraegerkarte: string;
    schulverzeichnis: string;
    website?: string;
    map_geo_admin: string;
}

export interface Gemeinde {
    bezirk: string;
    gemeinde: string;
    typ: string;
    website: string;
    cms: string;
    rechtssammlung_url: string;
    status: string;
    website_quelle: string;
    org: string | null;
    einheit: string;
    kuerzel: string;
    einheit_sicher: boolean;
    schultraeger: { primar: string; sek: string };
    einheit_quelle: string;
    verwaltungen: string[];
    bfs: number;
    traeger_karte: TraegerKarte;
    links?: Links;
    kuerzel_verzeichnis?: string;
    kuerzel_vorher?: string;
}

export interface Schulgemeinde {
    typ: string;
    name: string;
    kurz: string;
    bezirk: string;
    sitz: string;
    art: string;
    stufe: string;
    kuerzel: string;
    mitglieder: string[];
    mitglieder_sicher: boolean;
    mitglieder_unsicher: string[];
    org: string | null;
    mitglieder_quelle: string;
    verwaltungen: string[];
    vsa_nr: string;
    traeger_codes: string[];
    schulgebiet: string;
    links: Links;
}

export interface Pruefergebnis {
    ziffer: string;
    titel: string;
    status: string;
    text: string;
}

export interface Organisation {
    id: string;
    name: string;
    kurz: string;
    typ: string;
    bezirk: string;
    gemeinden: string[];
    sitz: string;
    website: string;
    rs_url: string;
    cms: string;
    menu_pfad: string[];
    weitere_einstiege: string[];
    struktur: string;
    nummerierung: string;
    css: string[];
    theme: Record<string, string>;
    befunde: string[];
    sections: Rubrik[];
    einbettbar: boolean;
    pdf_vorschau: boolean;
    renderer: string;
    einheit: string;
    stand: string;
    anzahl_dokumente: number;
    anzahl_rubriken: number;
    max_tiefe: number;
    leitfaden: Pruefergebnis[];
    arten: Record<string, number>;
    typen: Record<string, number>;
    analysen: {
        version: number;
        datum: string;
        art: string;
        bemerkung: string;
        dokumente: number;
        rubriken: number;
    }[];
    analyse_version: number;
    analysiert_am: string;
    kuerzel: string;
    kuerzel_sicher: boolean;
    nav?: string[];
}

export interface Matrixzeile {
    menu: string;
    unter: string;
    dok: string;
    key: string;
    sammel: boolean;
    stufe?: string;
    pflicht?: boolean;
    aufnahme?: string;
    typ?: string;
}

export interface Matrixzelle {
    status: string;
    docs: { titel: string; url: string | null; ablage: null }[];
    hinweise: string[];
    /** von Hand zugeordnet */
    hand?: boolean;
}

export interface PflichtStand {
    relevanz: string;
    grund: string;
    stufen: Record<string, number[]>;
    keine_relevanz: Record<
        string,
        { grund: string; am: string | null; notiz?: string | null }
    >;
}

export interface Version {
    version: string;
    inkraft: string;
    in_kraft_bis: string;
    veroeffentlicht: string | null;
    quelle: string;
    url: string;
    text_key?: string;
    text_nachtrag?: string;
    kuenftig?: boolean;
    erlassdatum?: string;
    erlass_neu?: boolean;
}

export interface Rechtsgrundlage {
    nr: number;
    sachbereich: number;
    erlass: string;
    stelle: string;
    relevanz: string;
    quelle: string;
    quelle_url: string;
    brb: boolean;
    titel: string;
    abk: string;
    fundstelle: string;
    ebene: string;
    direkt: { text: string; url: string }[];
    herkunft: string;
    quelle_generisch: boolean;
    geprueft: boolean;
    klasse: string;
    herausgeber: string;
    publikationsstelle: string;
    downloadort: string;
    veroeffentlicht: string | null;
    version: string | null;
    versionen: Version[];
    anzahl_versionen: number;
    themen: string[][];
    titel_amtlich?: string;
    version_hinweis?: string;
    ergaenzung?: string;
}

export interface Quelle {
    klasse: string;
    name: string;
    ebene: string;
    herausgeber: string;
    inhalt: string;
    url: string | null;
    prioritaet: string;
    versionierung: string;
    verbindlichkeit: string;
}

export interface Katalogeintrag {
    id: string;
    dokument: string;
    stufe: string;
    aufnahme: string;
    quelle: string;
    quelle_url: string;
    muster: string;
    muster_unsicher: string | null;
    bemerkung: string;
    typ: string;
    ohne?: string;
}

export interface Stelle {
    ls: string;
    nachtrag: string;
    fundstelle: string;
    titel: string;
    stelle: string;
    text: string;
}

export interface Wegweiserthema {
    id: string;
    titel: string;
    fragen: string[];
    stellen: Stelle[];
    themen: string[];
    dokumente: { org: string; titel: string; url: string }[];
    hinweise: string[];
}

export interface Praxisthema {
    id: string;
    titel: string;
    fragen: string[];
    stellen: Stelle[];
    themen: string[];
    dokumente: { org: string; titel: string; url: string }[];
    hinweise: {
        titel: string;
        herausgeber: string;
        url: string;
        text: string;
    }[];
}

export interface Verwaltung {
    titel: string;
    adresse: string[];
    telefon: string | null;
    fax: null;
    websites: string[];
    vsa_nr: string | null;
    behoerde: string;
    behoerde_art: string;
    ort: string;
    stufe: string;
    person_entfernt: boolean;
    kontaktstelle: string | null;
    standort_art: string;
    email: string | null;
    email_entfernt: boolean;
    lat?: number;
    lon?: number;
    egid?: string;
    koordinaten_quelle?: string;
    adresse_amtlich?: string;
    plz_abweichend?: boolean;
    abweichung_m?: number;
    bfs_nr?: number;
    gemeinde_adresse?: string;
    id: string;
    traeger: {
        art: string;
        name: string;
        gemeinden?: string[];
        schulkreis?: string;
    };
    map_geo_admin?: string;
    adresse_hinweis?: string;
    schulkreis?: string;
}

export interface Anlage {
    id: string;
    name: string;
    lat?: number;
    lon?: number;
    quelle: string;
    name_status?: string;
    bfs_nr?: number | null;
    gemeinde?: string;
    kategorie: string;
    stufe?: string | null;
    traeger: string | null;
    traeger_hergeleitet?: boolean;
    map_geo_admin?: string;
    traeger_alt?: string;
    sonderschultyp?: string | null;
    bezirk_liste?: string;
    ort?: string;
    stufen_text?: string;
    website?: string | null;
    koordinaten_quelle?: string;
    treffer?: string;
    lage_zu_pruefen?: boolean;
    schultyp?: string;
    standort_typ?: string;
    adresse?: string[];
    telefon?: string | null;
    email?: string | null;
    einheit?: string | null;
    schulkreis?: string | null;
}

export interface Traeger {
    stufe: string;
    code: string;
    name: string;
    typ: string;
    bezeichnung: string;
    bfs: number;
    schulgebiet: string;
    anschlussvertrag: string | null;
}

export interface Fassung {
    nachtrag: string;
    veroeffentlicht: string;
    in_kraft_bis: string;
    seite: string;
    seiten?: number;
    absaetze: number;
    fussnoten: number;
    pdf_sha256?: string;
    delta?: { neu: number; gestrichen: number; geaendert: number };
    artikel?: number;
    html_sha256?: string;
}

export interface Erlass {
    ordnungsnummer: string;
    titel: string;
    fassungen: Fassung[];
    fundstelle: string;
    voll: boolean;
    verweise: [string, number][];
    themen: string[][];
    titel_amtlich?: string;
    quelle?: string;
    fassungen_gesamt?: number;
}

export interface Knoten {
    id: string;
    ebene: number;
    titel: string;
    art: string;
    url?: string;
    hinweis?: string;
    ls?: string;
    fundstelle: string;
    text?: boolean;
    versionen?: number;
    themen?: string[][];
    liste?: { titel: string; url: string; hinweis?: string }[];
    beispiele?: {
        org: string;
        orgname: string;
        typ: string;
        titel: string;
        url: string;
    }[];
}

export interface Beleg {
    fundstelle: string;
    stelle: string;
    text: string;
}

export interface Kante {
    von: string;
    nach: string;
    art: string;
    beleg: Beleg | null;
    verweise?: number;
    status: string;
    maschinell?: { art: string; stelle: string; verweise: number };
    weitere_belege?: Beleg[];
}

/** Maschineller Vorschlag; kommt nur für die Redaktion mit der Seite (CX22). */
export interface Kantenvorschlag {
    von: string;
    nach: string;
    art: string;
    stelle: string;
    verweise: number;
    text: string;
}

export interface Hierarchie {
    id: string;
    titel: string;
    gruppe: string;
    kurz: string;
    ebenen: string[];
    knoten: Knoten[];
    kanten: Kante[];
    hinweis: string;
    fehlende_erlasse: {
        von: string;
        ziel: string;
        art: string;
        verweise: number;
        titel: string;
    }[];
}

export interface Pruefdokument {
    org: string;
    orgname: string;
    titel: string;
    url: string;
    thema: string;
    thema_titel: string;
    stellen: string[];
}

export interface Aenderung {
    nr: string;
    fundstelle: string;
    titel: string;
    von: string;
    nach: string;
    datum: string;
    stellen: { stelle: string; aenderungen: { op: string; text: string }[] }[];
    kosmetisch: number;
    kanten: {
        thema: string;
        thema_titel: string;
        von: string;
        nach: string;
        art: string;
        stellen: string[];
    }[];
    eltern: { id: string; titel: string; stelle: string }[];
    dokumente: Pruefdokument[];
    kenntnis: Record<string, number>;
}

/** Alle Bereiche. Eine Seite nennt, welche sie braucht (App\\Http\\Controllers\\SeitenController). */
export interface Bestand {
    stand: string;
    bezirke: string[];
    gemeinden: Gemeinde[];
    schulgemeinden: Schulgemeinde[];
    organisationen: Organisation[];
    matrix: {
        zeilen: Matrixzeile[];
        zellen: Record<string, Record<string, Matrixzelle>>;
        nicht_zugeordnet: Record<
            string,
            { titel: string; url: string; pfad: string }[]
        >;
        pflicht: Record<string, PflichtStand>;
    };
    leitfaden: {
        titel: string;
        herausgeber: string;
        quelle: string;
        original: string;
        ablage_docx: string;
        ablage_pdf: string;
        rechtsgrundlagen: {
            kurz: string;
            titel: string;
            ls: string;
            stelle: string;
            url: string;
        }[];
        anforderungen: string[][];
        anhang1: string[][];
        anhang2: string[][];
        ls_ordner: string[][];
    };
    arten: Record<string, string>;
    rechtsgrundlagen: {
        stand: string;
        herkunft: string;
        sachbereiche: { nr: number; titel: string }[];
        publikationsquellen: {
            ebene: string;
            name: string;
            url: string | null;
            behoerde?: string;
            platzhalter?: boolean;
        }[];
        eintraege: Rechtsgrundlage[];
        quellenkatalog: Quelle[];
        quellenklassen: { klasse: string; titel: string; aufnahme: string }[];
        zhlex_abgerufen: string;
        erlasse: string[];
    };
    pflichtkatalog: {
        stand: string;
        quelle: string;
        status: string;
        grundlage: { text: string; ls: string };
        stufen: Record<string, string>;
        hinweise: string[];
        vsa_pdf: string;
        kategorien: {
            nr: number;
            titel: string;
            eintraege: Katalogeintrag[];
        }[];
        doktypen: Record<string, string[]>;
        doktyp_status: string;
    };
    elternwegweiser: Wegweiserthema[];
    praxisthemen: Praxisthema[];
    gemeindearten: Record<string, string[]>;
    schulstufen: Record<string, string>;
    gemeindeamt_eckwerte: {
        stand: string;
        quelle: string;
        politische_gemeinden: number;
        mit_schulaufgaben: number;
        schulgemeinden: number;
        volksschulgemeinden: number;
    };
    standorte: {
        meta: {
            stand: string;
            quelle: string;
            anzahl: number;
            hinweis: string;
        };
        meta_anlagen: { stand: string; quellen: string[]; hinweis: string };
        verwaltungen: Verwaltung[];
        anlagen: Anlage[];
        zuordnung: Record<string, number>;
        schultraegerkarte: {
            meta: {
                stand: string;
                quelle: string;
                daten: string;
                flaechen_stand: string;
                hinweis: string;
            };
            abweichungen: {
                gemeinde: string;
                verzeichnis: string;
                karte: string;
                grund: string;
            }[];
            flaechen: Record<
                string,
                {
                    code: string;
                    name: string;
                    typ: string;
                    koord: Koordinaten;
                }[]
            >;
            traeger: Traeger[];
        };
    };
    texte: { erlasse: Record<string, Erlass>; stand: string };
    hierarchien: Hierarchie[];
    quelle_sg: string;
    monitoring: { hinweis: string; aenderungen: Aenderung[] };
    zahlen: Record<string, number>;
}
