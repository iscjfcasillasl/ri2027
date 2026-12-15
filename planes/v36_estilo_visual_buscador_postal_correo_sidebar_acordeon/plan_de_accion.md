# Plan de Acción - PLA-036: Estilo Visual Elegante de Alto Contraste, Búsqueda Postal en Mayúsculas con Lista Alfabética, Validación de Correo Único y Separadores con Acordeón Autocolapsable en Sidebar

**Versión**: `v1.0`  
**Fecha**: `2026-10-19`  
**Agente Líder**: `orquestador`  
**Agentes Colaboradores**: `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `qa-tester`  
**Estado**: **Completado**  

---

## 1. Contexto y Diagnóstico
1. **Estilo visual y contraste**: Algunas vistas y encabezados modulares inyectados dinámicamente vía AJAX presentaban texto desvanecido sobre fondos claros por compilación tardía de utilidades Tailwind, dificultando la legibilidad.
2. **Búsqueda Postal y Asentamientos**: El componente `<x-buscador-codigo-postal>` requería mostrar toda la información de asentamientos, localidades y municipios en mayúsculas (UPPERCASE) de forma estricta, así como presentar una lista de selección desplegable (`<select>`) ordenada alfabéticamente (A-Z).
3. **Validación de Correo Electrónico**: Era indispensable prevenir duplicidades de correo electrónico al registrar aspirantes o cualquier usuario en `personas` y `cuentas_acceso`, arrojando mensajes limpios y seguros en la capa de validación.
4. **Estructura Jerárquica del Sidebar**: El menú lateral requería separadores visuales de categorías (`PRINCIPAL`, `PADRÓN INSTITUCIONAL`, `GESTIÓN ACADÉMICA`, `ADMINISTRACIÓN DEL SISTEMA`, `INFORMACIÓN Y SOPORTE`) y una diferenciación jerárquica clara para los subelementos (guía visual vertical en teal).
5. **Acordeón Autocolapsable Ergonómico**: Al expandir submenús que causen que el contenido active el scrollbar vertical (`scrollHeight > clientHeight`), el sistema debe colapsar automáticamente otros acordeones abiertos para mantener el sidebar visible, compacto y sin desbordamientos innecesarios.

---

## 2. Implementaciones Realizadas

### 2.1 Estilo Visual Elegante y Alto Contraste en Encabezados
- Se aplicó gradiente institucional de alto impacto y contraste con directiva inline `style="background: linear-gradient(135deg, #11244d 0%, #1a3a6c 50%, #0f766e 100%) !important; color: #ffffff !important;"` en los 21 encabezados de módulos del sistema:
  - `seccion_directorio_ems.blade.php` y modales.
  - `seccion_usuarios_gestion.blade.php`, `seccion_tipos_usuario.blade.php`, `seccion_subsistemas_analisis.blade.php`.
  - `seccion_soporte_ayuda.blade.php`, `seccion_simulacros.blade.php`, `seccion_psicometrico_vocacional.blade.php`.
  - `seccion_participacion_cobertura.blade.php`, `seccion_horarios.blade.php`, `seccion_docentes_plantel.blade.php`.
  - `seccion_cronograma_hitos.blade.php`, `seccion_conversion_vocacional.blade.php`, `seccion_comunicados.blade.php`.
  - `seccion_bases_oficiales.blade.php`, `seccion_departamentos_itnn.blade.php`, `seccion_auditoria_sistema.blade.php`.
  - `seccion_alumnos.blade.php`, `seccion_aplicacion_fase1.blade.php`, `seccion_resultados.blade.php`, `seccion_banco_reactivos.blade.php`.
- Se configuró la variable global `window.baseUrlEms = '{{ url('/') }}'` en `seccion_directorio_ems.blade.php` para garantizar la resolución inequívoca de rutas AJAX y logotipos bajo subcarpetas en entornos XAMPP y producción.

### 2.2 Búsqueda Postal en Mayúsculas (UPPERCASE) y Lista Alfabética A-Z
- **`CatalogoPostalService.php`**: Todos los métodos de consulta (`autocompletarPorCodigoPostal`, `obtenerDetalleAsentamiento`, `buscarAsentamientosPorTermino`, `obtenerEstadosPostales`, `obtenerMunicipiosPostalesPorEstado`, `buscarAsentamientosPorEstadoMunicipio`) transforman las cadenas a mayúsculas con `mb_strtoupper(..., 'UTF-8')` y ordenan los asentamientos alfabéticamente de forma estricta (`ORDER BY a.asentamiento ASC`).
- **`buscador-codigo-postal.blade.php`**:
  - Incorporación de desplegable `<select id="select_asentamiento_rapido">` con orden alfabético A-Z en modo C.P./Colonia.
  - Incorporación de desplegable `<select id="select_asentamiento_municipio">` con orden alfabético A-Z en modo Estado y Municipio.
  - Etiquetas, títulos y tarjetas en mayúsculas (`LISTA DE SELECCIÓN (ORDEN ALFABÉTICO A-Z)`).

### 2.3 Validación de Correo Electrónico Único
- **`RegistroAspirante.php`**:
  - Regla de validación personalizada en `rulesPaso2()` que verifica contra `cuentas_acceso` y `personas`, garantizando que ningún usuario o aspirante comparta el mismo correo electrónico.
  - Verificación atómica previa a la transacción en `registrar()`.
  - Mensaje descriptivo en `messages()`: *"El correo electrónico ya se encuentra registrado por otro aspirante o usuario en la plataforma."*
- **`AdminController.php`**: Retiro definitivo de contraseñas en texto plano.

### 2.4 Separadores de Categoría y Acordeón Autocolapsable en Sidebar
- **`dashboard-sidebar.blade.php`**:
  - Estructuración de categorías (`PRINCIPAL`, `PADRÓN INSTITUCIONAL`, `GESTIÓN ACADÉMICA`, `ADMINISTRACIÓN DEL SISTEMA`, `INFORMACIÓN Y SOPORTE`).
  - Separadores `.sidebar-category-header` con texto en teal y línea divisoria `bg-white/15`.
  - Guía visual jerárquica para subelementos: `border-l-2 border-teal-500/40 ml-4`.
- **`dashboard.blade.php`**:
  - Función JavaScript `verificarYAutoColapsarScrollSidebar(idActual)` que detecta si `nav.scrollHeight > nav.clientHeight`. En caso afirmativo, colapsa automáticamente los demás submenús abiertos manteniendo únicamente el elemento activo.

---

## 3. Pruebas y Validación
- Creación de suite `SidebarCategoriasYValidacionCorreoTest.php` (3 pruebas, 19 aserciones):
  1. `test_sidebar_incluye_separadores_de_categorias_y_guias_subelementos`: Exitosa.
  2. `test_buscador_postal_despliega_informacion_en_uppercase_y_lista_alfabetica`: Exitosa.
  3. `test_registro_aspirante_previene_duplicidad_de_correo_electronico`: Exitosa.
- Ejecución conjunta con suites clave: 23 pruebas pasando (271 aserciones).
- Compilación de producción con `npm run build` (0 errores).
