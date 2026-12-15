# PLA-119 — Evolución Integral Misión Instinto, Gobernanza Académica, Contrastes Light/Dark y Navegación SPA

## 1. Contexto
Tras completar PLA-118, una auditoría profunda sobre el documento rector [Reto iguana mision instinto.pdf](file:///c:/xampp/htdocs/retoiguana/docs/teki/Reto%20iguana%20mision%20instinto.pdf) bajo metodología **Elephant–Goldfish Model (EGM)** (`design_draft_pla119.md` + subagente Goldfish `9f039821-8779-4382-a192-1b0ffd10036e`) y ciclo **Harness² (Propose–Probe–Compose)** identificó brechas de alineación narrativa/psicométrica en *Misión Instinto*, vacíos de gobernanza (Panel Orientador no etiquetador con privacidad grupal `n >= 10`, ventanas diferidas por plantel/eje, reprogramaciones exclusivas de Subdirección Académica, Doble Árbitro ciego con escalamiento automático a Árbitro C, firma autógrafa digital del Director ITNN, seguimiento de egresados, convocatoria viva de 16 secciones), defectos de contraste en modo claro/oscuro, formularios no homogeneizados e interrupciones en la recarga asíncrona SPA dentro de `<main>`.

## 2. Objetivo
Alinear íntegramente la base de datos 5FN, el backend Laravel/Python, el motor canvas de *Misión Instinto* y las vistas del tablero con las especificaciones del documento rector, garantizando accesibilidad WCAG AA en modo claro/oscuro, homogeneidad de controles y navegación SPA sin recargas completas innecesarias.

## 3. Alcance
1. **Base de datos y Stored Procedures (Migración `2026_11_10_000115`)**:
   - Nuevas tablas 5FN con llaves naturales: `plantel_ventana_eje`, `perfil_consentimiento`, `perfil_macro_area_puntaje`, `perfil_arquetipo`, `dictamenes_doble_arbitro`, `seguimiento_egresados`.
   - Catálogos y semillas: `cat_tema_ronda` (5 rondas), `cat_insignia` (+8 manteniendo insignias activas), `cat_estado_reprogramacion`, `cat_firmante_autorizado` y firma autógrafa inicial Director ITNN (`DITN010101HNNDIR01`), 16 secciones de `convocatoria_seccion` / bloques / hitos / premios / criterios de desempate / contacto, y registro RBAC de módulos `orientador`, `reprogramaciones`, `ventanas-plantel`, `egresados`, `firmas-oficiales`, `rubricas-dictamenes`.
   - 12 vistas `vw_*` y procedimientos `sp_mision_*`, `sp_reprogramar_ventana`, `sp_registrar_ventana_plantel_eje`, `sp_guardar_firma_autografa`, `sp_registrar_doble_arbitro_evaluacion`, `sp_registrar_seguimiento_egresado`, `sp_guardar_evidencia_respuesta_hash` y actualización de `sp_sanear_cuentas_demo`.
2. **Motor *Misión Instinto* (`api/public/js/mision-instinto/engine.js`)**:
   - 5 temas de ronda (`TEMAS_RONDA`) + banner de `Modo Infinito` a partir de la Ronda 5.
   - Ponderación por latencia decisoria (`< 4000ms => 1.5x`, `> 10000ms => 0.5x`).
   - Nivel 4 *La Creación* con cuadrícula balanceada 6x3 de 18 módulos aleatorizados sin sesgo (`12` del Living Lab ITNN + `6` externos neutrales) persistida en `/api/mision-instinto/creacion-n4`.
   - Nivel 5 con candado adaptativo progresivo por ronda (`1/2/3` rutas bloqueadas con tachado rojo), crisis vinculada al diseño N4, persistencia `/api/mision-instinto/crisis-n5` y pantalla `FRACASO_CONTROLADO` (`R-FRACASO-1..6`) conectada a `/api/mision-instinto/fracaso`.
   - Provocaciones de Tekí (`R-PROV-1..5`), evaluación de 9 insignias canónicas y validación estricta de propiedad de sesión en `MisionInstintoController::verificarSesionJuegoValida`.
3. **Gobernanza, Analítica e Interfaces**:
   - `OrientadorYContingenciasController`, `PerfilPsicometricoIntegralService` (5 arquetipos no etiquetadores, 3 fortalezas, 2 áreas a explorar, guion abierto, confianza `ALTO/MEDIO/BAJO` y bloqueo grupal `n < 10`), `FasesYDictamenesController::registrarDobleArbitro` (exclusión por plantel y escalamiento `DISCREPANCIA_C`), `PsicometricoEstudianteController` con firmas autógrafas dinámicas y `Convocatorias` Livewire con las 16 secciones filtrables.
   - Microservicio Python (`python/analitica_psicometrica.py`, `python/servidor_analitica.py`, `python/test_analitica.py`): `factor_latencia_decision`, `inferir_perfil_vocacional_arquetipos`, endpoint `POST /analitica/perfil-vocacional` y respaldo numérico sin dependencias externas obligatorias.
   - Saneamiento de contrastes light/dark (`dark:text-slate-100`, `dark:text-slate-300`, `.ri-btn-ghost-inverse`, `.career-card__modality`), homogeneidad de formularios (`.ri-input`, `.ri-select`, `maxlength`) y rehidratación secuencial `<main>` SPA en `dashboard-shell.js` y `docentes-plantel.js`.

## 4. Pruebas y Verificación
- **Pruebas unitarias Python (`python -m unittest python/test_analitica.py`)**: 3 tests superados, 0 fallos, 0 skips.
- **Compilación CSS/Vite (`php artisan retoiguana:publicar-tema --check` + `npm.cmd run build`)**: Exitosa (`vite v8.3.7`).
- **Suite completa Laravel (`php artisan test`)**: **540 passed (7869 assertions)** en `207.34s` (incluyendo `AdversarialMisionInstintoYGobernanzaPla119Test`: 5 passed, 81 assertions y `AccesoDatosSpOnlyTest`: baseline 0).

