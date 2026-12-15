# Plan de Acción PLA-099: Desacoplamiento del Simulador, Población de 10 Alumnos Demo y Personal Completo, Reconocimiento Carta con Firma de Director y Foto, Ficha Escolar con Semestre Validado y Líneas Suaves en Interfaz

## 1. Contexto
A partir de la retroalimentación y auditoría de la plataforma Reto Iguana 2027:
1. **Desacoplamiento del Simulador**: La ruta `/simulador` apuntaba de forma rígida al examen histórico `EX-MATE-ALUM01-261015170022`. Dicha asignación fija debía descartarse para permitir que la simulación se dirija dinámicamente al usuario Alumno Demo y su propia sesión.
2. **Ampliación de Perfiles Demo**: Se requería contar con 10 alumnos demo adicionales enlazados al plantel demo (`18DCT0100F`), acompañados del personal completo (Director EMS Demo, Coordinador EMS Demo y Docente Evaluador Demo), todos configurados con la contraseña estándar de prueba `P@55word&2027`.
3. **Reconocimiento Oficial en Tamaño Carta con Firma Digital y Fotografía**: Agregar el campo `firma_director` a `perfil_institucional_itnn`, integrar la firma digital oficial del Director del ITNN (`firma_director_itnn.png`) en el diploma Carta apaisado (`reconocimiento_carta_pdf.blade.php`), junto con la imagen/fotografía oficial del participante y plantillas dinámicas de logotipos de evento por convocatoria.
4. **Ficha Escolar y Edición de Datos del Alumno**: Proveer en el portal del estudiante la edición de datos escolares bajo la estética y estructura del pre-registro (`ri-card`), incorporando su número de identificación estudiantil (`numero_control_ems`) y validando el semestre en que se encuentra inscrito (1 al 6, con ciclo par activo 2, 4, 6).
5. **Landing y Líneas Suaves Delimitadoras**: Asegurar el uso de logotipos oficiales de la convocatoria en el header y landing, navegación fluida hacia `#mainContent` con diseño en píldoras, y delimitar con líneas suaves los espacios del header y del sidebar menu.

## 2. Objetivo
Refactorizar y robustecer la infraestructura de simulación, gestión de perfiles demo y emisión de reconocimientos oficiales de Reto Iguana 2027: independizar el simulador hacia sesiones dinámicas de prueba, poblar 10 alumnos demo adicionales con personal completo, incorporar la firma digital del director y foto del participante en el diploma Carta, enriquecer el perfil del alumno con edición escolar validada y refinar la delimitación visual de la plataforma con líneas suaves.

## 3. Metas
- [x] Descartar `EX-MATE-ALUM01-261015170022` del simulador y de las vistas; enlazar el simulador dinámicamente a la sesión del Alumno Demo activo.
- [x] Crear y poblar 10 alumnos demo adicionales (`DEMO010101HNNSAL02` a `AL11`) más el Director Demo (`DEMO010101HNNSDR02`), Coordinador Demo (`DEMO010101HNNSCO03`) y Evaluador Demo (`DEMO010101HNNSEV04`), todos vinculados al plantel demo `18DCT0100F` con contraseña `P@55word&2027`.
- [x] Agregar la columna `firma_director` a `perfil_institucional_itnn`, actualizar vistas SQL (`vw_perfil_institucional_completo`, `vw_perfil_institucional_publico`) y crear SP `sp_actualizar_firma_director`.
- [x] Incorporar la firma digital del director y la fotografía oficial del estudiante en la plantilla del reconocimiento oficial en PDF Tamaño Carta (`reconocimiento_carta_pdf.blade.php`) y en la vista web.
- [x] Crear `ConvocatoriaPlantillaLogoService` para resolver la tríada de logotipos por convocatoria manteniendo fijos los organizadores ITNN/TecNM.
- [x] Diseñar e implementar la tarjeta de edición de datos escolares en `seccion_perfil.blade.php` bajo formato de pre-registro, validando número de control y semestre escolar con SP `sp_actualizar_datos_escolares_alumno`.
- [x] Implementar líneas suaves delimitadoras en el header (`.topbar-header`, `.sidebar-brand-header`) y en el menú lateral (`.sidebar-institucional`, `.sidebar-category-header`).
- [x] Certificar la suite de pruebas `SimuladorDemosYReconocimientoDirectorTest` (5/5 verde), `ExamenUnitariaYReconocimientoCartaTest` (6/6 verde) y `AccesoDatosSpOnlyTest` (2/2 verde, 0 accesos directos).

