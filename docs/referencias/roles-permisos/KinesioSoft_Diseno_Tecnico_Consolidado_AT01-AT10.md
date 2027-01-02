# KinesioSoft
## Diseño técnico consolidado — Gestión de Roles y Permisos

**Especificaciones:** AT-01 a AT-10  
**Versión documental:** 1.2, implementación del rol único del 30/11/2026; base consolidada del 25/11/2026  
**Estado:** implementación solicitada por el usuario y preparada en código; activación sobre la base de desarrollo y certificación MariaDB pendientes  
**Metodología:** Proceso Unificado (UP)  
**Fuentes:** informe inicial de diseño técnico y UX de Codex (25/11/2026) y revisión correctiva de AT-02, AT-09 y AT-10 (25/11/2026).

> **Regla de precedencia.** Esta versión incorpora AT-02, AT-09 y AT-10 corregidos, que **sustituyen** íntegramente las secciones homónimas del informe inicial. Conserva AT-01 y AT-03 a AT-08, con precisiones de coherencia. DT-01 y DT-02 son decisiones aprobadas. D-01 y D-02 están congeladas; D-03 a D-10 son la base funcional consolidada y deben ratificarse si aún figuran como propuestas. Ninguna descripción técnica equivale a evidencia de implementación ni a pruebas ejecutadas.

> **Decisión posterior del usuario:** «Mantengamos un unico rol por usuario». DT-03 sustituye el modelo anterior de un canónico más complementarios y los fragmentos afectados de D-01 a D-10 y GRP-01 a GRP-06. Los dos Word de referencia conservan su versión anterior; sus reglas de multiplicidad y sus criterios afectados deben leerse con esta enmienda. Las demás decisiones mantienen su alcance y estado de aprobación. Aprobar la cardinalidad no ratifica automáticamente el resto del diseño ni certifica los cambios locales existentes.

> **Solicitud posterior de implementación:** el usuario pidió implementar la gestión conforme a esta documentación. La sección 8 registra el resultado de ese trabajo y actualiza el estado previo de las secciones 6 y 7. Esa solicitud autoriza el desarrollo del alcance; las migraciones reales y la transición supervisada de concesiones conservan sus controles operativos y no se ejecutan por inferencia.

## 0. Documentos vinculantes y alcance

- `docs/referencias/roles-permisos/KinesioSoft_Decisiones_Funcionales_Gestion_Roles_Permisos_D01-D10.docx`
- `docs/referencias/roles-permisos/KinesioSoft_Seis_Casos_De_Uso_Extendidos_Roles_y_Permisos.docx`
- Seis casos funcionales: GRP-01 a GRP-06; la transición AT-10 es **excepcional**, no GRP-07 como CRUD cotidiano.
- 41 criterios de aceptación específicos y 8 transversales: **49 criterios diseñados para verificación futura**.
- Sin permisos ficticios. En el catálogo inicial existen solamente los tres permisos clínicos implementados. La administración habitual no concede permisos directos a usuarios.
- La arquitectura respeta Laravel 12, Spatie Permission 6.25.0, guard `web`, Blade, Gestión de Usuarios y Auditoría; sin acceso clínico automático por perfil administrativo.

### DT-01 — Ámbito de consulta aprobado

| Cuenta consultada | Administrador | Superadministrador |
|---|---|---|
| Paciente o kinesiólogo dentro del ámbito autorizado | Permitido | Permitido |
| Cuenta propia | Solo consulta | Solo consulta |
| Administrador ajeno | Prohibido | Permitido |
| Superadmin ajeno | Prohibido | Permitido |

Aplica también a listados, búsquedas, detalle, beneficiarios, revisiones de impacto y consultas/exportaciones de auditoría; consultar no habilita modificar roles propios.

Las cuentas con un rol personalizado ordinario se tratarán como cuentas ordinarias a efectos del diseño de consulta, sujetas al mismo ámbito. El nombre o los permisos de un personalizado no lo convierten en cuenta administrativa privilegiada.

### DT-02 — Denominaciones históricas aprobadas

Todas las denominaciones utilizadas por un rol (inicial, anteriores, vigente y de baja) permanecen reservadas **para esa identidad** y no pueden reutilizarse en otro rol. Equivalencia por mayúsculas/minúsculas, espacios exteriores, tildes y normalización Unicode consistente. Una identidad modificable puede volver a una denominación histórica propia; no puede transferirla a otra identidad.

### DT-03 — Un único rol por usuario

**Decisión de cardinalidad aprobada por el usuario el 30/11/2026.** Cada cuenta operativa tendrá exactamente un rol vigente del guard `web`. Ese rol podrá tener varios permisos funcionales implementados y compatibles. No habrá roles complementarios, acumulación de roles ni jerarquías de herencia entre roles.

Para que el ABM de personalizados sea utilizable con esta cardinalidad, el diseño contempla que un personalizado ordinario sea el único rol de una cuenta. No se exigirá asignarle también un canónico. Esto no crea perfiles ni habilitaciones clínicas o administrativas: las operaciones de paciente y kinesiólogo conservan sus roles canónicos y condiciones existentes; las facultades privilegiadas permanecen reservadas. El nombre de un rol y la existencia de perfiles históricos no conceden esas condiciones.

#### Reglas funcionales que sustituyen el modelo anterior

Estas reglas reemplazan D-05 y las referencias a multiplicidad de D-01.6, D-02.R05/R06, D-04.4/10, D-06.1 a D-06.4 y las condiciones de consistencia de D-09/D-10. Se conservan herencia por rol, catálogo implementado, controles de cuenta, autorización clínica, auditoría y transición supervisada de D-07.

1. Una cuenta operativa conserva exactamente un rol vigente, canónico o personalizado. Los estados transitorios del registro público mantienen su recorrido actual hasta finalizar el alta.
2. Se rechaza asignar dos o más roles, cualquiera sea su clasificación, o dejar una cuenta operativa sin rol. Las asociaciones múltiples preexistentes son incidencias: no se resuelven eligiendo la primera, fusionando permisos ni eliminando filas automáticamente.
3. La creación de un rol no asigna usuarios ni permisos. Su configuración solo puede incluir capacidades implementadas, clasificadas y compatibles. Los tres permisos clínicos iniciales no habilitan capacidades para personalizados. La implementación de la sección 8 incorpora dos permisos ordinarios de Catálogos con consumidores reales.
4. Gestión de Usuarios permite seleccionar un único rol destino. El cambio reemplaza el rol anterior íntegramente y no acumula sus permisos. La edición de datos básicos sin intención expresa de cambiar el rol conserva la asignación vigente.
5. Antes de confirmar se presentan rol anterior, rol propuesto y permisos heredados que se agregan, retiran o conservan. El servidor revalida autoridad, vigencia, compatibilidad y revisión dentro de la transacción.
6. No se permite modificar el propio rol ni configurar permisos de un rol que el actor posee. Se mantienen el ámbito sobre cuentas privilegiadas y las protecciones del superadmin y del último superadmin activo. Este ajuste no habilita nuevas promociones ni degradaciones privilegiadas.
7. Una transición que requiera un perfil conserva las validaciones y creación o reutilización previstas para ese perfil. Cambiar de rol no borra perfiles, turnos, historias, matrículas ni autorías; tampoco concede acceso por su mera conservación.
8. Reasignar el mismo rol es una operación sin cambio: no duplica asociaciones ni genera auditoría ficticia. Una transición efectiva conserva rol anterior y nuevo en auditoría y se confirma o revierte completamente.
9. Los permisos efectivos se obtienen exclusivamente del único rol vigente. Tras completar D-07, los directos residuales son incidencias y no una fuente alternativa. Cero o múltiples roles impiden informar o autorizar una herencia válida; no se usa su unión como recuperación.
10. Se conservan los nombres e identidades de los cuatro canónicos, la reserva histórica de denominaciones y la baja restringida a personalizados sin asignaciones, incluidas cuentas inactivas.

#### Casos de uso y criterios afectados

Se conservan los seis casos y sus identificadores. Para evitar ambigüedad con el Word anterior, estas formulaciones sustituyen los criterios afectados y su interpretación en la matriz de la sección 2. Los restantes criterios continúan vigentes.

| Criterio o recorrido | Formulación vigente para rol único |
|---|---|
| GRP-04 | Configurar permisos del rol revisando a todos sus usuarios; no evaluar combinaciones de roles complementarios. |
| GRP-05 | Consultar el rol actual, seleccionar un único destino, revisar diferencias y confirmar su sustitución atómica desde Usuarios. No existe retirada aislada del rol ni selección múltiple. |
| CA-GRP-05-01 | Toda cuenta operativa tiene exactamente un rol vigente, canónico o personalizado compatible. |
| CA-GRP-05-02 | Se rechazan cero o varios roles en una cuenta operativa; un personalizado compatible puede ser su único rol sin convertirse en perfil clínico o administrativo privilegiado. |
| CA-GRP-05-06 | Editar datos sin solicitar cambio conserva el rol; una sustitución inválida se rechaza sin retirar el anterior ni acumular asignaciones. |
| CA-GRP-06-01 | La consulta muestra el único rol vigente y cada permiso heredado desde ese rol, con su identidad como fuente. |
| CA-GRP-06-02 | Cada permiso se presenta una vez; los permisos del rol anterior no se acumulan y varias asignaciones se muestran como incidencia, sin construir una unión válida. |
| CA-GRP-T-04 | Se impiden autoescalamiento, delegación reservada y asignaciones múltiples, incluso con roles individualmente admisibles. |

GRP-01/02/03 conservan consulta, creación vacía, renombrado y baja. GRP-04 mantiene los obligatorios clínicos y GRP-06 separa permiso de habilitación. Sus referencias a conjuntos de roles de una cuenta se sustituyen por su única asignación; los conjuntos de usuarios de un rol y de permisos de un rol sí continúan siendo múltiples.

#### Persistencia y controles pendientes

Spatie conserva sus tablas y su relación plural `roles()`. Esa API no garantiza la regla de negocio: la PK del pivote impide duplicar una misma asociación, pero permite dos roles distintos para la misma cuenta. Todas las vías de escritura deberán coordinar la comprobación y sustitución bajo bloqueo, incluyendo registro, alta administrativa y cambio de rol. No se cambia el pivote ni se agrega una restricción física en esta revisión documental; la solución deberá verificarse en SQLite y MariaDB antes de atribuir unicidad concurrente.

Una cuenta personalizada necesitará una entrada al sistema y navegación autorizada por sus permisos reales. El `DashboardController` actual rechaza roles distintos de los cuatro canónicos y el middleware administrativo exige administrador o superadmin: una fila nueva en Spatie no resuelve esa integración. El catálogo delegable y las adaptaciones concretas se diseñarán antes de habilitar asignaciones operativas de personalizados.

## 1. Especificaciones técnicas definitivas propuestas


### AT‑01 — Arquitectura del módulo

Se propone mantener el patrón del repositorio:

**Controller → Form Request → Policy → Action → transacción → modelos y AuditoriaService.**

Las consultas y la preparación de revisiones no ejecutan las Actions de modificación.

| Componente propuesto | Responsabilidad |
|---|---|
| `RolController` | Listado, detalle, creación, renombrado y baja |
| `CatalogoPermisosController` | Consulta del catálogo implementado; sin operaciones de edición |
| `PermisosRolController` | Preparar y confirmar cambios de composición |
| `RolesUsuarioController` | Preparar y confirmar asignaciones dentro de Gestión de Usuarios |
| `PermisosEfectivosUsuarioController` | Consulta informativa y procedencias |
| Requests específicos | Tipos, campos permitidos, longitudes, IDs y autorización inicial |
| `RolPolicy` y ampliaciones de `UserPolicy` | Ámbito del actor y autorización contextual |
| Actions por operación | Revalidación, invariantes, modificación, idempotencia y auditoría |
| `CatalogoPermisosFuncionales` | Significado, clasificación, compatibilidad y restricciones verificadas |
| `ResolverPermisosEfectivos` | Herencia vigente y fuentes; sin confundirla con habilitación clínica |
| Coordinador transaccional del módulo | Consistencia administrativa y orden de bloqueos |
| Contexto de revisión | Vincular la confirmación con la propuesta exacta presentada |

