# PLA-129 — Normalización 5FN de Perfil Institucional ITNN y Actores, Concordancia de Usuarios Sandbox, Imparcialidad en Landing Home y Rediseño de Login Oficial

## 1. Contexto
Durante la revisión del sistema se detectaron 4 oportunidades de mejora arquitectónica y visual:
1. **Desconexión de identidad y datos en Sandbox (`/simulador`)**: Las tarjetas del Simulador mostraban nombres distintos a los almacenados en `personas` (`sp_sanear_cuentas_demo`), y al cambiar entre alumnos demo (`DEMO010101HNNSAL01`, `DEMO010101HNNSAL02`, `DEMO010101HNNSAL03`) la sesión arrastraba `session('jwt_token')` y `session('folio_examen_activo')` de Juan Carlos Hernández Salazar.
2. **Modo oscuro e imparcialidad en Landing Home (`/`)**: El layout público (`components/layouts/app.blade.php`) activaba `.dark` si el navegador o `localStorage` tenía modo oscuro, y la sección `#oferta-educativa` promocionaba las ingenierías del ITNN enlazando a la convocatoria, restando neutralidad al certamen.
3. **Normalización 5FN de `perfil_institucional_itnn`**: La tabla `perfil_institucional_itnn` duplicaba los atributos del director (`director_nombre`, `curp_director`, `director_cargo`, `director_correo`, `director_fecha_inicio`, `director_fecha_fin`, `director_ruta_fotografia`, `firma_director`, `cve_estatus_cargo`) que ya pertenecen a `historial_directores_itnn` y `cat_estatus_cargo_director`, además de repetir columnas de gobernanza (`curp_creador`, `curp_actualizador`, `curp_aprobador`, `fecha_aprobacion`).
4. **Diseño visual del Login Home (`/login`)**: Se requería integrar el lienzo oficial `docs/teki/fondo_login_home.webp` adaptando el formulario al espacio en blanco derecho, mostrar los logotipos oficiales en el header del formulario y enlazar "Volver al Portal Oficial" hacia el Landing Home usando el icono `docs/teki/iguana.png`.

---

## 2. Solución Implementada
1. **Base de Datos y Normalización 5FN ([000128](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_17_000128_normalizacion_5fn_perfil_actores_y_concordancia_sandbox_pla129.php))**:
   - Creación del catálogo `cat_roles_actor_institucional` (`CREADOR`, `ACTUALIZADOR`, `APROBADOR`, `REVISOR`) y la tabla N:N `perfil_institucional_actores` (`(clave_plantel, cve_rol_actor)` PK).
   - Migración de datos vigentes hacia `historial_directores_itnn` y `perfil_institucional_actores`, actualización de los triggers `trg_perfil_itnn_after_update` y `trg_perfil_itnn_after_delete`, y eliminación física (`DROP COLUMN`) de las 13 columnas redundantes de `perfil_institucional_itnn`.
   - Recreación de las vistas `vw_perfil_institucional_actores`, `vw_historial_directores_itnn`, `vw_perfil_institucional_completo`, `vw_perfil_institucional_publico` e `institution_profiles`, y de los procedimientos `sp_guardar_perfil_institucional`, `sp_upsert_institution_profile`, `sp_registrar_director_itnn_historico` y `sp_actualizar_firma_director`.
2. **Concordancia y Aislamiento de Sesión en Sandbox**:
   - Limpieza explícita de `jwt_token`, `jwt_token_curp` y `folio_examen_activo` en [web.php](file:///c:/xampp/htdocs/retoiguana/api/routes/web.php) y regeneración automática por CURP en [dashboard.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/layouts/dashboard.blade.php).
   - Validación estricta `->where('curp_alumno', $curpActual)` en [PreferenciaUsuarioController.php](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PreferenciaUsuarioController.php) y [seccion_aplicacion_fase1.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_aplicacion_fase1.blade.php).
   - Sincronización dinámica de tarjetas en [simulador_selector.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/paginas/simulador_selector.blade.php) y `sp_sanear_cuentas_demo()`.
3. **Modo Claro e Imparcialidad en Landing Home**:
   - Forzado de modo claro institucional en [app.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php).
   - Reemplazo de la sección de promoción de carreras en [inicio.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php) por la sección neutral **"Áreas de Evaluación y Exploración Vocacional Universal"**.
4. **Rediseño de Login Home**:
   - Publicación de `api/public/images/teki/fondo_login_home.webp` y `api/public/images/teki/iguana.png`.
   - Adaptación de [login_plataforma.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/auth/login_plataforma.blade.php) al espacio en blanco derecho de `fondo_login_home.webp`, con header de logotipos oficiales (`TecNM`, `ITNN`, `Reto Iguana`) y botón "Volver al Portal Oficial" con el icono `iguana.png`.
