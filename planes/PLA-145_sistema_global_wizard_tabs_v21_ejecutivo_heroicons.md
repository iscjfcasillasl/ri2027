# Plan de Acción PLA-145 — Integración Global del Sistema de Estilos Wizard & Tabs v2.1 (Estilo Ejecutivo + Heroicons)

**ID del Plan:** PLA-145  
**Versión:** 1.0  
**Fecha:** 2026-11-20  
**Estado:** Completado (100% Verde)  
**Agentes Responsables:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `qa-tester`.

---

## 1. Contexto
Siguiendo los documentos oficiales de diseño [c_digos_fuente_centralizados_v2_1_ejecutivo_heroicons.md](file:///c:/xampp/htdocs/retoiguana/docs/RI/c_digos_fuente_centralizados_v2_1_ejecutivo_heroicons.md) y [gu_a_de_integraci_n_para_el_equipo_v2_1.md](file:///c:/xampp/htdocs/retoiguana/docs/RI/gu_a_de_integraci_n_para_el_equipo_v2_1.md), la plataforma requería estandarizar globalmente el sistema de pestañas y wizards bajo la **Versión 2.1 (Estilo Ejecutivo + Heroicons)** con soporte nativo para Modo Oscuro, tanto para componentes Blade/Alpine (`<x-wizard-tabs>` / `<x-wizard-step>`) como para todos los módulos SPA del panel administrativo.

---

## 2. Entregables Implementados
1. **Estilos Globales v2.1 (Tailwind CSS v4 + Tokens Institucionales):**
   - `api/resources/css/app.css`: Bloque `@layer components` con `.bs-wizard-card`, `.bs-nav-executive` / `.bs-exec*`, `.bs-nav-pills` / `.bs-pill*`, y `.bs-nav-tabs` / `.bs-tab*` / `.bs-tab-panel-wrapper`.
   - `api/resources/css/themes/theme-default.css`: Armonización de `.ri-tabs` / `.ri-tab` al estilo Ejecutivo v2.1 en claro y oscuro.
2. **Motor Global JS + Catálogo Heroicons:**
   - `api/resources/js/components/wizard-tabs.js`: Catálogo `HEROICONS` (10 iconos base v2.1 + 9 iconos de dominio Reto Iguana), registro `Alpine.data('wizardTabs', ...)` e hidratador vanilla SPA `window.RetoIguana.WizardTabs.init(root)`.
   - `api/resources/js/app.js` y `api/public/js/core/dashboard-shell.js`: Importación global y auto-hidratación en cargas asíncronas SPA.
3. **Componentes Blade Reutilizables:**
   - `api/resources/views/components/wizard-tabs.blade.php`
   - `api/resources/views/components/wizard-step.blade.php`
4. **Aplicación Global a Todos los Módulos con Pestañas / Wizards:**
   - `seccion_perfil.blade.php` (`.bs-nav-tabs` + `.bs-tab-panel-wrapper`)
   - `seccion_departamentos_itnn.blade.php` (`.bs-nav-tabs` + `.bs-tab-panel-wrapper`)
   - `seccion_fases_convocatoria.blade.php` + `convocatorias.js` (`.bs-nav-executive` + `.bs-exec*`)
   - `seccion_horarios.blade.php` + `horarios-ejes.js` (`.bs-nav-executive` + `.bs-exec*`)
   - `seccion_usuarios_gestion.blade.php` + `usuarios-gestion.js` (`.bs-nav-executive` + `.bs-exec*`)
   - `seccion_tipos_usuario.blade.php` + `tipos-usuario.js` (`.bs-nav-executive` + `.bs-exec*`)
   - `dashboard/perfil_institucional/formulario.blade.php` + `perfil-institucional.js` (`.bs-nav-executive` + `.bs-exec*`)
   - `seccion_mision_instinto.blade.php` (hereda `.ri-tabs` armonizado al estilo Ejecutivo v2.1)
5. **Pruebas Automatizadas:**
   - `api/tests/Feature/Pla145SistemaGlobalWizardTabsV21EjecutivoHeroiconsTest.php`.
