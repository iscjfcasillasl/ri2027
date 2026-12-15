# Plan de Acción - PLA-049
# Wizard Ancho de Inscripción de Plantel, Ubicación Postal, Director por CURP y Correo de Activación

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-049`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-046`](../v46_planteles_participantes_convocatoria/plan_de_accion.md) / [`PLA-047`](../v47_simplificacion_visual_dashboard/plan_de_accion.md)

---

## 1. Contexto

El usuario pidió rediseñar el modal de inscripción de planteles participantes: un modal **ancho**, con **wizard/tab nav**, ubicación por **catálogo postal reutilizando el componente existente** (todos los planteles ya traen CP e id de asentamiento), director seleccionable de una **lista de personas por CURP** o alta de persona nueva con **correo obligatorio y envío de correo de activación**, además de **bordes rectos** y **menos paneles**.

## 2. Objetivo

Convertir la inscripción de plantel en un asistente guiado y ancho que capture/actualice ubicación, contacto, director y envíe la activación, con una estética sobria sin curvas pronunciadas.

## 3. Metas

1. Modal `7xl` con wizard de 5 pasos y navegación por pestañas.
2. Ubicación precargada del padrón y actualizable con `CatalogoPostalService`.
3. Director existente por búsqueda o alta de persona nueva; correo obligatorio.
4. Envío de correo de activación/confirmación con el enlace de cuenta.
5. Diseño con bordes rectos y sin paneles anidados.
6. Pruebas de servicio, correo y wizard.

## 4. Alcance

- `PlantelesParticipantesRelationManager` (wizard y acción).
- `InscripcionPlantelConvocatoriaService::actualizarUbicacionPlantel()`.
- `App\Mail\ActivacionDirectorPlantelMailable` + vista `emails.activacion_director_plantel`.
- Tokens de radios (`tokens.css`) y overrides rectos de Filament (`theme-styles.blade.php`).
- Pruebas de servicio, mailable y UI.

## 5. Fuera de alcance

Rediseño de todos los formularios del panel, migración de catálogos postales y automatización de correo en cola con reintentos.

## 6. Reglas aplicables

PLA-041 (tokens), PLA-046 (participación por convocatoria), correo Bcrypt/token, sin exponer contraseñas en UI, datos de ubicación desde el catálogo oficial, sin borrar históricos.

## 7. Entregables

1. Wizard **Plantel → Ubicación → Contacto y logotipo → Director → Confirmar**, modal `7xl`.
2. Búsqueda postal/localidad con `CatalogoPostalService` y actualización transaccional de `planteles_medio_superior` + `planteles_configuracion`.
3. Director por selección de `personas` (CURP/nombre/correo) o alta con correo obligatorio.
4. `ActivacionDirectorPlantelMailable` con enlace de activación (cuenta nueva) o confirmación (cuenta existente).
5. Radios institucionales reducidos a 2–10 px y formularios Filament rectos.
6. Pruebas nuevas de ubicación, correo y wizard.

## 8. Implementación

- **Wizard**: `Action::steps([...])` con `->modalWidth('7xl')`; el paso 1 carga el CCT del padrón y precarga CP, asentamiento y contactos; el paso 2 busca asentamientos por CP/localidad y resuelve ciudad/municipio/estado; el paso 5 muestra un resumen sin paneles adicionales. Las descripciones largas de los pasos se ocultaron en la navegación para que los 5 pasos quepan en una sola fila.
- **RelationManager no diferido**: se desactivó `$isLazy` para que la tabla y el botón «Inscribir plantel» se rendericen desde el primer load (antes el placeholder «Cargando…» impedía ver/usar las acciones), y el modal se elevó por encima del sidebar (`z-index`) para que el ancho `7xl` no se recorte contra el menú lateral.
- **Editar datos**: el modal pasó a `6xl` con buscador postal, CP/asentamiento, calle, teléfonos, correo, sitio, logo y observaciones; guarda configuración y, si cambia CP/asentamiento, llama a `actualizarUbicacionPlantel()`.
- **Director**: Select searchable de `personas` (máx. 20) que autocompleta datos; alta si no existe; correo obligatorio en ambos casos; fecha de inicio y oficio. En el wizard el director es obligatorio (el toggle se reemplazó por un campo oculto `true`), de modo que la inscripción siempre genera el correo de activación/confirmación.
- **Persistencia**: `inscribir()` crea/actualiza participación y director; si cambió CP/asentamiento se llama `actualizarUbicacionPlantel()`, que valida contra el catálogo postal y sincroniza la configuración.
- **Correo**: `Mail::to($correo)->send(ActivacionDirectorPlantelMailable)` dentro de `try/catch`, con enlace de respaldo en la notificación. La mailable incluye plantel, CCT, convocatoria, CURP y enlace de activación.
- **Estética**: tokens `--radius-*` reducidos (2–10 px; card/button/input 4/3/3 px) y overrides Filament para modales, inputs, botones, tablas, badges y wizard.

## 9. Pruebas

- `ActivacionDirectorPlantelMailTest`: 2 pruebas (con enlace y sin enlace).
- `PlantelesParticipantesConvocatoriaTest`: nueva prueba de `actualizarUbicacionPlantel` contra el catálogo postal.
- `PlantelesParticipantesAdminTest`: 8 pruebas, incluye wizard de 5 pasos, modal `7xl`, flujo e2e de inscripción + director `DIR_PLANT` + correo.
- **Suite completa: 277 passed / 0 failed / 0 skipped (2,744 aserciones).**
- Verificación visual: `docs/capturas/planteles-wizard-2027.png` (modal ancho 1280 px, 5 pasos, borde 4 px, acciones visibles con la tabla vacía).

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| El director es obligatorio en la UI de inscripción | El servicio sigue aceptando `null` para integraciones; el wizard exige seleccionar/registrar uno y capturar correo. |
| Fallo de SMTP/cola | La inscripción ya quedó; se registra `report()` y se muestra el enlace de activación como respaldo. |
| Persona existente con correo distinto | El correo capturado se valida contra `cuentas_acceso` y el servicio evita duplicados. |
| Cambio de radios global | Se actualizaron las pruebas de tokens; revisar visualmente pantallas heredadas. |

## 11. Siguiente paso

1. Probar el wizard en el panel Admin (inscribir un plantel con director nuevo y con director existente).
2. Extender el buscador postal al formulario de "Editar datos" de `PlantelConfiguracionResource` (el del RelationManager ya lo tiene).
