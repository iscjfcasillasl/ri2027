# Plan de Acción - PLA-016: Catálogos Normalizados en BD, Datepicker, Google OAuth Oficial y Actualización Masiva de Planteles EMS desde PDF

## 1. Identificación y Metadatos
* **Identificador**: PLA-016
* **Versión**: v1.0
* **Fecha de Planificación y Ejecución**: 2026-10-15
* **Agentes Responsables**: `orquestador` (Coordinación), `arquitecto-datos` (Migración 19 y Cruce Geográfico), `backend-laravel` (Google OAuth 2.0 y Validación contra BD), `frontend-livewire-filament` (Flatpickr Datepicker y Vistas Dinámicas), `qa-tester` (Pruebas Automatizadas).

---

## 2. Objetivos Fundamentales
1. **Validación Estricta sin Listas Quemadas**: Erradicar cualquier catálogo hardcodeado o estático (`in:M,F,X`, `in:MAT,FIS...`) en formularios de captura o edición. Toda lista o desplegable debe consultarse directamente desde tablas normalizadas en MySQL (`generos`, `ejes_conocimiento`, `roles`).
2. **Datepicker Interactivo**: Implementar en todos los campos de fecha (`fecha_nacimiento`) un componente interactivo de calendario con localización oficial en español (Flatpickr en español).
3. **Credenciales Oficiales de Google OAuth 2.0**:
   - `GOOGLE_CLIENT_ID`: `<REDACTED_GOOGLE_OAUTH_CLIENT_ID_IN_ENV>`
   - `GOOGLE_CLIENT_SECRET`: `<REDACTED_GOOGLE_OAUTH_CLIENT_SECRET_IN_ENV>`
   - `GOOGLE_REDIRECT_URI`: `https://medios.nortenayarit.tecnm.mx/auth/google/callback`
   - Redirección Local: `http://localhost/ciencias-basicas/api/public/auth/google/callback`
   - Restricción de dominio: `nortenayarit.tecnm.mx`
   - Flujo subsiguiente de código MFA de 6 dígitos enviado por correo.
4. **Rutas de Imágenes Dinámicas desde Base de Datos**: Agregar columnas `ruta_banner`, `ruta_logotipo`, `ruta_logo_institucional`, `ruta_logo_tecnm` a la entidad `convocatorias` y consumirlas dinámicamente mediante accessors del modelo en todas las vistas y componentes.
5. **Actualización Masiva de Escuelas EMS desde PDF**:
   - Fuente: `docs/Catalogo_Escuelas_MediaSuperior.pdf` (178 páginas, 13,636 escuelas).
   - Ampliar campos de `planteles_medio_superior`: `nombre` a `VARCHAR(350)` y `localidad` a `VARCHAR(255)`.
   - Script ETL en Python con PyMuPDF y PyMySQL para actualizar nombres completos, localidades oficiales y vincular el `id_asentamiento` y `codigo_postal` más cercano de SEPOMEX según la ubicación de cada localidad.

---

## 3. Entregables e Implementación
1. **Migración 19**: `2026_01_01_000019_ampliar_planteles_y_agregar_rutas_imagenes_convocatoria.php`.
2. **Configuración de Google OAuth**:
   - Variables añadidas a `.env`.
   - `config/services.php` actualizado con clave `google`.
   - Rutas en `routes/web.php`: `/auth/google/redirect` y `/auth/google/callback`.
   - Controlador `LoginWebController`: métodos `redirectGoogle()` y `callbackGoogle()` con intercambio HTTP nativo sin dependencias pesadas.
3. **Script ETL de Actualización Geográfica**:
   - `scripts/actualizar_planteles_desde_pdf.py`: procesó las 13,636 escuelas del catálogo nacional EMS vinculando localidades y CPs de la vista SEPOMEX.
4. **Formulario Livewire de Registro de Aspirantes**:
   - `RegistroAspirante.php`: reglas `exists:generos,codigo_genero`, `exists:ejes_conocimiento,codigo_eje`, datepicker con validación `before:today`.
   - `registro-aspirante.blade.php`: opciones de género y tarjetas de ejes cargadas de BD, Flatpickr en español con reactividad Livewire, y logotipos dinámicos de base de datos.
5. **Vistas e Identidad Institucional**:
   - `Convocatoria.php`: accessors `banner_url`, `logotipo_url`, `logo_institucional_url`, `logo_tecnm_url`.
   - `AppServiceProvider.php`: View Composer global `$convocatoriaActiva`.
   - `dashboard/admin.blade.php`: modales de usuario consumiendo tablas `generos` y `roles` de MySQL.
6. **Pruebas Automatizadas**:
   - `tests/Feature/FormulariosDinamicosYGoogleOAuthTest.php` (7 pruebas pasando con 89 aserciones).
   - Suite completa: 69 pruebas pasando con 525 aserciones.
