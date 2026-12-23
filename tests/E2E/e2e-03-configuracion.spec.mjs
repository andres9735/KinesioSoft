import { aviso, expect, iniciarSesion, navegar, opcionPermiso, revisar, test } from './fixtures.mjs';

test('E2E-03 · configurar y revocar permisos con impacto colectivo', async ({ page, datos, otraSesion }) => {
    const { roles, permissions, accounts } = datos;
    const formulario = `/roles/${roles.configuracion.id}/permisos`;
    const colegios = '/catalogos/colegios-emisores';
    await iniciarSesion(page, datos);
    await navegar(page, `/roles/${roles.kinesiologo.id}/permisos`);
    const clinicos = page.getByRole('region', { name: 'Permisos clínicos obligatorios' });
    await expect(clinicos.getByRole('listitem')).toHaveCount(3);
    await expect(clinicos.getByRole('checkbox')).toHaveCount(0);

    const beneficiario = await otraSesion('beneficiario');
    await navegar(beneficiario, colegios, 403);
    await navegar(page, formulario);
    await opcionPermiso(page, permissions.gestionarColegios).check();
    await page.getByRole('button', { name: 'Revisar permisos', exact: true }).click();
    await expect(page.locator('#permisos-error')).toContainText(/requiere también Consultar catálogos/);
    await expect(page.locator('dialog:modal')).toHaveCount(0);

    await opcionPermiso(page, permissions.consultarColegios).check();
    let modal = await revisar(page, 'Revisar permisos');
    await expect(modal.locator('[data-delta="altas"]')).toContainText(permissions.gestionarColegios.display_name);
    await expect(modal.locator('[data-delta="altas"]')).toContainText('Colegios emisores');
    await expect(modal.locator('[data-delta="permanencias"]')).toContainText(permissions.consultarEspecialidades.display_name);
    await expect(modal.locator('[data-delta="bajas"]')).toContainText('Ninguno');
    await expect(modal.locator('dl div').filter({ hasText: 'Total de cuentas asignadas' }).locator('dd')).toHaveText('2');
    await expect(modal.locator('dl div').filter({ hasText: 'Dentro de tu ámbito de consulta' }).locator('dd')).toHaveText('2');
    await expect(modal).toContainText(accounts.beneficiarioDos.apellido);
    await expect(modal).toContainText('futuras asignaciones');
    await modal.getByRole('button', { name: 'Confirmar permisos' }).click();
    await aviso(page, /se confirmó correctamente/);
    await navegar(beneficiario, colegios);
    await navegar(beneficiario, `${colegios}/crear`);
    await navegar(beneficiario, '/catalogos/especialidades-kinesiologia/crear', 403);

    await navegar(page, formulario);
    await opcionPermiso(page, permissions.gestionarColegios).uncheck();
    await opcionPermiso(page, permissions.consultarColegios).uncheck();
    modal = await revisar(page, 'Revisar permisos');
    await expect(modal.locator('[data-delta="bajas"]')).toContainText(permissions.consultarColegios.display_name);
    await modal.getByRole('button', { name: 'Confirmar permisos' }).click();
    await aviso(page, /se confirmó correctamente/);
    await navegar(beneficiario, colegios, 403);
    await navegar(beneficiario, '/catalogos/especialidades-kinesiologia');
});
