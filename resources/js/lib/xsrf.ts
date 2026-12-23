/** Kopfzeile gegen gefälschte Anfragen für eigene fetch-Aufrufe */
export function xsrf(): Record<string, string> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];
    return token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {};
}
