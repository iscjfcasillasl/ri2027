# Plan de Acción PLA-109: Reestructuración Integral Reto Iguana 2027, Portal Landing Home y Videojuego Web Misión Instinto

- **ID del Plan:** PLA-109
- **Fecha:** 2026-11-09
- **Agentes Responsables:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`
- **Estado:** Completado (100% Verificado)

---

## 1. Contexto y Justificación
Bajo el nuevo mandato del documento oficial rector de 340 páginas (*Convocatoria Oficial Reto Iguana 2027, Misión Instinto & Reglamento de Evaluación*), se requirió:
1. Comparar la propuesta de base de datos con la base activa `reto_iguanas_v2` y reestructurar el modelo relacional incorporando las entidades de la Convocatoria 2027, el Videojuego Misión Instinto, Contingencias/Reprogramaciones y Trazabilidad Legal de Firmas.
2. Implementar el diseño institucional para el Landing Home a partir de la maqueta y portal en `docs/main`, manteniendo la coherencia institucional y la integración con el stack de Reto Iguana (Tailwind CSS, Livewire, Alpine.js).
3. Construir todo el entorno de un videojuego interactivo para "Misión Instinto" ejecutable en el navegador web dentro de la sesión del alumno, empleando los recursos de diseño de Tekí en `docs/teki` y las mecánicas oficiales de las 5 fases de metamorfosis y microjuegos.

---

## 2. Acciones Realizadas

### 2.1 Reestructuración de Base de Datos y Gobernanza SP-Only
- Creación de la migración `2026_11_09_000106_reestructuracion_convocatoria2027_mision_instinto_pla109.php` con 36 entidades normalizadas:
  - **Bloque Convocatoria 2027**: `cat_tipo_seccion_convocatoria`, `cat_tipo_bloque_convocatoria`, `convocatoria_seccion`, `convocatoria_bloque`, `convocatoria_bloque_tabla_fila`, `convocatoria_bloque_tabla_celda`, `convocatoria_bloque_lista_item`, `convocatoria_hito`, `convocatoria_sesion_comite`, `convocatoria_criterio_desempate`, `convocatoria_premio`, `convocatoria_contacto`, `convocatoria_version_historial`.
  - **Bloque Videojuego Misión Instinto**: `cat_macro_area_conocimiento` (15 macroáreas), `cat_nivel_metamorfosis` (N1 a N5), `cat_tema_ronda`, `config_dificultad_ronda`, `cat_tipo_microjuego`, `microjuego_catalogo`, `mision_nodo_opcion`, `mision_mensaje_teki`, `alumno_progreso_ronda`, `cat_insignia`, `alumno_insignia`, `alumno_creacion_n4`, `alumno_crisis_n5`, `alumno_fracaso`, `perfil_sesion`, `perfil_evento`, `perfil_features`, `perfil_estimacion`.
  - **Bloque Contingencias**: `cat_estado_reprogramacion`, `reprogramacion_ventana`, `reprogramacion_evidencia`.
  - **Bloque Firmas Legales**: `cat_firmante_autorizado`, `usuario_firma_autografa`.
- Cumplimiento inquebrantable de Reglas Absolutas:
  - 0 claves primarias autoincrementales.
  - 0 tipos `ENUM`.
  - 0 JSON como estructura relacional de datos.
  - Dominio 100% en español.
- Implementación de 6 Stored Procedures (`sp_mision_iniciar_sesion`, `sp_mision_registrar_evento`, `sp_mision_guardar_progreso_ronda`, `sp_mision_asignar_insignia`, `sp_mision_obtener_estado_alumno`, `sp_mision_finalizar_sesion_estimacion`) y 5 Vistas de lectura normalizadas (`vw_mision_instinto_*`, `vw_convocatoria_*`).

### 2.2 Integración y Rediseño del Landing Home (`docs/main` -> `api`)
- Sincronización y optimización de activos desde `docs/main/public/images` y `docs/teki` hacia `api/public/images/`.
- Reestructuración de `api/resources/views/livewire/paginas/inicio.blade.php`:
  - **Carrusel Heroico Institucional**: Animaciones fluidas en Alpine.js con fotografías del campus ITNN Ruiz y llamadas a la acción directas.
  - **Bienvenida Institucional Oficial**: Alineada con el portal oficial TecNM, mensaje de autoridades y panel interactivo "En el ITNN puedes".
  - **Módulo Monumental de Misión Instinto**: Presentación del videojuego de orientación vocacional guiado por Tekí y acceso directo a la sesión de alumno.
  - **Oferta Educativa de Ingeniería**: Tarjetas de las 3 carreras del ITNN (IGEM, ITIC, IDCO) con sus logos oficiales, insignias de Tekí, modalidades y perfiles esenciales.
  - **Consulta Rápida en el Libro Maestro 2027**: Verificación instantánea de constancias y folios digitales por hash criptográfico SHA-256.
  - **Directorio de Planteles EMS**: Visualización de los planteles de Educación Media Superior validados en Nayarit.
  - **Pie de Página Institucional**: Datos de contacto del campus Ruiz, normatividad, transparencia y redes oficiales.
- Ajuste del layout en `api/resources/views/components/layouts/app.blade.php` para habilitar desplazamiento vertical suave (`scroll-smooth min-h-screen`) sin cortes artificiales.

### 2.3 Motor del Videojuego Interactivo "Misión Instinto"
- Implementación del motor `api/public/js/mision-instinto/engine.js`:
  - Motor Canvas 2D en JavaScript ES6 nativo a 60 FPS con resolución lógica escalada (960 x 540).
  - Cero dependencias externas pesadas, garantizando cumplimiento estricto de Content Security Policy (CSP) sin `'unsafe-inline'`.
  - Sintetizador chiptune nativo mediante Web Audio API (`AudioContext`) para efectos de sonido en tiempo real sin requerir archivos de audio externos.
  - Soporte completo para las 5 fases de metamorfosis y sus microjuegos:
    1. *N1: La Cría* (Patrones binarios y secuencias de memoria de pulsos lógicos).
    2. *N2: El Escamoso* (Balance de red de energía comunitaria y distribución de cargas).
    3. *N3: La Cresta de Fuego* (Triage de decisiones a alta velocidad y eliminación de eventos glitch).
    4. *N4: El Dragón de la Selva* (Interconexión de laboratorios ITNN y módulos productivos de Ruiz).
    5. *N5: La Iguana Alfa* (Gestión de crisis extrema con bloqueo de zona de confort, midiendo resiliencia).
  - Telemetría psicométrica asíncrona registrando latencia de respuesta, vacilación y tolerancia al fallo hacia `perfil_evento`.
- Controlador `MisionInstintoController` y vista `api/resources/views/dashboard/mision-instinto.blade.php` integrada en el Dashboard del alumno con rutas protegidas (`/estudiante/mision-instinto` y `/mision-instinto`).

---

## 3. Pruebas y Certificación de Calidad
1. **Auditoría de Esquema MariaDB**:
   - Tablas físicas base: 163 (36 nuevas tablas creadas).
   - Vistas: 129 (5 nuevas vistas creadas).
   - Procedimientos almacenados: 173 (6 nuevos SPs creados).
   - Verificación de 0 ENUMs y 0 columnas autoincrementales de negocio: 100% aprobada.
2. **Suite de Gobernanza de Datos**:
   - `AccesoDatosSpOnlyTest`: 2/2 tests aprobados, 8 aserciones, 0 deudas de acceso directo.
3. **Pruebas de Integración HTTP**:
   - Landing Home (`GET /`): HTTP 200, 74,798 bytes renderizados con contenido institucional y Misión Instinto.
   - Misión Instinto Dashboard (`GET /estudiante/mision-instinto`): HTTP 200, 112,239 bytes renderizados con canvas y controles.
   - Endpoints API (`/api/mision-instinto/*`): Ciclo completo de inicio de sesión, telemetría, progreso de ronda, asignación de insignias y cálculo de estimación vocacional verificado con éxito y persistencia en base de datos.
