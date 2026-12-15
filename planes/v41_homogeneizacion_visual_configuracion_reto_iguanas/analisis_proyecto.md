# Análisis del Proyecto — Base documental para PLA-041

> **Tarea:** T1 (task-1) · **Rol:** analista documental · **Fecha de instantánea:** 2026-10-22 16:42–16:55 h (America/Mazatlan)
> **Método:** solo lectura sobre el repositorio y el entorno local; sin migraciones, seeders, `artisan test`, ni escrituras fuera de este archivo.
> **Nota de estado:** PLA-041 ya está en ejecución mientras se tomó esta instantánea. `docs/sistema-diseno-visual.md` (195 líneas), la reescritura de `resources/css/tokens.css` + `resources/css/themes/theme-default.css` + `public/css/theme-default.css` y el comando `retoiguana:publicar-tema` aparecieron a las 16:44 h, después de la lectura base. Las referencias a los tres CSS con **“estado base”** corresponden a la versión previa (SHA-256 abreviados incluidos); el resto del repositorio (`resources/views/**`, `app/**`, configuración) no había sido modificado a esa hora.

---

## 1. Inventario del proyecto

### 1.1 Estructura real (raíz `C:\xampp\htdocs\retoiguana`, 30,046 archivos / 526.5 MB)

| Ruta | Contenido | Evidencia / tamaño |
|---|---|---|
| `api/` | Aplicación Laravel completa (21,684 archivos): `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`, `deployment_v7/`, `update_package/`, `lang/` | 21,684 archivos; `vendor` 17,212 archivos / 98.1 MB; `node_modules` 3,666 / 46.4 MB; `storage` 70.5 MB |
| `docs/` | Documentación fuente: 7 `.docx`, 2 `.pdf`, 6 `.png`, 4 `.zip` SEPOMEX, `evolucion_historica.md`, `retoiguana.txt`, `favicon (3).ico`, `Teki.jpg` | 28 archivos |
| `planes/` | `bitacora.md` (32.7 KB) + 41 planes `v1…v40` y `v41` (cada uno con `plan_de_accion.md`) | 41 carpetas |
| `python/` | `analitica_psicometrica.py`, `servidor_analitica.py`, `generador_actas_constancias.py`, `test_analitica.py` | 4 scripts + `__pycache__` |
| `scripts/` | ETL de planteles/catálogo, generador de banner, monitoreo de recursos | 4 scripts |
| `scratch/` | 25 scripts PHP de inspección/one-shot de BD (no forman parte del producto) | 25 archivos + `__pycache__` |
| `ejemplo/` | Proyecto legado ajeno (media player/`db_media_player.sql`, zips `update_v*`) | 8,236 archivos / 56.8 MB |
| `.agents/` | Configuración local de agentes | 13 archivos |
| `AGENTS.md` | Reglas maestras del proyecto (raíz) | 6,473 B |
| `produccion_db.sql` | **Vacío (0 B)** | mtime 2026-05-14 |

**Hallazgo de entorno:** existe una **segunda copia completa del proyecto** en `C:\xampp\htdocs\ciencias-basicas` (30,036 archivos / 514.5 MB, sin `.git` en ninguna de las dos). Su `api/.env` es **idéntico** (SHA-256 `3EEA7DD09F033A77`) al de `retoiguana`, y la BD legada `ciencias_basicas` sigue en MariaDB (27 tablas). Esto explica la `APP_URL` desalineada (§6).

### 1.2 Aplicación (`api/`): piezas clave

- **Paneles Filament** (`app/Providers/Filament/`): `AdminPanelProvider` (`id=admin`, `path=admin`, `->default()`), `DirectorPanelProvider` (`id=director`, `path=director`) y un tercero **no registrado**: `PortalPanelProvider` (`id=admin`, `path=panel`, `->default()`). Contenido: 10 `*Resource.php` (Convocatoria, Preregistro, SeguimientoPreRegistro, ReactivoAuditoria, EvaluadorPlantel, PlantelConfiguracion, IdentidadInstitucional, PlantillaReconocimiento, DocumentoExpedido…), 1 `*Page.php`, 1 `*Widget.php`.
- **Portal público Livewire** (`app/Livewire/`): `Paginas\{Inicio, Convocatorias, Categorias, Cronograma, Premiacion, Resultados, Contacto, Privacidad, Terminos, VerificarDocumento}`, más `RegistroAspirante`, `EvaluacionPsicometricaAspirante`, `SalaExamen`, `ActivarCuenta`.
- **Dashboards Blade** (`resources/views/dashboard/`, 28 archivos): `admin.blade.php` (1,598 líneas), `evaluador.blade.php` (808), `examen.blade.php` (741), `perfil_institucional/formulario.blade.php` (2,006), `modulos/seccion_*.blade.php` (26 secciones), `reconocimiento*`.
- **Componentes “Postales”** (`resources/views/components/`): `buscador-codigo-postal.blade.php`, `buscador-plantel-procedencia.blade.php`, `tab-menu-panel.blade.php`, `sidebar-dashboard.blade.php`, `theme-toggle.blade.php`, `user-avatar.blade.php`, `layouts/app.blade.php`; más 40 parciales en `resources/views/partials/` (header/footer/logos/sidebar/paleta).
- **Vistas**: 111 `*.blade.php` en total (`auth` 4, `dashboard` 28, `emails` 5, `errors` 1, `exports` 1, `filament` 8, `layouts` 2, `livewire` 14, `partials` 40, `components` 7).
- **Base de datos**: 30 migraciones, 6 seeders, 13 controladores, modelos de dominio en español **y** modelos legados en inglés (`Question`, `Exam`, `ExamSchedule`, `StudentAnswer` siguen existiendo en `app/Models`).
- **Rutas** (`routes/`): `web.php` 129 líneas (login único `/login` → `LoginWebController:62`; dashboards `/dashboard/{admin,evaluador,examen}` como `Route::view`; módulos dinámicos; exportaciones) y `api.php` 93 líneas (JWT: `/api/login`, recuperación/restablecimiento).

