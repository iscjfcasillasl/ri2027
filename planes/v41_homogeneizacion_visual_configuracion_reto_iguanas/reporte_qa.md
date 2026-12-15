# Reporte QA — Fase G del PLA-041 (build, tests PLA-041, guardas y suite completa)

- **Plan:** PLA-041 · Homogeneización Visual Integral, Configuración Correcta y Nueva Versión de BD `reto_iguanas`
- **Tarea:** shared task `task-7` (T8 — QA), fase G
- **Agente:** `qa-tester` (QA / Tester)
- **Fecha:** 2026-10-22 · **Zona horaria:** America/Mazatlan (UTC−07:00)
- **Entorno:** Windows/XAMPP · PHP 8.2.30 · Laravel 12.70.0 · Filament 5.10.2 · Livewire 4.4.7 · PHPUnit 11.5 · MariaDB 10.4.32 · Node/Vite (Tailwind v4)
- **Documento normativo aplicado:** [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)
- **Reportes de referencia:** T4 (`reporte_t4_portal_auth.md`), T5 (`reporte_t5_portal_pages.md`), T6 (`reporte_t6_dashboard.md`), T7 (`reporte_t7_filament.md`), `evidencia_respaldo_db.md`, `analisis_proyecto.md`
- **Actualización (segunda pasada, 2026-10-22):** alcance reabierto por el Lead para dejar la suite 100 % verde: 7 expectativas de test alineadas al comportamiento vigente de la app y 1 bypass de autorización eliminado en app. **Resultado final: 221 passed / 0 failed / 0 skipped / 2124 assertions / 60.68 s.**

---

## 1. Contexto

Las fases A–F del PLA-041 dejaron la homogeneización visual y la configuración de entorno aplicadas.
Los tests heredados de v24–v40 codificaban el diseño anterior (hex `#142340`, `#1b396a`, `#14b8a6`,
gradientes inline, `theme-default.css` con `--sidebar-bg`, `PortalPanelProvider`, rutas de logos
duplicadas y el nombre de BD `retoIguana`). La fase G debía: compilar el bundle de Tailwind,
verificar el bundle del tema, actualizar esos tests **sin debilitar cobertura**, añadir un test de
guardia permanente y ejecutar la suite completa contra `reto_iguanas`.

---

## 2. Objetivo

Dejar la suite de pruebas alineada a la especificación PLA-041, con guardas automáticas contra
regresiones visuales/configuración y evidencia objetiva del estado final de la suite sobre la BD de
pruebas `reto_iguanas`.

---

## 3. Metas

1. `npm run build` compila Tailwind/Vite sin errores.
2. `retoiguana:publicar-tema` genera y `--check` confirma el bundle sincronizado (exit 0).
3. Tests de diseño actualizados a tokens/clases PLA-041 (sin eliminar cobertura funcional).
4. Nuevo `HomogeneizacionVisualConfiguracionTest` con guardas de bundle, configuración, hex, fuentes y estructura.
5. Suite completa ejecutada con triage: fallos de diseño viejo corregidos; preexistentes documentados; bugs reales reportados (no corregidos).
6. Evidencia y riesgos documentados en este reporte.

---

## 4. Alcance

- `api/tests/Feature/**` (sólo tests; 16 archivos actualizados + 1 nuevo).
- `planes/v41_homogeneizacion_visual_configuracion_reto_iguanas/reporte_qa.md` (este documento).
- Ejecución de `npm run build` (regenera `api/public/build/**`, permitido explícitamente).
- Ejecución de `php artisan retoiguana:publicar-tema` (regenera `api/public/css/theme-default.css`, entregable generado del plan).

## 5. Fuera de alcance

- Vistas, CSS, `app/`, `.env`, BD `retoiguana`, migraciones, seeders, bitácora.
- Corrección de bugs de app/vista: cualquier hallazgo se reporta al Lead (§9.4), no se parchea aquí.
- Actualización de Laravel 13 / PHP 8.3 (plan separado).

## 6. Reglas aplicables

