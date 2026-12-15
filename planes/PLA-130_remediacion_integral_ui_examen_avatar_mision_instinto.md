# PLA-130: Remediación Integral UI/UX — Login Split-Screen, Carta Oficial de Aceptación, Arte Tekí y Microjuegos Misión Instinto, Perfil Integral del Sustentante, Selector de Modo de Avatar y Sala de Examen Compacta

- **Fecha:** 2026-11-17
- **Estado:** Completado y Verificado
- **Agentes Involucrados:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`

---

## 1. Contexto y Objetivos

Atender 9 fricciones visuales, funcionales y pedagógicas reportadas tras PLA-129:
1. Reparar la deformación del Login Home (`/login`) asegurando diseño dividido 52% / 48% centrado sin desbordamiento ni scroll, con logos oficiales visibles y compilación fresca de Vite (`npm run build`).
2. Dar formato de **Carta Oficial de Aceptación (Tamaño Carta Vertical)** al Pase Oficial de Reto Iguana tanto en la ruta independiente `/mision-instinto/pase` como en `#modalPaseRapido` dentro de Misión Instinto, con firma digital y autógrafa del Director vigente, logo del plantel EMS y QR de autenticidad.
3. Generar e integrar ilustraciones de escenario coherentes con `docs/Teki.jpg` y `docs/Manifiesto Técnico de Microjuegos.pdf` (6 escenarios WebP/PNG en alta resolución) y calibrar curvas de tiempo, ayudas visuales y tolerancia a fallos en microjuegos frustrantes (`grid_tetris`, `grid_sliding`, `grid_rush`, `card_blitz_flash`, `narrative_brain_box`).
4. Erradicar toda jerga técnica visible al estudiante (`SPA`, `KaTeX`, `Zero-Trust`, `atómica`, `Stealth`, `Gate N1`, `Scoped`, `GRID_ENGINE`, `GLITCH INHIBITORIO`, `Typewriter`) y presentar en `Mis Resultados` el **Perfil Personal Unificado (Cruce de Tests Vocacional + Razonamiento Lógico + Misión Instinto)** vía `PerfilPsicometricoIntegralService`.
5. Habilitar en `Mi Perfil` la selección persistente de estilo de visualización de avatar (`Mi Fotografía / Automático`, `Avatar Oficial Tekí`, `Ilustración de Perfil / Género` o `Mis Siglas / Iniciales`) mediante el Stored Procedure `sp_actualizar_estilo_avatar_usuario` y actualización reactiva segura en DOM.
6. Compactar la Sala de Examen Fase 1 eliminando encabezados redundantes, aprovechando grilla en 2 columnas para opciones (0 scroll vertical), ocultando por completo las letras `A/B/C/D` en las opciones aleatorizadas de examen/test lógico para prevenir copia, y reubicando el indicador de evidencia (`fa-paperclip`) sin recortes en el navegador numérico.

---

## 2. Entregables Implementados

- **Migración:** `api/database/migrations/2026_11_17_000129_remediacion_avatar_y_perfil_integral_pla130.php` (estilo `'teki'` en `cat_estilos_avatar`, actualización de `vw_preferencias_usuario_detalle` y creación de `sp_actualizar_estilo_avatar_usuario`).
- **Backend y Modelos:**
  - `api/app/Models/PreferenciaUsuario.php` y `api/app/Models/User.php` (soporte completo a `'teki'`, `'iniciales'`, `'genero'`, `'imagen'`, `'auto'`).
  - `api/app/Http/Controllers/PreferenciaUsuarioController.php` (persistencia de `avatar_style`, limpieza de relación en caché al actualizar/subir/eliminar avatar, y precarga SP-Only de `$perfilIntegralAlumno` y `vw_evaluaciones_aspirantes` en `resultados`).
  - `api/app/Http/Controllers/MisionInstintoController.php` (carga SP-Only de `vw_perfil_institucional_completo`, `vw_firmas_autografas_vigentes` y logo de plantel para Carta Oficial de Pase).
- **Vistas, Estilos y JavaScript:**
  - `api/resources/css/themes/theme-default.css` y `api/resources/views/auth/login_plataforma.blade.php` (split-screen `.login-shell` 52/48, panel derecho blanco limpio `.login-panel__box`, estilos `@media print` Carta para pase).
  - `api/resources/views/partials/carta-pase-oficial.blade.php`, `api/resources/views/dashboard/mision-instinto-pase.blade.php` y `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php`.
  - `api/resources/views/partials/user-avatar.blade.php`, `api/resources/views/dashboard/modulos/seccion_perfil.blade.php` y `api/public/js/modulos/perfil-usuario.js` (DOM nativo sin `.innerHTML` ni recarga).
  - `api/resources/views/dashboard/modulos/seccion_resultados.blade.php`, `api/public/js/modulos/resultados.js` y depuración de jerga en `seccion_bases_oficiales.blade.php`, `modulo_dinamico.blade.php`, `seccion_dashboard_alumno.blade.php`, `seccion_psicometrico_vocacional.blade.php`, `seccion_alumnos.blade.php`, `seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`.
  - `api/resources/views/dashboard/modulos/seccion_aplicacion_fase1.blade.php`, `api/public/js/modulos/sala-examen-dashboard.js`, `api/resources/views/livewire/sala-examen.blade.php` (diseño 0-scroll, sin letras A/B/C/D, clip de evidencia limpio).
  - `api/public/images/mision-instinto/bg-escenario-*.{png,webp}` y `api/public/js/mision-instinto/engine.js` (6 escenarios ilustrados coherentes con Tekí y calibración anti-frustración).
- **Pruebas Automatizadas:** `api/tests/Feature/Pla130RemediacionIntegralTest.php`.
