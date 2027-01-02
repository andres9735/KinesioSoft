import { readFileSync, realpathSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const repo = fileURLToPath(new URL('../..', import.meta.url));

export function leerCorrida() {
    const ruta = process.env.KS_GRP_E2E_DESCRIPTOR;
    if (!ruta) {
        throw new Error('El arnés requiere el descriptor de una corrida Laravel aislada.');
    }

    const descriptor = realpathSync(ruta);
    const corrida = JSON.parse(readFileSync(descriptor, 'utf8').replace(/^\uFEFF/, ''));
    const { id, origin, nonce, phase } = corrida;
    if (!/^[a-f0-9]{32}$/.test(id) || !/^[a-f0-9]{64}$/.test(nonce)
        || !/^http:\/\/127\.0\.0\.1:\d{5}$/.test(origin)
        || Number(new URL(origin).port) < 49152
        || !['herencia_activa', 'identidades_preparadas'].includes(phase)
        || descriptor !== resolve(repo, 'storage/framework/testing/grp-e2e', id, 'corrida.json')) {
        throw new Error('Descriptor o destino fuera del contrato GRP E2E.');
    }

    return { id, origin, nonce, phase, directorio: dirname(descriptor) };
}

export default async function verificarServidor() {
    const { origin, nonce, id, phase } = leerCorrida();
    const response = await fetch(`${origin}/__grp_e2e/preflight`, {
        headers: { 'X-GRP-E2E-Nonce': nonce },
        signal: AbortSignal.timeout(5000),
        redirect: 'error',
    });
    if (!response.ok) {
        throw new Error('El servidor de esta corrida no confirmó el aislamiento.');
    }
    const estado = await response.json();
    if (estado.id !== id || estado.origin !== origin || estado.environment !== 'testing'
        || estado.pdo?.join(',') !== 'sqlite' || estado.database !== 'grp.sqlite' || estado.phase !== phase
        || estado.session !== 'file' || estado.cache !== 'array' || estado.mail !== 'array' || estado.queue !== 'null') {
        throw new Error('El preflight efectivo cambió. Se cancela el arranque de Playwright.');
    }
}