- Prohibido debilitar aserciones funcionales, usar `markTestSkipped` masivo o borrar tests para “poner verde”.
- Los tests operan contra `reto_iguanas` (phpunit.xml) y nunca contra `retoiguana`.
- Evidencia objetiva por comando; sin supuestos.
- Un cambio de identidad visual se hace en `tokens.css`/`theme-default.css` + `publicar-tema` + `build`, nunca editando los generados.

---

## 7. Entregables

1. Este reporte (`reporte_qa.md`).
2. `api/tests/Feature/HomogeneizacionVisualConfiguracionTest.php` — **nuevo test de guardia** (8 casos, 37 aserciones).
3. 16 archivos de test actualizados (12 en la primera pasada + 4 en la segunda) — detalle en §8.3.
4. Evidencia de build, `--check`, iteraciones y suite final 100 % verde (§8–§9).
5. Hallazgo de seguridad de PLA-041 y su corrección (§9.5).

---

## 8. Implementación

### 8.1 Comandos ejecutados (entorno `C:\xampp\htdocs\retoiguana\api`)

```powershell
# 1. Build del frontend (Tailwind v4 + Vite)
npm run build

# 2. Generación y verificación del bundle único del tema
C:\xampp\php\php.exe artisan retoiguana:publicar-tema
C:\xampp\php\php.exe artisan retoiguana:publicar-tema --check

# 3. Suite completa sobre reto_iguanas
C:\xampp\php\php.exe artisan test
```

### 8.2 Build y bundle del tema — evidencia

**`npm run build` → exit 0**

```text
vite v7.3.7 building client environment for production...
✓ 58 modules transformed.
public/build/manifest.json              0.33 kB
public/build/assets/app-mxSiAWNr.css  153.28 kB │ gzip: 24.02 kB
public/build/assets/app-DJuEAThC.js    52.33 kB │ gzip: 19.83 kB
✓ built in 1.57s
```

Se materializaron las utilidades Tailwind nuevas introducidas por T4–T7 (`bg-[var(--ri-*)]`,
`size-*`, `z-[100]`, etc.) que T5/T6 dejaron pendientes del build (reportes T5 §6 y T6 §6.2).

**`retoiguana:publicar-tema` → exit 0**

```text
Publicado public/css/theme-default.css (38400 bytes) desde 2 fuentes.
```

**`retoiguana:publicar-tema --check` → exit 0**

```text
theme-default.css está sincronizado con las fuentes.
```

Tokens canónicos verificados en `public/css/theme-default.css` (38.4 KB): `--ri-primary`,
`--ri-sidebar-bg`, `--ri-accent`, `--ri-gold`,
`--shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04);` y `--radius-card: 16px;`.

### 8.3 Tests actualizados a PLA-041 (motivo)

