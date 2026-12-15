# Plan de Acción - PLA-041
# Homogeneización Visual Integral, Configuración Correcta y Nueva Versión de Base de Datos `reto_iguanas`

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-041`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `devops` / `arquitecto-datos` / `backend-laravel` / `qa-tester` / `seguridad`
- **Estado**: Completado (2026-10-22)
- **Rama de Trabajo**: `main`
- **Plan previo absorbido**: `PLA-040` (autenticación homogénea y temas del dashboard; su alcance queda incluido aquí)
- **Documento normativo asociado**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)

---

## 1. Contexto

El proyecto **Reto Iguana ITNN** (Laravel en `api/`, Filament, Livewire, MySQL/MariaDB)
acumuló 40 planes de acción con decisiones visuales parciales y superpuestas:

1. **Paletas en conflicto** declaradas en distintos momentos: `#0F766E/#FACC15`
   (AGENTS.md), `#1b396a/#9d2449/#059669/#d97706` (PLA-024), `#11244d/#0f766e/#f59e0b`
   (PLA-031/033), `#142340` inyectado desde BD (PLA-033/040) y la paleta del póster
   oficial en `tokens.css` (rey, marino, naranja, iguana, oro, cielo).
2. **Dos hojas `theme-default.css` divergentes**: la fuente en
   `resources/css/themes/` (compilada por Vite) y una copia manual en
   `public/css/` que es la que realmente cargan los layouts → los cambios no se
   reflejaban de forma consistente.
3. **Estilos ad-hoc en las vistas**: ~1,258 hex sueltos, bloques `<style>` de
   cientos de líneas en `layouts/dashboard.blade.php`, `!important` cromáticos,
   tipografías distintas (Lilita One/Nunito en login vs Inter/Montserrat en el
   portal), rutas de logos duplicadas.
4. **PLA-040 quedó "En Ejecución"**: la unificación de Login/Recuperación/
   Restablecimiento en la tarjeta institucional y el esquema claro/oscuro del
   dashboard no están implementados ni probados.
5. **Configuración desalineada con la realidad del entorno**: `APP_URL` apunta a
   `/ciencias-basicas/api/public` (ruta inexistente), `DB_DATABASE=retoIguana`,
   `phpunit.xml` ejecuta pruebas de escritura contra la BD de trabajo,
   `PortalPanelProvider` duplicado sin registrar y sin uso, versiones declaradas
   (Laravel 13 / PHP 8.3 / MySQL 8) distintas de las instaladas (Laravel 12.70 /
   PHP 8.2 / MariaDB 10.4).
6. **Solicitud explícita del usuario**: analizar el proyecto, **homogeneizar el
   estilo visual y la configuración correcta** y **respaldar la base de datos
   actual para crear la nueva versión `reto_iguanas`**.

## 2. Objetivo

Dejar una **única identidad visual institucional** gobernada por tokens y un
tema heredable, una **configuración de entorno coherente y verificada**, y la
**base de datos `reto_iguanas`** creada a partir de un respaldo íntegro de
`retoiguana`, sin alterar reglas de negocio ni el modelo relacional.

## 3. Metas

1. Fuente única de verdad visual: `tokens.css` + `theme-default.css` +
   generador `retoiguana:publicar-tema` y `public/css/theme-default.css`
   autogenerado y verificado (`--check`).
2. Todos los layouts (portal, autenticación, dashboard, sala de examen y
   Filament) consumen la misma paleta, tipografía, radios, sombras y estados
   claro/oscuro.
3. Autenticación homogénea (Login, Recuperación, Restablecimiento) sobre la
   tarjeta institucional única `ri-auth-card` dentro de `#body-home-content`.
4. Sidebar/header/dashboard sin bloques `<style>` cromáticos; todo por clases
   del tema y variables `var(--ri-*)`.
5. Paneles Filament alineados a la paleta institucional mediante la misma hoja
   de tema (sin duplicar hex en Blade).
6. Respaldar `retoiguana` (datos + vistas + rutinas + triggers), crear
   `reto_iguanas` y verificar paridad exacta de estructura y datos.
7. Actualizar la configuración (`api/.env`, `.env.example`, `config/database.php`,
   `phpunit.xml`) a `reto_iguanas` y a la URL real del proyecto; separar la BD
   de pruebas de la BD de trabajo.
8. Test de guardia de diseño/configuración + suite completa en verde sobre
   `reto_iguanas`.
9. Documentar análisis, decisiones, evidencia y bitácora (PLA-041).

## 4. Alcance

- `api/resources/css/**` (tokens, tema, app.css) y `api/public/css/theme-default.css` (generado).
- `api/resources/views/components/layouts/**`, `api/resources/views/layouts/**`,
  `api/resources/views/auth/**`, `api/resources/views/partials/**`,
  `api/resources/views/livewire/**`, `api/resources/views/dashboard/**`
  (shell, encabezados y módulos), `api/resources/views/filament/**`.
- `api/app/Providers/Filament/**` y limpieza del provider duplicado.
- `api/.env`, `api/.env.example`, `api/config/database.php`, `api/phpunit.xml`,
  `api/README.md`.