La tabla expresa responsabilidades del diseño del 25/11/2026, no un inventario certificado de implementación. La revisión del 30/11/2026 encontró código local para GRP-01 y GRP-02, incluido `RolController`, catálogo, Policy y creación. El estado observado y la secuencia pendiente se registran en la sección 7; no se atribuye una ejecución de pruebas a esta revisión.

**Reutilización verificada**

- `UserController`, Requests y Actions de Usuarios.
- `RoleEnum` para identificar perfiles canónicos.
- `AuditoriaService` y `Auditoria`.
- `TurnoPolicy` y los contratos de UC‑14.
- Patrón de contexto autenticado usado por `ContextoRevisionDeclaracion`.
- Layout, botones, etiquetas, errores, paginación y mensajes existentes.

No se propone Filament, repositorios genéricos ni una segunda infraestructura de auditoría.

**Rutas propuestas**

| Recorrido | Entradas |
|---|---|
| Roles y catálogo | `GET /roles`, `GET /roles/{rol}`, `GET /permisos` |
| Crear | Formulario, revisión sin escritura y `POST /roles` de confirmación |
| Renombrar | Formulario, revisión sin escritura y `PUT /roles/{rol}` |
| Eliminar | Revisión de baja y `DELETE /roles/{rol}` |
| Configurar permisos | Consulta, revisión y `PUT /roles/{rol}/permisos` |
| Asignaciones | Revisión y `PUT /usuarios/{user}/roles` |
| Permisos efectivos | `GET /usuarios/{user}/permisos-efectivos` |

Las rutas de revisión serán específicas de cada operación. No habrá endpoints de concesión directa ni CRUD de definiciones de permisos.

### AT-02 — Modelo de roles, persistencia e identidad histórica (versión correctiva consolidada)

#### 1. Modelo recomendado y compatibilidad

Mantener las cinco tablas de Spatie y sus relaciones actuales. Incorporar `App\Models\Role`, extendiendo el modelo de Spatie y configurándolo en `permission.models.role`.

La versión instalada es **Spatie Permission 6.25.0**. Su implementación permite el modelo personalizado:

- `HasRoles::roles()` utiliza el modelo configurado.
- `Role::permissions()` conserva `role_has_permissions`.
- `Role::users()` conserva `model_has_roles`.
- El guard continúa siendo `web`.
- No se cambia el tipo polimórfico de `User`, los identificadores existentes ni los nombres de los cuatro roles canónicos.

Los métodos actuales basados en `RoleEnum` siguen siendo compatibles porque las denominaciones canónicas permanecen inmutables. La identidad persistente adicional evita que una etiqueta de presentación determine por sí sola qué rol es canónico.

Debe corregirse también el uso directo del modelo del proveedor en `database/seeders/RoleSeeder.php`: actualmente importa `Spatie\Permission\Models\Role`. La futura inicialización debe utilizar el modelo y las invariantes del proyecto, sin ejecutar ahora ese seeder.

#### 2. Persistencia propuesta

| Estructura | Contenido y finalidad |
|---|---|
| `roles`, ampliación aditiva | `canonical_code` nullable y único; `deleted_at`. Conserva `id`, `name`, `guard_name` y asociaciones. |
| Reserva de denominaciones | Identificador, `role_id`, denominación registrada, clave normalizada binaria, versión del normalizador y fecha de registro. |
| Estado del módulo, una fila | Fase de transición/activación y revisión global monotónica. También coordina escrituras administrativas. |
| Comprobantes de operaciones | Identificador único, actor, tipo de operación, huella de solicitud, resultado estable y referencia a auditoría cuando corresponda. |
| Auditoría existente | Secuencia de cambios, etiquetas anteriores y nuevas, asociaciones afectadas y resultado. No se crea otra bitácora. |

No recomiendo duplicar la clave normalizada en `roles`: su lugar autoritativo es el registro permanente de reservas. `roles.name` conserva la denominación actual exigida por Spatie.

Tampoco recomiendo una revisión adicional por rol o usuario en esta primera implementación: la revisión global ya permite detectar propuestas administrativas obsoletas. Si se adoptaran revisiones por entidad posteriormente, deberían reemplazar esa función, evitando mantener contadores redundantes.

#### 3. Denominaciones históricas

La reserva necesita una estructura independiente. Una columna con el nombre actual, una baja lógica o una consulta a auditoría no impiden reutilizar todas las denominaciones anteriores.

El protocolo será:

1. Validar el texto y obtener su clave mediante un único normalizador versionado.
2. Aplicar normalización Unicode consistente, recorte de espacios exteriores, comparación Unicode sin diferencias de caso y tratamiento explícito de tildes.
3. Conservar espacios interiores y signos: no introducir equivalencias fonéticas adicionales.
4. Comparar y reservar la clave completa mediante un índice único binario.
5. Conservar la reserva aunque cambie el nombre o se dé de baja el rol.

La longitud de la clave deberá dimensionarse para la expansión Unicode del nombre permitido y comprobarse contra el límite de índices de InnoDB. **No truncar ni utilizar exclusivamente un hash como equivalencia.** `intl` y `mbstring` están disponibles en el PHP inspeccionado.

La secuencia exacta de etiquetas se conserva en auditoría; la reserva contiene las equivalencias ocupadas permanentemente. Así se evita otra tabla de historial.

Una identidad puede volver a una denominación que le pertenece, siempre que continúe siendo un rol modificable. DT‑02 impide transferirla a **otro** rol. Las variantes equivalentes pertenecen a la misma reserva; un cambio real de etiqueta se audita.

El índice actual `UNIQUE(name, guard_name)` no sustituye esta protección. La migración futura deberá alinear su comparación con el diseño para evitar que una collation imponga equivalencias distintas de las del normalizador.

#### 4. Integridad y roles preexistentes

Restricciones persistentes:

- PK estable de `roles`.
- Unicidad de cada identidad canónica no nula.
- Unicidad binaria de la clave reservada.
- FK de reserva a rol, sin eliminación en cascada.
- Unicidad de comprobantes y referencias históricas protegidas.
- Conservación de las PK y FK de los pivotes de Spatie.

Las reglas entre filas —compatibilidad, un único rol vigente por cuenta operativa, prohibición de modificar roles propios y requisitos para la baja— se validan transaccionalmente. No deben presentarse como restricciones que las FK existentes ya garanticen.

Antes de activar el módulo habrá que:

- Identificar los cuatro roles canónicos sin cambiar sus IDs.
- Inventariar denominaciones actuales y antecedentes recuperables.
- Normalizarlas y detectar colisiones antes de importar reservas.
- Detener la preparación ante identidades ambiguas, colisiones o antecedentes históricos necesarios que no puedan reconstruirse. No fusionar ni renombrar automáticamente.

Una creación o renombrado confirma conjuntamente reserva, nombre actual, revisión, auditoría y comprobante. Dos solicitudes concurrentes por nombres equivalentes no pueden apropiarse de la misma clave.

#### 5. Baja lógica segura

`SoftDeletes` es compatible con el modelo, pero **no basta para impedir autorizaciones obsoletas**:

- Las consultas nuevas del modelo aplican su alcance de baja.
- Los objetos y relaciones ya cargados pueden seguir conteniendo el rol.
- Spatie omite el desprendimiento automático de asociaciones durante una baja lógica normal.

Por eso:

- Solo podrá darse de baja un rol personalizado sin asignaciones, incluyendo usuarios inactivos y cualquier referencia polimórfica existente.
- Las asociaciones de permisos pueden conservarse como evidencia, pero la resolución vigente siempre excluirá roles con `deleted_at`.
- No habrá operaciones ordinarias de restauración ni borrado físico.
- La asignación rechazará roles dados de baja, incluso si recibe un objeto previamente cargado.
- `withTrashed()` quedará limitado a consultas históricas autorizadas, nunca a autorización o asignación.

#### 6. Justificación de coordinación e idempotencia

La fila global no es necesaria para calcular permisos. Se recomienda para coordinar las pocas escrituras administrativas, proteger reglas colectivas y controlar AT‑10. Simplifica las carreras entre asignación, baja, cambios de permisos y protección del último superadmin.

Su costo es serializar esas escrituras y rechazar alguna propuesta por cambios administrativos ajenos. Es aceptable para el volumen esperado; no debe bloquear consultas ni toda la actividad clínica.

Los comprobantes persistentes sí resultan necesarios para reconocer una operación confirmada cuya respuesta se perdió. Consultar el estado final no demuestra quién ejecutó qué solicitud. Incorporar esa función únicamente a auditoría exigiría convertirla también en registro de idempotencia; recomiendo mantener separado el comprobante mínimo y enlazarlo con la auditoría existente.

Mismo comprobante, actor, operación y contenido: recuperar resultado. Mismo comprobante con contenido diferente: conflicto. Un reintento reconocido no repite cambios ni auditoría. Un resultado sin cambios puede conservar comprobante sin producir una auditoría ficticia de modificación.

Las migraciones futuras serán aditivas. No se crean ni ejecutan en esta tarea.

### AT‑03 — Autorización administrativa

Las facultades reservadas se implementarán mediante Policies y reglas de servidor, manteniendo los actores canónicos de D‑02. **No se crearán permisos artificiales para representar botones todavía no implementados.**

| Operación | Administrador | Superadmin |
|---|---|---|
| Consultar roles y catálogo | Sí | Sí |
| Crear, renombrar y eliminar personalizados | Sí, con restricciones | Sí, con las mismas restricciones |
| Configurar personalizados compatibles | Sí, si no posee el rol | Igual |
| Gestionar adicionales de `kinesiologo` | Sí, cuando exista catálogo compatible | Igual |
| Retirar sus tres permisos obligatorios | No | No |
| Editar genéricamente permisos de `superadmin` o facultades reservadas | No | No |
| Modificar cuentas ordinarias | Sí, excepto sus propios roles | Sí, excepto sus propios roles |
| Gestionar cuentas privilegiadas | No | Solo operaciones expresamente permitidas |
| Acceder clínicamente por autoridad administrativa | No | No |

La comprobación comprenderá:

1. Actor persistido, activo, verificado y con perfil administrativo válido.
2. Objetivo vigente y dentro de su ámbito.
3. Autoridad actual al confirmar.
4. Pertenencia del actor al rol que intenta configurar.
5. Composición resultante y beneficiarios afectados.
6. Protecciones de superadmin y del último superadmin activo.

No basta con comprobar si el actor posee individualmente un permiso para decidir si puede delegarlo.

**Consulta de cuentas: propuesta condicionada.** Recomiendo que el administrador consulte permisos de cuentas ordinarias y de su propia cuenta; el superadmin, de las cuentas autorizadas incluidas las privilegiadas. La consulta propia no permite modificar asignaciones propias. Este alcance debe validarse antes de cerrar GRP‑06.

La implementación actual protege objetivos mediante `UserPolicy.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Policies/UserPolicy.php`), pero no contiene una operación específica equivalente a esa consulta.

**Spatie y Gates.** La integración existente registra una comprobación previa de permisos en Gate. Por ello:

- No se utilizarán nombres de permisos genéricos que colisionen con operaciones de Policies.
- Las Actions y servicios comprobarán invariantes y ámbito explícitamente.
- No se agregará `Gate::before` que permita todo al superadmin.
- Una concesión genérica no podrá sustituir la autorización sobre el objetivo.

**Precisión incorporada por DT-01.** La consulta de permisos efectivos debe aplicar la matriz aprobada tanto en rutas directas como en listados y búsquedas. La autconsulta de administrador y superadmin es de solo lectura; los controles sobre cuentas privilegiadas ajenas no deben abrirse por otros recorridos administrativos. Toda decisión de escritura se revalida con estado autoritativo según AT-09.


### AT‑04 — Catálogo y configuración de permisos

Se propone un registro versionado en código que describa, para cada permiso implementado:

- Nombre técnico existente.
- Etiqueta y significado.
- Clasificación.
- Roles y perfiles compatibles.
- Actores que pueden administrarlo.
- Carácter obligatorio o reservado.
- Funcionalidad que lo consume.

La BD conserva las definiciones y asociaciones de Spatie. El registro no es un catálogo editable desde la interfaz.

**Catálogo inicial**

La tabla clínica siguiente conserva el catálogo de partida. Su ampliación implementada se detalla en la sección 8; no se agregan definiciones editables arbitrariamente.

| Permiso | Clasificación | Destino | Tratamiento |
|---|---|---|---|
| `historias-clinicas.consultar` | Sensible | `kinesiologo` | Obligatorio |
| `historias-clinicas.abrir` | Sensible | `kinesiologo` | Obligatorio |
| `historias-clinicas.revisar` | Sensible | `kinesiologo` | Obligatorio |

