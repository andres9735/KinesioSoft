# Prototipos de las vistas restantes de Gestión de Roles y Permisos

**Estado** Los seis prototipos GRP-02 a GRP-06 fueron aprobados y se adaptaron en Blade. La aceptación visual de las pantallas integradas queda pendiente. El HTML conserva también la muestra previa del catálogo funcional. Usa la misma jerarquía visual del listado y el detalle aprobados.

[Abrir los prototipos navegables](prototipos-vistas-restantes-roles.html)

El menú de recorridos y los ejemplos del pie pertenecen al prototipo. Sirven para recorrer pantallas y estados sin depender de los datos de desarrollo. Los vínculos al detalle abren el prototipo aprobado. El retorno a Gestión de Usuarios señala el punto de salida del módulo.

## Revisiones modales

Crear, renombrar, dar de baja, configurar permisos y cambiar el rol de un usuario conservan el formulario como pantalla base. Al revisar se abre un modal con la propuesta y sus efectos. «Volver a la propuesta» y Escape cierran el modal, conservan el borrador y devuelven el foco al botón de revisión. En el modal de baja, el foco inicial queda en «Volver a la propuesta».

Confirmar cierra primero la revisión y muestra el resultado simulado con SweetAlert2. El aviso indica éxito, error o ausencia de cambios. Los errores del formulario, como una denominación reservada, siguen junto al campo. El catálogo y los permisos efectivos conservan su recorrido de consulta.

Abrí el HTML desde su ubicación en el repositorio para que cargue SweetAlert2 11.26.24 de las dependencias locales, sin CDN. Si la biblioteca no está disponible, el ejemplo muestra el mismo resultado mediante un diálogo nativo.

## Decisiones y recorridos verificables