- Base de datos: respaldo `retoiguana` y nueva BD `reto_iguanas`.
- `docs/` (documento de sistema de diseño y análisis) y `planes/` (este plan,
  evidencia y bitácora).
- Pruebas: actualización de tests v39/v40 a la especificación PLA-041 + nuevo
  test de guardia.

## 5. Fuera de alcance

- Módulo InnovaTec, feria de proyectos, prototipos y rúbricas (según AGENTS.md).
- Cambios al modelo relacional, reglas de negocio, autenticación/MFA ni flujos
  académicos.
- Actualización de framework/PHP (Laravel 12.70 y PHP 8.2 se documentan tal
  cual; la actualización a Laravel 13/PHP 8.3 queda como plan separado).
- Reescritura del arte de reconocimientos/diplomas y de las plantillas de
  correo (sólo se alinean a la paleta).
- Datos de producción: no se modifica ni borra ningún dato de `retoiguana`.

## 6. Reglas aplicables

- Reglas absolutas de AGENTS.md: sin claves autoincrementales, sin `ENUM`, sin
  JSON relacional, dominio en español, CURP como identidad, exclusión por
  plantel y segmentación por subsistema (no se tocan en este plan, pero ninguna
  vista/lógica debe contravenirlas).
- Sin datos personales (CURP) ni credenciales en documentación, logs o vistas.
- Los respaldos SQL contienen datos personales: no se versionan, se restringen
  permisos y se documenta su resguardo.
- Toda acción queda registrada en `planes/bitacora.md`.
- Prohibido romper contratos de rutas/vistas existentes; los cambios deben ser
  incrementales y verificables.

## 7. Entregables

1. `api/resources/css/tokens.css` — paleta y semánticos canónicos (claro/oscuro).
2. `api/resources/css/themes/theme-default.css` — componentes heredables sin hex.
3. `api/app/Console/Commands/PublicarTemaCss.php` — generador `retoiguana:publicar-tema` (+`--check`).
4. `api/public/css/theme-default.css` — bundle generado y sincronizado.
5. `api/resources/views/components/layouts/app.blade.php` — shell público homologado.
6. `api/resources/views/layouts/dashboard.blade.php` + `partials/dashboard-sidebar.blade.php`
   y parciales de header/usuario — sin CSS cromático inline.
7. `api/resources/views/layouts/app.blade.php` — shell de sala de examen homologado.
8. `api/resources/views/auth/{login_plataforma,recuperar_contrasena,restablecer_contrasena}.blade.php`
   — tarjeta `ri-auth-card` única.
9. Vistas públicas Livewire (`livewire/paginas/*`, `livewire/registro-aspirante`,
   `livewire/activar-cuenta`) alineadas a clases/tokens.
10. Paneles Filament (`AdminPanelProvider`, `DirectorPanelProvider`,
    `filament/partials/theme-styles.blade.php`, `resources/css/filament/admin/theme.css`)
    alineados y con `theme-default.css` inyectado.
11. `api/.env`, `api/.env.example`, `api/config/database.php`, `api/phpunit.xml`
    actualizados a `reto_iguanas` y URL real.
12. `respaldos/retoiguana_pre_reto_iguanas_<timestamp>.sql` + hash + README de resguardo.
13. BD `reto_iguanas` creada, importada y verificada (tablas/vistas/rutinas/triggers/filas).
14. Test de guardia `tests/Feature/HomogeneizacionVisualConfiguracionTest.php` y
    actualización de `RedisenioUiMinimalistaYTemasTest`/`HomogeneizacionAuthYTemasDashboardTest`.
15. `docs/sistema-diseno-visual.md`, `planes/v41_.../analisis_proyecto.md`,
    `planes/v41_.../evidencia_respaldo_db.md`, entrada `PLA-041` en bitácora.

## 8. Implementación (fases)

| Fase | Responsable | Trabajo |
|---|---|---|
| A · Análisis | `analista-docs` | Inventario, stack real, línea de tiempo visual, inconsistencias y riesgos → `analisis_proyecto.md`. |
| B · Respaldo y BD | `devops` / `arquitecto-datos` | Respaldo íntegro, creación/importación de `reto_iguanas`, paridad y configuración → `evidencia_respaldo_db.md`. |
| C · Sistema de diseño | `orquestador` / `disenador-ui-ux` | Tokens, tema heredable, generador public, `docs/sistema-diseno-visual.md`. |
| D · Portal y autenticación | `frontend-livewire-filament` / `disenador-ui-ux` | Layout público, parciales, auth unificado, páginas Livewire y registro. |
| E · Dashboard y examen | `frontend-livewire-filament` | Layout dashboard, sidebar, parciales, shells de admin/evaluador/examen y módulos. |
| F · Filament | `frontend-livewire-filament` | Providers, tema de paneles, parciales y vista de página de resultados. |
| G · QA | `qa-tester` / `backend-laravel` | Test de guardia, actualización de tests de diseño, `npm run build`, suite completa sobre `reto_iguanas`, revisión de contraste y evidencia. |
| H · Cierre | `orquestador` | Bitácora, documentación de versiones reales y siguiente paso. |

