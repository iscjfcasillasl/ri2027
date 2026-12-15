# PLA-124 — Remediación Integral: Jerarquía ITNN, Gobernanza RBAC, Paginación Estricta, Convocatorias, Perfil Consolidado y Wizard de Reactivos

- **Fecha:** 2026-11-13
- **Estado:** Completado y Verificado (`570 passed`, `8,369 assertions`, `exit code 0`)
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`

## 1. Contexto y Objetivo
Resolver las fallas estructurales y operativas detectadas en administración de usuarios ITNN/EMS, desempeño SPA, tabla/paginación, gestión de convocatorias, consolidación de perfil institucional y captura enriquecida de reactivos, manteniendo el cumplimiento estricto de `AGENTS.md` (SP-Only, cero autoincrementales, cero `ENUM`, cero JSON relacional y cero datos ficticios).

## 2. Entregables Implementados
1. **Migración BD SP-Only (`api/database/migrations/2026_11_13_000118_remediacion_itnn_rbac_jerarquia_convocatorias_pla124.php` + `CuentasCanonicasItnnSeeder.php`):**
   - Visibilidad y adscripción de la sede central `18DIT0005W` en `vw_rbac_usuario_planteles`, `vw_usuarios_seguridad_principal` y `vw_planteles_busqueda_completa`.
   - Aprovisionamiento completo de los 15 usuarios canónicos del ITNN más el Super Admin `retoiguana@nortenayarit.tecnm.mx` (`ITNN000101HNNSAD00`), desvinculando dicho correo del alumno `ABCE281222HTNSML00`.
   - Permiso granular `rbac.editar_mismo_nivel` en `cat_permisos` y procedimientos `sp_rbac_actualizar_usuario`, `sp_rbac_alternar_estado_usuario`, `sp_rbac_sincronizar_ejes_usuario`, `sp_rbac_actualizar_rol`, `sp_rbac_guardar_permiso_catalogo` y `sp_actualizar_convocatoria`.
2. **Backend y Gobernanza RBAC (`User.php`, `RbacAutorizacionService.php`, `RbacGestionController.php`, `FasesYDictamenesController.php`, `PerfilInstitucionalController.php`, `PreferenciaUsuarioController.php`, `ResultadosInstitucionalesService.php`, `CacheInstitucionalService.php`, `BancoReactivosController.php`):**
   - Bloqueo jerárquico estricto contra alteración de superiores o pares sin permiso `rbac.editar_mismo_nivel`; alcance de `DIR_EMS` acotado a su plantel y ejes propios.
   - Búsqueda asíncrona acotada de planteles y usuarios (`LIMIT` controlado), eliminación de `window.alert`/`confirm` legacy y adición de `CacheInstitucionalService::NS_CATALOGOS`.
   - CRUD completo de convocatorias y actualización de fase/convocatoria activa.
3. **Frontend SPA, Paginación Estricta, Perfil Consolidado y Wizard de Reactivos:**
   - Componente unificado `partials/ri-datagrid-footer.blade.php` + `public/js/core/ri-datagrid.js` (`10/25/50/100`, default `10`) sin scroll vertical en tablas ni IDs duplicados.
   - Purga de datos ficticios en vistas y servicios; matriz de roles y permisos en filas (`seccion_tipos_usuario.blade.php`).
   - Eliminación de simulador redundante en `perfil_institucional/formulario.blade.php`, consolidando firmas digitales y plantillas oficiales.
   - Wizard de 2 pasos en `#modalEdicionReactivo` (`seccion_banco_reactivos.blade.php` + `banco-reactivos.js`) con editor enriquecido tanto en pregunta como en cada opción de respuesta.

## 3. Verificación
- `php artisan test`: **570 passed (8,369 assertions)**, **0 failed**, **0 skipped**, incluyendo `Pla124RemediacionEstructuralTest` y `AccesoDatosSpOnlyTest`.
- GitNexus indexado: **38,631 nodos | 102,007 aristas | 672 clusters | 712 flujos**.
