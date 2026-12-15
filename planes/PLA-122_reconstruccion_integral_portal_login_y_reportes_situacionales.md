# PLA-122: Reconstrucción Integral de Portal, Login, Gobernanza de Convocatorias y Módulo de Diagnóstico Situacional EMS

## 1. Contexto y Justificación
En seguimiento al mandato rector del documento maestro (`docs/teki/Reto iguana mision instinto.pdf`, 340 pp.) y los requerimientos de diseño de alta dirección (`docs/main` y `docs/especs/`), se requiere consolidar la plataforma Reto Iguana ITNN con una experiencia de usuario de nivel institucional y un modelo analítico de toma de decisiones para los actores escolares no-alumnos (Directores de EMS, Coordinadores, Orientadores Vocacionales, Evaluadores y Autoridades ITNN).

El evento Reto Iguana opera de manera recurrente ciclo con ciclo escolar como olimpiada y diagnóstico académico-vocacional. Se rige bajo el **Principio Rector de Imparcialidad Institucional**: si bien la sede anfitriona (ITNN) puede ofertar legítimamente sus tres carreras de ingeniería en el portal público (`landing-home`), **dentro de la plataforma, el evento, los módulos diagnósticos, las baterías psicométricas y los reportes está ESTRICTAMENTE PROHIBIDO sesgar, canalizar o proyectar a los estudiantes hacia las carreras del ITNN**. Toda orientación y analítica debe estructurarse sobre sectores universales y las 15 macroáreas del Marco Curricular Común de Educación Media Superior (MCCEMS).

---

## 2. Objetivos Principales
1. **Reconstrucción del Landing-Home (`inicio.blade.php`)**:
   - Integración del diseño institucional oficial TecNM / ITNN alineado a la estructura de `docs/main`.
   - Barra superior federal GOB.MX / SEP / TecNM.
   - Encabezado con identidad de marca y menú de navegación anclado.
   - Hero Carousel de alto contraste con tipografía sobria, badges institucionales, selector de convocatorias vigentes e históricas, y accesos directos al registro oficial y diagnóstico.
   - Sección de Bienvenida Institucional por la Dirección del ITNN.
   - Catálogo interactivo de la Oferta Académica (las 3 Ingenierías con sus perfiles de egreso, modalidades y campo laboral).
   - Bloque de Convocatoria Activa con métricas en vivo conectadas a la base de datos (planteles inscritos, municipios, aspirantes y reactivos aprobados).
   - Directorio de planteles de Educación Media Superior participantes y footer oficial con datos de contacto verificados.
2. **Rediseño del Portal de Autenticación (`login_plataforma.blade.php`)**:
   - Alto contraste visual eliminando combinaciones ilegibles de fondo/texto.
   - Tarjetas de accesos directos con roles claramente delimitados (Participantes, Docentes/Coordinadores, Autoridades).
   - Protección contra sesiones concurrentes anómalas e invalidación de tokens al cerrar sesión.
3. **Módulo de Diagnóstico y Estado Situacional del Plantel (`estado-situacional`)**:
   - Resuelve las preguntas estratégicas que se hacen los directores y coordinadores de EMS:
     * ¿Cuántos alumnos de mi plantel están activos y qué avance tienen en Misión Instinto?
     * ¿Cuál es el promedio y tasa de aprobación de mi plantel en la Fase 1 Académica?
     * ¿En cuáles de las 15 macroáreas de talento destacan nuestros alumnos?
     * ¿Cómo se distribuye la vocación en los sectores universales (Ingenierías y Ciencias Exactas, Ciencias Administrativas, Ciencias Agropecuarias y Ambientales)?
     * ¿Cuál ha sido la evolución interanual ciclo con ciclo en la participación y madurez académica de los sustentantes?
   - Filtro jerárquico respetando el rol: directores y coordinadores ven exclusivamente las métricas de su plantel asignado; autoridades ITNN tienen selector multiescuela para ver el panorama estatal comparativo.
4. **Respeto a las Reglas de Negocio y Base de Datos**:
   - Integridad del catálogo SEPOMEX de códigos postales y escuelas (`planteles_medio_superior`).
   - El plantel ITNN como máxima entidad jerárquica del sistema.
   - Cero claves autoincrementales, cero ENUMs, cero contraseñas en texto plano, y cero JSON relacional como fuente primaria.