## 4. Alcance
- Base de datos `reto_iguanas_v2`: Migración `2026_11_05_000103_demos_simulacion_firma_director_y_datos_alumno_pla099.php`.
- Seeders: [UsuariosDemoSandboxSeeder.php](file:///c:/xampp/htdocs/retoiguana/api/database/seeders/UsuariosDemoSandboxSeeder.php).
- Controladores y servicios: [PreferenciaUsuarioController.php](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PreferenciaUsuarioController.php), [PsicometricoEstudianteController.php](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PsicometricoEstudianteController.php), [ConvocatoriaPlantillaLogoService.php](file:///c:/xampp/htdocs/retoiguana/api/app/Services/ConvocatoriaPlantillaLogoService.php).
- Vistas Blade: `layouts/dashboard.blade.php`, `partials/dashboard-sidebar.blade.php`, `partials/header-logos.blade.php`, `components/layouts/app.blade.php`, `seccion_perfil.blade.php`, `seccion_aplicacion_fase1.blade.php`, `seccion_reconocimiento_alumno.blade.php`, `reconocimiento_carta_pdf.blade.php`.
- Rutas: [routes/web.php](file:///c:/xampp/htdocs/retoiguana/api/routes/web.php).

## 5. Fuera de Alcance
- Módulos de InnovaTec y feria de prototipos.
- Modificación de la base de datos histórica `retoiguana`.
- Claves primarias autoincrementales o tipos `ENUM`.

## 6. Reglas Aplicables
- Cero claves autoincrementales y cero ENUMs.
- Zero-Trust Data Layer (consultas exclusivas por `vw_*` y escrituras vía Stored Procedures `sp_*`).
- Tipado estricto `declare(strict_types=1);` y preparación para Laravel 13.
- Hashing criptográfico con Bcrypt para todas las cuentas demo (`P@55word&2027`).

## 7. Entregables
1. **Migración PLA-099**: [2026_11_05_000103_demos_simulacion_firma_director_y_datos_alumno_pla099.php](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_05_000103_demos_simulacion_firma_director_y_datos_alumno_pla099.php).
2. **Seeder Demo Ampliado**: [UsuariosDemoSandboxSeeder.php](file:///c:/xampp/htdocs/retoiguana/api/database/seeders/UsuariosDemoSandboxSeeder.php).
3. **Servicio de Logotipos por Convocatoria**: [ConvocatoriaPlantillaLogoService.php](file:///c:/xampp/htdocs/retoiguana/api/app/Services/ConvocatoriaPlantillaLogoService.php).
4. **Endpoint y SP de Actualización Escolar**: `sp_actualizar_datos_escolares_alumno` y método `actualizarDatosEstudiante` en `PreferenciaUsuarioController.php`.
5. **Reconocimiento con Firma y Foto**: [reconocimiento_carta_pdf.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/reconocimiento_carta_pdf.blade.php) y [seccion_reconocimiento_alumno.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php).
6. **Ficha Escolar en Perfil Alumno**: [seccion_perfil.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_perfil.blade.php).
7. **Líneas Suaves en Header y Sidebar**: [dashboard.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/layouts/dashboard.blade.php) y [dashboard-sidebar.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/dashboard-sidebar.blade.php).
8. **Menú de Landing en Píldoras**: [app.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php) y [header-logos.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/header-logos.blade.php).
9. **Suite de Pruebas**: [SimuladorDemosYReconocimientoDirectorTest.php](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/SimuladorDemosYReconocimientoDirectorTest.php) (5/5 verde).

## 8. Implementación
- Se independizó la ruta `/simulador` en `routes/web.php` resolviendo la sesión del alumno demo autenticado y cargando su propio examen `EX-SIM-DEMO-01` en lugar de una constante estática.
- Se sembraron 10 alumnos demo adicionales (`DEMO010101HNNSAL02` a `AL11`) más Director Demo (`DEMO010101HNNSDR02`), Coordinador Demo (`DEMO010101HNNSCO03`) y Docente Evaluador Demo (`DEMO010101HNNSEV04`) con exámenes y folios asignados.
- Se agregó el campo `firma_director` a `perfil_institucional_itnn` y se configuró la firma digital en `/images/firmas/firma_director_itnn.png`.
- Se incrustó la firma del director y la fotografía oficial del participante en el reconocimiento tamaño Carta apaisado y en la vista web del alumno.
- Se añadió en `seccion_perfil.blade.php` la tarjeta de acreditación escolar para alumnos con inputs de número de control y selección de semestre escolar validado.
- Se incorporaron bordes sutiles `--ri-border-subtle` y divisores de categorías en el header y sidebar.

## 9. Pruebas
1. `SimuladorDemosYReconocimientoDirectorTest`: 5 pruebas, 87 aserciones — **100% Verde (Aprobado)**.
2. `ExamenUnitariaYReconocimientoCartaTest`: 6 pruebas, 29 aserciones — **100% Verde (Aprobado)**.
3. `AccesoDatosSpOnlyTest`: 2 pruebas, 8 aserciones — **100% Verde (Cero Deuda, Cero Accesos Directos)**.

## 10. Riesgos y Mitigaciones
- **Riesgo**: Que los alumnos demo intentaran alterar datos de planteles no autorizados.
  - **Mitigación**: El SP `sp_actualizar_datos_escolares_alumno` únicamente permite mutar el número de control y semestre del alumno autenticado, manteniendo inmutable la clave de adscripción acreditada por la EMS.
- **Riesgo**: Accesos directos a tablas que violen la arquitectura Zero-Trust.
  - **Mitigación**: Reemplazo total de lecturas por `vw_convocatorias_activas` y `vw_usuarios_seguridad_principal`, auditado y certificado por `AccesoDatosSpOnlyTest`.

## 11. Siguiente Paso
Verificar el inicio de sesión con cualquiera de los 10 nuevos alumnos demo (`demo.alumno02@retoiguana.mx` a `demo.alumno11@retoiguana.mx`) con contraseña `P@55word&2027`, revisar su tablero, simular su examen y descargar su diploma oficial tamaño Carta con firma y foto.
