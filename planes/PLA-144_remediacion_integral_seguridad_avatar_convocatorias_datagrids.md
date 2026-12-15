# Plan de Acción PLA-144 — Auditoría Integral de Seguridad, Contraseñas Canónicas, Avatar Google, Perfil Super-Admin, Convocatorias Reactivas y Nav-Tabs con Paginación Obligatoria

**ID del Plan:** PLA-144  
**Versión:** 1.0  
**Fecha:** 2026-11-20  
**Estado:** Implementado y Verificado  
**Agentes Responsables:** `orquestador`, `idea-to-prompt`, `seguridad`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `harness-loop`.

---

## 1. Contexto
Tras la solicitud de evaluación estratégica Bootstrap vs Tailwind, habilitación de contraseñas de prueba para usuarios canónicos del ITNN, corrección de avatar roto y edición de perfil de Super-Admin, mejora del flujo de selección/edición de convocatorias, separación ergonómica de tablas en Reactivos Críticos con paginación obligatoria y una auditoría de seguridad y errores sobre todo el sistema, se identificaron y corrigieron incidencias críticas de seguridad, fallos 500 en runtime y oportunidades de rendimiento/ergonomía.

---

## 2. Hallazgos Críticos Resueltos en PLA-144
1. **Dictamen Arquitectónico Bootstrap vs Tailwind:** Conservación de Tailwind CSS 4.3.5 + tokens institucionales (`tokens.css` / `theme-default.css`) por compatibilidad nativa con Filament 5.11 y Livewire 4.4, adoptando ergonomía de Nav-Tabs acopladas y DataGrids paginados.
2. **Contraseñas Canónicas ITNN (`Ret01gu@na2027` con Bcrypt):** SP `sp_asignar_contrasena_cuenta_canonica` + migración `000142` + comando `php artisan retoiguana:contrasenas-canonicas` para 17 cuentas directivas y departamentales sin tocar el perfil Super-Admin activo.
3. **Avatar Google Roto (Causa Raíz: Truncamiento a 512 chars):** Ampliación de `cuentas_acceso.avatar_url` a `VARCHAR(2048)`, descarga/caché local con nombre SHA-256 (sin exponer CURP en URLs públicas) en `LoginWebController::descargarAvatarGoogleLocal`, limpieza de URLs truncadas y fallback CSP-safe a monograma en `partials/user-avatar.blade.php` + `dashboard-shell.js`.
4. **Perfil Super-Admin (Causa Raíz: SyntaxError JS + cast int en `id_asentamiento`):** Corrección de cierre `});` faltante en `seccion_perfil.blade.php`, eliminación de `onsubmit` inline, corrección de clave natural string `id_asentamiento` en `PreferenciaUsuarioController.php` y habilitación de edición de género y fecha de nacimiento.
5. **Convocatorias Reactivas:** Selección directa desde tabla/selector abre automáticamente Tab 1 (`Parámetros y Logotipos`) con desplazamiento suave, más paginación obligatoria en Tab 3 (`Planteles Participantes`).
6. **Reactivos Críticos (Ergonomía Visual):** Desacoplamiento en 2 pestañas Nav-Tabs (`1. Reactivos Críticos` y `2. Mayor Tasa de Acierto`), paginación obligatoria `ri-datagrid` en ambos DataGrids, más paginación agregada a `seccion_horarios.blade.php` (Tab 2 Ejes), `seccion_reporte_pedagogico.blade.php` y `seccion_resultados.blade.php`.
7. **Errores Fatales 500 de Runtime:** Creación de `partials/heroicons/phone-arrow-up-right.blade.php`, eliminación de footer duplicado en `seccion_reprogramaciones_y_ventanas.blade.php`, SP `sp_resolver_reprogramacion_contingencia` para aprobar contingencias colectivas por plantel/eje, creación de las 3 vistas faltantes (`vw_usuarios_planteles_activos`, `vw_docentes_evaluadores_detalle`, `vw_resultados_alumnos_detalle`) y registro del alias `'examenes'` en `horarios-ejes.js`.
8. **Hardening de Seguridad Crítica:**
   - Eliminación de backdoor de contraseñas hardcodeadas en `LoginWebController.php`.
   - Endurecimiento MFA Google (`hash_equals`, sesión OAuth obligatoria en reenvío, código auxiliar restringido exclusivamente a `testing`, y `throttle` en MFA, recuperación de contraseña, consulta de folio y reinicio sandbox).
   - Protección anti-IDOR en `/evaluacion-vocacional/{folio}` (`middleware('auth')` + validación de CURP dueña), `MisionInstintoController` (`registrarEvento`, `registrarEventosLote`, `finalizarSesion`), `AdminController::ranking` (límite 200 y scope obligatorio) y `PreferenciaUsuarioController` (`reprogramaciones`/`ventanas` filtradas por plantel).
   - Bloqueo de subida `.svg` (XSS almacenado) en `BancoReactivosController::subirImagen`.
   - Mitigación DOM XSS en `evaluador.js` y `dashboard-shell.js` (`textContent`).
   - Creación de `SecurityHeadersMiddleware`, publicación de `config/cors.php` restringido y desactivación por defecto de `config/workspace.php`.
   - Memoización por petición HTTP en `AppServiceProvider::boot()` (`View::composer`).

---

## 3. Verificación
- Migración `2026_11_20_000142_remediacion_pla144_avatar_vistas_contrasenas_canonicas` aplicada.
- Assets compilados (`php artisan retoiguana:publicar-tema` y `npm.cmd run build`).
- Suite PHPUnit: `Pla144`, `Pla142Pla143`, `Pla141`, `Pla140`, `Pla138`, `AccesoDatosSpOnlyTest` 100% en verde.
