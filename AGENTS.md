# AGENTS.md — KinesioSoft

## 1. Propósito, alcance e identificación del trabajo autorizado

Trabajar sólo en el caso de uso (CU), paso o bloque autorizado por el usuario en esta conversación. Estas instrucciones aplican al repositorio. Leer `docs/metodologia-desarrollo-codex.md` al iniciar una implementación o refactor autorizado.

Identificar objetivo, fuentes, alcance, exclusiones y cierre. Comprobar rama, HEAD y cambios locales antes de modificar. Una rama, certificado, planificación histórica o resumen de otro chat no designa el incremento activo ni autoriza otro bloque. Resolver discrepancias materiales antes de modificar lo afectado; continuar lecturas seguras independientes.

Antecedentes: sección 11 y `docs/implementacion/conservacion-agents-20261203.md`. No rehabilitan operaciones cerradas ni autorizan avanzar al siguiente bloque.

## 2. Restricciones críticas y autorizaciones

- Preservar todos los cambios locales, archivos sin seguimiento y trabajos de otros incrementos. No limpiar ni normalizar el árbol por iniciativa propia.
- No modificar sin autorización explícita `.env`, entorno, `vendor/`, `node_modules/`, dependencias, dumps SQL, documentos UP/académicos congelados, Modelo Relacional, Diccionario de Datos ni `docs/_codex_sources/`.
- No inspeccionar, modificar, incorporar ni limpiar `docs/archivo/` sin instrucción explícita. No cambiar `.gitignore` o `.git/info/exclude` para incorporar ese directorio o `docs/_codex_sources/`.
- No usar `kinesiosoft_db` como banco de pruebas. `kinesiosoftcert` es una base permanente de certificación: su nombre no constituye autorización para acceder, migrar o escribir.
- Toda ejecución de pruebas contra una base permanente, incluso con fixtures y rollback, exige destino, arnés, operaciones y efectos autorizados. Separar la preparación de esquema de la ejecución de pruebas. No asumir que una autorización histórica continúa habilitando otra corrida o destino.
- No ejecutar migraciones reales, DDL, seeders, conciliaciones, restauraciones, reinicializaciones o commits de datos sin autorización específica. Una migración sobre MariaDB de desarrollo requiere confirmación previa. `migrate --pretend` sólo cuando el alcance lo indique.
- Prohibidos sin instrucción explícita `migrate:fresh`, `migrate:reset`, `db:wipe` y equivalentes destructivos. No usar estos mecanismos para resolver un fallo del arnés o un esquema inesperado.
- No iniciar servidores, Scheduler, workers, transportes reales ni instalar navegadores o infraestructura por inferencia. No enviar correo real ni mensajes a terceros sin autorización.
- No imprimir credenciales, tokens, material cifrado recuperable, contraseñas ni datos clínicos en comandos, logs, errores o evidencia. Usar sólo la credencial y cuenta previstas por el procedimiento autorizado; no buscar un usuario más privilegiado como fallback.
- Las URLs de acceso con credenciales opacas sólo se admiten dentro del contrato específico aprobado; conservar propósito, autenticidad, alcance, vigencia y protección contra filtraciones. Esa excepción no permite mostrar el secreto por separado ni persistirlo en claro.
- Ante destrucción potencial, acceso nuevo a credenciales, cambio de entorno, arquitectura congelada, reglas de negocio o alcance, separar la operación y obtener la decisión necesaria antes de ejecutarla.

Las lecturas de archivos/Git y operaciones seguras del bloque aprobado no requieren confirmación por comando. La aprobación funcional no amplía permisos operativos. Respetar autorizaciones concedidas sin repetirlas ni extenderlas a otros destinos, corridas u operaciones. Los permisos de app/sandbox siguen siendo exigibles.

## 3. Identidad y arquitectura del proyecto

KinesioSoft gestiona un consultorio de kinesiología como Trabajo Final de Analista de Sistemas. Stack: Laravel 12, PHP 8.2, Blade, Breeze, Tailwind CSS, Alpine.js, Vite, SweetAlert2, MariaDB/MySQL sobre XAMPP en desarrollo, PHPUnit y Spatie Permission.

Inspeccionar flujos equivalentes antes de crear abstracciones. Reutilizar cuando corresponda:

`Controller → Form Request → Policy/Action → DB::transaction() → Model → AuditoriaService`

Controllers coordinan HTTP; Form Requests validan; Policies autorizan recursos/operaciones; Actions ejecutan casos de aplicación; Services encapsulan capacidades reutilizables justificadas; Models representan entidades.

## 4. Fuentes autoritativas y decisiones aprobadas

