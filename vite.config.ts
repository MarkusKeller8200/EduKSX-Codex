import inertia from '@inertiajs/vite';
import babel from '@rolldown/plugin-babel';
import tailwindcss from '@tailwindcss/vite';
import react, { reactCompilerPreset } from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.tsx',
                'resources/js/api-docs.ts',
            ],
            refresh: true,
            // Inter: beim Build geladen und selbst ausgeliefert, keine Verbindung zu Dritten im Browser
            fonts: [
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                    // Ohne Zusatzpaket «fontaine»: Fallback ist system-ui (app.css --font-sans)
                    optimizedFallbacks: false,
                }),
            ],
        }),
        inertia(),
        react(),
        babel({
            presets: [reactCompilerPreset()],
        }),
        tailwindcss(),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/views/mail/*',
            'openapi/**',
            // Vom Blueprint erzeugt bzw. überschrieben (apply.py, release.py) – nicht umformatieren
            'CONTRIBUTING.md',
            'SECURITY.md',
            'CHANGELOG.md',
            'AGENTS.md',
            'docs/GITHUB-ABLAUF.md',
            'docs/UNTERSTUETZEN.md',
            'site/**',
            'docs/DATENSCHUTZ-VERZEICHNIS.md',
            // ausgeliefertes Script zur Einbindung und übernommene Bestandsdaten
            'database/bestand/**',
            'docs/**',
            'README.md',
            'CLAUDE.md',
            'CODE_OF_CONDUCT.md',
            'renovate.json',
            'package.json',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
