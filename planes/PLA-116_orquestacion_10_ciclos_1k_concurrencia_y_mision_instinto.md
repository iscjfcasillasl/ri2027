# PLA-116: Orquestación 10 Ciclos Build–Audit–Refactor–Verify (1,000+ Concurrentes, FCP/WebP y Refacción *Misión Instinto*)

## 1. Metodología y Alcance
- **Metodología**: Elephant–Goldfish Model (EGM) + `idea-to-prompt` (6 Pilares) + Harness² (`Propose–Probe–Compose`).
- **Objetivo**: Garantizar estabilidad sub-segundo y cero deadlocks ante 1,000+ sesiones concurrentes, optimizar Landing/Login con assets `.webp` livianos y preload crítico, endurecer rate-limiting/caché y alinear íntegramente *Misión Instinto* al documento fundacional `docs/teki/Reto iguana mision instinto.pdf` (narrativa Tekí, zona segura `x: 28%..94%`, `y: 18%..85%` y telemetría batch).
- **Auditoría Goldfish resuelta**:
  - Corrección de columna real `examenes_hechos(curp, fecha_programada)` (no `curp_alumno`).
  - Eliminación de colisión PK `UNIX_TIMESTAMP() + FLOOR(RAND()*10000)` en `perfil_evento`, `perfil_sesion` y `perfil_estimacion` mediante timestamps microsegundo `NOW(6)` + `UUID()`.
  - Eliminación de deadlock cruzado en `ExamenCronometradoService::finalizarExamen()` mediante `ORDER BY clave_reactivo` y actualización atómica vía SP `sp_actualizar_metrica_reactivo`.
  - Mitigación de hot-row lock en `estadisticas_portal` mediante fragmentación de 16 contadores `TOTAL_VISITAS_00..15` agregados en `vw_estadisticas_visitas`.
  - Homologación de `cat_insignia` (`INS-EXPLORADOR`..`INS-IGUANA-ALFA`) y seed narrativo en `mision_mensaje_teki`.
  - Zona segura estricta de canvas (`x=269..902, y=97..459` sobre `960x540`) en todas las intervenciones de Tekí sin invadir HUD ni tarjetas.

## 2. Los 10 Ciclos Acumulativos
1. **Ciclo 1**: Diagnóstico DB e índices compuestos en núcleo de identidad y exámenes (`cuentas_acceso`, `examenes_hechos`, `examenes_reactivos`, `respuestas_alumnos`).
2. **Ciclo 2**: Índices compuestos en banco de reactivos, inscripciones, psicometría y telemetría (`reactivos`, `inscripciones`, `evaluaciones_aspirantes`, `perfil_evento`, `alumno_progreso_ronda`) + homologación de catálogos.
3. **Ciclo 3**: Blindaje de SPs ante concurrencia (`sp_mision_*` microsegundos/UUID, `sp_mision_registrar_eventos_lote`, `sp_actualizar_metrica_reactivo`, `sp_registrar_visita_portal` sharded + `vw_estadisticas_visitas`) y caché de `vw_convocatorias_activas` en `AppServiceProvider` / `VisitasPortalService`.
4. **Ciclo 4**: `RateLimiter` segmentado (`login-plataforma`, `api-examen`, `mision-telemetria`, `registro-aspirante`) + endpoint batch `POST /api/mision-instinto/eventos-lote`.
5. **Ciclo 5**: Optimización FCP/LCP del Landing Home (`logo-reto-iguana.webp` 65KB vs 433KB, `<link rel="preload" as="image">`, `fetchpriority="high"`, `loading="lazy" decoding="async"`).
6. **Ciclo 6**: Refacción del Portal Auth (`/login`) con `.webp` livianos (`footer-campus.webp`, `logo-reto-iguana.webp`), estado HTTP 429 amigable y atributos de accesibilidad.
7. **Ciclo 7**: Refacción narrativa de *Misión Iguana / Misión Instinto* y diálogos juveniles de Tekí fieles a `Reto iguana mision instinto.pdf` (N1–N5 + nombres oficiales de metamorfosis).
8. **Ciclo 8**: Geometría estricta de zona segura en Canvas (`DIALOG_SAFE_ZONE`: `x=28%..94%`, `y=18%..85%`) y cola batch de telemetría con `keepalive` en `engine.js`.
9. **Ciclo 9**: Stress Probe de 1,000 conexiones/operaciones concurrentes (`scratch/stress_probe_1k.php`) sobre Landing, Examen SP y Telemetría Batch.
10. **Ciclo 10**: Verificación integral sin regresiones (`OptimizacionConcurrencia1kYMisionInstintoPla116Test.php`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`, suite completa PHPUnit, Vite build, theme check y Bitácora).