Un permiso registrado en BD sin clasificación o consumidor reconocido se presenta como incidencia de integridad y **no se ofrece para delegación**.

**Configuración**

- La propuesta contiene el conjunto resultante, no órdenes SQL del navegador.
- El servidor calcula altas, bajas y permisos que permanecen.
- Los obligatorios se muestran como fijos y se verifican aunque el cliente los omita.
- Un cambio de membresías invalida la revisión del impacto.
- Se revisa la compatibilidad del conjunto de permisos del rol con todos sus beneficiarios. Cada cuenta conserva un único rol; no se combinan asignaciones para obtener una capacidad.
- No se desasignan usuarios para conseguir que un cambio resulte compatible.
- Se preservan asociaciones ajenas al cambio.
- Un resultado idéntico no genera modificación ni auditoría ficticia.

**Estado vacío válido:** un personalizado puede permanecer sin permisos. En la implementación se ofrecen los dos permisos reales de Catálogos cuando están registrados, con su dependencia y compatibilidad; la ausencia de definiciones no se reemplaza con permisos ficticios.

**Precisión de cierre.** La facultad de administrar permisos adicionales compatibles de `kinesiologo` se conserva para administrador y superadmin cuando exista un permiso real implementado. Los tres permisos clínicos esenciales permanecen obligatorios y exclusivos de `kinesiologo`, no revocables desde la administración ordinaria.


### AT‑05 — Gestión de roles

**Creación**

1. Ingresar denominación.
2. Validar obligatoriedad, equivalencia, reserva e historial.
3. Revisar “rol personalizado, sin permisos y sin usuarios”.
4. Confirmar mediante contexto autenticado.
5. Revalidar y crear junto con auditoría y comprobante.

**Renombrado**

La revisión muestra anterior/nuevo y conserva ID, permisos y usuarios. La revisión del rol y la reserva de nombre se comprueban nuevamente al confirmar.

**Baja**

Se permite únicamente para un personalizado no asignado a ningún usuario, incluyendo inactivos. La revisión informa la retirada del catálogo operativo y la conservación histórica. No existe desasignación automática ni borrado físico ordinario.

**Repeticiones y errores**

- Repetición reconocida: recuperar resultado, sin otra fila ni auditoría.
- Solicitud diferente con el mismo comprobante: rechazar.
- Propuesta obsoleta: `409`.
- Datos inválidos: `422`.
- Falta de autorización: `403`.
- Recurso no disponible: respuesta sin revelar información restringida.
- Falla de persistencia: sin éxito parcial; resultado incierto si no puede confirmarse el desenlace.

Las búsquedas serán paginadas, con filtros permitidos y orden estable. Los roles de baja no serán seleccionables para nuevas asignaciones.

**Precisión incorporada por DT-02 / AT-02.** Crear o renombrar un rol verifica la reserva permanente de todas las denominaciones históricas y sus equivalencias, no solo el nombre vigente. La baja lógica no libera denominaciones para otras identidades.


### AT‑06 — Integración con Gestión de Usuarios

La edición presentará dos responsabilidades separadas:

- Datos de la cuenta.
- Único rol asignado y permisos que hereda la cuenta.

Ambas permanecen dentro de Gestión de Usuarios; no constituyen una administración alternativa menos restrictiva.

**Contrato de modificación**

- ID explícito de un único rol destino vigente.
- Rol actual releído por el servidor y diferencia de permisos entre ambos roles.
- Asignación final de cardinalidad uno, revisada por el servidor.
- Contexto y comprobante de confirmación.

**Un rol omitido al editar datos no significa “retirar el actual”.** La ausencia de intención de cambiar el rol preserva su asignación. El recorrido específico de cambio sí exige un destino único; no acepta un valor vacío ni una lista de roles.

`syncRoles()` podrá recibir exactamente el rol destino validado, dentro de la operación protegida, después de releer la asignación y comprobar la transición. Ni un arreglo recibido del cliente ni `roles->first()` acreditan por sí solos cardinalidad o autorización. Se rechaza una composición histórica inconsistente en lugar de normalizarla con esa llamada.

**Reglas de integración**

- Cambiar datos básicos no altera roles.
- Una sustitución efectiva retira el rol anterior y asigna el nuevo en la misma transacción, sin dejar cero ni varios roles al confirmar.
- Una sustitución incompatible se rechaza; el actor debe formular expresamente otra propuesta.
- Los perfiles persistidos y sus referencias se conservan.
- Se reutiliza la creación administrativa de perfil de paciente cuando corresponda; no se crea una habilitación profesional ficticia.
- La regla de un solo rol alcanza tanto cuentas ordinarias como administrativas.
- Las combinaciones históricas inconsistentes se señalan; no se “corrigen” tomando el primer rol.

**Dependencia adicional verificada:** `CrearUsuarioAction` también es utilizado por el registro público. Agregarle indiscriminadamente una autorización de administrador rompería ese recorrido. El alta pública continuará asignando únicamente paciente desde una decisión del servidor; la administración tendrá sus controles específicos.

La protección del último superadmin y la eliminación de sesiones al inactivar permanecen en su recorrido actual, coordinadas con las nuevas modificaciones de seguridad.

**Precisión incorporada por DT-01 / AT-09 y DT-03.** El recorrido de Gestión de Usuarios y sus búsquedas/listados debe aplicar límites de visibilidad de cuentas privilegiadas y coherencia de permisos vigentes. La edición de datos generales conserva el rol si no se solicita una transición explícita. Registro público de paciente conserva su funcionamiento sin autorización administrativa añadida.


### AT‑07 — Consulta de permisos efectivos

La consulta construirá dos resultados separados:

1. **Rol y permisos heredados:** qué concede el único rol vigente.
2. **Condiciones adicionales:** qué más exige una operación.

Cada permiso aparecerá una vez con el único rol vigente como fuente, identificado como canónico o personalizado. Cero o múltiples asignaciones son incidencias de integridad; no se presenta la unión de sus permisos como autorización válida. Las concesiones directas provisionales se identifican por separado y no se rotulan como herencia.

**No se utilizará ciegamente `getAllPermissions()` como prueba de herencia:** Spatie también contempla permisos directos. El resultado administrativo distinguirá las fuentes y, tras la transición, una concesión directa será una incidencia, no una excepción administrable.

La consulta:

- Relee las asignaciones vigentes.
- Excluye roles dados de baja.
- No almacena cambios ni suplanta al usuario.
- No consulta historias, declaraciones ni pacientes para determinar un “acceso clínico global”.
- Puede mostrar cuenta inactiva o perfil incompleto como condición conocida.
- Sin un recurso concreto, muestra **“Requiere turno y paciente autorizados; no evaluado en esta consulta”**.

Antes de completar D‑07, las concesiones provisionales se informarán como tales. No se rotularán falsamente como heredadas ni se ocultará su existencia.

**Precisión incorporada por DT-01 / AT-10.** La consulta propia es de solo lectura, la lista de beneficiarios se filtra por ámbito y las concesiones clínicas directas durante la fase provisional deben mostrarse como tales. Tras la transición, cualquier concesión directa residual se informa como incidencia; no se suma silenciosamente a la herencia válida.


### AT‑08 — Auditoría y trazabilidad

Se reutiliza `AuditoriaService.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Services/AuditoriaService.php`) y la inmutabilidad de `Auditoria.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Models/Auditoria.php`).

**Eventos propuestos**

- Rol creado, renombrado y dado de baja.
- Permisos de rol modificados.
- Rol de usuario sustituido.
- Transición clínica completada.
- Intento rechazado por autoescalamiento, delegación reservada, alteración protegida o ámbito no autorizado.

Los nombres técnicos definitivos de eventos se validarán con las convenciones existentes.

**Contenido**

Actor, momento, objetivo, identidad y denominación histórica, estado anterior/posterior, altas y bajas, operación y resultado. Para cambios colectivos se conserva el conjunto de IDs de beneficiarios al momento del cambio; una huella sola no permite reconstruirlo.

No se copian historias, datos clínicos, contraseñas o comprobantes secretos.

**Integración sin duplicación**

- Cambios de datos básicos conservan `usuario_actualizado`.
- La sustitución del único rol conserva la semántica de `rol_cambiado`, con IDs y denominaciones anterior/nueva, ampliando su snapshot cuando corresponda.
- Una misma sustitución no genera dos eventos equivalentes; reasignar el mismo rol no registra un cambio ficticio.
- El alta inicial de usuario no duplica innecesariamente su evento por asignar su rol.

El servicio exige un objetivo persistido. Para un intento de creación rechazado, todavía sin rol, se utilizará como objetivo al actor persistido, con el intento sanitizado; no se inventará un ID de rol.

La auditoría de una modificación integra su transacción. Los rechazos se registran separadamente y nunca convierten una denegación en autorización si falla su registro.

**Precisión incorporada por DT-01 y la corrección de AT-02.** Las consultas, filtros, detalle y exportaciones de auditoría no deberán revelar cuentas privilegiadas fuera del ámbito autorizado. Los comprobantes de idempotencia se enlazan a la auditoría existente y no crean una bitácora de cambios paralela.


### AT-09 — Revocación, consistencia y concurrencia (versión correctiva consolidada)

#### 1. Qué ocurre actualmente

La inspección confirma:

- `HasRoles::hasRole()` utiliza `loadMissing('roles')`: no reemplaza una relación cargada.
- `hasPermissionTo()` combina permisos directos y heredados.
- `getPermissionsViaRoles()` también reutiliza relaciones cargadas.
- El registrador conserva permisos y sus asociaciones con roles en caché compartida y en memoria del proceso.
- El `Gate::before` de Spatie delega en `checkPermissionTo()`.
- La configuración mantiene una expiración de caché de 24 horas.

En `TurnoPolicy.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Policies/TurnoPolicy.php:17`) se relee el usuario, pero después se utiliza `checkPermissionTo()`. Esa relectura no elimina por sí sola la posible dependencia del catálogo cacheado de Spatie.

#### 2. Protocolo de autorización vigente

Introducir un resolvedor interno de autorización que consulte las tablas de Spatie, conservando sus contratos y semántica de herencia. Para el módulo y UC‑14, la decisión vinculante procederá de:

- Usuario persistido actual.
- Única membresía actual de la cuenta operativa; cero o varias se tratan como incidencia y no conceden autorización.
- Roles vigentes del guard `web`.
- Permisos y asociaciones actuales.
- Reglas del actor, ámbito y recurso concreto.

Después de la transición, las concesiones directas no formarán parte del cálculo autorizado. Cualquier residual se informará como inconsistencia; no será un mecanismo permanente de compatibilidad.

Para lecturas, la comprobación se realiza contra la conexión primaria, sin reutilizar relaciones del usuario autenticado como evidencia suficiente.

Para escrituras, se repite dentro de la transacción, después de adquirir los bloqueos correspondientes. En MariaDB con `REPEATABLE READ` se utilizarán lecturas bloqueantes actuales para los datos decisivos: `useWritePdo()` por sí solo no evita una vista transaccional antigua.

Un formulario, una vista previa o una sesión abierta no conservan autorización. La revisión del contexto preparado se comprueba al confirmar.

- Si la revocación se consolidó antes del punto decisivo de autorización, se rechaza.
- Si la operación obtuvo válidamente esa protección primero, la modificación de seguridad espera; la operación puede concluir y conserva su historia.
- Una operación posterior debe observar la revocación.

No se incorpora un bypass de superadmin.

#### 3. Integración mínima con UC‑14

Se mantienen exactamente:

| Operación | Permisos y condiciones |
|---|---|
| Consultar | `historias-clinicas.consultar` |
| Abrir | Consultar + `historias-clinicas.abrir` |
| Revisar | Consultar + `historias-clinicas.revisar` |

En todos los casos: rol canónico `kinesiologo`, habilitación profesional, asignación vigente, paciente derivado del turno y precondiciones clínicas.

Los cambios internos necesarios son:

- Delegar las comprobaciones clínicas de `TurnoPolicy` al resolvedor vigente.
- Mantener la comprobación inicial y repetir la decisiva en las Actions.
- Reutilizar el usuario y las relaciones releídas bajo bloqueo por `ElegibilidadKinesiologaService`.
- En apertura, incorporar la comprobación bloqueante de permisos, actualmente menos explícita que en revisión.
- En confirmación de revisión, sustituir la combinación actual de directos y heredados por la resolución heredada vigente al completar AT‑10.
- Evitar que una comprobación posterior basada en caché contradiga o sustituya la evaluación transaccional.

