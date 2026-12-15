# PLA-135: Optimización Integral de Ventanas de Fase, Landing Home, Flujo Google OAuth, Super Admin Canónico, Paginación Universal (10-30), Analítica Real de Escuelas Inscritas y Capacidad 1,000+ Conexiones

## 1. Contexto
Durante la validación operativa del portal público y del panel administrativo de la **Olimpiada del Conocimiento Reto Iguana 2027 (ITNN)** se identificaron trece áreas de mejora prioritarias:
1. Falta de validación estricta para garantizar que las ventanas de aplicación por escuela y eje (`plantel_ventana_eje`) se programen dentro del periodo oficial (`fecha_inicio` a `fecha_fin`) de la fase correspondiente de la convocatoria, además de tecnicismos expuestos en la vista (`plantel_ventana_eje`, `SUB_ACAD`, `EMS`).
2. Necesidad de mayor iluminación en el carrusel fotográfico del Landing Home, separación vertical entre la barra de navegación y el carrusel, alineación de los 4 botones de acción del Hero en una sola fila con el logotipo del evento extraído desde la base de datos dentro del botón *Iniciar Sesión*, y barra flotante (`sticky-bar`) de redes sociales transparente en reposo y nítida al pasar el cursor.
3. Menú desplegable **"Certamen"** inactivo, presencia del color guinda (`#611232`, `#4a0d26`), mapa del pie de página pequeño, logotipo del ITNN con caja blanca sólida en el footer y duplicidad en la tarjeta **"Categorías y Fases del Reto"** (`4. Matemáticas y Razonamiento Lógico` vs `5. Matemáticas` y numeración repetida en `4. Elegibilidad y Reglas`).
4. Error en el inicio del flujo de identificación con cuenta Google institucional (`google_id` duplicado / persistencia directa).
5. Creación del usuario canónico `retoiguana@nortenayarit.tecnm.mx` con perfil de `SUPER_ADMIN`.
6. Estandarización de todos los DataGrids y tablas de datos con paginación por defecto de **10** y máximo **30** registros por página (`10`, `20`, `30`), incluyendo las tablas de *Participación Real por Subsistema* y *Cobertura Regional*.
7. Eliminación del acrónimo técnico `"EMS"` en etiquetas visibles al usuario, sustituyéndolo por lenguaje educativo natural (*Escuelas de Nivel Medio Superior*, *Bachilleratos*, *Preparatorias*, *Colegios*).
8. Corrección de las métricas de *Participación Real por Subsistema* y *Cobertura Regional* para que contabilicen exclusivamente los bachilleratos inscritos a la convocatoria vigente (evitando mostrar los 13,646 planteles del catálogo nacional SEP o subsistemas con 0 inscritos) y excluyan al 100% los registros `DEMO%`.
9. Incorporación de filtro de búsqueda en vivo de escuelas por **CCT, nombre o código postal (`codigo_postal`)** en las vistas de Estado Situacional, Ventanas Diferidas y Horarios.
10. Completitud de datos para todos los perfiles Demo (`DEMO%`), exclusión mutua entre fortalezas y áreas débiles en el diagnóstico académico, y preparación de MariaDB e índices compuestos para soportar **más de 1,000 conexiones simultáneas**.

## 2. Objetivo
Implementar y verificar de extremo a extremo la validación de ventanas por periodo de fase, la renovación visual del Landing Home sin color guinda, la corrección del flujo Google OAuth, el usuario canónico `retoiguana@nortenayarit.tecnm.mx`, la paginación universal `10/20/30`, la depuración de tecnicismos, la analítica real acotada a escuelas inscritas con buscador por CCT/Nombre/C.P., y el afinamiento para 1,000+ conexiones concurrentes.

## 3. Entregables Técnicos
- Migración de base de datos: [`2026_11_18_000134_optimizacion_analitica_ventanas_superadmin_demos_1k_pla135.php`](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_18_000134_optimizacion_analitica_ventanas_superadmin_demos_1k_pla135.php).
- Controladores actualizados:
  - [`OrientadorYContingenciasController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/OrientadorYContingenciasController.php)
  - [`LoginWebController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/LoginWebController.php)
  - [`PreferenciaUsuarioController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PreferenciaUsuarioController.php)
  - [`PlantelesEmsController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PlantelesEmsController.php)
- Servicio analítico y diagnóstico: [`ResultadosInstitucionalesService.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Services/ResultadosInstitucionalesService.php).
- Vistas públicas y administrativas:
  - [`inicio.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php)
  - [`app.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php)
  - [`redes-sticky.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/redes-sticky.blade.php)
  - [`footer-institucional.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/footer-institucional.blade.php)
  - [`ri-datagrid-footer.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/ri-datagrid-footer.blade.php)
  - [`seccion_reprogramaciones_y_ventanas.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php)
  - [`seccion_horarios.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_horarios.blade.php)
  - [`seccion_estado_situacional_plantel.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php)
  - [`seccion_dashboard.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_dashboard.blade.php)
  - [`seccion_participacion_cobertura.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_participacion_cobertura.blade.php)
- Módulos JavaScript:
  - [`ri-datagrid.js`](file:///c:/xampp/htdocs/retoiguana/api/public/js/core/ri-datagrid.js)
  - [`horarios-ejes.js`](file:///c:/xampp/htdocs/retoiguana/api/public/js/modulos/horarios-ejes.js)
  - [`dashboard-inicio.js`](file:///c:/xampp/htdocs/retoiguana/api/public/js/modulos/dashboard-inicio.js)
- Suite de pruebas de integración: [`Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest.php`](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest.php).

## 4. Verificación
- `php artisan test tests/Feature/Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest.php` -> **7/7 PASS**.
- `php artisan test tests/Feature/AccesoDatosSpOnlyTest.php` -> **PASS** (0 deuda técnica).
- `php artisan test tests/Feature/HomogeneizacionVisualConfiguracionTest.php` -> **PASS**.
- `php artisan test tests/Feature/PantallasFaltantesTipografiaHeroiconsYRegistroFixTest.php` -> **PASS**.
