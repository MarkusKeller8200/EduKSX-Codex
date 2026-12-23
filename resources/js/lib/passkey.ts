/** Passkeys im Browser: Aufgabe des Servers holen, Gerät fragen, Antwort als JSON zurückgeben. */

export const passkeysMoeglich = (): boolean =>
    typeof window !== 'undefined' &&
    typeof window.PublicKeyCredential === 'function' &&
    typeof PublicKeyCredential.parseRequestOptionsFromJSON === 'function';

/** Der Server verlangt zuerst eine frische Bestätigung mit dem zweiten Faktor. */
export class BestaetigungNoetig extends Error {}

async function optionen<T>(adresse: string): Promise<T> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];
    const antwort = await fetch(adresse, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
        },
    });
    if (antwort.status === 423) {
        throw new BestaetigungNoetig();
    }
    if (!antwort.ok) {
        throw new Error(
            antwort.status === 429
                ? 'Zu viele Versuche. Bitte in einer Minute nochmals versuchen.'
                : 'Die Anfrage ist abgelaufen. Bitte die Seite neu laden.',
        );
    }
    return (await antwort.json()) as T;
}

/** Abbruch durch die Person ist kein Fehler: dann kommt null zurück. */
async function fragen(
    schritt: () => Promise<Credential | null>,
): Promise<string | null> {
    try {
        const ergebnis = await schritt();
        return ergebnis === null
            ? null
            : JSON.stringify((ergebnis as PublicKeyCredential).toJSON());
    } catch (fehler) {
        const art = fehler instanceof DOMException ? fehler.name : '';
        if (art === 'NotAllowedError' || art === 'AbortError') {
            return null;
        }
        throw new Error(
            art === 'InvalidStateError'
                ? 'Auf diesem Gerät ist schon ein Passkey für dieses Konto eingerichtet.'
                : 'Der Passkey konnte auf diesem Gerät nicht verwendet werden.',
            { cause: fehler },
        );
    }
}

export async function passkeyAnmelden(): Promise<string | null> {
    const roh = await optionen<PublicKeyCredentialRequestOptionsJSON>(
        '/anmelden/passkey/optionen',
    );
    return fragen(() =>
        navigator.credentials.get({
            publicKey: PublicKeyCredential.parseRequestOptionsFromJSON(roh),
        }),
    );
}

export async function passkeyAnlegen(): Promise<string | null> {
    const roh = await optionen<PublicKeyCredentialCreationOptionsJSON>(
        '/konto/passkeys/optionen',
    );
    return fragen(() =>
        navigator.credentials.create({
            publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(roh),
        }),
    );
}
