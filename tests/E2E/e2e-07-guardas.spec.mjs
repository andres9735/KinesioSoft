import { aviso, expect, iniciarSesion, navegar, revisar, test } from './fixtures.mjs';

test('E2E-07 · rutas protegidas y revisiones obsoletas conservan el resultado vigente', async ({ page, datos, otraSesion }) => {
    test.setTimeout(180_000);

    await navegar(page, '/roles');
    await expect(page).toHaveURL(/\/login$/);
    const ordinario = await otraSesion('ordinario');
    await navegar(ordinario, '/roles', 403);
    await navegar(ordinario, '/permisos/crear', 403);

    const actor = await otraSesion('administrador');
    const rol = `/roles/${datos.roles.conflicto.id}`;
    await navegar(actor, `${rol}/renombrar`);
    await actor.getByLabel('Nueva denominación').fill('Nombre obsoleto E2E');
    const revisionObsoleta = await revisar(actor, 'Revisar renombrado');

    const permiso = datos.permissions.consultarEspecialidades;
    const editarPermiso = await actor.context().newPage();
    const detallePermiso = `/permisos/${permiso.id}`;
    await navegar(editarPermiso, `${detallePermiso}/editar`);
    await editarPermiso.getByLabel('Nombre visible').fill('Permiso obsoleto E2E');
    const permisoObsoleto = await revisar(editarPermiso, 'Revisar edición', 'permiso');

    const otroActor = await otraSesion('superadmin');
    await navegar(otroActor, `${rol}/renombrar`);
    await otroActor.getByLabel('Nueva denominación').fill('Nombre vigente tras el conflicto E2E');
    const revisionVigente = await revisar(otroActor, 'Revisar renombrado');
    await revisionVigente.getByRole('button', { name: 'Confirmar renombrado' }).click();
    await aviso(otroActor, /se confirmó correctamente/);

    const rechazoRol = actor.waitForResponse((response) => response.request().method() === 'POST' && new URL(response.url()).pathname === rol);
    await revisionObsoleta.getByRole('button', { name: 'Confirmar renombrado' }).click();
    expect((await rechazoRol).status()).toBe(409);
    await aviso(actor, /venció o cambió el estado/, 'error');
    await navegar(actor, rol);
    await expect(actor.getByRole('heading', { name: 'Nombre vigente tras el conflicto E2E', exact: true })).toBeVisible();
    await expect(actor.getByText('Nombre obsoleto E2E', { exact: true })).toHaveCount(0);

    const rechazoPermiso = editarPermiso.waitForResponse((response) => response.request().method() === 'POST' && new URL(response.url()).pathname === detallePermiso);
    await permisoObsoleto.getByRole('button', { name: 'Confirmar edición' }).click();
    expect((await rechazoPermiso).status()).toBe(409);
    await aviso(editarPermiso, /venció o cambió el estado/, 'error');
    await navegar(editarPermiso, detallePermiso);
    await expect(editarPermiso.getByRole('heading', { name: permiso.display_name, exact: true })).toBeVisible();
    await expect(editarPermiso.getByText('Permiso obsoleto E2E', { exact: true })).toHaveCount(0);
});
