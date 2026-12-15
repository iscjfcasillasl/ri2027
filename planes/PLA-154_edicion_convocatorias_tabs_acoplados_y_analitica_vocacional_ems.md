# PLA-154 — Edición Integral de Convocatorias, Acoplamiento Visual Global de Nav-Tabs y Analítica Vocacional EMS con Gráficas e Interpretación

**Fecha:** 2026-12-01  
**Estado:** Completado (100% Verde)  
**Prioridad:** P0 — Gobernanza de Convocatoria, Homogeneización Visual y Analítica Vocacional ITNN  
**Habilidades aplicadas:** `/idea-to-prompt` (6 Pilares), `/gitnexus-impact-analysis`, `harness2`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`.

---

## Prompt Optimizado (Arquitectura de 6 Pilares `/idea-to-prompt`)

### Pilar 1 — Contexto, Problema y Objetivo
El sistema Reto Iguana ITNN requiere cerrar tres brechas operativas y visuales críticas detectadas tras PLA-153:
1. **Edición integral de Convocatorias (`CONV2027` y futuras):** Hoy existen huecos que impiden administrar la convocatoria de manera completa:
   - El procedimiento `sp_guardar_parametros_convocatoria` actualiza `cronograma_convocatoria` (`HITO01/HITO04/HITO06`) y `fases_convocatoria` (`FASE1LOC/FASE2FIN`) sin filtrar `codigo_convocatoria = p_codigo_convocatoria`, provocando fugas entre ediciones.
   - Faltan controles completos para editar **indicaciones operativas generales**, **todas las fechas de fases (`FASE0VAL`, `FASE1LOC`, `FASEINT`, `FASE2FIN`)**, **hitos del cronograma**, **bases**, **reglas** y **casos no previstos**.
   - El botón `Editar Parámetros` en `seccion_fases_convocatoria.blade.php` apunta a `editar-parametros-inline` mientras `#modalEditarConvocatoria` (`acc === 'editar'`) no tiene botón disparador; además `seccion_bases_oficiales.blade.php` carece de acceso directo a edición para administradores autorizados.
2. **Pestañas `bs-nav-tabs` acopladas al cuerpo (cero estilo Bootstrap separado):** En `wizard-tabs.blade.php` y `seccion_perfil.blade.php` las pestañas tipo carpeta están acopladas al panel `.bs-tab-panel-wrapper`. En contraste, en módulos como `seccion_fases_convocatoria`, `seccion_usuarios_gestion`, `seccion_tipos_usuario`, `seccion_horarios`, `seccion_reprogramaciones_y_ventanas`, `seccion_estado_situacional_plantel`, `seccion_mision_instinto`, `seccion_aplicacion_fase1` y `perfil_institucional/formulario.blade.php`, la barra `<ul class="bs-nav-tabs">` queda flotando separada por `space-y-*` o por un `overflow-x-auto` encima de tarjetas independientes. Debe unificarse toda pestaña `.bs-nav-tabs` en un contenedor acoplado directamente a `.bs-tab-panel-wrapper` (fondo sólido compartido, borde superior unido al tab activo `-mb-px`).
3. **Analítica Psicométrica-Vocacional EMS (`PSICOMETRICO-VOCACIONAL`):** La pantalla muestra solo un filtro de tipo de test y una tabla donde aparecen códigos técnicos crudos (`I_INVESTIGATIVO`, `C_CONVENCIONAL`), sin gráficas ni interpretación ni segmentación por **subsistema**, **género**, **plantel EMS** ni **preferencias de estudio / macroáreas**. Debe evolucionar a un tablero analítico con:
   - Gráficas Canvas nativas seguras bajo CSP y modo oscuro (Fortalezas y Preferencias de Estudio EMS, Comparativa por Subsistema, Distribución por Género y Resolución Práctica).
   - Panel dinámico de interpretación en español claro ("¿Dónde está la mayor fortaleza vocacional y qué prefieren estudiar los alumnos EMS?").
   - Filtros multidimensionales (Tipo de evaluación, Subsistema, Género, Plantel EMS, Macroárea/Afinidad vocacional y búsqueda) que recalculen KPIs, gráficas, interpretación y tabla simultáneamente.

