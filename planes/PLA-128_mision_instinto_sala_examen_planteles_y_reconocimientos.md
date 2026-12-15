# Plan de Acción PLA-128: Remediación Integral de Motor Misión Instinto, Ergonomía de Tests, Sala de Examen, Identidad del Sustentante, Planteles Demo y Reconocimientos con Pase Directo ITNN

**Estado**: En Ejecución  
**Fecha de Inicio**: 2026-11-17  
**Autor**: Agente Orquestador y Director Técnico  
**Dependencias**: PLA-126 (Manifiesto de Microjuegos), PLA-127 (Plantillas y Relaciones Institucionales)  

---

## 1. Contexto y Diagnóstico
A partir de las capturas remitidas por la Dirección y la auditoría exhaustiva de código, se detectaron 7 inconsistencias críticas que impedían la fluidez de las evaluaciones y el certamen tanto en Sandbox como en Producción:
1. Bloqueo en el inicio de Misión Instinto por desfase de hitboxes en `engine.js`.
2. Ansiedad por sobrecarga cognitiva y scroll vertical en los tests Vocacional y de Razonamiento Lógico.
3. Ausencia de estados claros (Contestada vs Pendiente) y marcas de evidencia en el navegador de la Sala de Examen.
4. Inconsistencia de identidad del estudiante en la Sala de Examen debido a fallbacks cableados a `DEMO010101HNNSAL01` / `EX-SIM-DEMO-01`.
5. Falta de planteles demo de los diversos subsistemas de Nayarit con `participa_evento = 0`.
6. Reconocimientos institucionales sin concordancia de género, sin logotipo escolar y con riesgo de mutabilidad de firmas.
7. Carencia de módulo de consulta de historial de participaciones pasadas y acreditación descargable de Pase Directo al ITNN.

---

## 2. Objetivos
1. Desbloquear el motor de Misión Instinto (`engine.js`) sincronizando `mousePos` y fijando coordenadas deterministas en los botones de acción con soporte de teclado (`Space`/`Enter`).
2. Rediseñar los tests Vocacional y de Razonamiento eliminando el número total de preguntas, implementando barra de avance continuo, semántica Likert y cero scroll vertical.
3. Blindar el navegador de reactivos en la Sala de Examen: marcar Contestada vs Pendiente, bandera de evidencia (📎) y cero fuga de respuestas correctas.
4. Resolver dinámicamente la identidad del sustentante autenticado y generar exámenes de simulación para cada usuario demo en `examenes_hechos`.
5. Crear planteles demo para los 7 subsistemas de Nayarit (DGETI, DGETAyCM, CECyTEN, COBAEN, CONALEP, Telebachillerato, Prepa UAN) sin impacto en rankings oficiales.
6. Adaptar gramaticalmente los reconocimientos al género del sustentante, incluir logotipo escolar y preservar la inmutabilidad de firmas históricas.
7. Crear el tipo de documento `PASE_DIRECTO_ITNN`, habilitar su descarga foliada con código QR e implementar la visualización de participaciones pasadas.

---

## 3. Matriz de Tareas y Fases de Ejecución

### Fase 1: Motor de Juego Misión Instinto (`engine.js`)
- [ ] Tarea 1.1: En `_onClick(e)`, actualizar `this.mousePos = this.getPos(e);` previo a `handleClick()`.
- [ ] Tarea 1.2: En `renderN1Onboarding()` y `renderN1Premisa()`, fijar `btnY = b.y + b.h - 64;`.
- [ ] Tarea 1.3: En `handleClick()`, actualizar hitboxes de `N1_ONBOARD` y `N1_PREMISA` con tolerancia a clics en la burbuja de diálogo.
- [ ] Tarea 1.4: En `initListeners()` / `destroy()`, agregar soporte para teclas `Space` y `Enter`.

