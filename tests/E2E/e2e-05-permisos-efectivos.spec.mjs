import { expect, iniciarSesion, navegar, test } from './fixtures.mjs';

test('E2E-05 · consulta efectiva, visibilidad e incidencias en herencia activa', async ({ page, datos, otraSesion }) => {
    const { accounts, roles } = datos;
    const permisos = (cuenta) => `/usuarios/${accounts[cuenta].id}/permisos-efectivos`;
    const heredados = page.getByRole('region', { name: 'Permisos heredados del rol' });
    const condiciones = page.getByRole('region', { name: 'Condiciones de uso' });
    const incidencias = page.getByRole('region', { name: 'Incidencias' });
    await iniciarSesion(page, datos);
    await navegar(page, permisos('administrador'));
    await expect(heredados.getByRole('link', { name: 'administrador', exact: true })).toBeVisible();
    await navegar(page, permisos('ordinario'));
    await expect(heredados.getByRole('link', { name: roles.vacio.name, exact: true })).toBeVisible();
    await expect(heredados).toContainText('El rol asignado no tiene permisos funcionales heredados.');
    await navegar(page, permisos('inactivo'));
    await expect(condiciones).toContainText('Cuenta inactiva');

    await navegar(page, permisos('inconsistente'));
    await expect(heredados).toContainText('Herencia sin determinar.');
    await expect(heredados.getByRole('link')).toHaveCount(0);
    await expect(incidencias).toContainText(/la cuenta debe tener un único rol vigente/i);

    await page.setViewportSize({ width: 390, height: 844 });
    await navegar(page, permisos('clinico'));
    await expect(heredados.getByRole('link', { name: 'kinesiologo' })).toBeVisible();
    await expect(heredados.getByRole('listitem')).toHaveCount(3);
    await expect(heredados.getByText('historias-clinicas.abrir', { exact: true })).toHaveCount(1);
    await expect(condiciones).toContainText('Perfil profesional incompleto');
    await expect(condiciones).toContainText(/habilitación profesional y autorización sobre el turno y el paciente/);
    await expect(incidencias).toContainText('permisos directos residuales');
    await expect(heredados).not.toContainText('residuales');
    await expect(page.getByRole('link', { name: /Abrir historia clínica|Actuar como usuario|Conceder permiso/i })).toHaveCount(0);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);

    await navegar(page, permisos('superadmin'), 404);
    await expect(page.getByText(accounts.superadmin.email, { exact: true })).toHaveCount(0);
    const superadmin = await otraSesion('superadmin');
    await navegar(superadmin, permisos('superadmin'));
    await expect(superadmin.getByRole('region', { name: 'Permisos heredados del rol' }).getByRole('link', { name: 'superadmin' })).toBeVisible();
});
