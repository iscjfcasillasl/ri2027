# PLA-131 — Mejoras Integrales en Misión Instinto, Sandbox Auto-Reset, Formato Carta Vertical y Lenguaje Claro de Ejes

**Fecha:** 2026-11-17
**Estado:** Implementado y Verificado (45/45 pruebas automatizadas, 1006 aserciones)
**Agentes participantes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`, `analista-funcional`

---

## 1. Contexto y Alcance
A partir de la auditoría visual de pantallas reales del portal estudiantil y del juego **Misión Instinto**, se detectaron cinco áreas críticas de mejora para estudiantes de nivel medio superior:
1. Duplicidad del personaje Tekí en escenas con escenario ilustrado de fondo, caja vacía sobre los ojos (`drawTekiVestuarioOverlay`), microjuegos oscuros con poco contraste, ausencia de música de fondo e instrucciones técnicas.
2. Persistencia visible de la leyenda técnica `ENTORNO SANDBOX AISLADO` dentro del dashboard operativo.
3. Conservación de avances previos (exámenes, tests psicométricos, Misión Instinto y ranking arcade) al iniciar una nueva prueba con un alumno demo.
4. Acreditaciones y reconocimientos en formato horizontal o con doble marco decorativo en lugar de formato carta vertical formal en una sola hoja.
5. Uso del acrónimo `STEM` en lugar de una expresión clara para estudiantes de bachillerato (`Ejes de Conocimiento`), además de garantizar la inscripción universal de todos los participantes activos en todos los ejes de conocimiento disponibles.

## 2. Entregables Implementados
1. **Motor Misión Instinto (`api/public/js/mision-instinto/engine.js`)**:
   - **Cero duplicidad de Tekí:** Se retiraron las invocaciones redundantes de `renderTekWithAura()` en `renderN1Onboarding()`, `renderN1Premisa()`, `renderN1Nodo2()`, `renderN1Nodo3()`, `renderFracasoControlado()` y `renderFinalReport()` al ya integrarse Tekí en los escenarios de fondo; `drawTekiVestuarioOverlay()` preserva invariantes sin dibujar recuadros sobre el rostro.
   - **Microjuegos sobre fondo blanco puro (`#ffffff`):** `render()`, `renderMotorInstancia()`, los 10 retos de historia (`N1_MICRO1`..`N5_MICRO2`) y los 28 submodos de `renderSubModo()` renderizan sobre lienzo blanco puro `#ffffff` con tarjetas claras (`#f8fafc`), texto de alto contraste (`#0f172a` / `#334155`), estados energizados explícitos en `getN2CircuitStatus()` e instrucciones en español natural sin jerga técnica.
   - **Música de fondo Web Audio (`SoundFX`):** Se implementaron `startBgm()` y `stopBgm()` con progresión pentatónica en `AudioContext`, activada al primer gesto de usuario y controlada por el botón `SONIDO: SÍ / NO` (incluso desde portada).
   - **Evolución visual progresiva de Tekí (`getTekiNivelNumero()`, `getTekiSpritePorNivel()`):** Tekí evoluciona gráficamente a través de los 5 niveles/rondas (`tekiN1` → `tekiN5`) tanto en el observador `renderTekiObservadorEsquina()` con estrellas (`★`..`★★★★★`) como en el banner principal de `seccion_dashboard_alumno.blade.php`.
2. **Retiro de Leyenda Sandbox y Reinicio Automático en Cada Sesión (`layouts/dashboard.blade.php`, `user-dropdown-menu.blade.php`, `000130`, `000131`, `SaneamientoCuentasDemoService.php`, `routes/web.php`, `LoginWebController.php`)**:
   - Se eliminó el banner `#sandboxIsolationBanner` (`ENTORNO SANDBOX AISLADO`) del shell principal y se incorporó el acceso `"Cambiar perfil de prueba"` en el menú de usuario.
   - Se creó el procedimiento almacenado `sp_reiniciar_alumno_sandbox(IN p_curp CHAR(18))` en `2026_11_17_000130_sandbox_reset_alumno_y_ejes_universales_pla131.php`, invocado mediante `SaneamientoCuentasDemoService::reiniciarAlumnoDemo()` en cada arranque de alumno demo en Sandbox (`/simulador`, `/sandbox`, `/login`).
   - Se restauró y reforzó `sp_sanear_cuentas_demo()` mediante `2026_11_17_000131_restaurar_purga_sbx_sp_sanear_pla131.php` para incluir limpieza completa de registros `SBX%`, `ranking_arcade_mision`, `perfil_arcade_alias` y `reprogramacion_evidencia`, preservando datos concordantes de `DEMO010101%`.
3. **Documentos Oficiales en Formato Carta Vertical Sin Marcos (`reconocimiento_carta_pdf.blade.php`, `PsicometricoEstudianteController.php`, `carta-pase-oficial.blade.php`, `seccion_reconocimiento_alumno.blade.php`)**:
   - Cambio de orientación a `@page { size: letter portrait; }` y `$pdf->setPaper('letter', 'portrait')` en una sola hoja formal sin marcos exteriores ni bordes dobles.
4. **Ejes de Conocimiento Universales y Eliminación de `STEM`**:
   - Migración `000130` inscribe automáticamente las inscripciones existentes en todos los registros activos de `cat_ejes_conocimiento`.
   - Reemplazo de la sigla visible `STEM` por `Ejes de Conocimiento` en vistas estudiantiles, simulador, documentos PDF, portal público y `ResultadosInstitucionalesService`.

## 3. Verificación Automatizada
- Build frontend Vite + publicación de tema CSS (`php artisan retoiguana:publicar-tema`, `npm run build`): exit 0.
- Validación sintáctica JS (`node --check api/public/js/mision-instinto/engine.js`): exit 0.
- Suite PHPUnit unificada (**45 passed, 1006 assertions**, 0 failures):
  - `Pla131MisionInstintoBlancoSandboxEjesCartaTest`: 5 passed
  - `Pla130RemediacionIntegralTest`: 6 passed
  - `Pla129NormalizacionPerfilSandboxLoginLandingTest`: 4 passed
  - `Pla128MisionInstintoSalaExamenPlantelesTest`: 7 passed
  - `Pla126ManifiestoMicrojuegosYModoArcadeTest`: 6 passed
  - `Pla125SandboxOperativoYTerminologiaTest`: 5 passed
  - `MisionInstintoGameEngineTest`: 5 passed
  - `AccesoDatosSpOnlyTest`: 2 passed (baseline = 0)
  - `SidebarFullHeightEIntegridadLoginPortadaTest`: 5 passed