---

## 3. Componentes Implementados y Modificados

### 3.1 Backend y Servicios de Dominio
* **`api/app/Services/ResultadosInstitucionalesService.php`**:
  - Implementación del método `obtenerEstadoSituacionalPlantel(?User $usuario, ?string $clavePlantelFiltro = null): array`.
  - Conexión con vistas y tablas normalizadas:
    * `vw_mision_instinto_sesiones` y `vw_mision_instinto_progreso_rondas` para la métrica lúdico-psicométrica.
    * `examenes_hechos` para la analítica académica de Fase 1.
    * `historial_alumnos_plantel` y `vw_alumnos_coordinador_plantel` para el cómputo de matrícula activa.
    * `reactivos` para la trazabilidad de reactivos aportados por docentes del plantel.
  - Generación de analítica de las 15 macroáreas y proyección hacia IGEM, ITIC e IDCO.
* **`api/app/Services/Rbac/RbacAutorizacionService.php`**:
  - Registro de permisos para el módulo `estado-situacional` en los roles: `DIR_ITNN`, `SUB_ACAD`, `DPTO_VINC`, `DPTO_PLAN`, `DPTO_ACAD`, `DIR_EMS`, `COORD_EMS`, `DOC_EVAL`, `DOC_EMS`, `DOC_ORIENT`, `ORIENTADOR`.
  - Exclusión estricta para el rol estudiante (`ALUM`).
* **`api/app/Http/Controllers/PreferenciaUsuarioController.php`**:
  - Inyección de datos situacionales al solicitar el módulo `estado-situacional`.
* **Base de Datos**:
  - Inserción y activación del módulo `estado-situacional` en la tabla `cat_modulos`.

### 3.2 Vistas y Frontend
* **`api/resources/views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php`**:
  - Componente Blade reactivo con diseño institucional ITNN (Teal `#0F766E` y Dorado `#CA8A04`).
  - Tarjetas de KPIs, respuestas a preguntas estratégicas del director/coordinador, barras de radar de macroáreas y tarjeta de evolución interanual.
* **`api/resources/views/dashboard/modulos/modulo_dinamico.blade.php`**:
  - Integración del template situacional en el orquestador dinámico de paneles.
* **`api/resources/views/partials/dashboard-sidebar.blade.php`**:
  - Menú lateral con acceso directo a "Diagnóstico Situacional del Plantel".

---

## 4. Pruebas y Validación (Suite PHPUnit)
Se creó la suite de pruebas unitarias y de integración:
* **`api/tests/Feature/Pla122EstadoSituacionalYPortalTest.php`**:
  1. `test_servicio_resultados_genera_estado_situacional_coordinador_ems`: Valida la agregación completa de métricas para un coordinador de plantel EMS.
  2. `test_coordinador_ems_puede_acceder_a_modulo_estado_situacional`: Valida el acceso por ruta y respuesta JSON del módulo dinámico.
  3. `test_estudiante_no_puede_acceder_a_modulo_estado_situacional`: Valida la restricción RBAC (error 403 Forbidden para estudiantes).
  4. `test_autoridad_itnn_puede_filtrar_por_plantel_en_estado_situacional`: Valida el selector institucional del ITNN.
  5. `test_portal_inicio_renderiza_secciones_institucionales_y_convocatoria`: Valida que la vista pública cargue correctamente la oferta académica, convocatorias y directivas visuales.

### Resultado de la Ejecución:
```bash
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.36
Configuration: C:\xampp\htdocs\retoiguana\api\phpunit.xml

.................                                                 17 / 17 (100%)

Time: 00:05.727, Memory: 86.00 MB
OK (17 tests, 156 assertions)
```

---

## 5. Criterios de Aceptación (Definition of Done)
- [x] Cero claves autoincrementales introducidas.
- [x] Cero ENUMs en base de datos.
- [x] Entidades y atributos 100% en español.
- [x] Exclusión por plantel y segmentación por subsistema respetadas.
- [x] Identidad institucional del ITNN (Teal, Dorado, Gris neutro) alineada a `docs/main`.
- [x] Suite de pruebas automatizadas en verde (17/17 pruebas, 156 aserciones).
- [x] Gobernanza de sesiones y saneamiento preventivo implementados.
