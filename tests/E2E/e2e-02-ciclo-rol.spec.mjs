import { aviso, expect, iniciarSesion, navegar, revisar, test } from './fixtures.mjs';

test('E2E-02 · alta vacía, renombrado, reserva histórica y baja restringida', async ({ page, datos }) => {
    const nombre = 'Rol nuevo de ciclo E2E';
    const renombrado = 'Rol renombrado de ciclo E2E';
    await iniciarSesion(page, datos);
    await navegar(page, '/roles');
    await page.getByRole('link', { name: 'Añadir nuevo rol' }).click();
    await page.getByLabel('Denominación (obligatoria)').fill(datos.historicalName);
    await page.getByRole('button', { name: 'Revisar creación', exact: true }).click();
    await expect(page.locator('#denominacion-error')).toContainText(/reservad|utilizad/i);
    await expect(page.locator('dialog:modal')).toHaveCount(0);

    await page.getByLabel('Denominación (obligatoria)').fill(nombre);
    let modal = await revisar(page, 'Revisar creación');
    await expect(modal).toContainText('sin permisos ni usuarios asignados');
    await page.keyboard.press('Escape');
    await expect(modal).toHaveCount(0);
    await expect(page.getByLabel('Denominación (obligatoria)')).toHaveValue(nombre);
    await expect(page.getByRole('button', { name: 'Revisar creación', exact: true })).toBeFocused();
    const consulta = await page.context().newPage();
    await navegar(consulta, `/roles?buscar=${encodeURIComponent(nombre)}`);
    await expect(consulta.getByText('No se encontraron coincidencias', { exact: true })).toBeVisible();
    await consulta.close();
    modal = await revisar(page, 'Revisar creación');
    await modal.getByRole('button', { name: 'Confirmar creación' }).click();
    await aviso(page, /se creó correctamente/);
    const detalle = new URL(page.url()).pathname;
    expect(detalle).toMatch(/^\/roles\/\d+$/);
    await expect(page.getByText('Este rol todavía no tiene permisos asignados.')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Usuarios visibles (0)' })).toBeVisible();

    await page.getByRole('link', { name: 'Renombrar rol' }).click();
    await page.getByLabel('Nueva denominación').fill(renombrado);
    modal = await revisar(page, 'Revisar renombrado');
    await expect(modal).toContainText(nombre);
    await expect(modal).toContainText(renombrado);
    await expect(modal).toContainText('El nombre anterior queda reservado');
    await modal.getByRole('button', { name: 'Confirmar renombrado' }).click();
    await aviso(page, /se confirmó correctamente/);
    await navegar(page, detalle);
    await expect(page.getByRole('heading', { name: renombrado, exact: true })).toBeVisible();
    await expect(page.getByText(nombre, { exact: true })).toBeVisible();

    await page.getByRole('link', { name: 'Dar de baja rol' }).click();
    await expect(page.getByText('La baja requiere que el rol esté libre de asignaciones, incluidas las de cuentas inactivas.')).toBeVisible();
    modal = await revisar(page, 'Revisar baja');
    await expect(modal.getByRole('button', { name: 'Volver a la propuesta' })).toBeFocused();
    await expect(modal).toContainText('Retirado');
    await modal.getByRole('button', { name: 'Confirmar baja' }).click();
    await aviso(page, /se confirmó correctamente/);
    await navegar(page, detalle, 404);

    await navegar(page, '/roles/crear');
    await page.getByLabel('Denominación (obligatoria)').fill(nombre);
    await page.getByRole('button', { name: 'Revisar creación', exact: true }).click();
    await expect(page.locator('#denominacion-error')).toContainText(/reservad|utilizad/i);
    await navegar(page, `/roles/${datos.roles.bajaBloqueada.id}/baja`, 409);
    await expect(page.getByRole('heading', { name: 'Baja bloqueada' })).toBeVisible();
    await expect(page.getByText(/incluidas las de cuentas inactivas/)).toBeVisible();
    await expect(page.getByRole('button', { name: 'Revisar baja' })).toHaveCount(0);
});