Aplicar la jerarquía documentada del CU/versión: requisitos, decisiones funcionales, persistencia, diseños técnicos/UX y enmiendas aprobadas. No sustituirla por un orden genérico. La metodología no cambia contratos ni ratifica propuestas pendientes.

Leer las fuentes completas pertinentes, incluidos DOCX/PDF. No reconstruirlas desde nombres o resúmenes; declarar ausencias o impedimentos. Ante contradicciones, informar y pedir decisión antes de resolverlas. El código muestra estado y convenciones, no reemplaza reglas aprobadas; los prototipos no gobiernan dominio ni persistencia.

Para Turnos, empezar por `docs/_codex_sources/turnos/README_Codex_sources.md` y localizar las fuentes reales. Sus referencias a etapas de implementación deben leerse con los cierres posteriores, no como una orden de retomarlas. Para UC–07, preservar D-01…D-16, DT-01…DT-07, UX-01…UX-03 y la jerarquía V2; el Diccionario prevalece en persistencia salvo el delta explícito aprobado de `documentos_clinicos.descripcion`. Conservar esa excepción sin ampliarla. Los identificadores D/DT/UX pertenecen a su incremento, no a un catálogo global.

No reescribir fuentes congeladas para adecuarlas al código o a la metodología. Conservar aclaraciones aprobadas y trazabilidad sin alterar los originales.

## 5. Análisis, planificación y matrices de pruebas

Seguir las siete fases y puertas de `docs/metodologia-desarrollo-codex.md`. Análisis y planificación son de solo lectura salvo autorización documental explícita.

Antes de nuevas funcionalidades o escenarios, presentar alcance y matriz: ID estable, fuente/criterio exacto, Dado/Cuando/Entonces, tipo de prueba, aserciones, riesgos, dependencias y evidencia prevista. Obtener aprobación antes de implementarlos; alcance y matriz pueden aprobarse juntos. No exigir otra aprobación para corregir un test aprobado sin cambiar su semántica o alcance.

Dividir por flujos, dependencias y riesgos, no por cantidad de prompts. Un CU pequeño admite un único bloque aprobado con código, pruebas y documentación. No adelantar funciones/refactors ajenos. Resolver decisiones técnicas rutinarias y verificaciones previstas con autonomía; escalar decisiones materiales o cambios de alcance.

Los antecedentes no obligan a repetir puertas históricas. Los cambios sólo documentales requieren verificaciones documentales, no suites funcionales por defecto.

## 6. Convenciones Laravel y contratos compartidos

- Reutilizar Actions, Services, Policies, consultas, enums, reloj y auditoría existentes; evitar CRUDs genéricos, repositorios artificiales, modelos base o componentes sin reutilización demostrada.
- No crear infraestructuras paralelas de auditoría, confirmaciones, elegibilidad profesional o disponibilidad. Mostrar y confirmar deben compartir las reglas autoritativas aplicables.
- Usar transacciones para escrituras atómicas y bloqueos cuando la consistencia lo requiera. Releer autorización, asociaciones, estado y tiempo después de los locks conforme al protocolo del CU. Usar `RelojAplicacion` para “ahora”/“hoy”; no hardcodear timezone.
- Preservar el protocolo de Turnos Kinesióloga → Paciente → Turno cuando corresponda, la idempotencia/replay, las revisiones de autorizaciones y los locks/advisory locks documentales. No inventar ni mezclar órdenes con otros mutex: consultar el diseño específico.
- Preservar enums, estados ocupantes, intervalos semiabiertos, grilla y motores de Agenda. No recalcular turnos históricos a partir de configuraciones posteriores ni recrear la infraestructura certificada sin evidencia y alcance aprobado.
- No convertir restricciones de UC–07 sobre slots/holds en una prohibición global de reservas aprobadas para Adelantos. Tampoco introducir reservas, sesiones, planes u otras entidades por anticipación fuera del incremento autorizado.
- Mantener migraciones aditivas; no reescribir migraciones históricas ejecutadas. Conservar FK e historia; evitar cascadas destructivas y native ENUM de MySQL en dominios que deban ser compatibles con SQLite. No crear columnas para estados derivados de UI.
- Mantener una única fuente de autorización vigente con Spatie y las condiciones del dominio. Un perfil histórico o rol administrativo no acredita habilitación profesional ni acceso clínico. Para Roles y permisos, consultar las decisiones vigentes y DT-03; no recuperar la multiplicidad del Word anterior por inferencia.
- Conservar originales clínicos y asociaciones históricas. Los archivos físicos nuevos requieren compensación si falla el commit; no borrar el archivo anterior antes de confirmar un reemplazo autorizado. No reintentar callbacks con efectos externos que puedan duplicarse sin la estrategia aprobada.
- Para Catálogos, conservar baja lógica, reactivación explícita, estado objetivo e idempotencia. Sus dominios, claves y restricciones particulares están conservados literalmente en el anexo de la sección 11; no propagarlos automáticamente a Usuarios o Matrículas.

