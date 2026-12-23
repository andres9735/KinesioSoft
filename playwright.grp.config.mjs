import { defineConfig } from '@playwright/test';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { leerCorrida } from './tests/E2E/preflight.mjs';

const repo = dirname(fileURLToPath(import.meta.url));
const corrida = leerCorrida();
const artifacts = resolve(corrida.directorio, 'playwright');
const browsers = resolve(repo, 'storage/framework/testing/grp-e2e-browsers');
if (!process.env.PLAYWRIGHT_BROWSERS_PATH || resolve(process.env.PLAYWRIGHT_BROWSERS_PATH) !== browsers) {
    throw new Error('Playwright requiere el Chromium del caché descartable de GRP.');
}

export default defineConfig({
    testDir: './tests/E2E',
    testMatch: corrida.phase === 'identidades_preparadas' ? '**/e2e-05-provisional.spec.mjs' : '**/*.spec.mjs',
    testIgnore: corrida.phase === 'herencia_activa' ? '**/e2e-05-provisional.spec.mjs' : [],
    timeout: 90_000,
    globalSetup: './tests/E2E/preflight.mjs',
    workers: 1,
    retries: 0,
    forbidOnly: true,
    outputDir: resolve(artifacts, 'resultados'),
    reporter: [
        ['list'],
        ['junit', { outputFile: resolve(artifacts, 'junit.xml') }],
        ['html', { outputFolder: resolve(artifacts, 'informe'), open: 'never' }],
    ],
    use: {
        baseURL: corrida.origin,
        browserName: 'chromium',
        channel: 'chromium',
        viewport: { width: 1440, height: 900 },
        locale: 'es-AR',
        timezoneId: 'America/Argentina/Buenos_Aires',
        serviceWorkers: 'block',
        launchOptions: { args: ['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'] },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
});
