# Plan de Acción PLA-134: Optimización SSR del Dashboard, Wizard de Coordinadores (CURP y Traslados), Ventanas y Ejes Temáticos, Gobernanza Aislada de Convocatorias/Fases, Reportes Estratégicos con Oficio ITNN y Perfil Institucional

- **Fecha:** 2026-11-18
- **Estado:** Completado
- **Responsable:** `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `qa-tester` / `seguridad`

---

## 1. Contexto y Problemática Resuelta

1. **Parpadeo de tema oscuro→claro y paneles sin hidratar en el Dashboard Administrativo**: Al iniciar sesión, el script Anti-FOUC usaba valores obsoletos de `localStorage` (`system`), provocando un destello oscuro en usuarios con preferencia clara, mientras `dashboard-inicio.js` se ejecutaba antes de `dashboard-shell.js` apuntando a `/api/admin/*` sin sesión web. El menú de `convocatorias` arrojaba HTTP 404 al validarse contra `vw_cat_modulos_activos` antes de normalizar alias.
2. **Designación de Coordinadores sin verificación previa por CURP ni filtro de convocatoria**: El modal no limitaba los planteles a los inscritos en la convocatoria vigente, permitía capturar identidades duplicadas sin bloquear cambios en personas existentes ni guiaba el traslado con confirmación explícita (exclusividad 1:1).
3. **Gestión limitada de Ventanas de Aplicación y Ejes Temáticos**: La pantalla `horarios` mostraba solo tabla estática sin posibilidad de configurar ventanas globales o por plantel/eje, conmutar su vigencia ni crear/editar/desactivar ejes temáticos.
4. **Convocatorias y Fases sin aislamiento ni candado histórico**: La pantalla mezclaba parámetros y edición sin aislar visualmente la convocatoria seleccionada, carecía de miniaturas de logotipo y permitía intentar ediciones sobre convocatorias concluidas (`es_cerrada = 1`), además de no sincronizar automáticamente fases por fechas.
5. **Menú redundante (`Simulacros`) y falta de formato Oficio ITNN en Reportes**: Persistía la opción heredada `simulacros` en el sidebar; los reportes necesitaban responder las 5 preguntas estratégicas (preferencias de estudio, capacidades de nivel superior, aprovechamiento en convocatorias, áreas más débiles y fortalezas) y exportarse en PDF tamaño Carta con plantilla formal de Oficio ITNN (firmada digitalmente con SHA-256) y Excel XLSX.
6. **Perfil Institucional ITNN**: Mantenía la pestaña `Paleta y Estilo Convocatoria` en el formulario y en layouts activos, mostraba botón `Guardar y Publicar Identidad`, pestañas sin Heroicons y requería gestión clara de director actual, histórico con firma autógrafa + SHA-256 y edición histórica restringida a `SUPER_ADMIN` / `ADM`.

---

## 2. Arquitectura y Cambios Implementados

1. **Base de Datos (`2026_11_18_000132_mejoras_integrales_fases_ventanas_ejes_coordinadores_reportes_pla134.php`)**:
   - Alta de módulo `convocatorias` en `cat_modulos`.
   - Vistas `vw_plantel_ventanas_eje`, `vw_horarios_ventanas_resumen`, `vw_convocatorias_catalogo` (`+es_cerrada`), `vw_fases_convocatoria` (`+activa_por_fecha`, `+activa_efectiva`), `vw_historial_directores_itnn` (`+hash_sha256_firma`), `vw_cat_ejes_conocimiento_todos`, `vw_metricas_reactivos_detalladas`.
   - SPs `sp_guardar_periodo_coordinador`, `sp_conmutar_ventana_plantel_eje`, `sp_guardar_eje_conocimiento`, `sp_conmutar_eje_conocimiento`, `sp_sincronizar_fases_convocatoria_por_fecha`, `sp_actualizar_director_itnn_historico`.
2. **Dashboard SSR, Preferencia de Tema y Alias 404 (`layouts/dashboard.blade.php`, `seccion_dashboard.blade.php`, `dashboard-shell.js`, `dashboard-inicio.js`, `PreferenciaUsuarioController.php`)**:
   - Lectura SSR de `vw_preferencias_usuario_detalle` (`data-user-theme`, `data-user-curp`) sincronizando `localStorage` antes del primer pintado; retiro de `partials.estilos-paleta-convocatoria` en `dashboard.blade.php`, `app.blade.php` y `auth.blade.php`.
   - Logotipo Reto Iguana ampliado (`w-12 h-12 sm:w-14 sm:h-14`), padding optimizado y prehidratación SSR de KPIs, últimos registros, top 5 ranking, subsistemas y ejes.
   - `DashboardInicio` usando `DashboardShell.apiFetch('/admin/stats')` y registro SPA modular. Normalización previa de alias (`convocatorias` -> `fases-convocatoria`) en `cargarModulo`.
3. **Coordinadores Wizard (`CoordinadorPlantelController`, `CoordinadorPlantelService`, `seccion_coordinadores.blade.php`, `coordinadores.js`)**:
   - Nuevas rutas `/dashboard/coordinadores/planteles-elegibles` y `/dashboard/coordinadores/consultar-curp`.
   - Wizard modal de 3 pasos con Heroicons (`building-library`, `user`, `document-check`); CURP en primer campo con hidratación automática y bloqueo `readOnly` de identidad existente; HTTP 409 `TRASLADO_REQUERIDO` y confirmación obligatoria al mover coordinador entre planteles.
4. **Horarios / Ventanas y Ejes (`OrientadorYContingenciasController`, `seccion_horarios.blade.php`, `horarios-ejes.js`)**:
   - Wizard de 2 pestañas con Heroicons (`clock`, `academic-cap`) para altas/ediciones/conmutación de ventanas (`GLOBAL` o plantel/eje) y catálogo completo de ejes temáticos.
5. **Convocatorias y Fases (`FasesYDictamenesController`, `seccion_fases_convocatoria.blade.php`, `convocatorias.js`)**:
   - Catálogo con miniaturas de logotipo e insignias (`ACTIVA`, `EN PREPARACIÓN`, `CERRADA`); bloqueo HTTP 422 ante ediciones en convocatorias cerradas; aislamiento del área de trabajo inferior por convocatoria seleccionada en 3 Wizard Tabs con Heroicons; botón `Sincronizar Fases por Fechas` y doble indicador (manual + automático por fechas).
6. **Sidebar y Reportes Oficio ITNN (`dashboard-sidebar.blade.php`, `ResultadosInstitucionalesService`, `ExportacionAnaliticaService`, `ExportacionMultiformatoController`, `exportacion_tabular_pdf.blade.php`)**:
   - Retiro de `simulacros` del menú sidebar administrativo.
   - Método `obtenerDiagnosticoIntegralAcademicoYVocacional()` respondiendo las 5 preguntas estratégicas; formato Oficio ITNN con logos, número de oficio, síntesis estratégica, firma del Director vigente y SHA-256 en PDF/XLSX en 7 nuevos módulos de exportación.
7. **Perfil Institucional ITNN (`formulario.blade.php`, `PerfilInstitucionalController`, `perfil-institucional.js`)**:
   - Retiro definitivo de pestaña y sección `Paleta y Estilo Convocatoria`, botón global `Guardar`, Heroicons en las 6 pestañas vigentes, panel de director vigente + bóveda histórica con SHA-256, y modal/endpoint `/institucional/perfil/director-historico/editar` restringido estrictamente a `SUPER_ADMIN` / `ADM` (403 para otros roles).

---

## 3. Verificación y Resultados

- Migración `2026_11_18_000132_mejoras_integrales_fases_ventanas_ejes_coordinadores_reportes_pla134.php`: aplicada cleanly (`DONE`).
- Migración `2026_11_18_000133_ajustar_vista_historial_directores_itnn_pla134.php`: aplicada (`18.97ms DONE`) para priorizar `nombre_director` histórico actualizado en `vw_historial_directores_itnn`.
- Compilación de tema y assets Vite: `php artisan retoiguana:publicar-tema` (`public/css/theme-default.css` 69,067 bytes) y `npm run build` (`vite v8.3.7` en `19.66s`, exit 0).
- Ejecución de suites PHPUnit tras los ajustes finales: **49 passed (443 assertions), 0 failures (37.17s)**:
  - `AccesoDatosSpOnlyTest`: 2 passed.
  - `AdversarialIntegridadNegocioPla117Test`: 8 passed.
  - `CoordinadoresPermisosYDisenoVisualTest`: 4 passed.
  - `HomogeneizacionVisualConfiguracionTest`: 8 passed.
  - `PaletaColorConvocatoriaYSidebarAjustadoTest`: 6 passed.
  - `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`: 3 passed.
  - `Pla124RemediacionEstructuralTest`: 6 passed.
  - `Pla134OptimizaDashboardCoordinadoresConvocatoriasReportesTest`: 7 passed.
  - `SidebarFullHeightEIntegridadLoginPortadaTest`: 5 passed.
