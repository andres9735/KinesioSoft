export function inicializarRevisionPermiso() {
    const dialogo = document.querySelector('[data-revision-permiso], [data-revision-rol]');
    if (dialogo && typeof dialogo.showModal === 'function') {
        dialogo.removeAttribute('open');
        dialogo.showModal();
        const titulo = dialogo.querySelector('[tabindex="-1"]');
        const volver = dialogo.querySelector('[data-volver-permiso], [data-volver-rol]');
        (dialogo.querySelector('input[value="DELETE"]') ? volver : titulo)?.focus();
        const origen = dialogo.hasAttribute('data-revision-rol') ? 'revisar-rol' : 'revisar-permiso';
        dialogo.addEventListener('close', () => document.getElementById(origen)?.focus());
    }

    const error = document.querySelector('[data-permiso-error]');
    if (error && window.Swal) {
        window.Swal.fire({ icon: 'error', title: 'No se confirmó el permiso', text: error.dataset.permisoError });
    }

    const errorRol = document.querySelector('[data-error-revision-rol]');
    if (errorRol && window.Swal) {
        window.Swal.fire({ icon: 'error', title: 'No se completó la operación', text: errorRol.dataset.errorRevisionRol });
    }
}
