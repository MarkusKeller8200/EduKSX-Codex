/**
 * Interaktive API-Doku mit Scalar, selbst ausgeliefert über Vite: keine Abrufe bei jsDelivr oder
 * fonts.scalar.com (withDefaultFonts: false).
 */
import { createApiReference } from '@scalar/api-reference';
import '@scalar/api-reference/style.css';

const config = {
    url: '/api/openapi.json',
    withDefaultFonts: false,
    hideDownloadButton: false,
    // Entwickler-Leiste von Scalar (nur auf localhost sichtbar, Teilen über die Scalar Registry) aus
    showDeveloperTools: 'never',
    // Assistent und MCP von Scalar würden Anfragen an fremde Dienste senden
    agent: { disabled: true },
    mcp: { disabled: true },
    defaultHttpClient: { targetKey: 'shell', clientKey: 'curl' },
    metaData: { title: 'API – EduKSX-Codex' },
};

createApiReference(
    '#api-reference',
    config as Parameters<typeof createApiReference>[1],
);