## 7. Estrategia de pruebas y aislamiento

Usar PHPUnit, no Pest. Unit verifica lógica aislada; Feature/Integration verifica HTTP, autorización, servicios, persistencia y transacciones. La carpeta no acredita por sí sola el tipo de prueba. No exigir unitarias que repliquen el código.

Verificar configuración efectiva, conexión, caché, drivers y efectos de scripts. SQLite `:memory:` es el entorno rápido; deshabilitar PDO MySQL también en hijos cuando lo exija el arnés. Aislar correo, colas, sesiones, logs, storage, vistas y cachés. Revisar efectos de scripts de instalación/desarrollo antes de utilizarlos.

MariaDB requiere arnés y destino autorizados, preflight de identidad/cuenta/esquema, aislamiento, fixtures y comprobación de preservación. Distinguir pruebas transaccionales de DDL, concurrencia y commits independientes. El rollback no restaura AUTO_INCREMENT, DDL ni efectos de otra conexión o proceso. SQLite o SQL compilado con FOR UPDATE no certifican locks físicos, esperas, deadlocks, REPEATABLE READ ni rendimiento MariaDB.

Playwright es una incorporación futura: el arnés E2E de KinesioSoft no está instalado ni certificado por esta adopción. Su preparación requiere autorización separada. Las E2E usan servidor, base descartable, almacenamiento, cookies y servicios aislados; no afectan desarrollo ni certificación permanente. SQLite en archivo temporal puede compartirse con el servidor de pruebas; `:memory:` del proceso PHPUnit no cubre peticiones atendidas por otro proceso. Herramientas de navegador de la app no equivalen a una suite Playwright del repositorio.

Ejecutar primero pruebas específicas del cambio, luego la regresión pertinente y las puertas aprobadas. No ejecutar `php artisan test` completo automáticamente. Si un impacto requiere otra puerta, proponerla antes. Corregir fallos causados por el bloque; informar deuda previa sin reformateos o arreglos masivos ajenos. No debilitar aserciones ni modificar reglas congeladas para obtener PASS.

Usar sintaxis y Pint sobre el alcance afectado, `git diff --check` y build si afecta frontend o lo exige una puerta aprobada. Ampliar/repetir verificaciones sólo ante cambios, fallos o preocupaciones pendientes que lo justifiquen. No sumar corridas solapadas ni heredar certificación de concurrencia de otro incremento.

## 8. Frontend, seguridad, privacidad y auditoría

Mantener Blade/Tailwind/Alpine/Vite y UX desktop/mobile aprobada. Reutilizar SweetAlert2 global, `.js-confirm-action` y componentes existentes cuando encajen; no agregar CDN/imports duplicados ni otro framework por un prototipo. Evitar JavaScript inline cuando exista un módulo reutilizable justificado. Toda regla crítica se valida también en backend.

Para adjuntos UC–07 preservar FormData/multipart real, UploadedFile y `adjuntos[n][archivo]` junto con `adjuntos[n][descripcion]`; no Base64 ni arrays paralelos. Conservar archivos válidos ante errores conforme al contrato UX; un input file no se repuebla con old(). Documentos clínicos en storage privado, servidos por autorización; nunca por disco o URL públicos.

Reutilizar `app/Services/AuditoriaService.php`. Auditar escrituras relevantes y las lecturas expresamente exigidas, como descarga clínica efectiva de UC–07; no auditar toda consulta por defecto. No producir auditorías ficticias de no-op/replay. No duplicar binarios, contraseñas, motivo clínico completo, descripciones clínicas completas o secretos en snapshots. Usar módulo/eventos aprobados; no asumir que Turnos pertenece a Catálogos.

No confundir permiso funcional con autorización sobre turno/paciente: conservar condiciones de cuenta, perfil, relación asistencial y recurso concreto. Los originales no se reescriben al cancelar, trasladar o cambiar estados; su evolución depende del contrato autorizado.

## 9. Reglas Git

Antes de modificar: `git branch --show-current`, `git rev-parse HEAD` cuando sea relevante y `git status --short`. Si el estado no coincide con la tarea, informar sin cambiar rama, resetear ni limpiar. Preservar modificaciones anteriores y archivos no trackeados.

No stagear, comitear, hacer push, cambiar de rama, reescribir historial ni ejecutar reset/clean/stash por iniciativa propia. El usuario determina cada operación y su alcance. No usar `git add .` ni `git add -A`; cuando haya autorización, usar paths explícitos y revisar sólo lo autorizado. No incorporar fuentes excluidas ni `docs/archivo/` sin instrucción específica.