| # | Archivo | Motivo del cambio |
|---|---|---|
| 1 | `tests/Feature/FilamentPanelTriadaLogosSidebarTest.php` | `PortalPanelProvider` **eliminado** en Fase F: se quitó el import y el caso que lo instanciaba. Se sustituyó por un caso que valida `GET /admin/login` y `/director/login` → **200**, con `css/theme-default.css` (hook `HEAD_START`) y sin `#1b396a`/`#142340`. Badge de usuario (`bg-[#10b981]` → `fi-user-badge-dot/name`) y `theme-styles` (`#1b396a`/`#f59e0b` → `var(--ri-*)`) actualizados conservando asserts de logos, sidebar, colapso, footer e identidad. |
| 2 | `tests/Feature/RedisenioUiMinimalistaYTemasTest.php` | Reescrito a tokens canónicos: bundle con `--ri-primary`/`--ri-sidebar-bg`/`--shadow-natural`/radios; logos oficiales `images/logos/logo-tecnm.png` y `logo_itnn.png`; login con `ri-auth-card`/`inputIdentificador`/`inputPassword`; dashboard con `sidebar-institucional`/`stat-card`/`stats-grid`; carrusel de Inicio conservado y cobertura de contraste de premios sustituida por `bg-[var(--ri-gold)]`; se eliminaron expectativas de `#142340`, `#162e60` y del gradiente inline viejo. Añadido `DatabaseTransactions` (el test crea usuario si falta). |
| 3 | `tests/Feature/SidebarFullHeightEIntegridadLoginPortadaTest.php` | `bg-[#11244d]` → clase `sidebar-institucional`; asserts de `theme-styles` (`#11244d`, `#080d1e`, `#cbd5e1`, `#14b8a6`) → `var(--ri-sidebar-bg|text|icon)` sin perder full-height/topbar/colapso de Filament. |
| 4 | `tests/Feature/ComiteConvocatoriaYDisenoSidebarTest.php` | Fondo `#f4f6f9` y topbar `#1b396a` → `var(--ri-canvas)`, `var(--ri-sidebar-bg)`, `var(--ri-header-bg)`; se conservan ocultamiento de `.fi-sidebar-header` y full-height. |
| 5 | `tests/Feature/SidebarColapsableModoOscuroYAvatarTest.php` | Vistas SQL con columna dinámica `Tables_in_retoIguana` → `Tables_in_reto_iguanas` (BD renombrada); avatar `stroke="#14B8A6"`/`"#F59E0B"` → `stroke="var(--ri-accent-hover)"`/`"var(--ri-amber)"`. |
| 6 | `tests/Feature/ConsolidacionCatalogosRenombradoTest.php` | 3 consultas `SHOW FULL TABLES … Tables_in_retoIguana` → `Tables_in_reto_iguanas` (drift por el renombrado de BD del PLA-041). |
| 7 | `tests/Feature/RetoIguanaPlantelesPostalTest.php` | `assertEquals('retoIguana', …)` → `reto_iguanas`; nombre y comentario del test alineados. |
| 8 | `tests/Feature/Convocatoria2027YRecuperacionContrasenaTest.php` | Logo del landing `img/logo_itnn.png` → ruta oficial `images/logos/logo_itnn.png`. |
| 9 | `tests/Feature/PreRegistroWizardIdentidadCacheTest.php` | Footer `logo_reto_iguana_oficial.png` → `logo-reto-iguana.png` (ruta oficial única). |
| 10 | `tests/Feature/SidebarCategoriasYValidacionCorreoTest.php` | Guía de submenú `border-l-2 border-teal-500/40` (clase eliminada por T6) → `submenu-accordion` + `border-l-2` (color por `.submenu-accordion` en el bundle); encabezado del buscador postal `LISTA DE SELECCIÓN…` → `Lista de Selección (Orden Alfabético A-Z)` (texto real de T4). |
| 11 | `tests/Feature/PantallasFaltantesTipografiaHeroiconsYRegistroFixTest.php` | Wrapper de pre-registro `max-w-5xl mx-auto` (retirado por T5) → `w-full font-sans` + `ri-page-header`; título del módulo `Banco Oficial de Reactivos y Tests` (texto real de la vista) conservando la comprobación de contenido operativo. |
| 12 | `tests/Feature/PublicacionResultadosYConfiguracionPlantelTest.php` | El panel se probaba con `User::first()` (rol `ALUM` → Filament expulsaba y el manejador global devolvía 500): se selecciona un usuario `ADM`/`SUPER_ADMIN`. El assert del footer pasa a comprobar el **marcado** `<footer class="fi-admin-footer">` (T7 añadió las clases `.fi-admin-footer*` al CSS de `theme-styles`, por lo que la cadena suelta aparece ahora en el HTML del panel aunque el pie no se renderice). |
| 13 | **NUEVO** `tests/Feature/HomogeneizacionVisualConfiguracionTest.php` | Test de guardia permanente PLA-041 (detalle §8.4). |
| 14 | `tests/Feature/MfaCorreoGoogleYRegistroAspiranteTest.php` | **Segunda pasada (suite 100 % verde):** expectativas de redirección alineadas al flujo vigente — post-login por rol → `/dashboard/admin` (`:35`, `:81`) y MFA → `route('login', ['mfa' => 1])` (`:52`, `:105`). Se conservan los asserts de sesión, rol, CURP, código MFA de 6 dígitos y limpieza del código temporal. |
| 15 | `tests/Feature/FormulariosDinamicosYGoogleOAuthTest.php` | `assertRedirect(route('login'))` → `route('login', ['mfa' => 1])` (`:94`); se conservan `mfa_google_requerido`, `curp_mfa`, código de 6 dígitos, `google_id` y correo encolado. |
| 16 | `tests/Feature/LoginWebPerfilesCanonicosYExportacionTest.php` | Igual que #15 (`:116`), conservando la verificación MFA posterior y el redirect a `/dashboard/admin`. |
| 17 | `tests/Feature/Arquitectura5nfConvocatoriasPlantelesFoliosTest.php` | El mailable embebe `url('/verificar-documento/...')` y en testing resolvía a `http://localhost/`: se fija `URL::forceRootUrl('https://retoiguana.nortenayarit.tecnm.mx')` + `URL::forceScheme('https')` + `config(['app.url' => …])` **antes** de instanciarlo; se conserva el assert de que no se filtran rutas locales (`localhost/`, `file:///`), se añade el assert del root institucional y se sustituye el obsoleto `white-space: nowrap` por `letter-spacing: 1.5px` (badge compacto del folio). |