---

## 2. Stack real verificado vs declarado

| Componente | Declarado (AGENTS.md / docs) | Real verificado | Evidencia (comando / archivo) | Impacto |
|---|---|---|---|---|
| PHP | 8.3+ (`AGENTS.md:16`) | **8.2.30** ZTS VC++2019 x64 | `C:\xampp\php\php.exe -v` | Sin `json_validate()`, constantes de clase tipadas ni `#[\Override]` (8.3); `composer.json` exige `^8.2`. Documentar o actualizar XAMPP. |
| Laravel | 13 (`AGENTS.md:16`) | **12.70.0** | `php artisan --version`; `composer.lock` y `vendor` = `v12.70.0`; `composer.json` `"laravel/framework": "^12.0"` | Laravel 13 no existe en el lock; cualquier guía que asuma 13 es incorrecta. README dice 11.x. |
| Filament | “Filament” (sin versión) | **v5.10.2** | `composer.lock` / `vendor/composer/installed.json` | APIs de Filament 5 (`Color::hex`, `Width::Full`); no aplicar ejemplos de v3/v4. |
| Livewire | “Livewire” (sin versión) | **v4.4.7** | `composer.lock` | Alineado a Filament 5. |
| Autenticación | JWT (`tymon/jwt-auth`) + sesión web | **tymon/jwt-auth 2.3.0**, `laravel/sanctum v4.3.2`, sesiones `file` | `composer.lock`; `.env:31` | Doble esquema (JWT API + guard web); no unificado. |
| MySQL | MySQL 8.0 (`AGENTS.md:16`) | **MariaDB 10.4.32** | `mysql.exe -u root -e "SELECT VERSION();"` | Motor distinto (no solo versión): sin `JSON_TABLE` de MySQL 8, con utilidades/sintaxis propias de MariaDB; el DDL con SP/vistas/triggers del proyecto es dependiente del motor. |
| Redis | Redis (caché, colas, sesiones, temporizadores) | **No instalado**: extensión `redis` ausente y `redis-cli` no está en PATH; `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=file` | `php -m`; `.env:31,39,41` | Los “temporizadores Redis” del plan v8 no operan en este entorno; el cronómetro depende de BD/servidor. |
| Pest | Pest/PHPUnit (`AGENTS.md:16` y DoD) | **Solo PHPUnit 11.5.55** (`packages-dev`); no hay `pestphp/pest` ni `tests/Pest.php` | `composer.lock` | La convención de pruebas es PHPUnit clásico (`tests/Feature/*Test.php`). |
| Composer | — | 2.8.12 (con PHP 8.2.30), `composer.lock` content-hash `10261f3e…`, 429,910 B | `composer --version`; lock | Lock coherente con `vendor`. |
| Node/Tailwind | Tailwind CSS (identidad ITNN) + Vite | `package.json`: Tailwind **v4** (`@tailwindcss/vite ^4`), Vite 7; `public/build/manifest.json` con `app-BrF3V6FP.css` (212 KB) | `api/package.json`; `vite.config.js` | Tailwind 4 sin `tailwind.config.js`: los tokens viven en `@theme`/`:root`. |
| BD activa | `retoIguana` | `retoIguana`: **123 tablas + 42 vistas**; BD legada `ciencias_basicas`: 27 tablas | `information_schema` (solo lectura) | Renombrar a `reto_iguanas` implica actualizar `.env`, `config/database.php` y `phpunit.xml` (en curso por T2). |

> Conclusión: **Laravel 13 / PHP 8.3+ / MySQL 8.0 / Redis / Pest son aspiracionales, no el estado del entorno.** Toda la documentación de PLA-041 debe hablar de Laravel 12.70, PHP 8.2, MariaDB 10.4, PHPUnit y caché/colas en archivo.

---

## 3. Línea de tiempo de decisiones visuales (v17 → v40)

Fuente: `planes/bitacora.md:28-51` (todas **Completado** salvo v40 → **En Ejecución**, `bitacora.md:51`).

