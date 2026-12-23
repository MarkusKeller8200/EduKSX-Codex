/*
 * EduKSX-Codex: Rechtssammlung auf der Website einer Gemeinde oder Schule.
 *
 *   <script src="https://…/embed/v1/codex.js" async></script>
 *   <eduksx-codex gemeinde="ps-truellikon"></eduksx-codex>
 *
 * Weitere Angaben: farbe, text und schrift überschreiben die Gestaltung der Website. Ohne Cookies und ohne fremde Dienste.
 * Daten kommen nur als Text ins Dokument, nie als HTML. Adresse der Rubrik: #rechtssammlung=1-2.
 */
(() => {
    'use strict';

    const HERKUNFT = new URL(document.currentScript.src).origin;
    const MARKE = /(?:^#|&)rechtssammlung=([\d-]*)/;
    const CSS = '/*CSS*/';

    const el = (tag, attribute = {}, ...kinder) => {
        const e = document.createElement(tag);
        for (const [name, wert] of Object.entries(attribute)) {
            if (wert === null || wert === undefined || wert === false) {
                continue;
            }
            if (name.startsWith('on')) {
                e.addEventListener(name.slice(2), wert);
            } else {
                e.setAttribute(name, wert);
            }
        }
        e.append(...kinder.flat().filter((k) => k !== null && k !== undefined));
        return e;
    };
    const taste = (attribute, ...kinder) =>
        el('button', { type: 'button', ...attribute }, ...kinder);
    const datum = (iso) => iso.split('-').reverse().join('.');
    const anzahl = (rubrik) =>
        rubrik.documents.length +
        rubrik.children.reduce((summe, k) => summe + anzahl(k), 0);
    const sicher = (adresse) =>
        /^https?:\/\//i.test(adresse ?? '') ? adresse : null;

    /** Relative Helligkeit und Kontrast nach WCAG */
    const helligkeit = (farbe) => {
        const [r, g, b] = [1, 3, 5].map((i) => {
            const x = parseInt(farbe.slice(i, i + 2), 16) / 255;
            return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4;
        });
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    const hex = (farbe) => {
        const f = (farbe ?? '').trim().toLowerCase();
        if (/^#[\da-f]{6}$/.test(f)) {
            return f;
        }
        return /^#[\da-f]{3}$/.test(f)
            ? '#' +
                  f
                      .slice(1)
                      .map((x) => x + x)
                      .join('')
            : null;
    };

    class EduksxCodex extends HTMLElement {
        static observedAttributes = ['gemeinde', 'farbe', 'text', 'schrift'];

        #daten = null;
        #pfad = [];
        #suche = '';
        #dokument = null;
        #wurzel = this.attachShadow({ mode: 'open' });
        #eigenes = new CSSStyleSheet();
        #hash = () => this.#lesen(true);

        connectedCallback() {
            const grund = new CSSStyleSheet();
            grund.replaceSync(CSS);
            this.#wurzel.adoptedStyleSheets = [grund, this.#eigenes];
            window.addEventListener('hashchange', this.#hash);
            void this.#laden();
        }

        disconnectedCallback() {
            window.removeEventListener('hashchange', this.#hash);
        }

        attributeChangedCallback(name, alt, neu) {
            if (alt === neu || !this.isConnected) {
                return;
            }
            if (name === 'gemeinde') {
                void this.#laden();
            } else if (this.#daten) {
                this.#gestalten();
            }
        }

        async #laden() {
            const schluessel = this.getAttribute('gemeinde') ?? '';
            this.#zeichnen(
                el(
                    'p',
                    { class: 'cx-leer', role: 'status' },
                    'Rechtssammlung wird geladen …',
                ),
            );
            try {
                const antwort = await fetch(
                    `${HERKUNFT}/api/v1/embed/${encodeURIComponent(schluessel)}`,
                    { credentials: 'omit' },
                );
                if (!antwort.ok) {
                    throw new Error(String(antwort.status));
                }
                const { data } = await antwort.json();
                if (schluessel !== (this.getAttribute('gemeinde') ?? '')) {
                    return;
                }
                this.#daten = data;
                this.#eigenes.replaceSync(data.css ?? '');
                this.#gestalten();
                this.#lesen(false);
            } catch {
                this.#daten = null;
                this.#zeichnen(
                    el(
                        'p',
                        { class: 'cx-leer', role: 'alert' },
                        'Die Rechtssammlung ist im Moment nicht erreichbar.',
                    ),
                    taste(
                        { class: 'cx-btn', onclick: () => void this.#laden() },
                        'Nochmals versuchen',
                    ),
                );
            }
        }

        #gestalten() {
            const g = this.#daten.appearance;
            const setzen = (name, wert) =>
                wert
                    ? this.style.setProperty(name, wert)
                    : this.style.removeProperty(name);
            const schrift = (
                this.getAttribute('schrift') ??
                g.font ??
                ''
            ).replace(/[^\p{L}\d ,-]/gu, '');
            const primaer =
                hex(this.getAttribute('farbe')) ?? hex(g.primary) ?? '#2f5bd3';
            const hell = helligkeit(primaer);
            setzen(
                '--cx-font',
                schrift
                    ? `'${schrift.split(',')[0].trim()}', Arial, sans-serif`
                    : '',
            );
            setzen(
                '--cx-text',
                hex(this.getAttribute('text')) ?? hex(g.text) ?? '',
            );
            setzen('--cx-surface', hex(g.surface) ?? '');
            setzen('--cx-primary', primaer);
            // Schrift auf der Akzentfarbe: jene mit dem grösseren Kontrast; als Linkfarbe nur bei mindestens 4.5:1 auf Weiss
            setzen(
                '--cx-auf-primary',
                1.05 / (hell + 0.05) >= (hell + 0.05) / 0.0623
                    ? '#ffffff'
                    : '#1d1d1d',
            );
            setzen(
                '--cx-link',
                1.05 / (hell + 0.05) >= 4.5 ? primaer : '#1d1d1d',
            );
        }

        /** Rubrik aus der Adresse, damit «Zurück» und Links funktionieren */
        #lesen(fokus) {
            if (!this.#daten) {
                return;
            }
            const stellen = (MARKE.exec(location.hash)?.[1] ?? '')
                .split('-')
                .filter(Boolean)
                .map(Number);
            let ebene = this.#daten.sections;
            this.#pfad = [];
            for (const i of stellen) {
                if (!ebene[i]) {
                    break;
                }
                this.#pfad.push(i);
                ebene = ebene[i].children;
            }
            this.#dokument = null;
            this.#suche = '';
            this.#zeigen(fokus);
        }

        #gehe(pfad) {
            location.hash = `rechtssammlung=${pfad.join('-')}`;
            if (pfad.join('-') === this.#pfad.join('-')) {
                this.#lesen(true);
            }
        }

        #zeichnen(...inhalt) {
            this.#wurzel.replaceChildren(
                el('div', { class: 'cx', part: 'inhalt' }, ...inhalt),
            );
        }

        #zeigen(fokus) {
            const daten = this.#daten;
            const spur = [];
            let rubrik = {
                title: daten.name,
                children: daten.sections,
                documents: [],
            };
            for (const i of this.#pfad) {
                rubrik = rubrik.children[i];
                spur.push(rubrik.title);
            }
            const krumen = ['Rechtssammlung', ...spur].map((titel, i, alle) =>
                el(
                    'li',
                    {},
                    i === alle.length - 1 && i > 0
                        ? el('span', { 'aria-current': 'page' }, titel)
                        : taste(
                              {
                                  onclick: () =>
                                      this.#gehe(this.#pfad.slice(0, i)),
                              },
                              titel,
                          ),
                ),
            );
            const bereich = el('div', { 'aria-live': 'polite' });
            const suche = el('input', {
                type: 'search',
                class: 'cx-suche',
                placeholder: 'In der Rechtssammlung suchen',
                'aria-label': 'In der Rechtssammlung suchen',
            });
            suche.value = this.#suche;
            suche.addEventListener('input', () => {
                this.#suche = suche.value;
                this.#dokument = null;
                this.#liste(bereich, rubrik);
            });
            this.#zeichnen(
                el(
                    'div',
                    { class: 'cx-kopf' },
                    el(
                        'nav',
                        { class: 'cx-pfad', 'aria-label': 'Pfad' },
                        el('ol', {}, krumen),
                    ),
                    suche,
                ),
                bereich,
                el(
                    'p',
                    { class: 'cx-fuss' },
                    'Rechtssammlung bereitgestellt mit EduKSX-Codex',
                    daten.as_of ? ` · Stand ${datum(daten.as_of)}` : '',
                ),
            );
            this.#liste(bereich, rubrik);
            if (fokus) {
                bereich.querySelector('h2')?.focus();
            }
        }

        #liste(bereich, rubrik) {
            const zeigen = () => this.#liste(bereich, rubrik);
            const wort = this.#suche.trim().toLowerCase();
            if (wort) {
                const treffer = this.#alle().filter(({ d }) =>
                    `${d.title} ${d.number ?? ''}`.toLowerCase().includes(wort),
                );
                bereich.replaceChildren(
                    el('h2', { tabindex: '-1' }, `${treffer.length} Treffer`),
                    treffer.length
                        ? el(
                              'ul',
                              { class: 'cx-liste' },
                              treffer.map(({ d, ort }) =>
                                  this.#zeile(d, zeigen, ort),
                              ),
                          )
                        : el('p', { class: 'cx-leer' }, 'Keine Treffer.'),
                );
            } else {
                bereich.replaceChildren(
                    el('h2', { tabindex: '-1' }, rubrik.title),
                    anzahl(rubrik) || rubrik.children.length
                        ? el(
                              'ul',
                              { class: 'cx-liste' },
                              rubrik.children.map((k, i) => {
                                  const n = anzahl(k);
                                  return el(
                                      'li',
                                      {},
                                      taste(
                                          {
                                              class: 'cx-zeile',
                                              onclick: () =>
                                                  this.#gehe([
                                                      ...this.#pfad,
                                                      i,
                                                  ]),
                                          },
                                          el(
                                              'span',
                                              { class: 'cx-ord' },
                                              k.title,
                                          ),
                                          el(
                                              'span',
                                              { class: 'cx-anz' },
                                              n === 1
                                                  ? '1 Dokument'
                                                  : `${n} Dokumente`,
                                          ),
                                      ),
                                  );
                              }),
                              rubrik.documents.map((d) =>
                                  this.#zeile(d, zeigen),
                              ),
                          )
                        : el(
                              'p',
                              { class: 'cx-leer' },
                              'Keine Dokumente in diesem Bereich.',
                          ),
                );
            }
            if (this.#dokument) {
                bereich.append(this.#vorschau(this.#dokument, zeigen));
            }
        }

        #alle() {
            const aus = [];
            const lauf = (rubriken, ort) =>
                rubriken.forEach((r) => {
                    const hier = [...ort, r.title];
                    r.documents.forEach((d) =>
                        aus.push({ d, ort: hier.join(' › ') }),
                    );
                    lauf(r.children, hier);
                });
            lauf(this.#daten.sections, []);
            return aus;
        }

        #zeile(d, zeigen, ort = null) {
            const angaben = [
                d.number,
                d.valid_from ? `gültig seit ${datum(d.valid_from)}` : null,
                d.published_on
                    ? `veröffentlicht ${datum(d.published_on)}`
                    : null,
                d.version_label,
                d.file_size,
                ort,
            ].filter(Boolean);
            const oeffnen = () => {
                this.#dokument = d;
                zeigen();
                const vorschau = this.#wurzel.querySelector('.cx-vorschau');
                vorschau?.scrollIntoView({ block: 'nearest' });
                vorschau
                    ?.querySelector('a, button')
                    ?.focus({ preventScroll: true });
            };
            return el(
                'li',
                {},
                taste(
                    { class: 'cx-zeile', onclick: oeffnen },
                    el('span', { class: 'cx-dok' }, d.title),
                    angaben.length
                        ? el('span', { class: 'cx-meta' }, angaben.join(' · '))
                        : null,
                ),
            );
        }

        #vorschau(d, zeigen) {
            const original = sicher(d.file_url);
            const rahmen = sicher(d.preview_url);
            const schliessen = () => {
                this.#dokument = null;
                zeigen();
                [...this.#wurzel.querySelectorAll('.cx-dok')]
                    .find((e) => e.textContent === d.title)
                    ?.parentElement?.focus();
            };
            return el(
                'section',
                { class: 'cx-vorschau', 'aria-label': `Vorschau ${d.title}` },
                el(
                    'header',
                    {},
                    el('strong', {}, d.title),
                    el(
                        'span',
                        {},
                        original
                            ? el(
                                  'a',
                                  {
                                      class: 'cx-btn voll',
                                      href: original,
                                      target: '_blank',
                                      rel: 'noopener',
                                  },
                                  'Öffnen ↗',
                              )
                            : null,
                        ' ',
                        taste(
                            { class: 'cx-btn', onclick: schliessen },
                            'Schliessen',
                        ),
                    ),
                ),
                rahmen
                    ? el('iframe', {
                          src: rahmen,
                          title: `Vorschau ${d.title}`,
                          loading: 'lazy',
                          referrerpolicy: 'no-referrer',
                      })
                    : el(
                          'p',
                          { class: 'cx-hinweis' },
                          'Zu diesem Eintrag ist kein Dokument verlinkt.',
                      ),
            );
        }
    }

    if (!customElements.get('eduksx-codex')) {
        customElements.define('eduksx-codex', EduksxCodex);
    }
})();