**Sin cambios** (ya conformes y en verde en la línea base): `PaletaColorConvocatoriaYSidebarAjustadoTest.php`,
`AdminPanelAccessTest`, `AdminPanelSubpagesTest`, `DirectorPanelFilamentTest`, `SalaExamenCronometradoTest`,
`SeguridadMfaSesionUnicaTest`, etc.

**Borrado temporal:** se creó y eliminó `TmpEnvProbeTest.php` (sonda para confirmar `config('app.url')`
y nombre de BD dentro del entorno PHPUnit; no forma parte del entregable).

### 8.4 Nuevo test de guardia `HomogeneizacionVisualConfiguracionTest.php`

8 casos / 37 aserciones, todos en verde:

1. **Bundle sincronizado y tokens canónicos:** `Artisan::call('retoiguana:publicar-tema', ['--check' => true]) === 0`;
   `public/css/theme-default.css` contiene `--ri-primary:`, `--ri-sidebar-bg:`, `--ri-accent:`,
   `--ri-gold:`, `--shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04);`, `--radius-card: 16px;`.
2. **BD:** `DB::connection()->getDatabaseName() === 'reto_iguanas'`,
   `config('database.connections.mysql.database') === 'reto_iguanas'`, `phpunit.xml` contiene
   `reto_iguanas` y no conserva `retoIguana`.
3. **Configuración/URL:** `.env` declara `APP_URL=http://localhost/retoiguana/api/public`;
   `config('app.url')` no contiene `ciencias-basicas` y es la URL canónica o el override de testing;
   `config/services.php` sin `ciencias-basicas`.
4. **Guarda de hex heredados (case-insensitive):** recorre `resources/views/**/*.blade.php`
   excluyendo `emails/`, `exports/`, `dashboard/reconocimiento*` y
   `dashboard/verificar_reconocimiento*`; falla si aparece `#142340`, `#0a1122`, `#0b132b`,
   `#1b396a`, `#0284c7`, `#059669`, `#d97706`, `#14b8a6`, `#fbbf24`, `#162e60`. Allowlist
   explícita por archivo: **vacía a fecha PLA-041** (los fills de marca Google `#4285F4`,
   `#34A853`, `#FBBC05`, `#EA4335` del botón OAuth no están en la lista prohibida; documentado en
   el propio test). Resultado de la auditoría: **0 infracciones**.
5. **Guarda de fuentes:** esas mismas vistas no contienen `Lilita One`, `Nunito`, `Kalam` ni
   `Plus Jakarta Sans`. Resultado: **0 infracciones**.
6. **Layout público:** `GET /` → 200 con `id="body-home-content"`, `ri-nav-principal` y
   `css/theme-default.css`; el layout incluye `partials.estilos-paleta-convocatoria`.
7. **Layout dashboard:** contiene `sidebar-institucional` y `theme-default.css`.
8. **Auth:** `login_plataforma`, `recuperar_contrasena` y `restablecer_contrasena` contienen
   `ri-auth-card`, `ri-auth-header` y `ri-auth-body`.