| Plan | Fecha | Decisión visual / entregable | Estado |
|---|---|---|---|
| **v17** | 2026-10-16 | Adopta la **paleta del póster** (`docs/Convocatoria_.png`: rey, marino, naranja, iguana, oro, cielo) y **sustituye** el teal `#0F766E` de AGENTS.md; tokens CSS + componentes `ri-*`; plantilla maestra Blade de 3 secciones; SPA `wire:navigate`; paneles Filament full-width | Completado |
| v18–v23 | 16-oct | Wizard de pre-registro, identidad en caché, DDL/triggers, desacoplamiento de carreras, uppercase, 5NF/Zero-Trust, renombrado `cat_*`. Sin cambios cromáticos mayores (continúa la identidad v17) | Completado |
| **v24** | 16-oct | Paleta de paneles Filament: `primary #1b396a`, `danger #9d2449`, `success #059669`, `warning #d97706`, `info #0284c7` (`v24…/plan_de_accion.md:10`); tríada de logos + sidebar colapsable central | Completado |
| v25–v30 | 16–19 oct | Logos en header, retiro de footer admin, periodos, responsivas, login único (`/login`) con RBAC, resultados scoped | Completado |
| **v31** | 19-oct | Sidebar full-height; homologa `#11244d` / `#080d1e`, acentos `#0f766e`/`#14b8a6`, ámbar `#f59e0b`/`#facc15` (`v31…/plan_de_accion.md:15-17`); login con portada de convocatoria | Completado |
| **v32** | 19-oct | Tipografía oficial **Inter + Montserrat**, Heroicons descriptivos, 14 pantallas del sidebar | Completado |
| **v33** | 19-oct | Header con marca, sidebar bajo topbar, **paleta dinámica por convocatoria** desde BD (`perfiles_color_convocatoria`) + parcial `estilos-paleta-convocatoria.blade.php` | Completado |
| v34 | 19-oct | Validaciones de datos, directorio EMS, reordenamiento de pre-registro (sin rediseño) | Completado |
| **v35** | 19-oct | `@custom-variant dark` en Tailwind v4, contraste WCAG AA, tipografía Inter/Montserrat, búsqueda postal dual | Completado |
| **v36** | 19-oct | Gradientes inline `#11244d → #0f766e`, separadores y acordeón del sidebar, buscador postal en mayúsculas | Completado |
| **v38** | 20-oct | Rediseño minimalista: curvas 12–16 px, sombras `0 4px 20px rgba(0,0,0,.04)`, doble logo TecNM/ITNN, **arquitectura CSS modular `theme-default.css`** (fuente `resources/css/themes/` + copia `public/css/`), declarando `#0F766E/#FACC15/#11244D` (`v38…/plan_de_accion.md:80`) | Completado |
| **v39** | 20-oct | Contraste: fuerza `background: #142340 !important` en `.sidebar-institucional` (`v39…/plan_de_accion.md:31,79`), 14 px/24 px en sidebar, dropdown y carrusel; premios con gradiente inline `#11244d → #162e60 → #0f766e` (`v39…:83`) | Completado |
| **v40** | 20-oct | Tarjeta única de autenticación (Login/Recuperación/Restablecimiento) en `#body-home-content`; claro `#FFFFFF` + oscuro `#11244d`; persistencia de tema en `/usuario/preferencias`; consolidación de `theme-default.css`; entregables incluyen `tests/Feature/HomogeneizacionAuthYTemasDashboardTest.php` | **En Ejecución** |

**Pendientes heredados de v40** (verificado, no ejecutado):

- `tests/Feature/HomogeneizacionAuthYTemasDashboardTest.php` **no existe**; el resto de entregables sí (`partials/dashboard-sidebar.blade.php`, 389 líneas; `auth/login_plataforma.blade.php`, 621; `auth/recuperar_contrasena.blade.php`, 116; `auth/restablecer_contrasena.blade.php`, 202).
- `#body-home-content` sólo existe en `components/layouts/app.blade.php:208`; la sala de examen y el dashboard no lo usan.
- `layouts/dashboard.blade.php` conserva su bloque `<style>` de 358 líneas (61–418) y `!important` cromáticos (53): el objetivo “sidebar sin CSS inline” no se cumplió.

---

## 4. Paleta canónica y conflictos

### 4.1 Paletas declaradas (evidencia)

| Fuente | Valores declarados | Evidencia |
|---|---|---|
| AGENTS.md (identidad ITNN) | Teal `#0F766E`, Amarillo `#FACC15` | `AGENTS.md:59`; origen en `docs/retoiguana.txt:811-819` (`primario #0F766E`, `secundario #FACC15`, `fondo #F9FAFB`) |
| Póster oficial (autoridad visual) | Azul rey, azul marino, naranja, verde iguana, amarillo oro, celeste | `docs/Convocatoria_.png` (leída con `read_image`): banner “CONVOCATORIA OFICIAL” en azul rey, banda “Periodo: Enero–Junio 2027” en marino, cinta “OLIMPIADA DEL CONOCIMIENTO” y numerales 1-9 en naranja, mascota iguana verde lima con cresta oro, fondo celeste. Confirma la derivación de tokens. |
| Plan v17 (tabla de tokens) | rey `#1A4FD6`, marino `#11244D`, naranja `#F7650F`, iguana `#5BB12A`, oro `#FFC81F`, cielo `#E3F0FF`; decisión explícita de sustituir el teal de AGENTS.md | `v17…/plan_de_accion.md:17,34-39` |
| Plan v24 (Filament) | `#1b396a`, `#9d2449`, `#059669`, `#d97706`, `#0284c7` | `v24…/plan_de_accion.md:10`; replicado en `AdminPanelProvider.php:39-46` y `DirectorPanelProvider.php:39-43` |
| Planes v31/v33 | `#11244d`/`#080d1e`, `#0f766e`/`#14b8a6`, `#f59e0b`/`#facc15`; paleta dinámica desde BD | `v31…:15-17`; `v33…:26-32` |
| Plan v38 | `#0F766E`, `#FACC15`, `#11244D` | `v38…:80` |
| Plan v39 | `#142340` forzado inline; gradiente `#11244d → #162e60 → #0f766e` | `v39…:31,79,83` |