### Pilar 2 — Reglas de Negocio Inviolables y Aislamiento
1. **SP-Only / View-Only:** Toda lectura desde vistas `vw_*` o `CALL sp_*`; toda escritura mediante `CALL sp_*`. Baseline de `AccesoDatosSpOnlyTest` = `0`.
2. **Normalización 5FN / Español / Sin PK autoincremental / Sin ENUM:** Nuevos tipos o secciones en catálogo (`cat_tipo_seccion_convocatoria`), sin códigos técnicos expuestos en UI (Regla #15: prohibido mostrar `I_INVESTIGATIVO`, `C_CONVENCIONAL`, nombres de tablas/vistas/SPs).
3. **Congelación estricta de `login-home` (`/login`):** Cero cambios en `auth/login_plataforma.blade.php`, `LoginWebController.php`, `auth-portal.js`, `theme-boot.js` ni estilos `.login-*`.
4. **Aislamiento Sandbox vs Producción:** Todas las consultas y gráficas vocacionales mantienen separación estricta (`DEMO%`/`SBX%` vs producción real) y respeto de ámbito (`SCHOOL` para directores/coordinadores/orientadores EMS, `GLOBAL` para ITNN).
5. **Ciberseguridad Frontend CSP & Dark Mode:** Cero `<script>` inline nuevos, cero `onclick=` en nuevos controles, cero `style=` inline y cero `.innerHTML` con datos de usuario.

### Pilar 3 — Arquitectura de Persistencia y Contratos SP/Vistas (Migración `000154`)
1. **Catálogo `cat_tipo_seccion_convocatoria`:** Insertar/asegurar `INDICACIONES` ("Indicaciones Generales y Operativas") y asegurar disponibilidad de `BASES`, `REGLAS` / `EVALUACION` / `SEGURIDAD`, `CASOS_NO_PREVISTOS`.
2. **`sp_guardar_parametros_convocatoria`:** Mantener firma de 16 parámetros IN y corregir el `WHERE` en `cronograma_convocatoria` (`AND codigo_convocatoria = v_codigo_conv`) y `fases_convocatoria` (`AND codigo_convocatoria = v_codigo_conv`) para evitar fugas entre convocatorias; normalizar fallback a la convocatoria activa cuando `p_codigo_convocatoria` venga vacío.
3. **`sp_guardar_hito_convocatoria`:** Nuevo SP transaccional (con `CALL sp_*`) para crear/editar hitos del cronograma (`codigo_hito`, `codigo_convocatoria`, `orden`, `fecha_texto`, `fecha_inicio`, `fecha_fin`, `actividad`, `sede_canal`) con validación de fechas y existencia de convocatoria.
4. **`sp_obtener_evaluaciones_iq_vocacional`:** Preservar firma de 4 parámetros IN `(p_curp_usuario, p_codigo_rol, p_clave_plantel, p_tipo_test)` y enriquecer la proyección con `LEFT JOIN cat_generos`, `LEFT JOIN subsistemas`, `LEFT JOIN cat_areas_vocacionales`, retornando:
   - `codigo_genero`, `genero_etiqueta`
   - `codigo_subsistema`, `siglas_subsistema`, `nombre_subsistema`
   - `area_primaria_nombre`, `area_primaria_perfil` (etiquetas limpias en español sin códigos técnicos `I_INVESTIGATIVO` expuestos al usuario)
   - `area_secundaria_nombre`.
   *(Y poblar `personas.codigo_genero` cuando haya datos históricos vacíos si aplica? No alterar datos históricos arbitrariamente — agrupar `No especificado` limpiamente si `NULL`, y en datos DEMO/sandbox existentes validar que tienen F/M).*

### Pilar 4 — Flujo Frontend, Acoplamiento `bs-nav-tabs` y Analítica Canvas
1. **Edición de Convocatorias (`FasesYDictamenesController`, `seccion_fases_convocatoria.blade.php`, `seccion_bases_oficiales.blade.php`, `convocatorias.js`):**
   - Habilitar edición completa de convocatoria en Modal (`#modalEditarConvocatoria` desde botón en tabla catálogo) + Tab 1 Parámetros (incluyendo fecha de inicio/cierre inscripción, fecha evento, sede, lema, objetivo e **indicaciones generales** persistidas automáticamente en sección oficial `INDICACIONES`) + Tab 2 Fases (edición de las 4 fases + edición de hitos del cronograma mediante `#modalEditarHito` -> `POST /institucional/convocatoria/hitos/guardar`) + Tab 4 Bases/Reglas/Indicaciones/Casos No Previstos (acceso rápido filtrado por tipo y edición enriquecida).
   - En `seccion_bases_oficiales.blade.php`, mostrar bloque de Indicaciones Generales (si existe) y botón `Editar Convocatoria, Bases y Reglas` visible únicamente a roles autorizados (`SUPER_ADMIN`, `ADM`, `SUB_ACAD`, `DPTO_ACAD`, `DIR_ITNN`) para abrir `fases-convocatoria` sin fricción.
   - Asegurar validación de rol con `RbacAutorizacionService::tieneAlgunoDeLosRoles` o `obtenerRolEfectivo` coherente en `FasesYDictamenesController` y permitir edición de parámetros/secciones/hitos sin errores silenciosos.
2. **Acoplamiento Global de `.bs-nav-tabs` + `.bs-tab-panel-wrapper`:**
   - Añadir utilidades CSS en `api/resources/css/app.css` para que `.bs-nav-tabs-shell` / `.bs-nav-tabs` + `.bs-tab-panel-wrapper` fusionen borde y fondo en claro/oscuro sin brechas (`gap-0`, `-mb-px`, `border-t-0` en panel).
   - Acoplar directamente `.bs-nav-tabs` con `.bs-tab-panel-wrapper` (eliminando la separación `space-y-4`/`space-y-5` entre el `<ul>` y los paneles, y quitando `overflow-x-auto` que corta la unión de pestaña en `formulario.blade.php`) en:
     - `seccion_fases_convocatoria.blade.php`
     - `seccion_usuarios_gestion.blade.php`
     - `seccion_tipos_usuario.blade.php`
     - `seccion_horarios.blade.php`
     - `seccion_reprogramaciones_y_ventanas.blade.php`
     - `seccion_estado_situacional_plantel.blade.php`
     - `seccion_mision_instinto.blade.php`
     - `seccion_aplicacion_fase1.blade.php`
     - `perfil_institucional/formulario.blade.php`
     *(Revisar modales con `.ri-modal-tabs` para asegurar continuidad visual entre la banda de pestañas y el cuerpo del formulario).*
3. **Analítica Vocacional EMS (`ResultadosInstitucionalesService`, `seccion_psicometrico_vocacional.blade.php`, `psicometrico-vocacional.js`):**
   - Calcular resumen analítico inicial en servidor (`ResultadosInstitucionalesService::resumirAnaliticaVocacional`) y exponer atributos `data-*` limpios en cada fila de `#tablaEvaluacionesIq` (tipo, código/siglas subsistema, género, clave plantel, macro-área/sector vocacional dominante, carreras sugeridas) además de `sectores_afines` y `area_primaria_etiqueta` sin prefijos técnicos (`I_`, `C_`, etc.).
   - Panel de **Filtros Multidimensionales**: Tipo de evaluación, Subsistema, Género, Plantel EMS (solo vista consolidada), Preferencia Vocacional / Macro-Área y Búsqueda rápida + botón "Limpiar filtros".
   - **Panel de Interpretación Dinámica EMS**: Diagnóstico narrativo automático sobre la muestra filtrada (`n` baterías, porcentaje de estudiantes orientados a cada macro-área, qué prefieren estudiar, fortaleza principal por subsistema y género, y promedio de Resolución Práctica).
   - **Gráficas Canvas Nativas (CSP-safe + Dark Mode observer)**:
     1. Barras horizontales: **¿Qué prefieren estudiar los alumnos EMS? (Sectores y Áreas Vocacionales)**
     2. Barras comparativas: **Fortaleza Vocacional y Orientación por Subsistema**
     3. Anillo / Dona + desglose: **Distribución por Género y Áreas de Interés**
     4. Histograma / Barras: **Niveles de Resolución Práctica**
   - Actualizar `ExportacionMultiformatoController` para usar etiquetas legibles limpias en PDF/Excel también.

### Pilar 5 — Plan de Ejecución Atómico
1. **Migración `000154` (`api/database/migrations/2026_12_01_000154_...php`):** `INDICACIONES` en `cat_tipo_seccion_convocatoria`, corrección de `sp_guardar_parametros_convocatoria`, creación de `sp_guardar_hito_convocatoria`, y enriquecimiento de `sp_obtener_evaluaciones_iq_vocacional`.
2. **Backend Convocatorias & Vocacional:** `FasesYDictamenesController.php` + ruta `/institucional/convocatoria/hitos/guardar`, `ConvocatoriaPublicadaService.php`, `ResultadosInstitucionalesService.php`, `ExportacionMultiformatoController.php`.
3. **Vistas & JS Convocatorias + Acoplamiento Global `bs-nav-tabs`:** `app.css`, `seccion_fases_convocatoria.blade.php`, `seccion_bases_oficiales.blade.php`, `convocatorias.js` y acoplamiento de los módulos listados.
4. **Vista & JS Psicométrico-Vocacional:** `seccion_psicometrico_vocacional.blade.php` + `psicometrico-vocacional.js`.
5. **Compilación & Pruebas:** `npm.cmd run build`, `php artisan retoiguana:publicar-tema --check`, `Pla154ConvocatoriasTabsAcopladosYAnaliticaVocacionalTest`, regresión (`Pla152*`, `Pla153*`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`).

### Pilar 6 — Criterios de Aceptación y Pruebas
- [ ] `sp_guardar_parametros_convocatoria` solo modifica cronograma y fases de la `codigo_convocatoria` destino (cero fuga a otras ediciones).
- [ ] Se pueden editar fechas generales, indicaciones, fases, hitos del cronograma, bases, reglas y casos no previstos desde UI y persistir vía SP.
- [ ] Todas las pestañas `bs-nav-tabs` de página principal están acopladas al panel `.bs-tab-panel-wrapper` sin huecos ni estilo Bootstrap flotante.
- [ ] `PSICOMETRICO-VOCACIONAL` renderiza gráficas Canvas CSP-safe (modo claro/oscuro), panel de interpretación vocacional EMS y filtros por Subsistema, Género, Plantel y Macroárea/Preferencia de estudio recalculando KPIs, gráficas, interpretación y tabla.
- [ ] Cero códigos crudos (`I_INVESTIGATIVO`, `C_CONVENCIONAL`, nombres `vw_*`/`sp_*`) visibles al usuario final en la tabla o tarjetas.
- [ ] `/login` intacto (`git diff` cero sobre `login-home`), `AccesoDatosSpOnlyTest` en `0` deuda, todas las suites verdes.