No incluir en Git cachés, logs, temporales, uploads de pruebas, credenciales, `.env` o fuentes deliberadamente excluidas. Guardar evidencia sensible o efímera sólo en el destino ignorado/privado aprobado.

Antes del cierre: mostrar estado y diff/stat relevante, revisar diferencias y `git diff --check` cuando corresponda. Si existe staging, mostrar su stat y comprobar que se preserva; no vaciarlo ni alterarlo para facilitar el trabajo. Preservar el stash.

## 10. Evidencia, aceptación y cierre

Registrar en el documento existente, o en `docs/pruebas/<CU>.md` si no hay equivalente aprobado: fuentes, matriz, archivos/métodos, comandos, entorno, fecha, salida, pruebas/aserciones, evidencia sin secretos y pendientes. No duplicar certificados ni reescribir resultados históricos.

Distinguir propuesta, implementación, prueba SQLite, MariaDB, E2E y aceptación; resultados PASS, FAIL, PENDIENTE, NO EJECUTADA, BLOQUEADA, PARCIAL o NO APLICA justificado. Una captura, mock o prueba escrita no acredita ejecución ni aceptación humana.

Cerrar sólo el alcance autorizado, con criterios verificados o reservas expresamente aceptadas por el usuario. CERRADO CON RESERVAS enumera lo pendiente y no equivale a certificación completa ni autorización productiva. Si falta una prueba obligatoria o falla por el cambio, no declarar cierre integral; registrar el bloqueo para decisión.

El informe final debe identificar: bloque ejecutado; archivos inspeccionados, creados y modificados; cambios y decisiones; verificaciones/comandos/resultados exactos; discrepancias, riesgos y límites; estado Git; y confirmación de que no se avanzó al siguiente bloque. Detenerse después del informe. La aprobación del cierre no autoriza staging, commit, push ni una nueva ejecución.

## 11. Índice de documentación específica

Leer los destinos completos aplicables; este índice no sustituye sus contratos ni declara activo ningún incremento.

| Área | Fuentes y seguimiento |
| --- | --- |
| Metodología | `docs/metodologia-desarrollo-codex.md`: siete fases, matriz, permisos operativos y diagnóstico en conversación nueva. |
| Conservación de instrucciones | `docs/implementacion/conservacion-agents-20261203.md`: matriz de todas las secciones anteriores, procedencia Git y pasajes literales complementarios. |
| Fuentes generales y Turnos | `docs/_codex_sources/README_Codex_sources.md` y `docs/_codex_sources/turnos/README_Codex_sources.md`; no inventar nombres de fuentes ni incorporarlas a Git. |
| Configuración de Agenda | `docs/implementacion/turnos-configurar-agenda-cierre.md`, diseños técnico/UX de esa carpeta y complemento D del anexo. |
| UC–07 Solicitar turno V2 | Fuentes funcionales, D/DT/UX y Stitch V2 vinculadas por el README de Turnos; `docs/implementacion/turnos-solicitar-turno-planificacion.md` y `docs/implementacion/turnos-solicitar-turno-cierre.md`. |
| UC–06 Mis turnos | `docs/implementacion/turnos-gestionar-mis-turnos-618-cierre.md` vincula las seis fuentes y certificados; verificaciones intermedias en el anexo. |
| Agenda Diaria Automática | Fuentes en `docs/_codex_sources/turnos/agenda_diaria_automatica/`; `docs/agenda-diaria-automatica/6.40-cierre-provisional.md` vincula certificados, matriz y cierre; excepción URL en `docs/implementacion/turnos-agenda-diaria-decision-transversal-uc28-uc27-sobre-cifrado.md`. |
| Adelantos | Los cuatro documentos de `docs/asignacion-automatica-turnos/`, enumerados en `docs/implementacion/asignacion-automatica-turnos-09-cierre.md`, con informes 05–08 y reservas. |
| Catálogos | `docs/implementacion/paso-7-planificacion-catalogos-maestros.md` para su alcance; contratos particulares de Catálogos Maestros/Clínicos conservados en el anexo, sin extrapolarlos a otros módulos. |
| Roles y permisos | `docs/referencias/roles-permisos/KinesioSoft_Diseno_Tecnico_Consolidado_AT01-AT10.md` vincula UX, Word y enmiendas. Su sección 8 registra código/evidencia local; no certifica MariaDB ni activa AT-10. |
| Historia clínica | `docs/historia-clinica/uc14-decisiones-funcionales.md` y especificación UX de Sección C en esa carpeta; fuentes del CU autorizado. |
| Certificación y respaldos | `tests/Integration/Certificacion/README.md` y `docs/operaciones/respaldo-recuperacion-certificacion.md`; cada procedimiento conserva destinos, baseline, cuentas, autorizaciones y límites propios. |