### 4.2 Implementaciones (estado base, previo a PLA-041)

| Archivo | Paleta implementada | Evidencia |
|---|---|---|
| `api/resources/css/tokens.css` (139 líneas, SHA-256 `7AC8BEDD…`) | Paleta del póster en escalas 50→950: `rey #1a4fd6`, `marino #11244d`, `naranja #f7650f`, `iguana #5bb12a`, `oro #ffc81f`, `cielo #e3f0ff`; semánticos `--color-primario: rey-600`, `--color-acento: naranja-500`, `--color-exito: iguana-600` | `tokens.css:5-12` (regla “nunca hex sueltos”), `24-99` (escalas), `102-113` (semánticos) |
| `api/resources/css/themes/theme-default.css` (382 líneas, SHA-256 `CED9E5A0…`) | `--color-primary #11244d`, `--color-primary-light #1b396a`, `--color-accent #0f766e`, `--color-gold #facc15`, `--color-amber #f59e0b`, `--color-guinda #9d2449`; claro `#ffffff`; oscuro `#11244d` + contenido `#f8fafc` | `:root` 19-86; `html.dark` 91-126; componentes 133-382 |
| `api/public/css/theme-default.css` (**copia divergente**, 348 líneas, SHA-256 `2D2F3A29…`) | Misma base **pero**: le faltan los bloques `.nav-link-btn.is-active`, `.sidebar-divider-line`, submenú flotante, `.header-text-main/.header-secondary/.header-brand-title/.header-logo-chip/.header-icon-btn` (presentes en `themes/` 218-251) y contiene la propiedad inválida `object-contain: contain;` | diff `Compare-Object`; línea divergente 309 |
| `api/resources/views/partials/estilos-paleta-convocatoria.blade.php` (51 líneas) | Emite `<link>` a `public/css/theme-default.css` con cache-busting (`:3-5,8`) e inyecta `<style id="estilos-paleta-convocatoria-dinamica">` con valores desde BD: `--primary #11244d`, `--accent #0f766e`, `--sidebar-bg #142340`, `--bg #f8fafc`; en `html.dark` fuerza `--sidebar-bg #0a1122`, `--bg #0b132b` | `:10-38` (claro), `:40-50` (oscuro) |
| `api/app/Providers/Filament/*.php` | `Color::hex('#1b396a'|'#9d2449'|'#059669'|'#d97706'|'#0284c7')` | `AdminPanelProvider.php:39-46`; `DirectorPanelProvider.php:39-43`; `PortalPanelProvider.php:41-48` |
| `api/resources/views/filament/partials/theme-styles.blade.php` | Fuerza sidebar `#11244d` (`:38`), oscuro `#080d1e` (`:45`), texto `#cbd5e1` (`:56`) con 107 `!important` | archivo completo |
| `api/resources/css/filament/admin/theme.css` | Declara sidebar **blanco** `#ffffff` (`:12`) con activo `#1b396a`/borde `#f59e0b` (`:17-19`) | archivo **no registrado** en ningún provider ni compilado por Vite (§5.5) |

### 4.3 El conflicto de precedencia (verificado en el orden de carga)

- **Layout público** (`components/layouts/app.blade.php`): `@include('partials.estilos-paleta-convocatoria')` en `:41` (que emite `<link>` a `public/css/theme-default.css` + `<style>` con paleta de BD) y **después** `@vite(['resources/css/app.css', …])` en `:44`, donde `app.css` importa `tokens.css` y `themes/theme-default.css` (`app.css:10-13`). **Gana Vite/tema compilado sobre la paleta de BD** para toda variable definida en ambos (`--sidebar-bg`, `--header-bg`, `--color-primary`…). La paleta dinámica de convocatoria sólo sobrevive en variables que el tema no declara.
- **Dashboard** (`layouts/dashboard.blade.php`): `@vite` en `:35` → `<link public/css/theme-default.css>` en `:36` → parcial en `:59` (repite el mismo `<link>` y añade el `<style>` de BD) → **bloque `<style>` propio en `:61-418`** que re-declara `:root` completo (`:66-108`, `--sidebar-bg #ffffff`, `--primary #11244d`) y `html.dark` (`:110-120`, `#11244d`). **Gana el CSS inline del layout sobre el tema y sobre la BD**: el `--sidebar-bg: #142340` inyectado desde BD queda anulado.
- Resultado: **dos órdenes de cascada distintos** en el mismo producto → el mismo token resuelve distinto en portal y en dashboard; además `theme-default.css` se carga **dos veces** en el dashboard (`:36` y parcial `:8`) y `!important` compite con `!important` (`theme-default.css` en clases; `dashboard.blade.php:113-120` y v39 inline).
- **Dos archivos `theme-default.css` divergentes** (hash distinto, 382 vs 348 líneas): las ediciones al tema de `resources/` **no llegaban a producción**, porque lo que cargan los layouts es la copia de `public/` (`partials/estilos-paleta-convocatoria.blade.php:3-8`) y sólo el dashboard recibe además la versión compilada por Vite.

### 4.4 Paleta canónica adoptada por PLA-041 (destino, ya en el árbol)

