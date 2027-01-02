# Prototipo del CRUD de permisos

**Estado** Diseño funcional aprobado con la enmienda sobre actores. Prototipo pendiente de revisión visual. **Alcance** Catálogo, alta, detalle, edición y baja lógica de definiciones administrables.

[Abrir el prototipo](prototipo-crud-permisos.html)

Abrí el HTML desde el repositorio para usar SweetAlert2 de las dependencias locales. Las confirmaciones modifican únicamente los ejemplos en memoria de la pestaña. Al recargar se recuperan los datos iniciales.

## Decisiones de diseño

- **Administrador y superadministrador activos y verificados** pueden crear, editar y dar de baja definiciones administrables. El selector de sesión simulada permite comprobar ambos perfiles y los rechazos de una cuenta ordinaria, inactiva o sin verificar.
- Al crear se elige una función en **Qué habilita**. Cada opción reúne una acción delegable y su ámbito, por ejemplo, «Consultar colegios emisores». La vista lateral explica qué habilita el permiso. Para gestionar, el rol deberá contar con consulta en el mismo ámbito o en uno más amplio al momento de asignar el permiso.
- Las opciones están definidas en el prototipo. Si una opción deja de ofrecerse para el alta, los permisos existentes conservan su estado y sus asociaciones mientras la función siga disponible en el sistema. Se pueden consultar, editar o dar de baja según las reglas vigentes.
- El alta genera un código estable, controla duplicados activos de acción y ámbito, y deja vacío el conjunto de roles asociados. Los códigos históricos quedan reservados.
- Editar cambia el nombre visible y la descripción. Se conservan el código, la acción, el ámbito y las asociaciones. Un cambio de alcance se presenta como alta de otro permiso y revisión posterior de su asignación.
- La baja se bloquea si un rol vigente está asociado, incluso cuando sólo tenga usuarios inactivos. Si quedan asociaciones exclusivamente históricas, se permite la baja lógica y se conserva su trazabilidad. Las cinco definiciones del sistema se muestran protegidas.
- Los tres flujos abren un modal de revisión. La confirmación simulada muestra el resultado con SweetAlert2. El aviso distingue éxito, rechazo y ausencia de cambios. El modal devuelve el foco a una acción segura al cerrar. En la baja, el foco inicial queda en «Volver».

Los ámbitos del prototipo representan la propuesta aprobada. Las Policies de Catálogos actuales todavía resuelven un acceso general. La habilitación real por ámbito deberá quedar verificada antes de ofrecer esas combinaciones en la aplicación. [Resolvedor actual](../../../app/Services/RolesPermisos/ResolverPermisosEfectivos.php) · [Policy de Especialidades](../../../app/Policies/EspecialidadKinesiologiaPolicy.php) · [Decisiones técnicas de GRP](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md)

## Recorridos de revisión

| Qué revisar | Resultado esperado en el prototipo | Ejemplo |
| --- | --- | --- |
| Catálogo | Distingue permisos del sistema, administrables, activos y dados de baja. Se puede buscar por nombre o código. | [Catálogo](prototipo-crud-permisos.html#catalogo) · [Dados de baja](prototipo-crud-permisos.html#catalogo?estado=retirados) |
| Alta y vínculo | Obliga a elegir una función en «Qué habilita». La revisión muestra la opción elegida, el código propuesto y cero roles asociados. | [Nueva definición](prototipo-crud-permisos.html#crear) · [Duplicado](prototipo-crud-permisos.html#crear?caso=duplicado) |
| Edición con herencia | Compara nombre y descripción anteriores y propuestos. El código y la asociación al rol permanecen. | [Permiso en uso](prototipo-crud-permisos.html#editar?id=11) |
| Protección y bloqueo | La definición clínica presenta el estado protegido. Un permiso asociado a un rol vigente explica el bloqueo de baja. | [Definición protegida](prototipo-crud-permisos.html#detalle?id=3) · [Baja bloqueada](prototipo-crud-permisos.html#baja?id=11) |
| Baja disponible | El permiso pasa al catálogo histórico. Se conserva la asociación histórica visible en el ejemplo. | [Revisar baja](prototipo-crud-permisos.html#baja?id=12) |
| Error al confirmar | SweetAlert2 comunica el rechazo por falla de guardado o asignación sobrevenida. La definición simulada se conserva. | [Falla de alta](prototipo-crud-permisos.html#crear?caso=error) · [Asignación sobrevenida](prototipo-crud-permisos.html#baja?id=12&caso=concurrencia) |

## Verificación

Se ejecutaron **18 comprobaciones offline** del HTML y su JavaScript con Node, un doble del DOM y de las llamadas a SweetAlert2. Cubrieron ambos actores administrativos, las rutas bloqueadas, el selector único, el retorno del foco, los resultados de confirmación, el historial y el escape de entradas. Se simuló retirar una opción del alta y se comprobó que el permiso vigente conservó su alcance y su asociación al rol. Se verificó la referencia local a SweetAlert2 11.26.24. La revisión visual en Chrome queda pendiente.

La entrega se limita a este relevamiento y al prototipo. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`.
