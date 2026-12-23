/** Arten der Standorte mit Farbe und Zeichen der Marke. */
export type Kategorie = {
    art: string;
    titel: string;
    farbe: string;
    zeichen: string;
};

export const KATEGORIEN: Kategorie[] = [
    {
        art: 'Verwaltung',
        titel: 'Schulverwaltung / Schulbehörde',
        farbe: 'var(--brand-violet)',
        zeichen: 'V',
    },
    {
        art: 'Volksschule',
        titel: 'Schulhaus Volksschule',
        farbe: 'var(--info)',
        zeichen: 'S',
    },
    {
        art: 'Kindergarten',
        titel: 'Kindergarten (nur Stadt Zürich)',
        farbe: 'var(--success)',
        zeichen: 'K',
    },
    {
        art: 'Volksschule (zu prüfen)',
        titel: 'Schulareal, Zuordnung zu prüfen',
        farbe: 'var(--warning)',
        zeichen: '?',
    },
    {
        art: 'Sonderschule',
        titel: 'Sonderschule (Liste Volksschulamt)',
        farbe: 'var(--destructive)',
        zeichen: 'H',
    },
    {
        art: 'Sekundarstufe II / Tertiär',
        titel: 'Sekundarstufe II (Geodatensatz Kanton)',
        farbe: 'var(--brand-neutral)',
        zeichen: 'II',
    },
];
