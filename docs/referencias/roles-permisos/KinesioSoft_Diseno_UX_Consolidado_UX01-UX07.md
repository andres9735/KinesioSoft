# KinesioSoft
## Diseño UX consolidado — Gestión de Roles y Permisos

**Especificaciones:** UX-01 a UX-07  
**Versión documental:** 1.2, implementación de rol único del 30/11/2026; base consolidada del 25/11/2026  
**Estado:** recorridos preparados en Blade y verificados por HTTP; revisión visual y activación real pendientes  
**Metodología:** Proceso Unificado (UP)  
**Fuentes:** informe inicial de Codex (UX-01 a UX-07) y ajustes de coherencia de la revisión correctiva (DT-01, DT-02 y AT-02/09/10).

> **Uso previsto:** referencia UX para Codex, complementaria del documento `KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md`. Los siete recorridos se mantienen, adaptados a un único rol por usuario según DT-03. Los Word anteriores conservan el diseño previo y se leen con esa enmienda. La sección 8 del diseño técnico versión 1.2 registra la implementación y la verificación HTTP local; la revisión visual y la activación real permanecen pendientes.

> **Decisión vigente:** «Mantengamos un unico rol por usuario». Cada cuenta operativa tiene un solo rol, canónico o personalizado compatible, y hereda sus permisos. No se presentan selectores múltiples, grupos de complementarios ni unión de permisos de varios roles. Un personalizado no crea un perfil clínico o administrativo privilegiado.

## 0. Alcance funcional y límites de UX

| Caso funcional | Recorrido UX |
|---|---|
| GRP-01 — Consultar roles y catálogo | UX-01 y UX-02 |
| GRP-02 — Crear rol personalizado | UX-03 |
| GRP-03 — Modificar y eliminar roles | UX-04 |
| GRP-04 — Configurar permisos por rol | UX-05 |
| GRP-05 — Gestionar el único rol de un usuario | UX-06 |
| GRP-06 — Consultar permisos efectivos | UX-07 |

No hay UX administrativo cotidiano para la transición excepcional AT-10. Se mantiene Blade; no se sustituye por Filament. No se inventan permisos adicionales. El acceso clínico requiere autorización funcional **y** contexto asistencial concreto.

### Restricciones de visibilidad — DT-01 (aprobada)

| Cuenta consultada | Administrador | Superadministrador |
|---|---|---|
| Paciente o kinesiólogo en ámbito | Permitido | Permitido |
| Cuenta propia | Solo consulta | Solo consulta |
| Administrador ajeno | Prohibido | Permitido |
| Superadmin ajeno | Prohibido | Permitido |

Esta restricción incluye listados, búsqueda, beneficiarios, revisión de impacto y auditoría. Ocultar acciones no reemplaza la protección en servidor.

Las cuentas con un personalizado ordinario se incluyen en el ámbito de cuentas ordinarias previsto por DT-03; sus permisos o denominación no les atribuyen un perfil administrativo privilegiado.

### Denominaciones históricas — DT-02 (aprobada)

Todas las denominaciones usadas previamente por un rol están reservadas para esa identidad, incluso tras renombrado o baja. Validaciones de nombre consideran equivalencias por caso, espacios exteriores, tildes y Unicode. No se permite presentar un nombre histórico ocupado como disponible.

## 1. Convenciones y accesibilidad comunes


Se reutilizarán `x-app-layout`, botones, etiquetas, entradas y errores Blade, paginación y estilos de Usuarios. El componente de estado vacío de Catálogos es reutilizable; su filtro no se copiará literalmente porque sus estados activo/inactivo no equivalen al ciclo de roles.

Para las siete pantallas:

- Encabezado, contexto, contenido y acciones diferenciados.
- Navegación coherente con Usuarios y Auditoría.
- Formularios con etiquetas visibles, ayuda y errores asociados.
- Resumen de errores con foco y enlaces a campos.
- Tablas con encabezados; acciones con nombres completos.
- Indicadores con texto, sin depender solo del color.
- Teclado mediante controles nativos; sin operaciones disponibles solo por hover.
- Confirmación explícita del servidor, no solo SweetAlert2.
- SweetAlert2 existente como mejora de comunicación; sin dependencia exclusiva de JavaScript.
- Mensajes condicionales ocultos correctamente durante inicialización; errores reales del servidor visibles.
- `Cache-Control: private, no-store`.
- En móvil, filtros apilados y tarjetas o tablas con desplazamiento contenido; sin perder acciones ni procedencias.
- Las revisiones muestran diferencias calculadas por el servidor. Cambiar la propuesta exige revisarla nuevamente.

