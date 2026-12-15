# PLA-118 — Saneamiento Integral: Paridad `docs/main`, Psicometría Unificada (Misión Instinto + RIASEC + IQ), Búsqueda Postal Sin Switcheo, SMTP y Caché O(1)

## 1. Contexto
Tras auditoría integral bajo `/idea-to-prompt`, **Elephant–Goldfish Model (EGM)** (`egm-implementation-readiness` + `research`) y ciclo recursivo `/harness-loop`, se detectaron brechas funcionales y algorítmicas críticas: vistas analíticas con fan-out cartesiano y filtros de estado obsoletos, afinidad hardcoded (`94.0`) en Misión Instinto, discrepancia de escala de IQ entre servicios, carreras ajenas al ITNN en correo RIASEC, consulta HTTP externa bloqueante en QR, caché institucional ausente en rutas de alta concurrencia, buscador postal dividido en dos pestañas con switcheo y ausencia de `MAIL_TO_ADDRESS` / validación obligatoria de correo en formularios clave.

## 2. Objetivo
Garantizar el cumplimiento integral del documento rector `Reto iguana mision instinto.pdf` y la paridad estructural/visual con `docs/main`, fusionando en servidor la psicometría del juego y los tests clásicos (RIASEC e IQ), unificando la localización postal en un solo flujo natural `on change`, configurando SMTP institucional completo, homogenizando formularios con correo obligatorio y optimizando vistas SQL + caché versionado.

## 3. Entregables Implementados
1. **Optimizaciones SQL y Vistas Estáticas (`2026_11_10_000114_optimizacion_vistas_sql_y_psicometria_pla118.php`):**
   - Índices SEPOMEX (`idx_asentamientos_nombre_prefijo`, `idx_municipios_nombre_estado`, `idx_estados_nombre`) e índice compuesto en `evaluaciones_aspirantes`.
   - Corrección de fan-out cartesiano en `vw_analitica_por_subsistema` y `vw_analitica_por_eje`; corrección de estados reales (`'APRO'`, `'COMPLETADA'`) en `vw_analitica_institucional_resumen`.
   - Vistas de telemetría del juego (`vw_mision_instinto_progreso_rondas`, `vw_mision_instinto_sesiones`, `vw_mision_instinto_telemetria_resumen`) y optimización de `sp_obtener_evaluaciones_iq_vocacional` y `sp_seguridad_buscar_principal_identificador`.
2. **Motor Psicométrico Integral + Misión Instinto + Tests Clásicos:**
   - Nuevo servicio `App\Services\PerfilPsicometricoIntegralService` con normalización estricta contra `cat_macro_area_conocimiento` (`ING`, `NEG`, `BIO`, etc.) fusionando rondas ponderadas por dificultad + telemetría + RIASEC + IQ hacia `ITIC`, `IGEM`, `IDCO`.
   - Actualización de `MisionInstintoController` (`finalizarSesion` autoritativo en servidor + control ABAC en `verPase` y `exportarDelegacionPlantel`).
   - Paridad IQ (`round(85 + ($tasaAciertos * 45))`) y carreras oficiales ITNN en `EvaluacionPsicometricaService`, arreglo de mapeo de columnas en `seccion_psicometrico_vocacional.blade.php`, mejora en `seccion_test_vocacional.blade.php` y `seccion_test_iq.blade.php`.
   - `engine.js`: eliminación de triple sobreescritura en `prepararN2()`, reinicio limpio por ronda, evento `INTENTO_FALLIDO` en `handleN5Micro2Click()`, envío de `ronda_numero` sin afinidad hardcoded.
   - `PsicometricoEstudianteController::generarQrConLogo()`: generación 100% local en GD con emblema ITNN centrado y caché en `CacheInstitucionalService`.
3. **Caché Institucional O(1) Auto-Adaptativa (`CacheInstitucionalService`):**
   - Integración en `ResultadosInstitucionalesService` (con discriminación biserial dinámica), `RbacAutorizacionService` (con invalidación O(1) en mutaciones), `PreferenciaUsuarioController`, `EvaluacionPsicometricaAspirante`, `Inicio` y `components/layouts/app.blade.php`.
4. **Búsqueda Postal Unificada Sin Switcheo (`CatalogoPostalService::buscarUbicacionesUnificadas`):**
   - Búsqueda simultánea por CP, colonia/localidad, municipio y estado vía evento `change`/`input` retornando estructura normalizada e inmune a comodines LIKE (`%`, `_`), aplicada en `PlantelesEmsController::buscarUbicacionesV1`, `RegistroAspirante`, `buscador-codigo-postal.blade.php`, `seccion_directorio_ems.blade.php` (`directorio-ems.js`) y `formulario.blade.php` (`perfil-institucional.js`).
5. **Correo SMTP, Paridad `docs/main` y Homogeneización de Formularios:**
   - Limpieza de credenciales SMTP en `.env` + parseo `mail.to` en `config/mail.php`.
   - Paridad en `app.blade.php` (`skip-link`, `#backToTop` activo), `redes-sticky.blade.php` (móvil), `inicio.blade.php` (`$fondoHeroUrl` y sección dinámica `$comunicadosOficiales`), `login_plataforma.blade.php`.
   - Nomenclatura institucional en `PreregistroResource` / `SeguimientoPreRegistroResource`, obligatoriedad de correo válido en formularios y `PlantelesEmsController`, clases homogéneas `.ri-input`/`.ri-select`.

## 4. Verificación (`php artisan test` + `/harness-loop`)
- **Pruebas adversariales nuevas (`AdversarialAlgoritmosYIntegridadPla118Test.php`):** `6 passed (65 assertions)`.
- **Validación sintáctica JS (`node -c`):** `ALL_JS_OK`.
- **Tema y Assets (`retoiguana:publicar-tema --check` + Vite `8.3.7`):** sincronizado y compilado sin errores (`1.46s`).
- **Suite completa (`php artisan test`):** `535 passed (7772 assertions)` en `177.31s` (incluyendo `AccesoDatosSpOnlyTest` y `ZeroTrustPoLPSecurityTest` con baseline `0`).
- **Estado Demo (`CALL sp_sanear_cuentas_demo()`):** ejecutado limpio post-suite.
- **Rutas Apache en vivo:** `/` (`200`), `/login` (`200`), `/registro` (`403` — alta exclusiva por Plantel EMS), `/sandbox` (`200`), `/simulador` (`200`).