La diferencia actual está en `ConfirmarRevisionDeclaracionAction.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Actions/HistoriaClinica/ConfirmarRevisionDeclaracionAction.php:187`), cuyo bloqueo reúne ambas procedencias, y `AbrirHistoriaClinicaAction.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Actions/HistoriaClinica/AbrirHistoriaClinicaAction.php:34`).

No cambian composición clínica, comprobantes clínicos, versiones, validadores ni estados.

#### 4. Caché y fallos

Deben distinguirse tres garantías:

| Aspecto | Garantía |
|---|---|
| Persistencia | Cambios, revisión, auditoría y comprobante se confirman o revierten conjuntamente. |
| Caché | Se invalida después del commit y se descartan relaciones/colecciones locales. |
| Autorización | Consulta la fuente vigente; no depende de que la invalidación haya funcionado. |

Los cambios de roles, bajas y asociaciones de permisos requieren invalidación. Los cambios de membresía requieren también descartar relaciones de los usuarios afectados.

Los hooks de Spatie pueden invalidar durante una transacción. Eso no reemplaza la invalidación posterior: otro proceso podría reconstruir la caché antes del commit.

Si falla la invalidación después del commit:

- La modificación **permanece confirmada**.
- Se registra el problema técnico sin repetir la modificación.
- La fuente autoritativa sigue impidiendo utilizar permisos revocados.
- La recuperación de caché es independiente y repetible.

Los procesos persistentes deben descartar el estado local entre operaciones. No deben conservar indefinidamente usuarios, relaciones o una colección del registrador como autorización. Las comprobaciones críticas seguirán siendo vigentes aunque el proceso no se reinicie.

La revocación de permisos no fuerza cierre de sesión. Se conserva el tratamiento existente de cuenta inactiva y sesiones.

#### 5. Orden de bloqueos

Protocolo administrativo recomendado:

1. Fila global del módulo.
2. Usuarios involucrados, incluyendo actor y objetivos, por ID.
3. Membresías.
4. Roles, por ID.
5. Asociaciones rol–permiso y definiciones necesarias, con orden estable.
6. Reservas de nombres cuando corresponda.
7. Escrituras, auditoría, comprobante y avance de revisión.

Para inactivaciones, el conjunto de usuarios bloqueados debe incluir los superadmins relevantes y preservar la protección del último activo.

Todas las vías que modifiquen la composición de seguridad deben participar: Gestión de Usuarios, registro de cuentas y operaciones administrativas. El registro público conserva su rol fijo `paciente`; no recibe una autorización administrativa artificial.

El protocolo clínico conserva **Kinesióloga → Paciente → Turno**, seguido de usuario y relaciones necesarias. **No adquiere después la fila global administrativa.** Las operaciones administrativas no deben adquirir mutex de agenda en orden inverso.

La revisión global protege propuestas administrativas contra cambios intervenidos. En un reintento, primero se revalida la autorización actual y se busca un comprobante idéntico ya confirmado; solo una operación nueva se somete a la comparación de revisión pendiente.

No habrá espera de interacción humana ni efectos externos dentro de los bloqueos. Un timeout o deadlock produce fallo controlado y rollback de esa transacción, sin reintentos automáticos ilimitados.

Esto reduce riesgos; **no demuestra ausencia de deadlocks**.

#### 6. Certificación futura requerida

En MariaDB aislada, con conexiones independientes y ambos órdenes:

- Asignación frente a baja.
- Dos renombrados y dos reservas equivalentes.
- Dos configuraciones sobre el mismo rol.
- Sustitución del único rol frente a confirmación clínica.
- Dos cambios de rol concurrentes sobre la misma cuenta, sin acumulación ni pérdida silenciosa de la revisión.
- Revocación frente a operación protegida.
- Dos inactivaciones de superadmins.
- Fallos de auditoría y de invalidación posterior.
- Relaciones precargadas y procesos persistentes con estado anterior.

### AT-10 — Transición excepcional de concesiones directas a herencia (versión correctiva consolidada)

#### 1. Precondiciones e inventario

La transición será una operación supervisada de superadmin, con autorización puntual y destino comprobado. El inventario histórico esperado es:

| Usuario | Profesional |
|---:|---:|
| 3 — Juan Perez | 12 |
| 5 — Silvia Duarte | 3 |
| 7 — Fabiana Alenka | 4 |
| 55 — Lucia Lopez | 13 |
| 56 — Carla Gomez | 14 |

Los tres permisos clínicos del guard `web` producen las **15 concesiones directas previstas**.

Estas identidades y cantidades son antecedentes; no constituyen una consulta nueva.

El preflight futuro deberá verificar:

- Identidad del servidor, esquema y guard.
- Identidad canónica de `kinesiologo` y de los tres permisos.
- Las cinco relaciones usuario–profesional.
- Las 15 filas directas exactas, incluyendo tipo polimórfico.
- Ausencia de concesiones clínicas inesperadas.
- Composición completa de roles y asociaciones de permisos.
- Todos los miembros actuales de `kinesiologo`, incluidos inactivos.
- Beneficiarios nuevos y restricciones que impiden ejercer clínicamente.
- Estado de transición y comprobantes anteriores.

Una discrepancia detiene la operación. No se completa ni limpia el inventario automáticamente.

#### 2. Secuencia transaccional

Bajo el protocolo administrativo de AT‑09:

1. Bloquear y revalidar actor, estado e inventario.
2. Reconocer un comprobante confirmado idéntico, si existe.
3. Asociar al rol únicamente los tres permisos existentes que falten.
4. **Demostrar la herencia antes de retirar permisos directos.**
5. Retirar exclusivamente las 15 filas identificadas.
6. Repetir las verificaciones de herencia, permisos efectivos y ausencia de residuales.
7. Registrar auditoría, comprobante y estado de transición.
8. Confirmar la transacción.

No modificar otros roles, membresías, permisos directos ajenos ni datos clínicos.

#### 3. Prueba inequívoca de herencia

La evidencia anterior al retiro debe recorrer expresamente:

`usuario → model_has_roles → kinesiologo vigente → role_has_permissions → permiso web`

Debe comprobarse para los cinco profesionales y para **todos los demás miembros actuales** del rol.

No interviene `model_has_permissions` en esa prueba. `checkPermissionTo()` o `getAllPermissions()` por sí solos no sirven: las concesiones directas podrían producir un falso positivo.

Como comprobación adicional de integración puede utilizarse `getPermissionsViaRoles()` sobre modelos nuevos, verificando además el rol de procedencia. La evidencia principal conserva las asociaciones concretas que acreditan esa procedencia.

#### 4. Evidencias y límites transaccionales

| Momento | Evidencia requerida |
|---|---|
| Antes | Inventario exacto, membresías, asociaciones y beneficiarios nuevos. |
| Después de asociar al rol, antes del retiro | Tres permisos heredados desde `kinesiologo` para cada miembro. Es evidencia interna de la transacción todavía no confirmada. |
| Después del retiro, dentro de la transacción | Exactamente 15 eliminaciones; cero residuales clínicos directos; herencia y permisos efectivos correctos. |
| Después del commit | Verificación con contexto nuevo, comprobante confirmado, auditoría y ausencia de cambios ajenos. |

La comparación debe demostrar que los demás permisos directos y membresías permanecen iguales. En `role_has_permissions` solo se admite el delta autorizado.

Antes del commit puede revertirse el conjunto transaccional. Después del commit no se promete rollback por un fallo de caché, respuesta o archivo de evidencia.

Si se pierde la respuesta, se consulta el comprobante. Un reintento idéntico recupera el resultado; una solicitud distinta con el mismo identificador se rechaza. No se restituyen permisos directos automáticamente.

#### 5. Restricciones clínicas y revocación

Herencia no equivale a habilitación: cuentas inactivas, incompletas, sin habilitación o ajenas al turno deben seguir siendo rechazadas.

La prueba aislada de revocación utilizará una cuenta sintética:

1. Recibe legítimamente `kinesiologo`, sin permisos directos.
2. Hereda los tres permisos.
3. Precarga sesión, roles y permisos.
4. Cambia legítimamente a otro perfil permitido, preservando los registros históricos.
5. En la siguiente operación deja de obtener esos permisos y no puede acceder clínicamente.
6. Repetir con invalidación de caché fallida y comprobar igualmente el rechazo.

No se revocan los tres permisos obligatorios del rol.

#### 6. Activación y cierre

| Etapa | Condición de salida |
|---|---|
| Preparación técnica | Modelo, reservas, autorización vigente y todas las vías de escritura integradas. |
| Certificación aislada | Integridad, idempotencia, revocación y carreras relevantes aprobadas. |
| Autorización puntual | Inventario, beneficiarios y delta revisados. |
| Transición en desarrollo | Transacción confirmada con comprobante. |
| Verificación posterior | Herencia comprobada sin directos y sin cambios ajenos. |
| Activación administrativa | Habilitación expresa de las operaciones dependientes del nuevo RBAC. |
| Cierre | Evidencia consolidada, compatibilidad provisional retirada y residuales inexistentes. |

La fase posterior a la transición debe mantener deshabilitadas las nuevas escrituras administrativas hasta completar la verificación. La ventana debe controlar también las vías antiguas de modificación de seguridad.

Una verificación posterior fallida impide activar el módulo; no significa que una transacción ya confirmada se haya revertido.

## 2. Matriz de trazabilidad — 49 criterios

Cada fila propone una verificación futura; **no indica una prueba ejecutada ni un criterio certificado**.

### Criterios específicos

| Criterio | Decisiones | AT | UX | Verificación recomendada |
|---|---|---|---|---|
| CA‑GRP‑01‑01 | D‑03 | 02,05 | 01 | Diferenciar canónicos y personalizados |
| CA‑GRP‑01‑02 | D‑04,06 | 04,07 | 02 | Permisos, fuentes y restricciones correctos |
| CA‑GRP‑01‑03 | D‑03,04 | 05 | 02 | Mensaje de rol vacío |
| CA‑GRP‑01‑04 | D‑01,04 | 04 | 01,05 | Catálogo limitado a consumidores implementados |
| CA‑GRP‑01‑05 | D‑02 | 03 | 01,02 | Consultar no habilita modificar |
| CA‑GRP‑01‑06 | D‑01,06 | 03,07 | 01,02 | Ámbito y GET/HEAD sin cambios funcionales |
| CA‑GRP‑02‑01 | D‑03 | 02,05 | 03 | Crear personalizado vacío |
| CA‑GRP‑02‑02 | D‑03 | 05 | 03 | Sin asignación automática |
| CA‑GRP‑02‑03 | D‑03 | 02,05 | 03 | Reservas y nombres de baja |
| CA‑GRP‑02‑04 | D‑03 | 02,05 | 03 | Equivalencia de mayúsculas y espacios |
| CA‑GRP‑02‑05 | D‑02,09 | 03,09 | 03 | Revocación y propuesta obsoleta |
| CA‑GRP‑02‑06 | D‑08,09 | 08,09 | 03 | Atomicidad y repetición |
| CA‑GRP‑03‑01 | D‑03 | 02,05 | 04 | Renombrar sin perder identidad/asociaciones |
| CA‑GRP‑03‑02 | D‑02,03 | 03,05 | 04 | Canónicos y denominaciones prohibidas |
| CA‑GRP‑03‑03 | D‑03 | 05 | 04 | Renombrar no cambia permisos |
| CA‑GRP‑03‑04 | D‑03,08 | 05,08 | 04 | Operaciones separadas e historia conservada |
| CA‑GRP‑03‑05 | D‑03 | 05,09 | 04 | Baja denegada con usuario inactivo asignado |
| CA‑GRP‑03‑06 | D‑09 | 09 | 04 | Dos modificaciones concurrentes |
| CA‑GRP‑03‑07 | D‑03,08 | 02,08 | 04 | Evidencia y nombre no reutilizable |
| CA‑GRP‑04‑01 | D‑01,04 | 04 | 05 | Sin definiciones arbitrarias |
| CA‑GRP‑04‑02 | D‑02,04 | 03,04 | 05 | Clasificación y delegación |
| CA‑GRP‑04‑03 | D‑02,04 | 03,04,10 | 02,05 | Obligatorios exclusivos |
| CA‑GRP‑04‑04 | D‑02,04 | 04 | 05 | Adicional compatible cuando exista |
| CA‑GRP‑04‑05 | D‑02,04 | 03,04 | 05 | Rol propio y privilegio reservado |
| CA‑GRP‑04‑06 | D‑04,08 | 04,08 | 05 | Impacto actual y futuro |
| CA‑GRP‑04‑07 | D‑04,09 | 04,08,09 | 05 | Rechazo íntegro y rollback |
| CA‑GRP‑04‑08 | D‑04,09 | 09 | 05 | Concesión/revocación sin cambio |
| CA‑GRP‑05‑01 | D‑05, DT‑03 | 02,06 | 06 | Exactamente un rol vigente, canónico o personalizado compatible |
| CA‑GRP‑05‑02 | D‑05, DT‑03 | 03,06 | 06 | Rechazar cero o varios roles; personalizado único no crea perfil protegido |
| CA‑GRP‑05‑03 | D‑01,10 | 01,06 | 06 | Único recorrido autorizado en Usuarios |
| CA‑GRP‑05‑04 | D‑02,05 | 03,06 | 06 | Cuenta privilegiada y roles propios |
| CA‑GRP‑05‑05 | D‑02,05 | 03,06,09 | 06 | Superadmin y último activo |
| CA‑GRP‑05‑06 | D‑05, DT‑03 | 06 | 06 | Datos básicos conservan rol; sustitución inválida conserva el anterior |
| CA‑GRP‑05‑07 | D‑05,06 | 06 | 06 | Preservar perfiles e historial |
| CA‑GRP‑05‑08 | D‑08,09 | 08,09 | 06 | Resultado y auditoría indivisibles |
| CA‑GRP‑06‑01 | D‑06, DT‑03 | 07 | 07 | Único rol y permisos con su fuente vigente |
| CA‑GRP‑06‑02 | D‑06, DT‑03 | 07 | 07 | Sin duplicados ni permisos del rol anterior; múltiples roles son incidencia |
| CA‑GRP‑06‑03 | D‑06 | 07 | 07 | Permiso separado de habilitación |
| CA‑GRP‑06‑04 | D‑02,06 | 03,07 | 07 | Sin acceso clínico administrativo |
| CA‑GRP‑06‑05 | D‑02,06 | 03,07 | 07 | No revelar cuenta fuera de ámbito |
| CA‑GRP‑06‑06 | D‑06,09 | 07,09 | 07 | Consulta vigente sin modificaciones |