`docs/sistema-diseno-visual.md` (195 líneas) fija la fuente única: `tokens.css` (valores) + `themes/theme-default.css` (componentes) + `public/css/theme-default.css` **generado** por `php artisan retoiguana:publicar-tema` (`app/Console/Commands/PublicarTemaCss.php:22-25`, `--check` para CI). Valores canónicos (`docs/sistema-diseno-visual.md:32-42`): `--ri-primary #11244d`, `--ri-primary-light #1b396a`, `--ri-accent #0f766e`, `--ri-accent-hover #0d9488`, `--ri-gold #facc15`, `--ri-amber #f59e0b`, `--ri-iguana #458d1e`, `--ri-danger #9d2449`, más escalas rey/naranja/cielo. El `tokens.css` reescrito (444 líneas) ya define `--ri-*` y mantiene **alias de compatibilidad** (`--sidebar-bg: var(--ri-sidebar-bg)`, `--color-primary: var(--ri-primary)`, líneas 253-310). La paleta de BD queda restringida a acentos (`docs/sistema-diseno-visual.md:61-64`).

---

## 5. Inconsistencias visuales con evidencia

### 5.1 Layouts duplicados y shells solapados

| Archivo | Líneas | Usado por | Problema |
|---|---|---|---|
| `resources/views/components/layouts/app.blade.php` | 262 | 12 componentes Livewire (11 con `#[Layout('components.layouts.app')]` + `VerificarDocumento` con `->layout(...)`) | Shell claro con franja de logos y nav `#142340` **inline** (`:58`); fuentes Nunito + Lilita One + Kalam + Inter + Montserrat (`:14`); `:41` + `:44` reproducen el conflicto de precedencia |
| `resources/views/layouts/app.blade.php` | 62 | `SalaExamen`, `ActivarCuenta` (`#[Layout('layouts.app')]`) | Shell **oscuro** `bg-slate-950` con Lilita One/Nunito/Inter (`:12`), sin relación con el tema institucional |
| `resources/views/layouts/dashboard.blade.php` | 1,017 | `dashboard/{admin,evaluador,examen}.blade.php` (`@extends`) | **358 líneas de CSS inline** (`<style>` 61-418) que redefinen todo el tema; 53 `!important`; carga doble de `theme-default.css` (`:36` y parcial `:8`) |
| `resources/views/auth/login.blade.php` | 660 | **ningún** controlador/ruta (sólo preview `'login'` de `PerfilInstitucionalService:273`) | Vista huérfana duplicada del login real |
| `resources/views/welcome.blade.php` | 277 | **ninguna** ruta (`web.php:28` sirve `Inicio` Livewire) | Vista huérfana con **200 hex** (el mayor contaminante del repo) |

### 5.2 Colores hexadecimales sueltos

- Total verificado en `resources/views/**/*.blade.php`: **1,258** menciones (patrón `#[0-9a-fA-F]{6}|{3}` = cifra del plan); **1,296** si se cuentan 8 dígitos con alfa (`welcome` aporta 38). 59 archivos afectados.
- Top: `welcome.blade.php` **200** (huérfana), `dashboard/evaluador.blade.php` **152**, `layouts/dashboard.blade.php` **76**, `dashboard/admin.blade.php` **71**, `dashboard/examen.blade.php` **67**, `emails/notificacion_pre_registro.blade.php` **53**, `dashboard/reconocimiento.blade.php` **51**, `emails/notificacion_resultados_evaluacion.blade.php` **48**, `auth/login_plataforma.blade.php` **48**, `perfil_institucional/formulario.blade.php` **38**.
- `!important` cromáticos en vistas: **215**; top `filament/partials/theme-styles.blade.php` **107**, `layouts/dashboard.blade.php` **53**, `filament/partials/admin-footer.blade.php` **35**, `dashboard/admin.blade.php` **8**, `filament/partials/sidebar-brand.blade.php` **7**.

### 5.3 Fuentes contradictorias

| Vista | Fuentes cargadas | Evidencia |
|---|---|---|
| Portal público | Inter, Montserrat, **Nunito, Lilita One, Kalam** | `components/layouts/app.blade.php:14` |
| Login real | Inter, Montserrat, **Nunito, Lilita One** (`poster: ['Lilita One']`) | `auth/login_plataforma.blade.php:13,44-46` |
| Login huérfano | Inter, Montserrat | `auth/login.blade.php:13,44-45` |
| Shell examen | **Lilita One, Nunito**, Inter | `layouts/app.blade.php:12` |
| Dashboard | Inter, Montserrat, **Plus Jakarta Sans** | `layouts/dashboard.blade.php:13,152,164` |

`docs/sistema-diseno-visual.md:68-79` retira Nunito, Lilita One, Kalam y Plus Jakarta Sans de la interfaz (sólo Inter + Montserrat).

### 5.4 Logos: rutas duplicadas, fallbacks y `alt` inconsistentes