### UX‑01 — Listado de roles

**Objetivo y actores:** consultar roles y acceder a las acciones autorizadas; administrador y superadmin.

**Estructura:** título, “Añadir nuevo rol”, búsqueda por denominación, filtro canónico/personalizado, resultados paginados. Columnas: denominación, tipo, protección, permisos, usuarios asignados y acciones.

**Acciones:** consultar, crear y acciones contextuales autorizadas. El catálogo de permisos tiene un acceso visible independiente.

**Interacción y validación:** filtros por GET, conservar búsqueda al volver del detalle y limpiar filtros explícitamente. El servidor valida filtros y orden.

**Mensajes y vacíos:**

- “No hay roles personalizados”.
- “No se encontraron coincidencias”.
- No confundirlos con ausencia de los canónicos.
- Falla de consulta: “No se pudo recuperar el listado”; no presentar un resultado parcial como definitivo.

**Accesibilidad y responsive:** etiquetas, encabezados y navegación de páginas accesibles; tarjetas móviles con las mismas acciones.

**Trazabilidad:** GRP‑01; CA‑GRP‑01‑01, 05 y 06; transversales 01 y 03.

### UX‑02 — Detalle de rol

**Objetivo:** entender identidad, protección, permisos y alcance.

**Estructura:** denominación, clasificación, condición protegida, cantidades, permisos asociados y usuarios asignados. Secciones separadas para permisos obligatorios y adicionales.

**Acciones:** volver, renombrar, eliminar o configurar cuando corresponda. Un canónico no muestra renombrado/baja y explica la restricción.

La lista de usuarios respeta el ámbito de consulta; no expone cuentas restringidas para completar una cifra. Los recuentos agregados se distinguen de los registros visibles.

**Estados:**

- “Este rol todavía no tiene permisos asignados”.
- `kinesiologo`: tres obligatorios y, si corresponde, “Sin permisos adicionales compatibles”.
- Antes de transición: obligatorios pendientes de herencia, sin fingir asociaciones ya existentes.
- Rol retirado o fuera del ámbito: no disponible; retorno seguro al listado.

**Accesibilidad:** secciones con títulos, enlaces identificables y restricciones en texto. En móvil, permisos y miembros apilados.

**Trazabilidad:** GRP‑01; CA‑GRP‑01‑02 a 06.

**Ajuste consolidado DT-01 / DT-02:** los beneficiarios visibles quedan limitados por la autorización del actor, sin filtrar o inferir cuentas privilegiadas mediante detalle o recuentos desagregados. La identidad del rol, estado histórico y denominaciones reservadas se muestran de forma informativa, sin permitir la reutilización por otro rol. No presentar permisos directos provisionales como herencia confirmada.


### UX‑03 — Creación de rol

**Objetivo:** crear un personalizado vacío.

**Estructura:** denominación y aviso: “La creación no concede permisos ni asigna este rol a usuarios”.

**Recorrido:** completar → revisar → confirmar creación → detalle.

La revisión muestra denominación normalizada y condición personalizada. Cancelar conserva el catálogo sin cambios.

**Validaciones:** obligatorio, máximo técnico definido, equivalencias, reservas, bajas históricas y nueva comprobación al confirmar.

**Mensajes:** campo vacío, denominación utilizada/reservada, propuesta desactualizada, pérdida de autorización y fallo de guardado.

**Sin catálogo delegable:** se permite crear; se explica que no habilitará nuevas operaciones.

**Accesibilidad:** foco inicial en denominación, errores enlazados y botones “Revisar creación”/“Confirmar creación”. En móvil, acciones apiladas.

**Trazabilidad:** GRP‑02; sus seis criterios.