### Criterios transversales

| Criterio | Decisiones | AT | UX | Verificación recomendada |
|---|---|---|---|---|
| CA‑GRP‑T‑01 | D‑02,06,09 | 03,09 | Todas | Ruta directa y revocación antes de confirmar |
| CA‑GRP‑T‑02 | D‑01,04,07 | 02,04,10 | 05,06,07 | Herencia y ausencia de concesión individual |
| CA‑GRP‑T‑03 | D‑02,03 | 02,03,05 | 02,04 | Canónicos no renombrables ni eliminables |
| CA‑GRP‑T‑04 | D‑02,04,05, DT‑03 | 03,04,06 | 05,06 | Autoescalamiento, delegación reservada y asignaciones múltiples rechazados |
| CA‑GRP‑T‑05 | D‑08,09 | 08,09 | Escrituras | Fallos intermedios sin persistencia parcial |
| CA‑GRP‑T‑06 | D‑06,09 | 03,07,09 | 05,06,07 | Revocación con sesión abierta |
| CA‑GRP‑T‑07 | D‑01,06 | 03,06,09 | 07 | Regresión UC‑14 sobre recursos autorizados |
| CA‑GRP‑T‑08 | D‑02,04,07 | 04,10 | 02,05 | Exclusividad clínica y transición |

**Resultado de cobertura de diseño:** se conservan 49 identificadores con componentes y verificaciones propuestos. Los seis criterios reformulados por DT-03 deben verificarse con su texto vigente, no con la multiplicidad del Word anterior. Esto no equivale a aceptación ni a 49 pruebas ejecutadas.

- Los criterios de nombres quedan condicionados a la precisión histórica indicada.
- CA‑GRP‑06‑05 necesita cerrar el ámbito de consulta.
- CA‑GRP‑04‑04 tiene un comportamiento inicial sin adicionales; su caso positivo requiere un permiso compatible realmente implementado.
- D‑07 cuenta además con el criterio de transición del primer Word y AT‑10; no queda fuera por no existir GRP‑07 cotidiano.
- No se identificaron componentes destinados a funcionalidades ajenas al alcance.

---

## 3. Ajustes transversales vinculantes

| Diseño | Ajuste puntual necesario | Criterios afectados |
|---|---|---|
| AT‑03 | Autorizar con estado vigente; separar consulta propia de modificación propia; aplicar DT‑01 también en acceso directo. | CA‑GRP‑05‑04; CA‑GRP‑06‑05; CA‑GRP‑T‑01/04 |
| AT‑04 | Mantener catálogo implementado, compatibilidad colectiva y exclusividad de los tres permisos clínicos. Ambos actores pueden gestionar adicionales compatibles cuando existan; ninguno revoca los obligatorios. | CA‑GRP‑04‑01 a 06; CA‑GRP‑T‑08 |
| AT‑06 | Integrar el coordinador; verificar un único rol, preservar la asignación al editar datos y sustituirla solo por intención expresa. Filtrar los listados según DT‑01. | CA‑GRP‑05‑01 a 08 |
| AT‑07 | Consultar herencia vigente del único rol; rechazar multiplicidad como fuente válida; distinguir permiso de habilitación contextual; restringir cuentas. | CA‑GRP‑06‑01 a 06 |
| AT‑08 | Enlazar comprobantes con auditoría existente; conservar IDs y etiquetas históricas. Impedir que consultas o exportaciones expongan cuentas fuera de ámbito. | CA‑GRP‑03‑07; CA‑GRP‑05‑08; CA‑GRP‑T‑05 |
| UX‑02 | Mostrar identidad, estado y reservas históricas sin habilitar reutilización; beneficiarios limitados por ámbito. | CA‑GRP‑01‑02/05/06; CA‑GRP‑03‑07 |
| UX‑05 | Presentar delta e impacto autorizado; confirmar contra revisión vigente; proteger rol propio y permisos obligatorios. | CA‑GRP‑04‑03 a 08 |
| UX‑07 | Mostrar cada permiso una vez con su único rol de procedencia; informar multiplicidad inconsistente; consulta propia de solo lectura y sin acceso clínico implícito. | CA‑GRP‑06‑01 a 06 |

Hay dos contradicciones concretas que requieren adaptación futura:

- `UserController.php` (ruta inspeccionada: `C:/xampp/htdocs/Proyecto2026/KinesioSoft/app/Http/Controllers/UserController.php:27`) lista actualmente todas las cuentas sin el filtro exigido por DT‑01.
- La autorización actual de auditoría distingue actores administrativos, pero no limita por cuenta los datos consultados. Los nuevos eventos no pueden abrir una vía alternativa para consultar cuentas privilegiadas. Debe filtrarse la exposición sin alterar la evidencia almacenada.

No basta con ocultar enlaces: la restricción debe alcanzar consultas, búsqueda, detalle y exportación.

## 4. Riesgos y verificaciones futuras

| Prioridad | Riesgo y causa | Consecuencia | Medida y escenario de verificación |
|---|---|---|---|
| Alta | Escalamiento por confiar solo en controles visuales o Gate | Operación sobre objetivo prohibido | Policy y Action contextual; petición directa manipulada |
| Alta | Actor beneficiario de rol compartido | Aumento de privilegios propios | Releer membresía; actor incorporado después de la revisión |
| Alta | Asignación de varios roles o permisos reservados a un personalizado | Privilegio indebido | Rechazar multiplicidad y validar el conjunto de permisos del único rol |
| Alta | `syncRoles()` sin transición explícita y validada | Sustitución accidental del rol | Editar datos sin enviar rol conserva la asignación; confirmar contra revisión vigente |
| Alta | Cero o varios roles en una cuenta operativa | Ambigüedad de perfil y acceso | Rechazo, sin elegir el primero; preservar recorrido de registro incompleto |
| Alta | Caché o actor precargado | Permiso revocado todavía utilizable | Autoridad vigente; caché antigua y sesión abierta |
| Alta | Asignación simultánea con baja | Referencia inválida o eliminación indebida | Coordinación; forzar ambos órdenes |
| Alta | Auditoría fuera de la modificación | Cambio sin evidencia | Fallo de auditoría con rollback conjunto |
| Alta | Retirada parcial de las 15 concesiones | Modelo mixto residual | Fallar entre concesión heredada y retiro; verificar reversión |
| Alta | Nueva autorización reduce controles UC‑14 | Acceso clínico indebido | Otra profesional, turno reasignado y permiso sin habilitación |
| Alta | Endurecer `CrearUsuarioAction` como administrativa | Ruptura del registro público | Regresión alta propia paciente y alta administrativa |
| Alta | Ámbito de consulta ambiguo | Exposición de permisos de cuentas restringidas | Aprobar matriz y probar accesos cruzados |
| Media | Baja lógica incompleta en Spatie | Herencia desde roles retirados | Modelos y consultas con baja; pruebas de relaciones |
| Media | Equivalencias de nombres distintas entre motores | Duplicados o rechazos inesperados | Misma normalización e índice; SQLite y MariaDB |
| Media | Respuesta perdida | Duplicación o falso fallo | Comprobante persistente y consulta de resultado |
| Media | Serialización administrativa excesiva | Esperas innecesarias | Medir tiempos y contención en futura certificación |
| Media | “Permiso efectivo” presentado como acceso clínico | Interpretación administrativa incorrecta | UX‑07 sin evaluación de pacientes ni enlaces clínicos |

Las pruebas recomendadas se dividirán en:

- Unitarias de compatibilidad, composición, nombres y ámbito.
- Integración HTTP/Actions en SQLite aislado.
- Regresión focalizada de Usuarios, registro, sesiones, Auditoría y UC‑14.
- Concurrencia real en MariaDB aislada, con autorización posterior.
- Accesibilidad, teclado, responsive y comportamiento sin JavaScript.

**No se ejecutó ninguna en esta etapa.**

---

## 5. Riesgos residuales y puntos de control

Antes de implementar deben quedar especificados y posteriormente verificados:

- Casos Unicode del normalizador y correspondencia con índices binarios de ambos motores.
- Inventario de nombres preexistentes e integridad de sus antecedentes recuperables.
- Todas las vías que escriben membresías, incluyendo registro y Gestión de Usuarios.
- Integración del resolvedor vigente con Policies y comprobaciones finales, sin autorizaciones positivas basadas únicamente en caché.
- Adaptación del orden de bloqueos de inactivación conservando el último superadmin.
- Ausencia de fugas por listados, impacto colectivo y auditoría.
- Comportamiento físico de FK, bloqueos, esperas y deadlocks en MariaDB aislada.
- Inventario real de las 15 concesiones y de todos los beneficiarios antes de ejecutar AT‑10.

La inspección estática no certifica esas carreras ni el estado actual de las concesiones.

## 6. Cierre documental y restricciones

**Alcance:** diseño consolidado para revisión y planificación futura, ajustado documentalmente a la decisión de rol único del 30/11/2026. Esta revisión modifica documentación; no cambia código, roles, permisos, usuarios ni bases de datos. Las pruebas, inventarios reales y ensayos de concurrencia indicados son **pendientes**; no se recertifican avances anteriores.

**Condiciones previas a la implementación / activación:** validar D-03 a D-10 y los seis casos de uso si siguen en estado de propuesta; aprobar AT-01 a AT-10 y UX-01 a UX-07; proteger archivos y cambios locales; planificar migraciones aditivas; certificar en entornos aislados; obtener una autorización puntual para cualquier transición real (AT-10). El cierre documental **no** habilita automáticamente DDL, limpieza de permisos ni acceso a la base de desarrollo.

## 7. Estado observado y secuencia propuesta para el ABM

Inspección estática del 30/11/2026 en `feature/gestion-roles-permisos`, sobre `c89b820f7aa916470d15855f687a547e7a49b843` más cambios locales existentes. No es una certificación de ejecución ni confirma migraciones aplicadas.

