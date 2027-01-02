import { expect, iniciarSesion, navegar, test } from './fixtures.mjs';

test('E2E-01 · filtros, página, detalle, ámbito y catálogo', async ({ page, datos, otraSesion }, testInfo) => {
    const { roles, accounts, historicalName } = datos;
    await iniciarSesion(page, datos);
    await navegar(page, '/roles');
    const filtros = page.getByRole('region', { name: 'Buscar roles' });
    await filtros.getByLabel('Denominación').fill('Muestra paginada E2E');
    await filtros.getByLabel('Tipo de rol').selectOption('personalizado');
    await filtros.getByRole('button', { name: 'Buscar', exact: true }).press('Enter');
    await expect(page.getByRole('link', { name: 'Ir a la página siguiente' })).toBeVisible();
    await page.getByRole('link', { name: 'Ir a la página siguiente' }).press('Enter');
    await expect(page).toHaveURL(/page=2/);
    await page.getByRole('link', { name: `Ver detalle de ${roles.listado.name}`, exact: true }).press('Enter');
    await expect(page.getByRole('heading', { name: roles.listado.name, exact: true })).toBeVisible();
    await expect(page.getByText(historicalName, { exact: true })).toBeVisible();
    await expect(page.locator('section[aria-labelledby="permisos-titulo"]')).toContainText('Consultar catálogos');
    await expect(page.locator('section[aria-labelledby="miembros-titulo"]')).toContainText(accounts.visible.apellido);
    await testInfo.attach('detalle-rol', { body: await page.screenshot(), contentType: 'image/png' });

    await page.getByRole('link', { name: /Volver al listado/ }).press('Enter');
    await expect(page).toHaveURL(/page=2/);
    await expect(filtros.getByLabel('Denominación')).toHaveValue('Muestra paginada E2E');
    await expect(filtros.getByLabel('Tipo de rol')).toHaveValue('personalizado');
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.getByRole('link', { name: `Ver detalle de ${roles.listado.name}`, exact: true })).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
    await testInfo.attach('listado-movil', { body: await page.screenshot(), contentType: 'image/png' });

    await navegar(page, `/roles/${roles.vacio.id}`);
    await expect(page.getByText('Este rol todavía no tiene permisos asignados.')).toBeVisible();
    await navegar(page, `/roles/${roles.superadmin.id}`);
    await expect(page.getByText('Protegido', { exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Usuarios visibles (0)' })).toBeVisible();

    const superadmin = await otraSesion('superadmin');
    await navegar(superadmin, `/roles/${roles.superadmin.id}`);
    await expect(superadmin.getByRole('heading', { name: 'Usuarios visibles (1)' })).toBeVisible();
    await expect(superadmin.locator('section[aria-labelledby="miembros-titulo"]')).toContainText(`${accounts.superadmin.name} ${accounts.superadmin.apellido}`);
    await page.getByRole('link', { name: 'Ver catálogo de permisos' }).click();
    await expect(page.getByRole('heading', { name: 'Catálogo de permisos', exact: true })).toBeVisible();
    await expect(page.getByRole('row', { name: /Consultar historia clínica/ })).toContainText('Del sistema');
});