**Ajuste consolidado DT-02:** al revisar creación se informa si la denominación coincide con alguna denominación vigente o histórica, incluida una variante equivalente por mayúsculas, espacios exteriores, tildes o Unicode. El sistema nunca sugiere reutilizar una denominación de un rol dado de baja.


### UX‑04 — Modificación y eliminación restringida

Dos recorridos separados.

**Renombrar:** identidad y asociaciones de solo lectura; campo de denominación. Revisión anterior/nuevo y confirmación. Sin diferencias: “No hay modificaciones”.

**Eliminar:** denominación, tipo, recuento de asignados y efecto histórico. Botón final “Confirmar eliminación”. Si tiene usuarios, incluidos inactivos, explicar la prohibición; no ofrecer desasignación automática.

**Errores:** canónico protegido, nombre inválido, cambio concurrente, asignación sobrevenida, pérdida de autoridad o fallo de auditoría. Se mantiene el resultado anterior.

**Accesibilidad:** foco de cancelación en acciones destructivas cuando se use diálogo; retorno al origen. La opción de baja no se comunica solo mediante un icono rojo.

**Responsive:** revisión y diferencias en bloques legibles; sin ocultar asignaciones ni advertencias.

**Trazabilidad:** ambos recorridos de GRP‑03; siete criterios comunes.

**Ajuste consolidado DT-02:** al renombrar se muestra que la denominación anterior quedará reservada históricamente para la misma identidad. La baja no libera nombres. Un rol canónico nunca presenta acciones de renombrado ni eliminación.


### UX‑05 — Configuración de permisos

**Objetivo:** revisar la composición completa y su impacto colectivo.

**Estructura:**

1. Rol e identidad.
2. Permisos actuales.
3. Obligatorios fijos.
4. Adicionales compatibles seleccionables.
5. Restricciones y no delegables.
6. Revisión de altas, bajas y beneficiarios.

Los permisos se presentan con etiqueta, código técnico secundario, significado y clasificación.

**Flujo:** seleccionar → revisar resultado e impacto → confirmar → composición actualizada.

**Estados importantes:**

- “No hay permisos adicionales compatibles”.
- “Los tres permisos clínicos son obligatorios”.
- “No podés modificar permisos de un rol que tenés asignado”.
- “Cambió el rol o sus integrantes; revisá nuevamente la propuesta”.
- “No hay cambios efectivos”.

No se ofrecen checkboxes revocables para los obligatorios ni controles para crear permisos.

**Accesibilidad:** grupos y leyendas, selección nativa por teclado, estado obligatorio textual. No anunciar continuamente toda la lista de miembros. En móvil, diferencias en listas de altas/bajas.

**Trazabilidad:** GRP‑04; ocho criterios.

**Ajuste consolidado DT-01 / AT-09:** el resumen de impacto colectivo solo muestra beneficiarios autorizados para el actor y advierte cuando la cifra agregada difiere del conjunto visible, sin identificar cuentas reservadas. Al confirmar se exige una nueva revisión de autorización y composición vigente; si cambió la membresía o se revocó el privilegio del actor, se rechaza sin cambios parciales.


### UX‑06 — Roles desde Gestión de Usuarios

**Objetivo:** revisar y sustituir el único rol de una cuenta, conservando sus registros históricos.

**Estructura:** identidad de cuenta, estado, rol actual y un selector de rol destino, con clasificación canónico/personalizado y restricciones. La edición del rol permanece separada de los datos básicos. Se ofrecen únicamente destinos vigentes y compatibles que el actor puede asignar.

**Flujo:** seleccionar un único destino → revisar rol anterior/nuevo y permisos que se agregan, retiran o conservan → confirmar sustitución.

Editar datos básicos sin solicitar un cambio conserva el rol vigente. El cambio confirmado reemplaza el anterior en una sola operación; no agrega un segundo rol ni conserva los permisos heredados del anterior. Elegir nuevamente el mismo rol informa que no hay cambios efectivos.

**Estados:** sin destinos compatibles disponibles, personalizado sin permisos funcionales, cuenta privilegiada no editable, rol propio no modificable e incidencia por cero o varias asignaciones en una cuenta operativa. Una incidencia no se resuelve seleccionando silenciosamente el primer rol.