| Funcionalidad | Estado observado en el código |
|---|---|
| GRP-01: listado, detalle y catálogo | Rutas, vistas, servicio y pruebas presentes. |
| GRP-02: creación personalizada vacía | Action, revisión, auditoría, comprobante y pruebas presentes; exige esquema e identidades preparados. |
| GRP-03: renombrado y baja | Sin recorridos de escritura implementados en las rutas inspeccionadas. |
| GRP-04: composición de permisos | Sin recorrido de configuración implementado; catálogo reconocido con tres clínicos no delegables a personalizados. |
| GRP-05: cambio de rol | Usuarios usa un solo valor de `RoleEnum`; no admite todavía un personalizado como destino ni integra todo el protocolo propuesto. |
| GRP-06: consulta efectiva | Sin recorrido específico implementado. |

Secuencia propuesta, a delimitar por bloques antes de escribir código:

1. Contrastar GRP-01/02 y sus pruebas existentes con DT-03, preservando los cambios locales. Identificar controles de cardinalidad y compatibilidad que deban centralizarse antes de habilitar nuevas escrituras.
2. Completar GRP-03: renombrado y baja lógica, reservas históricas, revisión, idempotencia, auditoría y coordinación con futuras asignaciones.
3. Definir la matriz inicial de permisos delegables de funcionalidades implementadas: operación, significado, consumidor, rol compatible y autoridad de administración. Crear una definición sin integrar su comprobación en el servidor no se considera una capacidad parametrizada.
4. Implementar GRP-04 y el resolvedor vigente necesario para aplicar y retirar esos permisos, coordinando todos los caminos de escritura y preservando las protecciones clínicas.
5. Adaptar GRP-05 a una selección única canónica o personalizada, con sustitución atómica. Integrar entrada al sistema, menú, rutas y Policies para los permisos realmente delegables; el ABM de roles por sí solo no habilita el dashboard actual para personalizados.
6. Completar GRP-06 y verificar herencia, revocación con sesión abierta, conservación histórica y regresión de Usuarios, registro y UC-14. Preparar y certificar AT-10 separadamente antes de cualquier transición real; probar concurrencia de asignaciones y bajas en MariaDB aislada.

El cierre de esta revisión es exclusivamente documental. No se inicia ninguno de esos bloques de implementación, no se ejecutan migraciones ni se modifican concesiones o membresías.

## 8. Implementación de Gestión de Roles y Permisos

### Alcance preparado en código

La implementación continúa los avances locales de GRP-01/02, sin reemplazarlos ni hacer staging o commit. El estado de la sección 7 corresponde a la inspección anterior al pedido de implementar; este registro lo actualiza.

| Caso | Comportamiento implementado |
|---|---|
| GRP-01 | Consulta de roles y catálogo, con ámbito administrativo vigente y rechazo de asignaciones múltiples como autoridad válida. |
| GRP-02 | Creación vacía existente, identidades y reservas históricas preservadas. |
| GRP-03 | Renombrado conservando ID/asociaciones y baja lógica sin usuarios, incluidos inactivos; revisión previa, contexto de sesión, revalidación y comprobante repetible. |
| GRP-04 | Composición de permisos compatibles; dependencia de Catálogos, revisión de diferencias y usuarios visibles afectados, exclusividad clínica y prohibición de configurar el rol propio. |
| GRP-05 | Cambio del único rol mediante revisión y confirmación desde Usuarios; alta administrativa con personalizado único; editar datos básicos no sustituye roles. |
| GRP-06 | Consulta del rol y su herencia vigente, incidencias de multiplicidad y directos provisionales/residuales; separación de habilitación clínica. |

Las Actions `RenombrarRolAction`, `DarBajaRolAction`, `ConfigurarPermisosRolAction` y `CambiarRolUsuarioAction` comparten coordinación y revisión del dominio. La confirmación verifica actor, propósito, sesión, objetivo, plazo de quince minutos, revisión e integridad del estado presentado. Cambios, reserva de nombre, auditoría y comprobante son atómicos. Una repetición reconocida recupera el resultado sin volver a modificar; los resultados sin cambio tienen comprobante con auditoría nullable, sin inventar un evento de modificación. Los rechazos alcanzados en la confirmación tienen registro sanitizado separado del cambio revertido; un fallo al auditar la denegación no concede autoridad.

La fila global coordina las escrituras de roles con alta, edición y estado de Usuarios y con escrituras HTTP de Catálogos. Se conserva el protocolo clínico Kinesióloga → Paciente → Turno, sin tomar después el mutex administrativo. El resolvedor consulta membresía y asociaciones vigentes, con lecturas bloqueantes en las comprobaciones clínicas decisivas, sin depender del éxito de invalidar la caché de Spatie.

### Catálogo ordinario incorporado

| Permiso | Compatibilidad y dependencia | Consumidores implementados |
|---|---|---|
| `catalogos.consultar` | Personalizados y `kinesiologo`; ordinario y delegable. | Entrada de Catálogos y listados/detalles de los diez catálogos existentes. |
| `catalogos.gestionar` | Los mismos roles; exige también `catalogos.consultar`. | Formularios de alta/edición y operaciones existentes de crear, actualizar, inactivar y reactivar. |

Las Policies y el middleware verifican esos permisos en el servidor. Las vistas ocultan acciones no autorizadas, incluida la versión móvil de los catálogos profesionales. Los personalizados acceden a un dashboard propio, con navegación según capacidades reales; un rol vacío informa que todavía no tiene funciones disponibles. Usuarios incluye personalizados en su alta, su selector de sustitución y su filtro de consulta.

Se conserva la administración canónica existente de Catálogos. Ninguno de estos permisos concede Usuarios, Roles, Auditoría, datos asistenciales de pacientes ni privilegios administrativos reservados. La consulta, búsqueda y exportación de auditoría aplican el ámbito del operador; los beneficiarios de una modificación de permisos se conservan como IDs de usuario y no se exponen a operadores fuera de ámbito.

### Esquema y transición supervisada

`2026_11_30_000002_complete_role_management.php` es aditiva: permite comprobantes sin auditoría para los resultados sin cambio y registra las dos definiciones reales de Catálogos. No asigna roles ni concede permisos a usuarios. Depende de la migración de identidades ya existente; no se modifica esa migration ni se ejecuta ninguna sobre la base de desarrollo durante este trabajo.

Antes de usar las escrituras nuevas deben comprobarse las migraciones efectivamente pendientes y la conciliación de identidades e historial (`roles:preparar-identidades`). Las cuentas con varias asignaciones no se corrigen eligiendo una automáticamente. Cualquier regularización de datos existentes requiere una decisión expresa sobre cada incidencia.

El comando `roles:transicionar-clinicos` prepara AT-10 en tres invocaciones separadas:

1. `php artisan roles:transicionar-clinicos ID_SUPERADMIN` produce el inventario JSON de solo lectura: destino efectivo, revisión, rol, tres definiciones, concesiones directas, miembros y referencias profesionales. El operador conserva y revisa ese inventario antes de autorizar una aplicación.
2. `php artisan roles:transicionar-clinicos ID_SUPERADMIN --aplicar --inventario=RUTA_JSON` revalida el destino e inventario bajo locks; exige las quince concesiones clínicas de cinco profesionales, demuestra herencia, retira solo las revisadas y conserva un comprobante. Se confirma en fase `herencia_pendiente_verificacion`: las escrituras administrativas y las altas quedan suspendidas durante esa ventana.
3. `php artisan roles:transicionar-clinicos ID_SUPERADMIN --verificar --inventario=RUTA_JSON` se ejecuta en otro proceso posterior al commit. Comprueba herencia, membresías, ausencia de residuales y conservación de concesiones ajenas antes de habilitar `herencia_activa`. Una falla mantiene la suspensión y no restaura automáticamente directos. La verificación exitosa también es repetible mediante comprobante.

El servicio conserva temporalmente la resolución clínica directa anterior a esa transición, solamente para los tres permisos clínicos y su rol exclusivo. Desde la fase pendiente de verificación, los directos dejan de ser una fuente autorizada. La administración ordinaria no incorpora permisos clínicos faltantes al rol ni retira obligatorios: esa preparación pertenece a AT-10.

No se invocaron estos comandos contra datos persistentes. Los ensayos funcionales de la transición usan cinco profesionales sintéticos dentro de SQLite en memoria; no representan el inventario real ni un commit físico MariaDB.

### Verificación y límites

La evidencia local se conserva ignorada en `storage/framework/testing/gestion-roles-20261130/`. El corpus está enumerado en `corpus-regresion.txt`; el arnés usa configuración y storage exclusivos, SQLite `:memory:`, solo PDO SQLite, correo/cache/sesión array, cola sync y NullHandler. Las corridas intermedias se conservan sin sumarlas ni atribuirles el resultado definitivo.

Verificación definitiva del 30/11/2026, PHP 8.2.12 / PHPUnit 11.5.55: **708 pruebas / 5216 aserciones PASS**, cero errores/fallos/omisiones, salida **0**, 100,199 segundos. Incluye los seis casos de roles, ensayos sintéticos de transición, Usuarios y sus Actions, dashboard, registro público, diez controladores de Catálogos, auditoría y exportación, y los seis archivos Feature de Historia Clínica. El archivo autoritativo es `regresion-definitiva.junit.xml`; las corridas previas no se suman. Se adaptaron las pruebas de cambios de rol anteriores para recorrer la revisión y confirmación específicas, conservando sus comprobaciones de perfiles y auditoría; las solicitudes directas antiguas se prueban como rechazos.

Los SHA-256 de **950 archivos de código y pruebas** fueron idénticos antes y después de esa corrida; manifiestos `huellas-definitivas-{antes,despues}.json`. Sintaxis PHP y Pint `--test` del alcance de 69 PHP, y `git diff --check`, satisfactorios. La compilación Vite pasó con **98 módulos**, salida **0**, 7,49 segundos, sin modificar dependencias. No se realizó una regresión global del sistema ni una revisión visual en navegador.

Inventario principal del cambio: Actions de renombrado, baja, configuración y sustitución; servicios `ContextoGestionRoles`, `RevisarGestionRolesService`, `ConfirmarGestionRolesService`, `ResolverPermisosEfectivos`, `RolesAsignablesService`, `RegistrarRechazoGestionRoles` y `TransicionarPermisosClinicosService`; Request `GestionRolesRequest`; controladores `GestionRolController`, `RolesUsuarioController` y `PermisosEfectivosUsuarioController`; comando `TransicionarPermisosClinicos`; migration `2026_11_30_000002_complete_role_management.php`; vistas de operación/revisión, rol de usuario, permisos efectivos y dashboard personalizado; pruebas `GestionRolesPermisosTest` y `TransicionPermisosClinicosTest`. Se integraron los componentes existentes de Usuarios, Policies de Catálogos y UC-14, auditoría, middleware, navegación y rutas. El estado Git contiene también avances anteriores: el diff global no debe atribuirse exclusivamente a esta implementación. No se hizo staging ni commit.

Permanecen separados la aplicación real de migraciones y conciliación, el inventario/ejecución de AT-10, la certificación MariaDB de DDL/FK y carreras con conexiones independientes, y la revisión visual. La evidencia SQLite no certifica locks físicos, deadlocks ni rendimiento productivo. No se modificaron los Word de referencia ni `docs/archivo/`.


### Regularización local B-L — 04/12/2026 — Fase 4

**Estado:** implementación y verificación local completadas. Certificación MariaDB, E2E y aceptación visual/humana pendientes. No habilita B-A ni operaciones permanentes.

Este apartado agrega el seguimiento de B-L y conserva íntegros los diseños y resultados históricos anteriores. La especificación base aprobada es la [matriz académica V1.1](../../implementacion/gestion-roles-permisos/matriz-academica-pruebas-v1.1.md), inmutable durante este bloque. SHA-256 conservado: `db53f6e8d55f2515d405d710a8abaeb2283bb201b23faa4145ecb0768e010620`.

Referencia de elaboración y ejecución: rama `feature/gestion-roles-permisos`, HEAD `bcd2c815684190f9bf4a9f6014c057bd2a18fcda`, más los cambios locales preexistentes. Índice inicialmente vacío; stash `514c8a890a1b51caa07795ea410e724336fffdef` preservado. No hubo staging, commit ni cambio de rama.

#### Etapas y correcciones

