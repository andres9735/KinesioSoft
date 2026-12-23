import { test as base, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { leerCorrida } from './preflight.mjs';

async function restringirOrigen(context, baseURL) {
    const origin = new URL(baseURL).origin;
    const proteger = (route) => new URL(route.request().url()).origin === origin
        ? route.continue()
        : route.abort('blockedbyclient');
    await context.route('**/*', proteger);
    return proteger;
}

export const test = base.extend({
    soloOrigenAislado: [async ({ context, baseURL }, use) => {
        const proteger = await restringirOrigen(context, baseURL);
        try {
            await use();
        } finally {
            await context.unroute('**/*', proteger);
        }
    }, { auto: true }],

    datos: async ({ baseURL }, use) => {
        const corrida = leerCorrida();
        if (new URL(baseURL).origin !== corrida.origin) {
            throw new Error('La página debe pertenecer a la misma corrida que los fixtures.');
        }
        const datos = JSON.parse(readFileSync(join(corrida.directorio, 'fixtures.json'), 'utf8'));
        if (datos.phase !== corrida.phase) {
            throw new Error('Los fixtures pertenecen a otra fase clínica.');
        }
        await use(datos);
    },

    otraSesion: async ({ browser, baseURL, datos }, use) => {
        const contexts = [];
        try {
            await use(async (actor) => {
                const context = await browser.newContext({ baseURL, serviceWorkers: 'block', locale: 'es-AR' });
                contexts.push(context);
                await restringirOrigen(context, baseURL);
                const page = await context.newPage();
                await iniciarSesion(page, datos, actor);
                return page;
            });
        } finally {
            await Promise.all(contexts.map((context) => context.close()));
        }
    },
});

export async function navegar(page, path, status = 200) {
    const respuesta = await page.goto(path);
    expect(respuesta?.status(), `HTTP de ${path}`).toBe(status);
}

export async function iniciarSesion(page, datos, actor = 'administrador') {
    await navegar(page, '/login');
    const form = page.locator('form').filter({ has: page.locator('#password') });
    await form.locator('#email').fill(datos.accounts[actor].email);
    await form.locator('#password').fill(datos.password);
    await form.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

export async function revisar(page, accion, tipo = 'rol') {
    await page.getByRole('button', { name: accion, exact: true }).click();
    const modal = page.locator(`dialog[data-revision-${tipo}]:modal`);
    await expect(modal).toBeVisible();
    return modal;
}

export async function aviso(page, mensaje, tipo = 'success') {
    const popup = page.locator('.swal2-popup');
    await expect(popup).toBeVisible();
    await expect(popup).toContainText(mensaje);
    await expect(popup.locator(`.swal2-icon.swal2-${tipo}`)).toBeVisible();
    await popup.getByRole('button', { name: /^(Aceptar|OK)$/ }).click();
    await expect(popup).toBeHidden();
}

export function opcionPermiso(page, permiso) {
    return page.locator(`input[type="checkbox"][name="permisos[]"][value="${permiso.id}"]`);
}

export { expect };