- Duplicados **idénticos por hash**: `public/images/logos/logo_itnn.png` = `public/img/logo_itnn.png` (`75ABDA75…`); `logo-reto-iguana.png` = `img/logo_reto_iguana_oficial.png` (`825F5D8B…`); `logo-tecnm.png` = `img/TecNM.png` (`423B7B45…`). Variantes sin uso canónico: `img/logo_itnn--2.png` (751 KB), `logo_itnn3.png` (1.7 MB), `logo_itnn_circular.png`, `header_logos.png`.
- Fallbacks `onerror` repartidos entre ambas rutas: `auth/login_plataforma.blade.php:80-105`, `perfil_institucional/formulario.blade.php:17-20`, `filament/partials/{sidebar-brand,topbar-header-brand,topbar-triada-logos,admin-footer}.blade.php:2-12`.
- `alt` inconsistentes para el mismo activo: “Logo Oficial TecNM” (`login_plataforma:81`), “Logo Oficial ITNN” (`login_plataforma:92`), “ITNN” (`login:546`), “Logo” (`login:585`, `formulario:1500,1553`, `seccion_directorio_ems:368,711`), “Logo Principal ITNN” (`formulario:404`), “Reto Iguana Logo Oficial” (`login:128`). El documento normativo exige `alt` fijos (`docs/sistema-diseno-visual.md:123-127`).

### 5.5 Filament: tres capas de tema incompatibles

1. `AdminPanelProvider.php:39-46` / `DirectorPanelProvider.php:39-43`: `primary #1b396a`, `success #059669`, `warning #d97706`.
2. `filament/partials/theme-styles.blade.php:38,45`: fuerza sidebar `#11244d` / `#080d1e` con `!important` (inyectado en `HEAD_END`).
3. `resources/css/filament/admin/theme.css:12,17-19`: sidebar **blanco** `#ffffff` con activo `#1b396a` — **no registrado** (ningún provider usa `->viteTheme()`, `vite.config.js` sólo compila `resources/css/app.css` y `resources/js/app.js`), por lo que es código muerto y contradictorio.

### 5.6 Excepciones legítimas (no homogenizar)

- `resources/views/emails/**` (5 vistas, 174 menciones hex): CSS inline obligatorio por clientes de correo (Gmail/Outlook); deben conservar la **misma paleta**, no convertirse a clases.
- `resources/views/exports/pre_registros_oficial_pdf.blade.php:63-68` y `dashboard/reconocimiento_pdf.blade.php` / `reconocimiento.blade.php`: DomPDF no interpreta Tailwind; además `reconocimiento*.blade.php` tiene arte oficial aprobado (firmas, sellos, QR) que no debe rediseñarse.
- Fundamento normativo: `docs/sistema-diseno-visual.md:149-158`.

---

## 6. Inconsistencias de configuración

| # | Hallazgo | Evidencia | Impacto |
|---|---|---|---|
| 6.1 | `APP_URL=http://localhost/ciencias-basicas/api/public` **no** corresponde a la ruta real `C:\xampp\htdocs\retoiguana\api\public` (URL correcta: `http://localhost/retoiguana/api/public`). Apunta a la **copia legada** que sigue existiendo en `htdocs\ciencias-basicas` | `api/.env:5`; ruta real verificada con `Test-Path api\public\index.php`; `ciencias-basicas\api\.env` con el mismo hash | Enlaces absolutos, `storage` (`config/filesystems.php:44`), `MAIL_EHLO_DOMAIN` (`config/mail.php:49`) y correos/colas generan URLs de la copia vieja; assets/redirecciones 404 al probar `retoiguana` |
| 6.2 | `GOOGLE_REDIRECT_URI` y `_LOCAL` apuntan también a `/ciencias-basicas/...`; el fallback de `config/services.php` es `medios.nortenayarit.tecnm.mx` y `localhost/ciencias-basicas/...` | `api/.env:74-75`; `config/services.php:41-42` | OAuth Google falla con `redirect_uri_mismatch` fuera de la copia legada |
| 6.3 | `DB_DATABASE=retoIguana` (aún la BD de trabajo) y fallback `'retoIguana'` en config; el plan crea `reto_iguanas` | `api/.env:27`; `api/config/database.php:52` | Tras crear `reto_iguanas`, si no se actualizan ambos, la app sigue leyendo la BD vieja |
| 6.4 | `phpunit.xml` ejecuta contra **la BD de trabajo**: `mysql` / `retoIguana` / `root` sin contraseña | `api/phpunit.xml:27-31` | 9 suites usan `DatabaseTransactions` (rollback) y **ninguna** usa `RefreshDatabase`; aun así la suite opera sobre la BD real: cualquier DDL/commit implícito o aborto a mitad contamina datos. No hay BD de pruebas aislada |
| 6.5 | `PortalPanelProvider.php` **no registrado** en `bootstrap/providers.php` (sólo Admin y Director), pero declara `id('admin')` + `path('panel')` + `->default()` duplicando el id del panel real | `bootstrap/providers.php:5-6`; `PortalPanelProvider.php:33-36`; `AdminPanelProvider.php:31-33` | Si alguien lo registra, colisión de panel `admin`/ruta y posible secuestro del panel por defecto; hoy es código muerto que confunde |
| 6.6 | `api/fix_exams.php` y `api/seed_20_students.php` sueltos en la raíz de la app | `api/fix_exams.php` (531 B, usa `Exam`/`Question` y actualiza `questions_data` JSON); `api/seed_20_students.php` (8.6 KB, crea usuarios/exámenes con modelos en inglés) | Scripts con `$kernel->bootstrap()` que **escriben en BD** al ejecutarse; contradicen las prohibiciones de JSON relacional y dominio en español; deben retirarse o moverse a `scratch/` documentado |
| 6.7 | Secretos en claro en `.env` (Gmail app password, `JWT_SECRET`, `GOOGLE_CLIENT_SECRET`, `APP_KEY`); `.env` versionado en la copia legada | `api/.env:3,55,70,73`; ambas copias con el mismo hash | Rotación obligatoria y exclusión de `.env` en cualquier empaquetado/entrega |
| 6.8 | `APP_DEBUG=false` con `APP_ENV=local` | `api/.env:2,4` | Diagnóstico difícil en desarrollo (y riesgo si se invierte en producción) |
| 6.9 | Assets pesados/ruido en el árbol: `vendor` 98.1 MB, `node_modules` 46.4 MB, `storage` 70.5 MB (`storage/logs/laravel.log` 7.99 MB), `ejemplo/` 56.8 MB, `public/test_pdf.php`, `public/test_reconocimiento.pdf` (1.45 MB), `public/Reconocimiento_JOSE_…(1).pdf` (930 KB), `api/.phpunit.result.cache` (40 KB) | inventario de tamaños | Copias de respaldo, despliegues y CI lentos; archivos de prueba accesibles por HTTP |
| 6.10 | `produccion_db.sql` **0 bytes** en la raíz | `produccion_db.sql` (0 B, 2026-05-14) | Falso respaldo “de producción”; no sirve para restaurar |
| 6.11 | `api/README.md` desactualizado: “Laravel 11.x”, “MySQL”, “Vanilla JS”, rutas `POST /api/login` y `/api/registro`, modelos ingleses, seeder con `Password: password`, `migrate:fresh --seed` | `api/README.md:3-6,24-40` | Induce a migraciones destructivas y a una arquitectura que ya no existe |
| 6.12 | `config/app.php` con `locale`/`fallback_locale` por defecto `en` pese a producto en español (mitigado por `.env`) | `config/app.php:81,83` | Riesgo si algún despliegue omite `APP_LOCALE` |
| 6.13 | Sin Redis (extensión y servidor) pese a declararse en AGENTS.md; caché/colas/sesiones en `file`/`sync` | `php -m`; `.env:31,39,41` | Los “temporizadores Redis” y las colas asíncronas reales no existen en este entorno |

