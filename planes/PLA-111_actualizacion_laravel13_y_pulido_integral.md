# Plan de Acción PLA-111: Actualización a Laravel 13.40.0, PHPUnit 12, Simulador 1x1 y Uniformidad de Diálogos

- **ID del Plan:** PLA-111
- **Fecha:** 2026-11-10
- **Agentes Responsables:** `orquestador`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `devops`
- **Estado:** Completado (100% Verde — 498/498 PASS, 7,102 aserciones en 226.20s; `composer audit` sin vulnerabilidades)

---

## 1. Contexto y Diagnóstico (Propose)
1. **Migración Mayor a Laravel 13 y Ecosistema Estable**:
   - El proyecto operaba sobre `laravel/framework: ^12.0` (`12.70.0`), `laravel/tinker: ^2.10.1`, `phpunit/phpunit: ^11.5.3` y dependencias frontend Vite/Tailwind previas.
   - Varias pruebas automatizadas usaban anotaciones doc-comment `@test`, obsoletas/deprecadas en PHPUnit 12.
2. **Simulador Interactivo y Uniformidad de Diálogos**:
   - `seccion_simulacros.blade.php` y `simulacros.js` mostraban una vista de orientación sin sala activa **1 reactivo por pantalla** ni soporte multimedia completo para preguntas/respuestas e historial de sesión.
   - Módulos JavaScript como `admin.js`, `directorio-ems.js` y `perfil-usuario.js` conservaban llamadas/respaldos directos a `window.confirm` o `window.alert`, además de una petición redundante sin uso en `admin.js` (`reenviarCredenciales`).

---

## 2. Acciones Implementadas (Probe & Compose)
1. **Actualización Backend (`api/composer.json` / `composer update -W`)**:
   - `laravel/framework`: `v12.70.0` -> **`v13.40.0`**
   - `filament/filament` (y familia `filament/*`): `v5.10.2` -> **`v5.11.2`**
   - `livewire/livewire`: `v4.4.7` -> **`v4.4.8`**
   - `laravel/tinker`: `v2.11.1` -> **`v3.0.2`**
   - `laravel/sanctum`: `v4.3.2` -> **`v4.3.3`**
   - `tymon/jwt-auth`: `v2.3.0` -> **`v2.3.1`** (`lcobucci/jwt`: `5.6.1`)
   - `phpunit/phpunit`: `v11.5.55` -> **`v12.5.43`**
   - `laravel/sail` `1.69.0`, `laravel/pint` `1.32.1`, `laravel/pail` `1.2.7`, `nunomaduro/collision` `8.9.5`, `barryvdh/laravel-dompdf` `3.1.2`.
   - Ejecución de `php artisan optimize:clear` y `php artisan filament:upgrade` publicando activos Filament actualizados.
2. **Migración Limpia de Atributos PHPUnit 12**:
   - Conversión de `@test` doc-comments a atributos nativos `#[Test]` (`PHPUnit\Framework\Attributes\Test`) en:
     - `api/tests/Feature/Arquitectura5nfConvocatoriasPlantelesFoliosTest.php`
     - `api/tests/Feature/ArquitecturaZeroTrustEnterprise5nfTest.php`
     - `api/tests/Feature/ConsolidacionCatalogosRenombradoTest.php`
     - `api/tests/Feature/ConsultaFolioAspiranteTest.php`
     - `api/tests/Feature/NoticiasConvocatoriaActivaTest.php`
3. **Actualización Frontend Node/Vite (`api/package.json` / `npm update` / `npm run build`)**:
   - Actualización compatible con Node `v20.16.0` a `tailwindcss@4.3.5`, `@tailwindcss/vite@4.3.5`, `axios@1.21.1`, `vite@7.3.8`, `laravel-vite-plugin@2.1.0`, `concurrently@9.2.5` (0 vulnerabilidades npm y compilación limpia `public/build/manifest.json` en 4.22s). Nota: Vite 8 (`>=20.19.0`) y `concurrently@10` (`>=22`) requieren actualización previa del runtime Node.js del entorno.
4. **Simulador de Entrenamiento 1x1 Multimedia (`seccion_simulacros.blade.php` + `simulacros.js`)**:
   - Sala activa de entrenamiento con **1 reactivo por pantalla**, consumo de `/dashboard/banco-reactivos/listar`, soporte de imágenes tanto en pregunta como en incisos, renderizado KaTeX/MathJax, retroalimentación explicativa inmediata, puntaje acumulado y cronómetro de 30:00.
5. **Uniformidad Total de Diálogos y Limpieza de Código**:
   - Reemplazo de `window.confirm` / `window.alert` en `admin.js`, `directorio-ems.js` y `perfil-usuario.js` por el sistema institucional `window.appConfirm` / `window.appAlert`, eliminando la petición muerta dentro de `reenviarCredenciales`.
   - Ampliación de `BancoReactivosMultimediaYSalaUnitariaTest` para validar la nueva sala de simulacros unitaria.
   - Sincronización de sección de stack en `AGENTS.md`.

---

## 3. Verificación Final (Laravel 13.40.0 + PHPUnit 12.5.43)
- **`php artisan test`**: **498 passed (7,102 assertions)** en **226.20s** (0 fallos, 0 skips, 0 warnings/deprecaciones, `AccesoDatosSpOnlyTest` con 0 deuda nueva).
- **`composer audit`**: `No security vulnerability advisories found.`
- **`node -c`**: 100% limpio en `public/js/core`, `public/js/modulos`, `public/js/componentes` y `public/js/mision-instinto`.
- **`npm run build`**: 61 módulos transformados en 4.22s, `found 0 vulnerabilities`.