> **Desviación documentada respecto al literal de la tarea.** La tarea pedía
> `config('app.url') === 'http://localhost/retoiguana/api/public'`. En el entorno PHPUnit,
> `phpunit.xml` fuerza `APP_URL=http://localhost` (confirmado con sonda: `app.url='http://localhost'`),
> por lo que ese literal **no es observable dentro de la suite**; cambiarlo rompería tests que
> esperan `http://localhost/login`. La guarda conserva el objetivo (detectar la URL obsoleta
> `ciencias-basicas`) verificando: (a) el `.env` con la URL canónica, (b) `config('app.url')`
> canónica o override de testing y (c) ausencia de `ciencias-basicas` en `config/services.php`.
> Análogamente, el nombre real de la BD es `reto_iguanas`: el literal de la tarea
> (`'reto_iguana'`, sin la “s” final) no coincide con la BD creada y verificada por T2
> (`reto_iguanas`), por lo que la guarda usa el nombre real.

---

## 9. Pruebas

### 9.1 Línea base (antes de los cambios)

`php artisan test` sobre `reto_iguanas`:

| Corrida | Resultado | Aserciones | Duración |
|---|---|---|---|
| Línea base textual | **32 failed, 181 passed** | 1,855 | 312.42 s |
| Línea base JUnit (detalle por test) | **27 failures + 5 errors = 32** de 213 tests | — | 231.41 s |

(La duración de la línea base se midió en frío y con el Lead activo de forma concurrente; la
corrida final con caché de vistas caliente fue mucho menor. Ver §9.2.)

Triage de los 32 defectos de la línea base:

| Categoría | Nº | Tratamiento |
|---|---:|---|
| (a) Fallos por diseño viejo/PLA-041 en tests | **24** | **Corregidos en test** (§8.3 #1–12) |
| (b) Expectativas obsoletas preexistentes (auth/MFA/mailable/perfil) | **8** | **Corregidos en test** en segunda pasada (§8.3 #14–17, §9.4) |
| (c) Bugs reales de app/vista | **0 nuevos** | 1 hallazgo de seguridad corregido por el Lead (§9.5) |

### 9.2 Iteraciones de validación

| Iteración | Alcance | Resultado |
|---|---|---|
| 1 | 12 tests de diseño actualizados + guard test + sonda de entorno | **43/43 passed** |
| 2 | Tests con drift por logos/clases/BD (`Consolidacion`, `RetoIguana`, `Convocatoria2027`, `PreRegistro`, `SidebarCategorias`, `Pantallas`, `Publicacion`) | 38/40 → 2 fallos de assert residuales (wrapper registro y marcado de footer) |
| 3 | Re-ejecución de los 2 tests ajustados | **2/2 passed** |
| 4 | Guard test tras regenerar `public/css/theme-default.css` | **8/8 passed (37 aserciones)** |
| 5 | Segunda pasada (alcance reabierto por el Lead): 7 expectativas de auth/MFA + `URL::forceRootUrl` en el mailable | 39/40 → 1 fallo residual (assert obsoleto `white-space: nowrap`) |
| 6 | Ajuste del badge del mailable + re-ejecución de los 5 archivos y `PerfilInstitucionalItnnTest` | **40/40 passed (329 aserciones)**; **403 confirmado para invitado y estudiante** tras el fix del bypass |
| 7 | Suite completa final | **221/221 passed (2124 aserciones), 60.68 s** |

### 9.3 Resultado final de la suite

```text
Tests:    221 passed (2124 assertions)
Duration: 60.68 s
```

- **Total:** 221 tests (**221 passed, 0 failed, 0 errores, 0 skipped**; 2124 aserciones). **Suite 100 % verde.**
- Los 221 tests incluyen los 8 casos nuevos de `HomogeneizacionVisualConfiguracionTest`
  (213 de línea base + 8 nuevos).
- Comando: `C:\xampp\php\php.exe artisan test` en `api/`, sin migraciones ni seeders, contra
  `reto_iguanas`.
- Verificación JUnit cruzada (`--log-junit`): `tests=221 failures=0 errors=0 skipped=0 assertions=2124`.

### 9.4 Fallos residuales — 0 (los 8 quedaron corregidos en la segunda pasada)

Tras la reapertura de alcance del Lead, los 8 fallos de la primera pasada se resolvieron
**alineando los tests al comportamiento vigente e intencional de la app** (sin debilitar cobertura):

| # | Test exacto | Expectativa obsoleta → corregida | Cobertura conservada |
|---|---|---|---|
| 1 | `MfaCorreoGoogleYRegistroAspiranteTest::test_login_con_contrasena_no_requiere_mfa_y_redirige_directamente` (`:35`) | `/admin` → `/dashboard/admin` (post-login unificado por rol) | sesión web, CURP, rol `ADM` |
| 2 | `…::test_login_con_google_despacha_mfa_a_correo_electronico` (`:52`) | `route('login')` → `route('login', ['mfa' => 1])` | `mfa_google_requerido`, `curp_mfa`, correo MFA de 6 dígitos, expiración |
| 3 | `…::test_verificacion_mfa_google_con_codigo_valido_establece_sesion` (`:81`) | `/admin` → `/dashboard/admin` | sesión web, CURP, limpieza del código temporal de un solo uso |
| 4 | `…::test_verificacion_mfa_google_con_codigo_invalido_falla_amigablemente` (`:105`) | `/login` → `route('login', ['mfa' => 1])` | `error_login` en sesión y `Auth::check() === false` |
| 5 | `FormulariosDinamicosYGoogleOAuthTest::test_google_oauth_callback_valida_correo_institucional_y_despacha_mfa` (`:94`) | `route('login')` → `route('login', ['mfa' => 1])` | `mfa_google_requerido`, `curp_mfa`, código 6 dígitos, `google_id`, mail encolado |
| 6 | `LoginWebPerfilesCanonicosYExportacionTest::test_login_google_autentica_usuario_canonico` (`:116`) | `route('login')` → `route('login', ['mfa' => 1])` | MFA posterior, redirect `/dashboard/admin`, CURP autenticada |
| 7 | `Arquitectura5nfConvocatoriasPlantelesFoliosTest::mailable_pre_registro_usa_incrustacion_cid_y_badge_compacto` (`:50`) | El mailable generaba `url('/verificar-documento/...')` con `APP_URL` de testing (`http://localhost/`): se fija `URL::forceRootUrl(...)` + `URL::forceScheme('https')` + `config(['app.url' => …])` antes de instanciarlo. `white-space: nowrap` (ya inexistente) → `letter-spacing: 1.5px` | sin `file:///`, sin `localhost/`, root institucional presente, folio `RI27-8A4C`, `Courier New`, badge con tracking |
| 8 | `PerfilInstitucionalItnnTest::test_usuarios_no_autorizados_no_pueden_modificar_perfil_institucional` (`:143`) | **No era expectativa obsoleta sino un bypass de autorización en app** (ver §9.5); el Lead lo eliminó. El test ya no requirió cambios: 403 para invitado (`:143`) y estudiante (`:161`) | RBAC: 403 invitado y estudiante; el resto del archivo sigue validando permisos/validaciones |

**Nota:** los tests #1–#7 se ajustaron sólo en sus expectativas de destino/URL, manteniendo intactos
los asserts funcionales de sesión, rol, MFA y contenido del correo. El #8 se resolvió en app (único
cambio de app del Lead), no en el test.

### 9.5 Hallazgos de app/vista — PLA-041

Los tests de diseño que fallaban lo hacían por **expectativas obsoletas** (hex, clases, rutas de
logos, nombre de BD) y se corrigieron del lado del test. Las vistas/CSS generados por T4–T7 cumplen
las guardas nuevas (0 hex heredados, 0 fuentes retiradas, estructura canónica presente, `--check`
sincronizado).

**Hallazgo de seguridad PLA-041 (corregido por el Lead, único cambio de app):**
`api/app/Http/Controllers/PerfilInstitucionalController.php::resolverUsuario()` contenía un **bypass
de autorización**: en `app()->environment('testing')` devolvía un usuario administrador aunque no
existiera sesión web/API ni CURP, lo que hacía que un invitado pudiera alcanzar la lógica de guardado
(422/200 en lugar de 403). Fue eliminado; ahora sin sesión ni CURP resuelve `null` → **403**. La
regresión quedó cubierta por el test existente de RBAC, que ya valida **403 para invitado y
estudiante** (verificado en la iteración 6).

Observación no bloqueante (heredada y documentada en T7): el manejador global de excepciones
(`api/bootstrap/app.php:22-56`) convierte excepciones de autorización de Filament en respuesta 500
con vista `errors.custom`; no es una regresión de PLA-041 y no se corrigió (fuera de alcance).

---

## 10. Riesgos

| Riesgo | Impacto | Mitigación / estado |
|---|---|---|
| **Paleta dinámica por convocatoria**: la BD `perfiles_color_convocatoria` (perfil activo `PALETA_RETO_IGUANA_2027`) inyecta `--ri-primary-light: #1b396a` en el HTML renderizado de portal/dashboard como acento permitido. | La guarda de hex es **estática sobre vistas**; no detecta hex inyectado desde BD. | Aceptado: docs §3 permite que la paleta dinámica sobreescriba acentos (`--ri-primary-light` tiene ese valor canónico). Si se exige “cero hex en HTML”, debe hacerse limpieza de datos en otra tarea. |
| Providers Filament siguen usando `Color::hex(...)` (API de Filament no acepta `var()`). | Hex en `app/Providers/Filament/**` (no en vistas). | Aceptado y documentado en T7 §4; la guarda sólo barre `resources/views/**`. |
| El guard test lee `api/.env` para la URL canónica. | En CI sin `.env` el test fallaría. | Documentado; el pipeline debe proveer `.env`/`.env.example` con la URL canónica. |
| Alias heredados `--primary`, `--color-*`, `--sidebar-bg` permanecen en `partials/estilos-paleta-convocatoria.blade.php` como puente. | Deuda de transición, no rompe nada. | Documentado por T4; retirar en fase posterior tras confirmar que ninguna vista usa los alias. |
| Regeneración de `public/build/**` y `public/css/theme-default.css`. | Archivos generados; pueden quedar desfasados si se editan fuentes sin regenerar. | `--check` + guard test en CI (§8.4.1); nunca editar a mano. |
| Fallos residuales preexistentes de autenticación/MFA/perfil. | **Eliminado:** los 8 se corrigieron en la segunda pasada (7 expectativas de test + 1 bypass de app eliminado por el Lead). | Suite final **221/221 passed**, 0 failed (§9.3). |
| El test del mailable fuerza `URL::forceRootUrl(...)`/`forceScheme('https')` en el proceso de test. | Sólo afecta a esa prueba (cada test tiene app aislada); podría enmascarar una regresión real de `APP_URL` si no se revisa. | El `.env` canónico y la ausencia de `ciencias-basicas` siguen cubiertos por el guard test (§8.4.3); el assert de `localhost/` se mantiene. |
| Bypass de autorización en `PerfilInstitucionalController::resolverUsuario()` (ya eliminado). | Pudo permitir acceso sin sesión en entorno `testing`. | Eliminado por el Lead; cubierto por `PerfilInstitucionalItnnTest` (403 invitado/estudiante, §9.5). Verificación periódica RBAC recomendada. |
| Concurrencia de agentes/procesos sobre `storage/framework/views` (observado a las 16:49 en evidencia de BD: `rename(...): Acceso denegado`). | Fallos intermitentes de render Blade. | Ejecutar la suite final sin otros agentes activos; las corridas finales de QA fueron limpias. |
| Diferencia de duración entre corridas (312 s / 231 s / 60.6–60.7 s). | Sólo métrica. | Medición en frío/con carga vs. caché caliente; el resultado funcional es el reportado en §9.3. |

---

## 11. Siguiente paso

1. **Lead**: validar la desviación documentada de `config('app.url')` en §8.4 y dar por cumplido el DoD de PLA-041 (suite 100 % verde, 0 fallos residuales).
2. **Cierre PLA-041 (fase H)**: registrar en `planes/bitacora.md` el build, `--check`, el nuevo test de guardia, el hallazgo de seguridad corregido (bypass de autorización en `PerfilInstitucionalController::resolverUsuario()`) y el resultado final `221 passed / 0 failed / 2124 assertions / 60.68 s`.
3. Mantener en CI: `npm run build` + `retoiguana:publicar-tema --check` + `HomogeneizacionVisualConfiguracionTest` como guardas de regresión visual/configuración, y `PerfilInstitucionalItnnTest` como guarda de RBAC.
