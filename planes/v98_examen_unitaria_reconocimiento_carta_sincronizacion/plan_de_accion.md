# Plan de Acción PLA-098: Limpieza de Interfaz Alumno, Fix Sala de Examen, Evaluación Unitaria 1x1 con Telemetría, Reconocimiento Tamaño Carta con QR Institucional y Sincronización de Comunicados

## 1. Contexto
A partir de la auditoría visual y de rendimiento efectuada sobre la plataforma Reto Iguana 2027 en el perfil del Alumno Sustentante, se identificaron áreas críticas de optimización y corrección:
1. **Interfaz y Perfil del Alumno**: En el menú lateral `Mi Participación` coexistía una opción redundante de "Simulacros de Examen", cuando la convocatoria y el flujo oficial requieren consolidar exclusivamente la "Sala de Examen (Fase 1)". Asimismo, la tarjeta de procedencia escolar sufría un colapso de ancho que apilaba las palabras verticalmente.
2. **Error HTTP 500 al Cargar Sala de Examen**: Al ingresar a `/dashboard/modulo/aplicacion-fase1`, el sistema arrojaba un error 500 (`Column not found: 1054 Unknown column 'fecha_creacion' in 'order clause'`) debido a un ordenamiento sobre una columna inexistente en `vw_examenes_asignados`.
3. **Carga y Rendimiento**: Cargas redundantes de catálogos y métricas operativas al inicializar vistas ligeras del estudiante (como el test vocacional).
4. **UX del Motor de Evaluaciones**: Presentación masiva de reactivos simultáneos en los cuestionarios de evaluación, requiriéndose transición a formato unitario (1 pregunta por pantalla) con avance automático y telemetría de tiempos de respuesta y asertividad.
5. **Reconocimiento Oficial**: Necesidad de un formato estándar Tamaño Carta (Letter Landscape) para impresión y descarga en PDF, integrando un código QR con el logotipo oficial del ITNN incrustado en su centro geométrico.
6. **Consistencia Institucional**: Sincronización dinámica de comunicados y cronograma de hitos con la base de datos oficial y el portal del ITNN.

## 2. Objetivo
Refactorizar y blindar la experiencia del alumno sustentante en el portal Reto Iguana 2027, consolidando la Sala de Examen oficial sin simulacros redundantes, eliminando errores de carga SQL, implementando navegación interactiva unitaria 1x1 con telemetría en tiempo real, habilitando la generación e impresión del reconocimiento oficial en hoja estándar Carta con QR institucional personalizado y sincronizando dinámicamente notas y cronograma con el portal institucional.

## 3. Metas
- [x] Retirar "Simulacros de Examen" del menú lateral del estudiante, consolidando "Sala de Examen (Fase 1)".
- [x] Corregir la consulta en `seccion_aplicacion_fase1.blade.php` para erradicar el error 1054/500 y garantizar carga inmediata.
- [x] Optimizar la carga de módulos mediante ejecución condicional de consultas masivas en `PreferenciaUsuarioController.php`.
- [x] Implementar navegación unitaria (1 reactivo a la vez) con tira de navegación (pills), auto-avance y captura de telemetría (tiempo y asertividad) en Examen, Test Vocacional (RIASEC) y Test de IQ.
- [x] Implementar generador de código QR con logotipo institucional del ITNN incrustado con biblioteca GD.
- [x] Crear plantilla y endpoint de descarga de Reconocimiento Oficial en formato estándar Tamaño Carta (Letter Landscape).
- [x] Sincronizar comunicados y cronograma de hitos institucionales con `vw_noticias_comunicados_vigentes` y `vw_fases_convocatoria`.
- [x] Cobertura automatizada al 100% en `ExamenUnitariaYReconocimientoCartaTest` y preservación de `AccesoDatosSpOnlyTest`.

## 4. Alcance
- Vistas Blade del estudiante: `dashboard-sidebar.blade.php`, `seccion_dashboard_alumno.blade.php`, `seccion_aplicacion_fase1.blade.php`, `seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`, `seccion_reconocimiento_alumno.blade.php`, `reconocimiento_carta_pdf.blade.php`, `seccion_comunicados.blade.php`, `seccion_cronograma_hitos.blade.php`.
- Componente Livewire y controladores: `SalaExamen.php`, `PsicometricoEstudianteController.php`, `PreferenciaUsuarioController.php`.
- Rutas públicas y protegidas en `routes/web.php`.
- Suite de pruebas de regresión y cobertura `ExamenUnitariaYReconocimientoCartaTest.php`.

