/** Eine Änderung aus dem Vergleich zweier Fassungen (App\Fachlogik\Textvergleich). */
export type Textaenderung =
    | { op: '+'; i: number }
    | { op: '~'; i: number; teile: [string, string][] }
    | { op: '-'; vor: number; text: string };

export type Textdaten = {
    text: string;
    delta: {
        aenderungen: Textaenderung[];
        zusammenfassung: {
            neu: number;
            gestrichen: number;
            geaendert: number;
        };
    } | null;
};

export type Blockart = 'h1' | 'h2' | 'h3' | 'li' | 'rand' | 'p';

/** Markdown einer Fassung in Absätze und Fussnoten zerlegen; der Vorspann (---) entfällt. */
export function zerlegen(markdown: string): {
    bloecke: string[];
    fussnoten: [string, string][];
} {
    let kern = markdown;
    if (markdown.startsWith('---\n')) {
        kern = markdown.slice(markdown.indexOf('\n---\n') + 5);
    }
    const trenn = kern.indexOf('\n\n---\n\n');
    const fussnoten: [string, string][] = [];
    if (trenn >= 0) {
        for (const zeile of kern.slice(trenn).split('\n')) {
            const m = /^\[\^(\w+)\]: (.*)$/.exec(zeile);
            if (m) {
                fussnoten.push([m[1], m[2]]);
            }
        }
        kern = kern.slice(0, trenn);
    }
    return {
        bloecke: kern
            .trim()
            .split('\n\n')
            .filter((b) => b.trim()),
        fussnoten,
    };
}

export function blockArt(block: string): Blockart {
    if (block.startsWith('### ')) return 'h3';
    if (block.startsWith('## ')) return 'h2';
    if (block.startsWith('# ')) return 'h1';
    if (block.startsWith('- ')) return 'li';
    return /^\*.*\*$/.test(block) ? 'rand' : 'p';
}

/** Zellen einer Tabelle («| a | b |» je Zeile); null, wenn der Absatz keine Tabelle ist. */
export function tabelle(block: string): string[][] | null {
    const zeilen = block.trim().split('\n');
    return zeilen.every((z) => /^\| .* \|$/.test(z))
        ? zeilen.map((z) =>
              z
                  .slice(1, -1)
                  .split(' | ')
                  .map((t) => t.trim()),
          )
        : null;
}

export function blockText(block: string): string {
    return block.replace(/^(### |## |# |- )/, '').replace(/^\*(.*)\*$/, '$1');
}

/** Anker einer Bestimmung: «§ 28 a. Titel» → par-28a, «Art. 12bis» → art-12bis. Gegenstück: Textstelle::anchor(). */
export function anker(titel: string): string | null {
    const m =
        /^(§) (\d+)(?: ([a-z]+))?\./.exec(titel) ??
        /^(Art\.) (\d+)([a-z]*)/.exec(titel);
    return m ? `${m[1] === '§' ? 'par' : 'art'}-${m[2]}${m[3] ?? ''}` : null;
}