Etapa A: reservas históricas informativas, textos DT-03/catálogo real, validación normalizada de 100 caracteres, errores accesibles, diferencias de permisos, destinos compatibles/clasificados y condiciones conocidas en consulta efectiva. Etapa B: los 28 escenarios aprobados se concretaron en 29 métodos nuevos, con datasets independientes. Etapa C: ejecución individual, puerta conjunta, regresiones focalizadas, sintaxis/Pint, build y conservación de evidencia.

| RF | Estado local y decisión | Escenarios principales |
|---|---|---|
| RF-01 | Implementada: reservas propias escapadas; mantiene consulta sin tabla de reservas y no crea acceso histórico nuevo. | GRP-V11-02-01/02 |
| RF-02 | Implementada: personalizado único compatible y disponibilidad derivada de definiciones reales reconocidas. Alta siempre vacía. | GRP-V11-01-01 |
| RF-03 | Implementada: normalizador existente antes del límite del Request; NFC/espacios exteriores, máximo 100; resumen, enlaces, ayuda y aria en formularios afectados. | GRP-V11-03-01/02/03 |
| RF-04 | Implementada: altas, bajas y permanencias calculadas en servidor, sin alterar la revisión autenticada ni el impacto autorizado. | GRP-V11-05-01 |
| RF-05 | Verificada sin cambio del dominio: ambos actores agregan/retiran adicionales de kinesiologo, preservando obligatorios, miembros actuales/futuros y consumidor real. | GRP-V11-04-01/02; GRP-V11-05-05 |
| RF-06 | Implementada: clasificación y filtro de destinos; selector y confirmación reutilizan compatibilidad y dependencia gestionar→consultar del catálogo. No amplía promociones. | GRP-V11-06-02/03/04 |
| RF-07 | Presentación completada por RF-04; dominio de sustitución sin cambios: conservación integral y vuelta al rol previo verificadas con perfiles, matrícula/especialidades, turnos, historia, declaración, versión y autorías sintéticas. | GRP-V11-06-01; GRP-V11-05-01/02/03/04/06 |
| RF-08 | Implementada: clasificación, cuenta/correo y condiciones conocidas; no consulta pacientes, declaraciones o expedientes para calcular acceso clínico global. Incidencias y procedencias por fase comprobadas. | GRP-V11-07-01/02/03/04/05 |
| RF-09 | Implementada: cuatro categorías D-08.8, evidencia mínima y sin duplicación; rechazo HTTP registrado después de revertir el middleware exterior. Registro fallido nunca concede. | GRP-V11-09-01/02/03 |
| RF-10 | Verificada sin cambio del mecanismo de autorización ni del callback de invalidación. El fallo posterior se inyecta después del comprobante y no en los hooks previos de Spatie. | GRP-V11-08-01/02 |

D-08.8 se limita a `autoescalamiento`, `delegacion_reservada`, `alteracion_protegida` y `fuera_ambito`. No se registra indiscriminadamente cualquier 422, consulta o conflicto. Las Actions directas conservan la evidencia diferenciada de conflicto existente (`conflicto_revision`); el renderer HTTP no convierte todos los 409 en ataques. Para una cuenta destinataria restringida se reutiliza el filtro de auditoría por objetivo: el actor no puede inferirla consultando el rechazo. La creación sin rol utiliza al actor persistido; no inventa una identidad de rol. No se conservan propuesta/contexto, tokens, contenido clínico ni User-Agent recibido.

Los cambios de RF-09 en confirmación sólo integran evidencia del rechazo. No se modificaron las Actions de sustitución, configuración, baja o renombrado, ni el resolvedor, los protocolos de locks o los callbacks de caché.

#### Entorno y comandos reproducibles

Evidencia nueva, ignorada por Git: `storage/framework/testing/grp-bl-20261204-56d43d87/`. No se sobrescribió `gestion-roles-20261130/`. PHP 8.2.12 / PHPUnit 11.5.55. Preflight final PASS (`logs/preflight-v4.txt`): únicamente PDO SQLite, conexión efectiva SQLite `:memory:`, cero tablas antes de fixtures, entorno testing, configuración no cacheada, mail/cache/sesiones array, cola sync y NullHandler; storage/discos/vistas/cachés propios, exportaciones visuales 0. Los cuatro archivos principales añaden Mail/Queue fake y bloqueo de HTTP no simulado. `PHPRC` y `PHP_INI_SCAN_DIR` preservan sólo SQLite también en procesos hijos.

El bootstrap temporal usa rutas relativas para cachés Laravel en Windows y el literal entrecomillado para que `LOG_CHANNEL` sea el canal string `null`, en lugar del valor null interpretado por Env. No se cambió el entorno del proyecto ni el arnés MariaDB. Se retuvieron los diagnósticos previos de preflight; ninguno acredita una prueba funcional.

Cada método de la tabla se ejecutó en un proceso independiente mediante `Ejecutar-Local.ps1` del área de evidencia. El lanzador aplica el procedimiento SQLite de la matriz con bootstrap/rutas exclusivos de B-L y comprueba salida, JUnit, más de cero casos y ausencia de fallos/errores/omisiones. Los datasets son numéricos y compatibles con el filtro aprobado. Ejemplo exacto reproducible desde la raíz:

```powershell
& 'C:/Users/Asus/.cache/codex-runtimes/codex-primary-runtime/dependencies/native/powershell/pwsh.exe' `
  -NoProfile -File storage/framework/testing/grp-bl-20261204-56d43d87/Ejecutar-Local.ps1 `
  -Archivo tests/Feature/RolesPermisos/GestionRolesPermisosTest.php `
  -Metodo test_v11_06_01_sustitucion_conserva_historia_integral `
  -Etiqueta ('defensa-'+(Get-Date -Format yyyyMMddHHmmssfff))
```

Equivalente PHP usado por el lanzador, con `PHP_INI_SCAN_DIR` apuntando previamente al subdirectorio `scan` del área y restaurado en finally:

```text
C:/xampp/php/php.exe -c storage/framework/testing/grp-bl-20261204-56d43d87/php.ini vendor/phpunit/phpunit/phpunit --no-configuration --bootstrap storage/framework/testing/grp-bl-20261204-56d43d87/bootstrap.php --do-not-cache-result --log-junit <JUNIT_NUEVO_EN_EL_AREA> --filter "::METODO(?: with data set #\d+)?$" ARCHIVO
```

Para ejecutar individualmente cualquier fila, sustituir únicamente `-Archivo` y `-Metodo` por los valores de esa fila y usar una etiqueta nueva; los dos campos determinan la selección sin reconstruir escenarios. Sin `-Metodo`, el mismo lanzador se usó para cada archivo de regresión y para el directorio GRP, que contiene exactamente los cuatro archivos principales. No usarlo contra MariaDB ni como sustituto del futuro selector cerrado de B-A.

**Tipo real y aislamiento:** los 29 métodos nuevos son integración Laravel/SQLite, no unitarias aisladas. Cada caso crea sus fixtures con factories/modelos existentes y `RefreshDatabase`, y revierte al terminar. Los inventarios comparan hashes de filas sintéticas ordenadas, sin volcar datos clínicos en errores. Los tests de historia reutilizan `CreaPerfilesUc07`; las fases de consulta son fixtures, no AT-10 permanente. El doble del registrador conserva constructor y propiedades de Spatie, provoca fallo sólo después de existir el comprobante y se restaura en finally. El callback lógico de Laravel testing no certifica un commit físico ni visibilidad entre procesos. No se crearon unitarias artificiales ni se ejecutaron las guardas MariaDB no afectadas.

#### Trazabilidad de ejecución individual — 04/12/2026

Archivo C: [ConsultarRolesTest.php](../../../tests/Feature/RolesPermisos/ConsultarRolesTest.php); A: [CrearRolPersonalizadoTest.php](../../../tests/Feature/RolesPermisos/CrearRolPersonalizadoTest.php); G: [GestionRolesPermisosTest.php](../../../tests/Feature/RolesPermisos/GestionRolesPermisosTest.php). Los IDs, datos, operaciones, resultados y límites se leen con las fichas inmutables de la matriz y los métodos concretos. Cada método contiene su ID académico y aserciones de persistencia.

| ID aprobado | CA / fuente | Archivo | Método exacto para `-Metodo` | Casos / aserciones | Resultado / JUnit |
|---|---|---|---|---:|---|
| GRP-V11-02-01 | CA-GRP-01-02/06; CA-GRP-03-07; DT-02 | C | `test_v11_02_01_reservas_de_la_identidad_sin_escrituras` | 1 / 15 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_02_01_reservas_de_la_identidad_sin_escrituras.xml) |
| GRP-V11-02-01 | CA-GRP-01-02/06; CA-GRP-03-07; DT-02 | C | `test_v11_02_01_detalle_sin_tabla_de_reservas` | 1 / 3 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_02_01_detalle_sin_tabla_de_reservas.xml) |
| GRP-V11-01-01 | CA-GRP-02-01; DT-03.3; UX-03 | A | `test_v11_01_01_mensajes_de_rol_unico_y_catalogo_real` | 2 / 22 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_01_01_mensajes_de_rol_unico_y_catalogo_real.xml) |
| GRP-V11-03-01 | CA-GRP-03-01/02; UX-04 | G | `test_v11_03_01_limites_del_renombrado` | 6 / 34 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_03_01_limites_del_renombrado.xml) |
| GRP-V11-03-02 | CA-GRP-03-01/02; CA-GRP-04-07; CA-GRP-05-06; UX común | G | `test_v11_03_02_errores_accesibles_en_formularios` | 1 / 24 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-revisado-test_v11_03_02_errores_accesibles_en_formularios.xml) |
| GRP-V11-05-01 | CA-GRP-04-06; DT-03.5; UX-05/06 | G | `test_v11_05_01_delta_de_configuracion_y_sustitucion` | 3 / 39 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-revisado-test_v11_05_01_delta_de_configuracion_y_sustitucion.xml) |
| GRP-V11-06-02 | CA-GRP-05-02/06; UX-06 | G | `test_v11_06_02_destino_invalido_no_sustituye` | 7 / 46 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_06_02_destino_invalido_no_sustituye.xml) |
| GRP-V11-06-03 | CA-GRP-05-01/02/06; DT-03.2 | G | `test_v11_06_03_objetivo_sin_rol_unico_no_se_repara` | 2 / 8 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_06_03_objetivo_sin_rol_unico_no_se_repara.xml) |
| GRP-V11-07-01 | CA-GRP-06-01/03/04/05; UX-07 | G | `test_v11_07_01_clasificacion_condiciones_y_ambito` | 6 / 41 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-revisado-test_v11_07_01_clasificacion_condiciones_y_ambito.xml) |
| GRP-V11-07-02 | CA-GRP-06-01/02; DT-03.9 | G | `test_v11_07_02_cardinalidad_y_fuentes_de_consulta` | 5 / 24 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_07_02_cardinalidad_y_fuentes_de_consulta.xml) |
| GRP-V11-07-03 | CA-GRP-06-01/06; CA-GRP-T-02/08; AT-07/10 | G | `test_v11_07_03_procedencia_directa_segun_fase` | 3 / 12 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_07_03_procedencia_directa_segun_fase.xml) |
| GRP-V11-07-05 | CA-GRP-06-06; excepción 3.c; UX-07 | G | `test_v11_07_05_fallo_de_consulta_no_expone_estado_parcial` | 1 / 6 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_07_05_fallo_de_consulta_no_expone_estado_parcial.xml) |
| GRP-V11-02-02 | CA-GRP-03-02/06/07; DT-02 | G | `test_v11_02_02_renombrar_no_apropia_reservas_ajenas` | 3 / 18 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_02_02_renombrar_no_apropia_reservas_ajenas.xml) |
| GRP-V11-03-03 | CA-GRP-T-01/03/04; AT-05/09 | G | `test_v11_03_03_contextos_no_transferibles` | 28 / 96 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_03_03_contextos_no_transferibles.xml) |
| GRP-V11-04-01 | CA-GRP-04-02/03/04; CA-GRP-T-08 | G | `test_v11_04_01_adicionales_de_kinesiologo_para_ambos_actores` | 2 / 62 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-revisado-test_v11_04_01_adicionales_de_kinesiologo_para_ambos_actores.xml) |
| GRP-V11-04-02 | CA-GRP-04-03/07; AT-10 | G | `test_v11_04_02_obligatorios_pendientes_no_se_completan` | 1 / 4 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_04_02_obligatorios_pendientes_no_se_completan.xml) |
| GRP-V11-05-02 | CA-GRP-04-08; CA-GRP-05-08; DT-03.8 | G | `test_v11_05_02_noop_de_permisos_y_asignacion` | 2 / 12 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_05_02_noop_de_permisos_y_asignacion.xml) |
| GRP-V11-05-03 | CA-GRP-03-06; CA-GRP-04-07; CA-GRP-05-06/08 | G | `test_v11_05_03_conflicto_de_snapshot_preserva_estado_intervenido` | 6 / 24 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-revisado-test_v11_05_03_conflicto_de_snapshot_preserva_estado_intervenido.xml) |
| GRP-V11-05-04 | CA-GRP-03-04; CA-GRP-04-07; CA-GRP-T-05 | G | `test_v11_05_04_auditoria_fallida_revierte_baja_y_permisos` | 2 / 4 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_05_04_auditoria_fallida_revierte_baja_y_permisos.xml) |
| GRP-V11-05-05 | CA-GRP-04-03/05; CA-GRP-T-03/04/08 | G | `test_v11_05_05_configuracion_protegida_y_propuesta_mixta` | 2 / 32 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_05_05_configuracion_protegida_y_propuesta_mixta.xml) |
| GRP-V11-05-06 | Alternativas de GRP-03/04/05; UX-04/05/06 | G | `test_v11_05_06_cancelar_revision_conserva_todas_las_tablas` | 4 / 12 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_05_06_cancelar_revision_conserva_todas_las_tablas.xml) |
| GRP-V11-06-01 | CA-GRP-05-07/08; CA-GRP-T-07; DT-03.7 | G | `test_v11_06_01_sustitucion_conserva_historia_integral` | 2 / 22 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_06_01_sustitucion_conserva_historia_integral.xml) |
| GRP-V11-06-04 | CA-GRP-05-03/04/05/08; DT-01/03 | G | `test_v11_06_04_protecciones_en_ruta_de_sustitucion` | 2 / 24 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_06_04_protecciones_en_ruta_de_sustitucion.xml) |
| GRP-V11-07-04 | CA-GRP-06-02/04/06; CA-GRP-T-06/07 | G | `test_v11_07_04_consulta_tras_sustitucion_no_acumula` | 2 / 14 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_07_04_consulta_tras_sustitucion_no_acumula.xml) |
| GRP-V11-08-01 | CA-GRP-T-06/07; AT-09 | G | `test_v11_08_01_invalidacion_fallida_no_rehabilita_permiso` | 2 / 28 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_08_01_invalidacion_fallida_no_rehabilita_permiso.xml) |
| GRP-V11-08-02 | CA-GRP-02-05; CA-GRP-T-01/06; D-09 | G | `test_v11_08_02_revocacion_impide_confirmacion_y_replay` | 30 / 90 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_08_02_revocacion_impide_confirmacion_y_replay.xml) |
| GRP-V11-09-01 | D-08.8/9/12; CA-GRP-T-01/04/05 | G | `test_v11_09_01_rechazo_identificable_tiene_evidencia_unica` | 6 / 50 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_09_01_rechazo_identificable_tiene_evidencia_unica.xml) |
| GRP-V11-09-02 | D-08.13; CA-GRP-T-01/05 | G | `test_v11_09_02_fallo_al_auditar_rechazo_mantiene_denegacion` | 1 / 4 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_09_02_fallo_al_auditar_rechazo_mantiene_denegacion.xml) |
| GRP-V11-09-03 | D-08.7/9/12; DT-01; CA-GRP-T-05 | G | `test_v11_09_03_evidencia_minima_sin_auditoria_indiscriminada` | 1 / 14 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/individual-final-test_v11_09_03_evidencia_minima_sin_auditoria_indiscriminada.xml) |

