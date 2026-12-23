/**
 * Kleine Angaben der Redaktion speichern, ohne die Seite neu zu zeichnen. Der Server prüft Rechte und Werte; bei einem
 * Fehler bleibt die bisherige Angabe stehen.
 */
export async function speichern(
    adresse: string,
    werte: Record<string, unknown>,
): Promise<void> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];
    const antwort = await fetch(adresse, {
        method: 'PUT',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
        },
        body: JSON.stringify(werte),
    });
    if (antwort.ok) {
        return;
    }
    if (antwort.status === 422) {
        const fehler: unknown = await antwort.json();
        const text = (fehler as { message?: string }).message;
        if (text) {
            throw new Error(text);
        }
    }
    throw new Error(
        antwort.status === 401 || antwort.status === 419
            ? 'Die Anmeldung ist abgelaufen. Bitte neu anmelden.'
            : antwort.status === 403
              ? 'Für diese Angabe fehlt die Berechtigung.'
              : 'Speichern nicht möglich. Bitte später noch einmal versuchen.',
    );
}
