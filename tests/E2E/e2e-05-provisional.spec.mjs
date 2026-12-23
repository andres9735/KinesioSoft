import { expect, iniciarSesion, navegar, test } from './fixtures.mjs';

test('E2E-05 · la fase provisional distingue los directos de la herencia', async ({ page, datos }) => {
    expect(datos.phase).toBe('identidades_preparadas');
    await iniciarSesion(page, datos);
    await navegar(page, `/usuarios/${datos.accounts.clinico.id}/permisos-efectivos`);
    const heredados = page.getByRole('region', { name: 'Permisos heredados del rol' });
    await expect(heredados.getByRole('listitem')).toHaveCount(2);
    await expect(heredados.getByText('historias-clinicas.abrir', { exact: true })).toHaveCount(0);
    await expect(page.getByRole('region', { name: 'Concesiones directas provisionales' })).toContainText('anteriores a la transición');
    await expect(page.getByRole('region', { name: 'Incidencias' })).toHaveCount(0);
});