| Fuente | Recorrido y criterio de revisión | Evidencia de diseño |
| --- | --- | --- |
| GRP-01 · CA-GRP-01-02/04/06 | El catálogo agrupa los permisos de Catálogos y Acceso clínico. Cada ficha reúne descripción, clasificación y roles asociados. Una definición sin clasificación aparece como incidencia. | [Catálogo](prototipos-vistas-restantes-roles.html#catalogo) · [Incidencia](prototipos-vistas-restantes-roles.html#catalogo?muestra=incidencia) |
| GRP-02 · UX-03 · DT-02 | La creación empieza por la denominación. El modal muestra el nombre propuesto y que el rol personalizado empieza sin permisos ni usuarios. La equivalencia se comprueba al validar la denominación. Volver a la edición recupera el borrador. Una reserva o una revisión vencida impide confirmar el ejemplo. | [Crear rol](prototipos-vistas-restantes-roles.html#crear) · [Revisión](prototipos-vistas-restantes-roles.html#crear?paso=revision) · [Denominación reservada](prototipos-vistas-restantes-roles.html#crear?muestra=reservado) |
| GRP-03 · UX-04 · DT-02 | El modal de renombrado muestra el nombre actual y el nuevo lado a lado y explica la reserva histórica. La revisión de baja muestra el paso de vigente a retirado, la salida de nuevas asignaciones y la conservación del identificador, el historial y los nombres reservados. Con usuarios asignados, incluidas las cuentas inactivas, se bloquea la baja para preservar el rol de cada cuenta. Si aparece una asignación después de la revisión, el aviso devuelve a la pantalla bloqueada. Los roles canónicos quedan protegidos. | [Renombrar](prototipos-vistas-restantes-roles.html#renombrar) · [Revisar renombrado](prototipos-vistas-restantes-roles.html#renombrar?paso=revision) · [Revisar baja](prototipos-vistas-restantes-roles.html#baja?paso=revision) · [Baja bloqueada](prototipos-vistas-restantes-roles.html#baja?muestra=asignado) |
| GRP-04 · UX-05 · AT-09 y AT-10 | La configuración distingue los tres permisos clínicos fijos de los permisos opcionales. Agrupa los permisos generales y los ejemplos del CRUD por ámbito. Gestionar requiere consulta de ese catálogo o consulta general. El modal separa los permisos que se agregan, retiran y conservan, y distingue el total de cuentas con el rol de las que el actor puede consultar. El rol propio y la fase clínica provisional restringen la configuración. | [Configurar](prototipos-vistas-restantes-roles.html#configurar) · [Revisar impacto](prototipos-vistas-restantes-roles.html#configurar?paso=revision) · [Falta consulta compatible](prototipos-vistas-restantes-roles.html#configurar?muestra=dependencia) · [Fase previa a AT-10](prototipos-vistas-restantes-roles.html#configurar?muestra=provisional) |
| GRP-05 · UX-06 · DT-01 y DT-03 | Se elige un destino compatible en un selector único. El modal muestra el rol anterior y el nuevo junto al nombre de la cuenta. Separa los permisos heredados que se agregan, se retiran y se conservan, con sus ámbitos. Explica qué pasa con el rol único y los registros históricos. Se contemplan el mismo rol, el destino sin permisos, la ausencia de destinos compatibles y la asignación inconsistente. | [Cambiar rol](prototipos-vistas-restantes-roles.html#asignar) · [Revisar cambio](prototipos-vistas-restantes-roles.html#asignar?paso=revision) · [Destino sin permisos](prototipos-vistas-restantes-roles.html#asignar?muestra=sin-permisos&paso=revision) · [Incidencia de asignación](prototipos-vistas-restantes-roles.html#asignar?muestra=incidencia) |
| GRP-06 · UX-07 · DT-03 | La consulta separa la lista de permisos heredados del rol fuente, las condiciones de uso de la cuenta y las incidencias. La falta de un rol vigente único y los permisos directos residuales se informan como incidencias. Las concesiones previas a la transición tienen su propio bloque. Una cuenta fuera de ámbito muestra una salida genérica. | [Permisos efectivos](prototipos-vistas-restantes-roles.html#efectivos) · [Cuenta inactiva](prototipos-vistas-restantes-roles.html#efectivos?muestra=inactiva) · [Directos residuales](prototipos-vistas-restantes-roles.html#efectivos?muestra=residual) · [Herencia no verificable](prototipos-vistas-restantes-roles.html#efectivos?muestra=incidencia) |

Se utilizaron las reglas vigentes de ámbito, denominaciones reservadas y rol único. Las comparaciones interactivas usan datos ficticios. En Blade, la normalización, las restricciones de acceso, las diferencias y la revalidación seguirán dependiendo del servidor.

La muestra de configuración incluye permisos de consulta y gestión para Especialidades de Kinesiología, Colegios emisores y Técnicas terapéuticas. Los nombres y las asignaciones de la muestra representan ejemplos de definiciones administrables. Los ámbitos y las dependencias siguen el [catálogo funcional del código](../../../app/Services/RolesPermisos/CatalogoPermisosFuncionales.php).

Las pantallas mantienen etiquetas visibles, controles nativos, foco de teclado y mensajes asociados. Los formularios separan preparación y confirmación, y muestran los cambios en texto. Las comparaciones, grupos del catálogo y resúmenes se apilan en pantallas angostas.

[Diseño UX vigente](../../referencias/roles-permisos/KinesioSoft_Diseno_UX_Consolidado_UX01-UX07.md) · [Decisiones técnicas vigentes](../../referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md) · [Revisión actual de operaciones](../../../resources/views/roles/revision-operacion.blade.php) · [Consulta actual de permisos efectivos](../../../resources/views/usuarios/permisos-efectivos.blade.php)

## Verificación y estado

La ronda inicial pasó **15 escenarios offline** con JavaScript y un doble del DOM. En el ajuste de modales pasaron **12 comprobaciones offline** del flujo de revisión, retorno del foco y avisos de éxito, error y ausencia de cambios. Se recorrieron **40 enlaces de demostración** y se verificó la versión local de SweetAlert2. Las comprobaciones usaron un doble del DOM y de las llamadas a SweetAlert2. La revisión visual en Chrome queda pendiente. El trabajo se limita al prototipo y a este relevamiento. Rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`.

La actualización de Configurar permisos pasó **11 comprobaciones offline** con Node.js y dobles del DOM y de SweetAlert2. Se verificaron las opciones por ámbito, los permisos obligatorios, la dependencia de consulta, el impacto del modal, el retorno a la propuesta, los resultados de confirmación y la navegación de las otras pantallas. El usuario revisó y aprobó este prototipo.

La actualización del modal de Cambiar rol pasó **7 comprobaciones offline** con Node.js y dobles del DOM y de SweetAlert2. Se revisaron los roles anterior y nuevo, las diferencias con sus ámbitos, el destino sin permisos, la selección del mismo rol, los estados bloqueados, la recuperación del foco y los avisos simulados. También pasaron las **11 comprobaciones** de regresión del prototipo de Configurar permisos. El usuario revisó y aprobó el modal de cambio de rol.

La simplificación del modal de alta pasó **5 comprobaciones offline** con Node.js y dobles del DOM y de SweetAlert2. Se verificaron el nombre normalizado y escapado, el mensaje del rol vacío, la recuperación del borrador, la detección de denominaciones reservadas y los avisos de confirmación. También pasaron las verificaciones de regresión de Cambiar rol y Configurar permisos. El usuario revisó y aprobó el modal de alta.

El modal de Renombrar rol pasó **6 comprobaciones offline** con Node.js y dobles del DOM y de SweetAlert2. Se verificaron la comparación de nombres, el aviso de reserva, el mismo nombre, la recuperación del borrador, los bloqueos y los avisos simulados. También pasaron las regresiones de Cambiar rol y Configurar permisos. El usuario revisó y aprobó el modal de renombrado.

La actualización de Dar de baja rol pasó **7 comprobaciones offline** con Node.js y dobles del DOM y de SweetAlert2. Se verificaron el cambio de estado, la conservación del historial, los bloqueos por asignaciones y roles protegidos, el retorno del foco, la asignación aparecida después de revisar y el aviso de éxito simulado. También pasaron las regresiones de Cambiar rol y Configurar permisos. El usuario revisó y aprobó la baja y pidió destacar su requisito de cero asignaciones en un recuadro amarillo.

El ajuste de baja y el rediseño de Permisos efectivos pasaron **9 comprobaciones offline** con Node.js y un doble del DOM. Se verificaron el aviso amarillo, la separación de los bloques, la procedencia del rol, la cuenta inactiva, el perfil incompleto, las incidencias, la etapa provisional, el rol sin permisos y la salida fuera del ámbito de consulta. También pasaron las regresiones de Configurar permisos y Cambiar rol. El usuario revisó y aprobó ambos ajustes del prototipo.

## Adaptación en Blade — 15/12/2026

Los cinco formularios de escritura conservan sus `POST` de revisión. La revisión válida vuelve en el formulario con un diálogo renderizado por Laravel y un formulario independiente de confirmación. El diálogo reutiliza el enfoque del CRUD de permisos. Se mantienen CSRF, el contexto de 15 minutos, la protección por actor y sesión, las revalidaciones y los códigos de rechazo. El diálogo de baja enfoca primero «Volver a la propuesta». Los errores de campo se muestran junto al control. SweetAlert2 distingue confirmación, ausencia de cambios y rechazo.

La configuración agrupa los permisos vigentes que entrega el catálogo funcional. El resumen de impacto muestra un total y solo identifica cuentas visibles para el actor. La consulta de Permisos efectivos separa la herencia válida, las condiciones de uso, las incidencias y, cuando corresponde, las concesiones provisionales.

| Matriz aprobada | Cobertura en la implementación |
| --- | --- |
| GRP-BL-01 · Alta | `CrearRolPersonalizadoTest` comprueba la revisión, el borrador, el contexto, la denominación reservada y la creación vacía. |
| GRP-BL-02/03 · Renombrado y baja | `GestionRolesPermisosTest` cubre los nombres comparados, la reserva, el caso sin cambios, el aviso de baja y el bloqueo si aparece una asignación. |
| GRP-BL-04/05 · Configuración y cambio de rol | `GestionRolesPermisosTest` y `CrudPermisosTest` cubren los ámbitos, los permisos protegidos, el impacto, el destino elegido y la conservación del rol único. |
| GRP-BL-06 · Consulta efectiva | `GestionRolesPermisosTest` verifica la procedencia, el ámbito, el estado de la cuenta, la herencia indeterminada y las concesiones directas por fase. |
| GRP-BL-07/08 · Diálogo, contexto y resultados | PHPUnit verifica el HTML y los resultados HTTP. La comprobación con un doble del DOM verifica apertura, foco inicial de baja, retorno del foco, alternativa sin API modal y aviso de error. |

Las vistas adaptadas se pueden revisar en el [formulario de alta](../../../resources/views/roles/create.blade.php), las [operaciones sobre el rol](../../../resources/views/roles/operacion.blade.php), el [formulario de cambio de rol](../../../resources/views/usuarios/rol.blade.php), la [revisión de operaciones](../../../resources/views/roles/revision-operacion.blade.php) y la [consulta de permisos efectivos](../../../resources/views/usuarios/permisos-efectivos.blade.php).

Se ejecutó PHPUnit 11.5.55 con PHP 8.2.12 mediante `php -n` y las extensiones `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo` e `intl`. El mismo proceso verificó `PDO::getAvailableDrivers() === ['sqlite']`, `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` antes de cargar PHPUnit. Se usaron sesión y caché en memoria, correo aislado, clave de prueba y cachés de Laravel temporales. Se desactivó la caché de resultados de PHPUnit con `--do-not-cache-result`.

`CrearRolPersonalizadoTest.php` y `GestionRolesPermisosTest.php` pasaron con **213 casos y 1256 aserciones**. Las regresiones seleccionadas de `CrudPermisosTest` (P07, P08 y P09) y `ConsultarRolesTest` (consulta administrativa, detalle y controles de rutas) pasaron con **9 casos y 207 aserciones**. El módulo JavaScript pasó **5 comprobaciones** con un doble del DOM. Pasaron sintaxis PHP, Pint acotado, `node --check` y `git diff --check`. Vite compiló los assets en un directorio temporal, con carga nativa, enlaces simbólicos preservados y minificación desactivada para evitar el proceso secundario bloqueado en el entorno. Se verificó que los assets incluyeran los selectores del diálogo y del aviso amarillo.

La rama `feature/gestion-roles-permisos`, HEAD `bcd2c81`, el índice y el stash se preservaron. Quedan pendientes la revisión visual y por teclado en navegador, Fase 6 y MDB-11.