**Mensajes:** “Cada usuario tiene un único rol”, “El nuevo rol reemplazará al actual” y “Cambiar el rol conserva perfiles y registros históricos”. Un personalizado sin permisos se informa como tal; no se promete acceso a funcionalidades todavía no integradas.

**Errores:** destino vacío, inexistente o dado de baja; selección múltiple manipulada; incompatibilidad; autoridad perdida; incidencia de asignaciones o contexto obsoleto. Un personalizado compatible puede ser el único rol, pero no acredita una condición clínica ni facultades privilegiadas. No hay confirmación parcial.

**Accesibilidad:** selector nativo de una sola opción, etiqueta visible y comparación anterior/nuevo navegable por teclado. En móvil se conservan las diferencias de permisos y las restricciones, sin ocultar el rol que se reemplaza.

**Trazabilidad:** GRP‑05; ocho criterios, con CA-GRP-05-01/02/06 reformulados por DT-03.

**Ajuste consolidado DT-01 / AT-09 / DT-03:** los listados y la selección de usuarios excluyen cuentas privilegiadas fuera del ámbito del actor. Cambiar el propio rol sigue prohibido, aunque se permita la autconsulta en UX-07. Confirmar exige revalidar el rol actual, el destino, la cardinalidad uno y la autoridad vigente; `syncRoles()` no sustituye esos controles. Las transiciones privilegiadas conservan sus protecciones y no se amplían por esta revisión.


### UX‑07 — Consulta de permisos efectivos

**Objetivo:** explicar qué permisos hereda una cuenta desde su único rol vigente.

**Estructura:** cuenta autorizada, estado, único rol vigente con su clasificación y tabla de permisos sin duplicados. Cada fila identifica ese rol como fuente. Cero o varias asignaciones se muestran como incidencia de integridad, sin construir una unión de permisos válida.

Un bloque separado explica condiciones de uso:

- Cuenta inactiva.
- Perfil incompleto.
- Habilitación profesional.
- Turno y paciente autorizados no evaluados desde esta pantalla.

**Acciones:** volver a Usuarios o consultar el rol fuente si está autorizado. No hay “actuar como usuario”, concesión directa ni acceso a expedientes.

**Vacíos y excepciones:**

- “El rol asignado no tiene permisos funcionales heredados”.
- “No se puede determinar una herencia válida: la cuenta debe tener un único rol”.
- Concesiones provisionales identificadas durante preparación.
- Incidencia por permiso directo residual en fase heredada.
- Datos cambiados: actualizar.
- Falla: no mostrar una autorización incompleta como vigente.

**Accesibilidad:** el rol fuente se identifica con nombre y enlace autorizado; cada permiso se presenta una sola vez. En móvil, una tarjeta por permiso conserva esa procedencia y las condiciones adicionales.

**Trazabilidad:** GRP‑06; seis criterios, con CA-GRP-06-01/02 reformulados por DT-03.

---

**Ajuste consolidado DT-01 / AT-10 / DT-03:** cuentas propias visibles exclusivamente en modo consulta. No se muestran permisos de cuentas privilegiadas ajenas a administrador. Cada permiso heredado se muestra una vez desde el único rol vigente, sin sumar permisos de roles anteriores. Durante fase provisional, los directos se identifican explícitamente; tras activación, un directo residual se presenta como incidencia, no como permiso heredado válido. Nunca se sustituye la evaluación sobre un recurso clínico concreto.


## 2. Matriz de cobertura y criterios de aceptación

Se conservan los 41 identificadores específicos y ocho transversales del documento de casos de uso, con las seis reformulaciones de DT-03 en la matriz maestra del documento técnico versión 1.1. Esta cobertura representa **diseño**, no aprobación de pruebas ni ejecución de ensayos; los textos anteriores de multiplicidad no son criterios de aceptación vigentes.