---

## 7. Riesgos y recomendaciones priorizadas

### P1 — bloquean la homogeneización o pueden causar pérdida de datos

| Riesgo | Evidencia | Recomendación |
|---|---|---|
| Pruebas/scripts apuntando a la BD de trabajo | `phpunit.xml:27-31`; `fix_exams.php`; `seed_20_students.php` | Crear BD `reto_iguanas` + BD de pruebas dedicada (`reto_iguanas_test`), apuntar `phpunit.xml` a ella y retirar scripts one-shot de `api/`. Ejecutar `artisan test` sólo después |
| Dos `theme-default.css` divergentes y fuente duplicada | hashes `CED9E5A0…` vs `2D2F3A29…`; `partials/estilos-paleta-convocatoria.blade.php:3-8` | Una sola fuente (`tokens.css` + `themes/theme-default.css`) y `public/css/theme-default.css` **generado** por `retoiguana:publicar-tema --check`; prohibir editar el bundle |
| Conflicto de precedencia de 3 capas (Vite, copia pública, inline) + paleta BD anulada | §4.3; `dashboard.blade.php:35-61`, `components/layouts/app.blade.php:41-44` | Eliminar `<link>` directos y el `<style>` inline de layouts; un único orden (tema compilado + overrides de BD acotados a acentos, `docs/sistema-diseno-visual.md:61-64`) |
| `APP_URL`/OAuth apuntando a la copia legada | `.env:5,74-75`; duplicado en `htdocs\ciencias-basicas` | Corregir a la URL real; decidir el destino de la copia legada (archivar/eliminar) antes de cambiar rutas |
| Secretos en `.env` | `.env:3,55,70,73` | Rotar credenciales, sacar `.env` de cualquier respaldo/entrega, documentar `.env.example` |
| Suite v39 espera hex eliminados (fallará en rojo) | `RedisenioUiMinimalistaYTemasTest.php:25` (`--sidebar-bg: #142340` en `public/css`), `:101`, `:126` (`linear-gradient … #162e60 …`), `:139` (`background: #142340 !important;`); `SidebarFullHeightEIntegridadLoginPortadaTest.php:54,85,89,93,94`; `ComiteConvocatoriaYDisenoSidebarTest.php:40-41`; `FilamentPanelTriadaLogosSidebarTest.php:120,133,134`; `SidebarColapsableModoOscuroYAvatarTest.php:142,147`; `PaletaColorConvocatoriaYSidebarAjustadoTest.php:50-110` | Reescribir las aserciones visuales a tokens/clases (`var(--ri-*)`, `ri-*`, `theme-default.css` sincronizado) y añadir el test de guardia PLA-041; conservar aserciones funcionales (ids, textos, rutas) |

### P2 — deuda que impide mantener la homogeneización