## 5. Fuera de Alcance
- Módulos de InnovaTec, feria de prototipos y rúbricas de proyectos de emprendimiento.
- Modificación del esquema de base de datos histórico `retoiguana` (se opera exclusivamente sobre `reto_iguanas_v2`).
- Autoincrementales o tipos ENUM en base de datos.

## 6. Reglas Aplicables
- Cero claves autoincrementales y cero tipos ENUM.
- Zero-Trust Data Layer (lecturas por vistas `vw_*`, mutaciones por stored procedures `sp_*`).
- Tipado estricto `declare(strict_types=1);` y preparación arquitectónica hacia Laravel 13.
- Regla de exclusión por plantel y segmentación estricta por subsistema.

## 7. Entregables
1. `api/resources/views/partials/dashboard-sidebar.blade.php`: Menú del alumno depurado (sin simulacros redundantes).
2. `api/resources/views/dashboard/modulos/seccion_dashboard_alumno.blade.php`: Tarjeta de procedencia escolar flexible anti-colapso.
3. `api/resources/views/dashboard/modulos/seccion_aplicacion_fase1.blade.php`: Corrección de ordenamiento `fecha_programada` y fallback resiliente.
4. `api/app/Http/Controllers/PreferenciaUsuarioController.php`: Carga perezosa de métricas y roles según el módulo solicitado.
5. `api/app/Livewire/SalaExamen.php` & `livewire/sala-examen.blade.php`: Auto-avance 1x1, telemetría por reactivo e índice de asertividad dinámico.
6. `api/resources/views/dashboard/modulos/seccion_test_vocacional.blade.php`: Cuestionario unitario 1x1 con pills, cronómetro y telemetría.
7. `api/resources/views/dashboard/modulos/seccion_test_iq.blade.php`: Cuestionario unitario 1x1 con pills, cronómetro y telemetría.
8. `api/app/Http/Controllers/PsicometricoEstudianteController.php`: Endpoint de guardado con telemetría, generador QR con logo ITNN central y renderizado PDF en papel Letter Landscape.
9. `api/resources/views/dashboard/reconocimiento_carta_pdf.blade.php`: Plantilla oficial diploma Carta (11x8.5 pulgadas).
10. `api/resources/views/dashboard/modulos/seccion_comunicados.blade.php` & `seccion_cronograma_hitos.blade.php`: Sincronización oficial con portal ITNN y fases en BD.
11. `api/tests/Feature/ExamenUnitariaYReconocimientoCartaTest.php`: Suite con 6 pruebas automatizadas al 100% aprobadas.

## 8. Implementación
- Se corrigió el ordenamiento de `vw_examenes_asignados` sustituyendo la columna inexistente `fecha_creacion` por `fecha_programada`.
- Se desacopló la consulta de `tiposUsuario` y `metricasDepto` en `PreferenciaUsuarioController.php` para no impactar las solicitudes asíncronas de los módulos del estudiante.
- Se implementó un algoritmo gráfico con GD en `PsicometricoEstudianteController::generarQrConLogo` que procesa el código QR con corrección de error H (30%) e incrusta el badge circular blanco con borde dorado y el escudo del ITNN (`images/logos/logo_itnn.png`).
- Se reestructuraron los tests vocacional y de IQ en carruseles unitarios con auto-avance instantáneo tras seleccionar opción.

## 9. Pruebas
- `ExamenUnitariaYReconocimientoCartaTest`: 6 tests, 29 aserciones, 100% aprobado en verde.
- `AccesoDatosSpOnlyTest`: 2 tests, 8 aserciones, 100% aprobado en verde (cero deuda técnica ni bypass de Stored Procedures / Vistas).

## 10. Riesgos y Mitigaciones
- **Riesgo**: Timeout o falla de conectividad al descargar el QR base de servicio externo.
  - **Mitigación**: Implementado timeout estricto de 3 segundos con fallback local nativo en GD generando el lienzo QR sin interrupción.
- **Riesgo**: Pérdida de respuestas o avances si el alumno recarga la página en navegación 1x1.
  - **Mitigación**: Cada pulsación persiste de inmediato vía AJAX/Livewire en la base de datos antes de transicionar a la pregunta siguiente.

## 11. Siguiente Paso
- Monitoreo continuo de telemetría de respuesta durante las aplicaciones masivas de prueba.
