# PLA-141 — Remediación Integral: Planteles Validados con Logos, Examen Multi-Eje, Documentos Oficiales TecNM con QR Hexadecimal Protegido, Mi Perfil con Wizard Tabs, Tests Sin Scroll con Tekí, Perfil Integral del Estudiante y Misión Instinto (Agente Secreto Tekí)

- **Fecha:** 2026-11-19
- **Estado:** Ejecutado y Verificado
- **Agentes Involucrados:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.

---

## 1. Contexto y Diagnóstico
El usuario reportó 11 requerimientos integrales sobre la experiencia pública y del sustentante en la plataforma **Reto Iguana ITNN**:
1. Listado de bachilleratos y preparatorias participantes mostrando fixtures de prueba (`CBTIS 100 - Plantel Alumno`, etc.) y sin logotipo oficial en las tarjetas del Home.
2. Sala de examen mostrando únicamente un eje temático en lugar de todos los ejes activos del certamen.
3. Reconocimiento con diferencias de formato entre vista previa y PDF/impresión, etiquetas técnicas `(HEX)` visibles, datos del registro fuera del pie de página, URL/QR sin protección hexadecimal completa, y plantillas apuntando a archivos inexistentes en disco.
4. Carta Oficial de Aceptación y Pase excesivamente compactada en la mitad superior de la hoja.
5. Módulo **Mi Perfil de Usuario** disperso en múltiples tarjetas verticales en lugar de pestañas tipo Wizard Nav Tab con Heroicons acopladas al cuerpo.
6. Tests Vocacional y de Razonamiento con desbordamiento vertical/horizontal, etiquetas numéricas `1..4` en opciones de afinidad y botón de conclusión siempre visible al fondo.
7. Botón redundante `Ir a Mi Reconocimiento` dentro de la propia pantalla de Reconocimiento (agravado por columna `codigo_estado_documento` inexistente y nombre de ruta erróneo `documento.verificar` en `centro-documentos-alumno.blade.php`).
8. Necesidad de una visualización clara e intuitiva de **Mi Perfil Integral de Talento** para que el estudiante comprenda la fusión de Test Vocacional + Test de Razonamiento + Misión Instinto.
9. Videojuego **Misión Instinto**: modo Pantalla Completa real, consentimiento informado obligatorio persistido con botón **"Aceptar todo y comenzar"**, persistencia de avance y ranking (excluyendo cuentas Demo), personificación de **Tekí como Agente Secreto del ITNN**, escenas iluminadas y diálogos con fondo transparente.

---

## 2. Arquitectura e Implementación Realizada

### 2.1 Base de Datos (`2026_11_19_000139_remediacion_integral_pla141.php`)
- **`vw_planteles_participantes_postal`**: exclusión estricta de claves y nombres de prueba (`18TST%`, `18DEMO%`, `DEMO%`, `18DIT0001A`, `18DIT0055K`, `18DIT0099Z`, `%PLANTEL ALUMNO%`, `%PLANTEL DIRECTOR%`, `%OTRO PLANTEL%`), preservando solo escuelas confirmadas (`CONF`) en convocatorias activas con `logo_plantel`, `logo_subsistema`, `ruta_emblema` y `codigo_postal`.
- **`plantillas_reconocimientos` (v2 respetando trigger `R-PLANTILLA-1`)**: alta de `PLANTILLA-PART-RI2027-V2` y `PLANTILLA-PASE-ITNN-V2` en orientación `VERTICAL` con rutas reales TecNM (`img/background_frame.jpg`, `img/header_logos.png`, `img/footer.png`) y sincronización física en disco para compatibilidad de versiones históricas v1.
- **`vw_mision_ranking_historia`**: nueva vista de avance en Modo Historia sin exponer datos sensibles.

### 2.2 Listado de Bachilleratos y Preparatorias Participantes
- `Inicio.php`, `inicio.blade.php`, `Planteles.php`, `planteles.blade.php`: inclusión de `codigo_postal`, clave de caché `portal_planteles_validados_v2` y renderizado destacado del escudo/logo oficial de cada escuela validada en Home (tarjetas) y Directorio (`/planteles`, tabla y tarjetas).

### 2.3 Aplicación del Examen Multi-Eje
- `routes/web.php` (`POST /dashboard/examen/seleccionar-eje`), `PreferenciaUsuarioController.php` (`cargarModulo` + `seleccionarEjeExamen`), `seccion_aplicacion_fase1.blade.php` y `sala-examen-dashboard.js`: selector superior interactivo con todos los ejes activos del certamen (`vw_cat_ejes_conocimiento_activos`), estado individual por eje y cambio/ensamblaje automático respetando la regla de exclusión por plantel y segmentación por subsistema.

