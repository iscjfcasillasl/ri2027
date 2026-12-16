# SPEC-035 — Editor Word Ribbon (Fix Subruta XAMPP), Evidencia Selectiva + Sandbox EMS 7 Subsistemas, Tekí Real + Libre Arrepentimiento Likert, Comités de Evaluación, Perfiles Canónicos ITNN y `colab-mcp`

- **Fecha:** 2026-12-16 | **Tipo:** Evolución Integral Multi-Módulo + Gobernanza MCP (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Zonas Protegidas:** `landing-home` (`inicio.blade.php`, `app.blade.php`) y `login-home` (`login_plataforma.blade.php`) **intactos**.

## 1. Objetivo
- **Para quién:** Administradores editoriales, directivos/subdirectores/departamentos ITNN (`17` cuentas canónicas), Comité de Ciencias Básicas, actores de los `7` subsistemas EMS en Sandbox y estudiantes evaluados.
- **Resultado esperado:**
  1. Reconstruir el Editor de Publicaciones como un **documento estilo Word** (cinta Ribbon con iconos SVG, tipografías, resaltado, interlineado, tablas, regla horizontal, mesa gris, hoja tamaño Carta, barra de estado y modos `Hoja Word` / `Dividida` / `Vista Previa`) y corregir las rutas de imágenes rotas bajo subruta XAMPP (`/retoiguana/api/public`) preservando rutas lógicas canónicas en `content_schema_json`.
  2. Habilitar carga de **evidencia selectiva por reactivo** (`requiere_evidencia = 1`) en la Sala Virtual (`/dashboard/examen/subir-evidencia`, dropzone condicional, sello SHA-256 y bloqueo de entrega si faltan evidencias obligatorias) y poblar **`CONV-SANDBOX-2027`** con estructuras ficticias realistas en los **7 subsistemas EMS** (`18DEMO0001D`..`18DEMO0007U`, directores, coordinadores, evaluadores, orientadores, alumnos, comités, exámenes mixtos con/sin evidencia, `mi_l1_*` y `mi_l2_*`) con aislamiento `es_sandbox = 1`.
  3. Permitir **libre arrepentimiento** en el Test Vocacional (sin auto-salto bloqueante de `240 ms`, navegación `Anterior`/`Siguiente` + tira visual de puntos sin contadores numéricos `n/N`) y sustituir el SVG caricaturesco de la escala Likert por el **rostro real oficial de Tekí** (`teki-rostro-likert.webp`).
  4. Crear el módulo SPA **Conformación de Comités de Evaluación** (`comites-evaluacion`) por Convocatoria y Eje con exclusión de plantel y sincronización automática de `usuario_ejes`.
  5. Completar al **100 %** los perfiles personales/SEPOMEX y permisos por puesto de las **17 cuentas canónicas ITNN** (incluidos ambos `SUPER_ADMIN`, `DIR_ITNN`, `SUB_*`, `COMITE_CB` y `DPTO_*`).
  6. Instalar `googlecolab/colab-mcp` (`v1.0.1`) y actualizar `.mcp.json` + `.agent/agents/00-orquestador.md` + `.agent/rules/00-orquestador-maestro.md` para decisión inteligente de cómputo GPU remoto (`qwen-code`, imágenes/videos) optimizando recursos.

## 2. Restricciones
- **Permitido / Herramientas:** Stack nativo (Laravel 13, MySQL/MariaDB CQRS `sp_* -> vw_*`, PHP GD WebP, `uv tool` `colab-mcp`).
- **Fuera de alcance:** Modificar `landing-home`/`login-home`, mezclar datos `es_sandbox = 1` en operación real o hacer `git push` sin autorización explícita.

## 3. Pronto Cuando
- [x] **Frente 1:** Editor Word Ribbon completo y rutas de imagen funcionales en subruta XAMPP (`base_url` + `renderizarHtmlEditorialParaWeb`).
- [x] **Frente 2:** `/dashboard/examen/subir-evidencia` + bloqueo IDOR + Sandbox `CONV-SANDBOX-2027` en los 7 subsistemas EMS con reactivos mixtos con/sin evidencia.
- [x] **Frente 3:** `teki-rostro-likert.webp` + libre arrepentimiento sin auto-salto `240 ms` y cero contadores `n/N`.
- [x] **Frente 4:** Módulo `comites-evaluacion` CQRS (`vw_convocatoria_comite_detalle`, `vw_cat_cargos_comite`, `sp_registrar_integrante_comite_eje`) visible en sidebar para `SUPER_ADMIN`, `DIR_ITNN`, `SUB_ACAD`, `COMITE_CB` y `DPTO_ING`.
- [x] **Frente 5:** `17/17` cuentas canónicas ITNN al `100 %` en `vw_perfil_puesto_institucional`, permisos por puesto completados y menús departamentales activos.
- [x] **Frente 6:** `colab-mcp` instalado localmente y registrado en `.mcp.json`, `00-orquestador.md` y `00-orquestador-maestro.md`.
- [x] **Validación Independiente (`08-validador-cumplimiento.md`):** Veredicto `CUMPLE`.

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migraciones `2026_12_16_000182` y `2026_12_16_000183` (`det_convocatoria_comite.codigo_eje/clave_plantel_origen`, `vw_convocatoria_comite_detalle`, `vw_cat_cargos_comite`, `vw_examen_evidencias_alumno`, `vw_perfil_puesto_institucional`, `sp_registrar_integrante_comite_eje`, `sp_guardar_evidencia_respuesta_hash`); Contrato `CD-013` (`Modelo v2.2.0`).
- **Código:** `PublicationContentValidator`, `PublicacionesComboController`, `noticia-editorial.blade.php`, `seccion_publicaciones_combo.blade.php`, `publicaciones-v34.{css,js}`, `ExamenCronometradoService`, `PreferenciaUsuarioController`, `seccion_aplicacion_fase1.blade.php`, `sala-examen-dashboard.js`, `simulador_selector.blade.php`, `seccion_test_vocacional.blade.php`, `test-vocacional.js`, `ComitesEvaluacionController`, `seccion_comites_evaluacion.blade.php`, `comites-evaluacion.js`, `seccion_perfil.blade.php`, `dashboard-sidebar.blade.php`, `modulo_dinamico.blade.php`, `layouts/dashboard.blade.php`, `RbacAutorizacionService`, `routes/web.php`, `.mcp.json`, `.agent/agents/00-orquestador.md`, `.agent/rules/00-orquestador-maestro.md`, `Spec035*Test`.
- **UI/Diseño (`09`):** `editor-publicaciones v2.4.0`, `sala-examen-competitivo v1.2.0`, `mision-instinto-l1-l2 v1.4.0`, `comites-evaluacion v1.0.0`.

## 5. Cierre REA
- **Evidencia:** Agente `08` emitió **`CUMPLE`**; **`91 passed (1136 assertions)`** en PHPUnit (`0 failed`); `node --check` `EXIT=0` en los `4` JS tocados con `0` `.innerHTML` ejecutable; `215/215` vistas válidas (`0` rotas); `17/17` cuentas canónicas ITNN al `100 %`; `7/7` subsistemas EMS `18DEMO*` poblados en `CONV-SANDBOX-2027` (`0` fuga a vistas reales); `colab-mcp.exe` instalado y configurado.
- **Mapa:** `224` tablas base, `215` vistas válidas, `259` SPs, `2` funciones, `18` triggers (`Modelo v2.2.0`).
- **Límites:** Validación automatizada HTTP/DOM, sintaxis JS y SQL sin recorrido visual interactivo CDP `9222`.
- **Desconocidos / Pendientes:** Verificación visual en vivo opcional; `git commit` y `git push` hacia `origin/dev` pendientes de aprobación explícita.