Los 29 métodos individuales suman 134 casos / 784 aserciones y están incluidos en la puerta conjunta de 246/1430; no se suman nuevamente. La base anterior tenía 82 métodos y 112 casos/646 aserciones. El código actual tiene 111 métodos en los cuatro archivos; los cuatro métodos AT-10 siguen siendo ensayos sintéticos.

#### Puerta conjunta y regresiones

| Ejecución | Casos / aserciones | Resultado y evidencia |
|---|---:|---|
| Cuatro archivos principales GRP | 246 / 1430 | PASS, cero fallos/errores/omisiones; [JUnit conjunto](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/puerta-grp-final.xml). |
| `tests/Feature/UserControllerTest.php` | 43 / 170 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-usuarios.xml) |
| `tests/Feature/Actions/Usuarios/ActualizarUsuarioActionTest.php` | 7 / 45 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-actualizar-usuario.xml) |
| `tests/Feature/Auth/RegistrationTest.php` | 7 / 35 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-registro.xml) |
| `tests/Feature/AuditoriaControllerTest.php` | 17 / 82 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-auditoria.xml) |
| `tests/Feature/Actions/Auditorias/ExportarAuditoriasPdfActionTest.php` | 5 / 21 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-exportar-auditoria.xml) |
| `tests/Feature/HistoriaClinica/AccesoDesdeAgendaTest.php::test_un_rol_no_profesional_no_obtiene_acceso_aunque_tenga_permiso` | 3 / 6 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-clinica-perfil.xml) |
| `tests/Feature/HistoriaClinica/AccesoDesdeAgendaTest.php::test_otra_profesional_con_permiso_no_accede_y_la_reasignacion_revoca_el_acceso` | 1 / 3 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-clinica-asignacion.xml) |
| `tests/Feature/HistoriaClinica/ConfirmarRevisionDeclaracionTest.php::test_permisos_por_rol_se_releen_aunque_el_cache_conserve_la_concesion` | 1 / 4 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-clinica-cache.xml) |
| `tests/Feature/HistoriaClinica/ConfirmarRevisionDeclaracionTest.php::test_asignacion_habilitacion_y_paciente_se_revalidan` | 1 / 6 | PASS · [JUnit](../../../storage/framework/testing/grp-bl-20261204-56d43d87/junit/reg-clinica-confirmacion.xml) |

Las regresiones focalizadas reúnen 85 casos / 372 aserciones en archivos/métodos distintos de la puerta GRP. Se seleccionaron Usuarios y su actualización/registro por la integración de revisión; Auditoría/exportación por los nuevos rechazos y su ámbito; cuatro métodos clínicos por sustitución/revocación y separación de perfil. Catálogos está cubierto por los diez datasets existentes de consulta delegada, la escritura real de G09 y los adicionales de kinesiologo. No se repitieron las diez suites de controladores ni la regresión histórica global de 708/5216.

La evidencia histórica 708/5216 y sus 112/646 GRP permanece independiente. Las cifras anteriores no son certificación de este cambio. Tampoco se suman corridas individuales, intermedias y conjuntas que se superponen.

#### Incidencias corregidas y verificaciones

Se conservaron las corridas intermedias: errores del inventario por prefijo SQLite `main.`, datasets con nombre no seleccionados por el filtro numérico (CERO CASOS / NO EJECUTADA, nunca PASS), inicialización del doble Spatie, cookies explícitas necesarias en la confirmación JSON y listener que inicialmente observaba las lecturas del propio inventario después del HTTP. Se corrigieron los tests sin debilitar su semántica. Las últimas evidencias seleccionadas en `resultados-finales.json` reemplazan únicamente el estado del mismo escenario para B-L; no borran resultados anteriores.

D-08.8 presentó fallos antes de completar el registro; las cinco variantes iniciales no tenían evidencia. Se implementó el registro acotado y se comprobó fallo de auditoría, sanitización, ausencia de duplicación, actor sin autoridad, objetivo fuera de ámbito y protección de su consulta. No se cambió una denegación en autorización para obtener PASS.

Sintaxis PHP de los 16 archivos backend/tests afectados: PASS. Pint acotado sobre esos 16 archivos, con caché exclusiva del área: PASS final (`logs/pint-final.txt`). `git diff --check` rastreado: PASS; las diferencias propias de los 25 archivos intervenidos, incluidos los preexistentes sin seguimiento, pasaron `git diff --no-index --check` contra las copias iniciales en `antes/` (sin salida de errores de whitespace). Las vistas se compilaron en los tests HTTP.

Build: primer intento bloqueado por sandbox, `spawn EPERM` de esbuild (`logs/build.txt`); repetido mediante escalación autorizada, salida 0, 98 módulos, 15,13 segundos (`logs/build-escalado.txt`). Permanece el aviso de Browserslist desactualizado; no se instalaron ni actualizaron dependencias. No se inició servidor.

#### Archivos de B-L y conservación

Único archivo funcional nuevo: `resources/views/roles/catalogo-creacion.blade.php`, parcial compartido por formulario y revisión de creación. Los restantes archivos funcionales/tests ya existían, aunque varios permanecen sin seguimiento Git. El presente apartado es la única actualización documental; la matriz base no se modifica.

| Archivo intervenido | Responsabilidad |
|---|---|
| `app/Services/RolesPermisos/ConsultarRolesService.php` | Corrección local en componente existente |
| `resources/views/roles/show.blade.php` | Presentación aprobada |
| `app/Services/RolesPermisos/CatalogoPermisosFuncionales.php` | Corrección local en componente existente |
| `app/Http/Controllers/RolController.php` | Corrección local en componente existente |
| `resources/views/roles/catalogo-creacion.blade.php` | Presentación aprobada |
| `resources/views/roles/create.blade.php` | Presentación aprobada |
| `resources/views/roles/review.blade.php` | Presentación aprobada |
| `app/Http/Requests/GestionRolesRequest.php` | Corrección local en componente existente |
| `app/Services/RolesPermisos/RevisarGestionRolesService.php` | Corrección local en componente existente |
| `resources/views/roles/revision-operacion.blade.php` | Presentación aprobada |
| `app/Services/RolesPermisos/RolesAsignablesService.php` | Corrección local en componente existente |
| `app/Http/Controllers/RolesUsuarioController.php` | Corrección local en componente existente |
| `resources/views/usuarios/rol.blade.php` | Presentación aprobada |
| `resources/views/roles/operacion.blade.php` | Presentación aprobada |
| `app/Http/Controllers/PermisosEfectivosUsuarioController.php` | Corrección local en componente existente |
| `resources/views/usuarios/permisos-efectivos.blade.php` | Presentación aprobada |
| `tests/Feature/RolesPermisos/ConsultarRolesTest.php` | Pruebas/aislamiento del bloque |
| `tests/Feature/RolesPermisos/CrearRolPersonalizadoTest.php` | Pruebas/aislamiento del bloque |
| `tests/Feature/RolesPermisos/GestionRolesPermisosTest.php` | Pruebas/aislamiento del bloque |
| `app/Services/RolesPermisos/RegistrarRechazoGestionRoles.php` | Corrección local en componente existente |
| `app/Services/RolesPermisos/ConfirmarGestionRolesService.php` | Corrección local en componente existente |
| `bootstrap/app.php` | Integración del registro de rechazos tras el rollback HTTP |
| `app/Services/RolesPermisos/DisponibilidadDenominacionRol.php` | Corrección local en componente existente |
| `tests/Feature/RolesPermisos/TransicionPermisosClinicosTest.php` | Pruebas/aislamiento del bloque |
| `docs/referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md` | Seguimiento agregado, sin reescribir diseño ni resultados previos. |

Se verificó la conservación por huellas del alcance inicial de código/tests/documentación pertinente; no hubo cambios fuera de los archivos de B-L. Se preservan los cambios locales previos, archivos sin seguimiento, matriz, fuentes Word, migraciones, dependencias, arneses MariaDB, índice y stash. No se inspeccionó `docs/archivo/`.

#### Reservas y siguiente bloque

MariaDB (incluidos DDL, FK, collation, locks, esperas, REPEATABLE READ y concurrencia): NO EJECUTADA. E2E/Playwright y aceptación visual/humana: PENDIENTES, sin atribuirles PASS por HTTP/DOM. Conciliación permanente, migraciones persistentes, AT-10 real y aplicación sobre desarrollo: NO EJECUTADOS. No hay autorización productiva.

La próxima actividad recomendada es delimitar B-A (preparación offline de arneses y selector individual), bajo autorización propia. No se inicia con este cierre.

**B-L REGULARIZACIÓN LOCAL COMPLETADA — PENDIENTE DE CERTIFICACIÓN MARIADB/E2E**