### Fase 2: Ergonomía de Tests Vocacional y Razonamiento Lógico
- [ ] Tarea 2.1: En `seccion_test_vocacional.blade.php`, remover insignias y textos con el total de preguntas ("38 Reactivos", "de 38").
- [ ] Tarea 2.2: Ocultar la tira de píldoras numéricas 1..38 y mantener solo la barra de progreso continuo y porcentaje.
- [ ] Tarea 2.3: Implementar semántica decorativa en las opciones Likert (1: Rose, 2: Ámbar, 3: Sky, 4: Teal) con iconos y realces al seleccionar.
- [ ] Tarea 2.4: En `seccion_test_iq.blade.php`, retirar contadores totales y compactar contenedores para garantizar cero scroll vertical.

### Fase 3: Navegador de Sala de Examen y Secreto Estricto
- [ ] Tarea 3.1: En `reactivos` y consultas, soportar `requiere_evidencia` proyectado en `prepararReactivosConAleatorizacion()`.
- [ ] Tarea 3.2: En `sala-examen-dashboard.js`, renderizar estilos diferenciados para Contestada (`bg-teal-600`), Pendiente (`bg-slate-100`) y Actual (`bg-amber-400`).
- [ ] Tarea 3.3: Renderizar insignia 📎 cuando el reactivo exija justificación de cálculo o evidencia.
- [ ] Tarea 3.4: Verificar que el payload del examen no exponga campos `es_correcta` ni revele respuestas al sustentante.

### Fase 4: Identidad Dinámica del Sustentante y Exámenes Demo
- [ ] Tarea 4.1: En `PreferenciaUsuarioController.php` y `routes/web.php`, eliminar fallbacks cableados a `DEMO010101HNNSAL01` / `EX-SIM-DEMO-01`.
- [ ] Tarea 4.2: En `seccion_aplicacion_fase1.blade.php`, resolver alumno desde `auth('web')->user()` y manejar estado vacío `@if(!$examen)` con banner informativo.
- [ ] Tarea 4.3: Migración/Seeder: Insertar exámenes `EX-SIM-DEMO-02` a `EX-SIM-DEMO-11` en `examenes_hechos` y asociar reactivos en `examenes_reactivos` por eje temático.

### Fase 5: Planteles Demo para Subsistemas de Nayarit
- [ ] Tarea 5.1: Migración: Insertar planteles demo en `planteles_medio_superior` para DGETI, DGETAyCM, CECyTEN, COBAEN, CONALEP, TBC y UAC con `participa_evento = 0`.

### Fase 6: Reconocimientos Adaptados por Género, Logotipo Escolar y Firmas Inmutables
- [ ] Tarea 6.1: En `seccion_reconocimiento_alumno.blade.php` y `reconocimiento_carta_pdf.blade.php`, concordar género ('M' $\to$ Alumna, 'H' $\to$ Alumno, 'X' $\to$ Sustentante).
- [ ] Tarea 6.2: Incluir logotipo del plantel o subsistema en la fila del plantel de procedencia.
- [ ] Tarea 6.3: En `PsicometricoEstudianteController@descargarPdfCarta`, vincular firma del director histórico según `curp_firmante` o `fecha_expedicion`.

### Fase 7: Pase Directo ITNN e Historial de Participaciones
- [ ] Tarea 7.1: Registrar `PASE_DIRECTO_ITNN` en `cat_tipos_documento_expedido`.
- [ ] Tarea 7.2: Implementar consulta de participaciones previas en `seccion_resultados.blade.php`.
- [ ] Tarea 7.3: Habilitar tarjeta y descarga de Acreditación de Pase Directo al ITNN con código QR y sello SHA-256 en `seccion_mi_pase.blade.php`.

### Fase 8: Automatización de Pruebas y Certificación DoD
- [ ] Tarea 8.1: Crear test de características `Pla128MisionInstintoSalaExamenPlantelesTest.php`.
- [ ] Tarea 8.2: Ejecutar test suite y certificar 0 deuda en `AccesoDatosSpOnlyTest.php`.
- [ ] Tarea 8.3: Reindexar GitNexus y registrar en `planes/bitacora.md`.