| Riesgo | Evidencia | Recomendación |
|---|---|---|
| 1,258 hex y 215 `!important` en vistas | §5.2 | Migración mecánica por archivo con revisión: layout/dashboard primero, luego dashboard/**, portal, auth; excluir emails/exports |
| Vistas huérfanas que duplican diseño y contaminan métricas | `welcome.blade.php` (277 líneas, 200 hex), `auth/login.blade.php` (660 líneas) | Eliminar o mover a `scratch/` con constancia; no homogenizar código muerto |
| Layouts/shells sin criterio único (portal claro, examen oscuro, dashboard inline) | §5.1; `docs/sistema-diseno-visual.md:104-115` | Adoptar el mapa de layouts normativo; el shell de examen debe usar la misma tipografía/paleta navy |
| Tres capas de tema en Filament (providers, render-hook, CSS no registrado) | §5.5 | Unificar en `theme-default.css` inyectado por `HEAD_START` y variables; eliminar o registrar `theme.css`; borrar `PortalPanelProvider` |
| Logos duplicados y `alt` incoherentes | §5.4 | Fijar `public/images/logos/*` como únicas rutas, migrar referencias, unificar `alt` y retirar variantes sin uso |
| `README` y `produccion_db.sql` engañosos | §6.10, 6.11 | Reescribir README (stack real, comandos correctos) y eliminar/reemplazar el dump vacío |
| Ruido de 30k archivos (vendor, node_modules, ejemplo, scratch) | §6.9 | `.gitignore`/empaquetado selectivo; mover `ejemplo/` y `scratch/` fuera del árbol del producto |

### P3 — mejoras de calidad y gobernanza

- Fijar el stack real en `AGENTS.md` (Laravel 12.70, PHP 8.2, MariaDB 10.4, PHPUnit, sin Redis o con Redis opcional) para que los agentes no generen código para un entorno inexistente.
- Revisar el uso de modelos legados en inglés (`Question`, `Exam`, `ExamSchedule`, `StudentAnswer`) frente a la regla de dominio 100% en español.
- Sustituir CDNs externos (Font Awesome, Flatpickr, KaTeX, Google Fonts) por assets locales versionados, si el despliegue es sin Internet.
- Homogeneizar `alt`/`aria-label` de todos los botones icónicos (WCAG 2.1 AA, `docs/sistema-diseno-visual.md:139-145`).
- Unificar el idioma de `config/app.php` (`locale`/`fallback_locale` = `es`).
- Añadir verificación automática del bundle (`retoiguana:publicar-tema --check`) y del conteo de hex en CI.

---

## 8. Fuera de alcance

1. **Módulo InnovaTec**, feria de proyectos, carga de prototipos y rúbricas: no se desarrolla ni se rediseña (`AGENTS.md:9`; `docs/Estrategia Dual _InnovaTec_ y _Reto Iguana.docx` lo describe como ecosistema hermano).
2. **Reglas de negocio y modelo relacional**: exclusión por plantel, identidad CURP, 5NF, claves naturales, catálogos, triggers, SP/vistas, calificación y aleatorización **no se modifican** en la homogeneización visual ni en la migración de BD (solo se copian verbatim).
3. **Migración de framework o de servidor**: no se actualiza Laravel 12→13, PHP 8.2→8.3, ni MariaDB 10.4→MySQL 8; sólo se documenta la desviación.
4. **Rediseño del arte oficial de documentos** (`reconocimiento*.blade.php`, diplomas, constancias, QR, sellos) y de los correos transaccionales: sólo alineación de paleta/tipografía.
5. **Datos de negocio**: no se corrigen, normalizan ni recargan catálogos (planteles, reactivos, personas) durante PLA-041.
6. **Infraestructura**: no se instala Redis, ni se configura Docker/Sail/CI en esta fase.
7. **`ejemplo/`, `scratch/`, `.agents/`, `deployment_v7/`, `update_package/`**: no son producto; no se homogenizan.

---

## Anexo — Rutas verificadas / no verificadas (trazabilidad para el Lead)

**Verificado (lectura o comando no destructivo):** `php -v` (8.2.30), `artisan --version` (12.70.0), MariaDB `10.4.32`, `composer.lock`/`vendor/composer/installed.json` (framework 12.70.0, Filament 5.10.2, Livewire 4.4.7, JWT 2.3.0, PHPUnit 11.5.55), extensión `redis` ausente, `information_schema` (123 tablas/42 vistas en `retoIguana`; 27 tablas en `ciencias_basicas`), inventario de archivos y tamaños, `api/.env` (valores enmascarados), `phpunit.xml`, `config/{app,database,services,filesystems,mail}.php`, `bootstrap/providers.php`, los 3 `PanelProvider`, `vite.config.js`, `public/build/manifest.json`, 111 vistas Blade y conteo de hex/`!important`, hashes de los 3 CSS y de los logos duplicados, `tokens.css`/`theme-default.css`/parcial de paleta (estado base y estado PLA-041), 12 planes v17→v40 + `bitacora.md`, `docs/sistema-diseno-visual.md`, tests Feature (esperas cromáticas), extracción de texto de 4 `.docx` con python-docx (diseño plataforma, Convocatoria Oficial 2027, Estrategia Dual, Plan Operativo; ninguno declara paleta ni color hexadecimal — el único match del barrido global, `#2027` en `credenciales.docx`, es un folio, no un color; la paleta `#0F766E/#FACC15` proviene de `docs/retoiguana.txt`), lectura visual de `docs/Convocatoria_.png`.

**No verificado (declarado como límite):** render HTTP real de las vistas (no se levantó servidor ni navegador), `artisan test` / `npm run build` / `retoiguana:publicar-tema --check` (no ejecutados por restricción de la tarea), comportamiento real del OAuth de Google y de los enlaces en correos encolados (inferido del código), contenido de los PDF de `docs/`, conteos de filas por tabla, validez de las 13,636 escuelas EMS, ejecución real de `fix_exams.php`/`seed_20_students.php`, y cualquier cambio posterior a las 16:55 h (PLA-041 sigue modificando CSS y vistas).