| Grupo | Recorridos UX | Verificación UX prioritaria |
|---|---|---|
| CA-GRP-01 | UX-01 y UX-02 | Distinción de roles, catálogo real, permisos, ámbitos de consulta |
| CA-GRP-02 | UX-03 | Creación vacía, nombre reservado, revisión y confirmación |
| CA-GRP-03 | UX-04 | Renombrado, baja restringida, historia y conflictos |
| CA-GRP-04 | UX-05 | Obligatorios fijos, impacto, compatibilidad y autoescalamiento |
| CA-GRP-05 | UX-06 | Un solo rol vigente, sustitución explícita, cuentas privilegiadas y preservación histórica |
| CA-GRP-06 | UX-07 | Herencia del único rol, incidencia de multiplicidad y separación de habilitación clínica |
| CA-GRP-T | UX-01 a UX-07 | Autorización servidor, integridad, revocación y protección clínica |

## 3. Criterios de aceptación visual y funcional de la Etapa 3

- **Accesibilidad:** foco visible y secuencial, navegación completa por teclado, etiquetas asociadas, errores identificables y mensajes que no dependen exclusivamente del color.
- **Responsive:** listado y permisos accesibles en móvil sin perder acciones, restricciones ni fuentes; los bloques pueden apilarse, sin truncar información esencial.
- **Confirmación:** toda acción sensible presenta una revisión basada en datos de servidor y una confirmación real; SweetAlert2 es mejora progresiva, no el único control.
- **Mensajes fieles:** estados sin roles personalizados, sin permisos delegables y sin cambios efectivos no equivalen a fallos. No simular capacidades del catálogo.
- **Seguridad de exposición:** ninguna pantalla o filtro permite inferir cuentas privilegiadas ajenas fuera del ámbito autorizado del actor. Los errores de validación no exponen datos confidenciales.
- **Integridad:** una pantalla abierta no conserva privilegios; las propuestas se revalidan al confirmar; una respuesta de error no anuncia éxito ni modificación parcial.
- **Separación clínica:** la consulta de permisos no presenta el estado de autorización sobre un paciente concreto sin evaluar su turno/relación asistencial real.

## 4. Riesgos UX por validar en aceptación

| Riesgo | Control de UX | Prueba futura recomendada |
|---|---|---|
| Exposición de cuentas privilegiadas | DT-01 en búsqueda/detalle/beneficiarios | Administrador intenta abrir una URL directa de otra cuenta administrativa |
| Nombre histórico reutilizado | DT-02 en formularios | Intento de alta con nombre previo de rol renombrado y variantes Unicode |
| Cambios colectivos incomprendidos | Revisión de altas, bajas e impacto | Selección de permisos sobre rol con varios miembros |
| Sustitución involuntaria o asignación múltiple | Revisión de rol anterior/nuevo y selector único | Editar datos sin solicitar cambio conserva el rol; enviar varios IDs se rechaza |
| Personalizado sin entrada al sistema o capacidades reales | Mensajes fieles y navegación según permisos implementados | Cuenta sintética con un personalizado como único rol, sin usar un segundo canónico para acceder |
| Estado provisional confundido con final | Indicador de procedencia directa/heredada | Consulta antes y después de AT-10 |
| Revocación con pantalla abierta | Mensaje de propuesta obsoleta | Pérdida de autorización después de preparar y antes de confirmar |

## 5. Cierre documental

Este documento sustituye las secciones UX del informe inicial como referencia consolidada para la futura implementación y aplica la enmienda funcional DT-03 de rol único. El usuario aprobó esa cardinalidad; el resto del diseño conserva su estado y requiere la revisión que corresponda antes de cada bloque. La revisión del 30/11/2026 modifica documentación, sin cambios de código, pruebas ejecutadas ni operaciones sobre bases de datos.

**Implementación posterior solicitada por el usuario:** la sección 8 del diseño técnico versión 1.2 actualiza ese cierre documental. Se prepararon los recorridos de consulta, creación, renombrado, baja, configuración y cambio de rol, y consulta de permisos efectivos. El selector es único y la edición de datos personales conserva el rol. La configuración presenta los dos permisos reales de Catálogos, las diferencias y los usuarios visibles afectados. Los personalizados tienen un dashboard propio; la navegación y las acciones respetan sus permisos. Esta implementación no equivale a revisión visual en navegador ni a activación sobre la base de desarrollo.