## 9. Pruebas

- `php artisan retoiguana:publicar-tema --check` → sin desfase.
- `npm run build` en `api/` → sin errores de Tailwind.
- `php artisan test` → suite completa en `reto_iguanas` (tests de diseño actualizados
  a PLA-041 y nuevo test de guardia de hex/configuración).
- Smoke HTTP de rutas públicas y de autenticación (`/`, `/login`,
  `/recuperar-contrasena`, `/registro`) → 200 y sin hex heredados.
- Verificación de paridad de BD por conteos (tablas, vistas, rutinas, triggers,
  filas de tablas clave) antes/después.
- Revisión de contraste WCAG AA en textos y navegación (claro/oscuro).

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Romper vistas por retirar hex/estilos inline | Cambio incremental por fases, `view:cache`, build y suite completa. |
| Divergencia del bundle `public/css` | Generador + `--check` + test de guardia. |
| Pérdida de datos al migrar BD | Respaldo verificado + hash + import a BD nueva sin tocar la original + rollback documentado. |
| Tests existentes codifican el diseño v39 (hex `#142340`) | Actualización explícita de esos tests a la especificación PLA-041, no eliminación de cobertura. |
| Paleta dinámica por convocatoria rompe modo oscuro | La paleta dinámica sólo sobreescribe acentos; navegación queda fija por tokens. |
| Datos personales en respaldos | `respaldos/` excluido de VCS, permisos restringidos, aviso en README. |
| Expectativa de "Laravel 13" vs versión instalada | Documentar versiones reales y proponer actualización como plan separado (fuera de alcance). |

## 11. Siguiente paso

Ejecutar las fases B–F en paralelo con scopes de escritura disjuntos, luego la
fase G (QA) y cerrar con la fase H (bitácora + resumen al usuario). Cualquier
conflicto de archivos se resuelve en el Lead antes de la validación final.

---

## 12. Resultados de ejecución (2026-10-22)

| Fase | Resultado verificable |
|---|---|
| A · Análisis | `analisis_proyecto.md` (249 líneas): inventario, stack real vs declarado, línea visual v17→v40, inconsistencias con archivo:línea, riesgos P1–P3. |
| B · Respaldo y BD | `respaldos/retoiguana_pre_reto_iguanas_20261022_164417.sql` (12,534,724 B · SHA-256 `C0E422E6…8484C0`); BD `reto_iguanas` creada con paridad 81/81 tablas (209,780 filas), 42/42 vistas, 31/31 rutinas, 7/7 triggers y volcado de datos idéntico byte a byte; `retoiguana` intacta. Evidencia: `evidencia_respaldo_db.md`. |
| C · Sistema de diseño | `tokens.css` (paleta + semánticos claro/oscuro + aliases), `theme-default.css` (componentes `ri-*` sin hex), generador `retoiguana:publicar-tema` (+`--check`), bundle `public/css/theme-default.css` sincronizado, norma `docs/sistema-diseno-visual.md`. |
| D · Portal y auth | Shell público con franja de logos y barra navy por tokens; Login/Recuperación/Restablecimiento con tarjeta única `ri-auth-card`; 10 páginas públicas + registro + psicométrico + sala de examen sin hex ni fuentes retiradas. |
| E · Dashboard y examen | `layouts/dashboard.blade.php` sin CSS cromático (358→175 líneas estructurales), sidebar/header por tokens, admin/evaluador/examen y 21 módulos con clases `ri-*`; shell de examen en marino/gold. |
| F · Filament | Ambos paneles cargan `theme-default.css` por `HEAD_START` y paleta canónica; `theme-styles.blade.php` 29 hex→0; `PortalPanelProvider` duplicado eliminado. |
| G · QA | `npm run build` OK; `--check` OK; test de guardia `HomogeneizacionVisualConfiguracionTest` (8 casos); suite completa **221 passed / 0 failed / 0 skipped** sobre `reto_iguanas` (~61 s). Evidencia: `reporte_qa.md`. |
| H · Cierre | Bitácora PLA-041 actualizada, PLA-040 cerrado como absorbido, README/AGENTS.md alineados al stack y configuración reales. |

**Hallazgo de seguridad corregido:** `PerfilInstitucionalController::resolverUsuario()` devolvía un administrador sin autenticación cuando `APP_ENV=testing` (bypass de autorización); eliminado en PLA-041 y cubierto por `PerfilInstitucionalItnnTest` (403 para invitado y estudiante).

**Deuda documentada / siguiente plan sugerido:**
1. Aislar la BD de pruebas (`reto_iguanas_test`) para que la suite no escriba en la BD de trabajo.
2. Sustituir los aliases heredados (`--primary`, `--color-*`, `--sidebar-bg`) cuando ninguna vista los use.
3. Revisar el handler global de excepciones (`bootstrap/app.php`) para no convertir 403 de Filament en 500.
4. Plan de actualización de stack objetivo (Laravel 13 / PHP 8.3 / MySQL 8 / Redis) con pruebas de regresión.