### 2.4 Documentos Oficiales, QR ISO/IEC 18004 y Folio Hexadecimal Protegido
- `FolioHexadecimalService.php`: métodos `codificarFolioUrlHex()` y `decodificarFolioUrlHex()` + resolución transparente en `obtenerVariantesBusqueda()`.
- `CodigoQrService.php`: generador nativo ISO/IEC 18004 (Modo Byte, Reed-Solomon ECC Nivel M) en PNG con emblema ITNN centrado y 100% escaneable por dispositivos móviles.
- `VerificarDocumento.php` y `PsicometricoEstudianteController.php`: soporte a tokens hexadecimales completos y prefijos `ACPT`/`PASE`, fondo/encabezado/pie oficiales TecNM por defecto.
- `seccion_reconocimiento_alumno.blade.php`, `reconocimiento_carta_pdf.blade.php`, `carta-pase-oficial.blade.php`: formato unificado Carta vertical TecNM (Vista = PDF = Impresión), logos oficiales en encabezado, fondo institucional, datos del Libro Maestro y URL protegida en el pie de página, y erradicación absoluta de etiquetas técnicas `(HEX)` / `FOLIO HEX` / `HEX ASCII`.
- `centro-documentos-alumno.blade.php`: corrección de consulta (`codigo_estado IN ('EMITIDO','ACTIVO')`), corrección de ruta (`verificar.documento` con token hex) y bandera `ocultarBotonReconocimiento` para eliminar el botón redundante dentro de `Mi Reconocimiento`.

### 2.5 Mi Perfil de Usuario con Wizard Nav Tabs
- `seccion_perfil.blade.php`: pestañas navegables con Heroicons (`user`, `sparkles`, `academic-cap`, `adjustments-horizontal`) acopladas sin separación al cuerpo del panel (`-mb-px`, `role="tablist"`), manteniendo compatibilidad íntegra con `perfil-usuario.js`.

### 2.6 Tests Vocacional y de Razonamiento + Perfil Integral del Estudiante
- `seccion_test_vocacional.blade.php` y `seccion_test_iq.blade.php`: ajuste estricto a altura/ancho del viewport (`h-[calc(100vh-116px)] overflow-hidden`), retiro total de números `1..4` sustituidos por **4 rostros SVG expresivos de Tekí**, pantalla completa de conclusión (`pantallaConclusionVocacional` / `pantallaConclusionIq`) con botón centrado **Concluir y Obtener Diagnóstico**, e indicadores dinámicos de aptitud lógica.
- `partials/perfil-talento-integral-alumno.blade.php`, `seccion_dashboard_alumno.blade.php` y `seccion_resultados.blade.php`: corrección de 4 bugs previos (`IQ_LOGICO`, `arquetipo_principal` string, `count($nivelesCompletados)`, `completado`/`numero_orden`) e incorporación de **Mi Perfil Integral de Talento** con gráfica Radar en Chart.js y síntesis comprensible de las 3 fuentes.

### 2.7 Videojuego Misión Instinto
- Nuevo activo transparente de **Tekí Agente Secreto ITNN**: `api/public/images/mision-instinto/teki-agente-secreto-itnn.{png,webp}`.
- `seccion_mision_instinto.blade.php`, `engine.js`, `MisionInstintoController.php`: modo Pantalla Completa (`:fullscreen`, tecla `F` y botón en HUD), compuerta obligatoria de consentimiento persistido con botón **"Aceptar todo y comenzar"**, hidratación automática del avance (`GET /api/mision-instinto/estado`), pestaña **Avance Historia** en Ranking con exclusión de cuentas Demo para usuarios reales, escenas iluminadas (`brightness(1.16)`) y diálogos estilo cristal translúcido (`rgba(13, 27, 51, 0.44)`).

---

## 3. Verificación y Evidencia
- Migración `2026_11_19_000139_remediacion_integral_pla141` aplicada (`DONE`).
- Compilación limpia: `php artisan retoiguana:publicar-tema` + `npm.cmd run build` (`vite v8.3.7`).
- Sintaxis JS validada: `node --check engine.js` y `node --check sala-examen-dashboard.js` (`exit 0`).
- Suite PHPUnit dedicada `Pla141PlantelesExamenDocumentosPerfilTestsMisionTest` + regresión (`Pla140`, `Pla137`, `Pla136`, `AccesoDatosSpOnlyTest`).
