# Plan de Acción — PLA-090: Rediseño Visual del Landing Home, Página Editorial de Comunicados, Reacciones Atómicas y Login Independiente

**Versión**: 1.0  
**Fecha**: 2026-11-03  
**Responsable**: Agente Orquestador, Desarrollador Frontend Livewire/Filament, Desarrollador Backend Laravel, Arquitecto de Datos, QA / Tester.

---

## 1. Contexto
En atención a las directrices de identidad institucional del Tecnológico Nacional de México (TecNM) Campus Norte de Nayarit, y para erradicar las discrepancias visuales reportadas en el certamen Reto Iguana (fondos oscuros no institucionales en áreas de lectura pública, modales bloqueantes, fallos en actualización de perfil y listas vacías de analítica), se llevó a cabo una renovación arquitectónica y visual integral en el Landing Home, el carrusel dinámico, las tarjetas de noticias, la experiencia de lectura editorial y el login desacoplado.

---

## 2. Objetivos
1. **Rediseño Visual Institucional del Landing Home**:
   - Migrar el diseño de fondos oscuros (`#07111e`, `#0a1424`) a un esquema claro institucional (`#f8fafc` / `#ffffff`) con tipografías de alto contraste y legibilidad (`text-slate-900`, `text-slate-700`).
   - Aplicar glassmorphism, transparencias suaves y desenfoque sutil en el carrusel principal de comunicados institucionales.
2. **Página Completa Editorial de Comunicados (`/noticias/{codigo}` y `/comunicados/{codigo}`)**:
   - Proveer lectura inmersiva tipo artículo académico/periodístico conservando el layout institucional (`components.layouts.app`).
   - Integrar portada HD con zoom modal, metadatos oficiales, breadcrumbs interactivos y barra social (WhatsApp, Facebook, X, Copiar enlace).
3. **Módulo de Reacciones Atómicas ("Me gusta")**:
   - Implementar persistencia normalizada en base de datos (`noticias_reacciones`) y procedimiento almacenado atómico `sp_conmutar_reaccion_noticia` conmutando el estado en un solo ciclo sin consultas directas a tablas.
4. **Foro de Discusión Comunitario**:
   - Título reglamentario: *"Comentarios y opiniones de la comunidad Reto Iguana"*.
   - Validación en servidor para permitir la participación exclusiva a alumnos confirmados (`CONF`/`VALIDADO`).
5. **Directorio Claro de Planteles EMS**:
   - Diseño sobre fondo blanco `#ffffff`, con buscador en vivo, filtrado por subsistema y distintivos de estado normalizados.
6. **Login Home Independiente**:
   - Página dedicada en `/login` (`auth/login_plataforma.blade.php`), abriéndose en pestaña nueva (`target="_blank" rel="noopener noreferrer"`) desde el Landing Home y compartiendo la misma sesión web.

---

## 3. Modelo de Datos y Procedimientos Almacenados
- **Tabla `noticias_reacciones`**:
  ```sql
  CREATE TABLE IF NOT EXISTS noticias_reacciones (
      codigo_noticia VARCHAR(64) NOT NULL,
      curp_usuario CHAR(18) NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (codigo_noticia, curp_usuario),
      INDEX idx_reacciones_noticia (codigo_noticia),
      INDEX idx_reacciones_curp (curp_usuario)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  ```
- **Procedimiento Almacenado `sp_conmutar_reaccion_noticia`**:
  Ejecuta la alternancia atómica (`INSERT` o `DELETE`) y proyecta directamente el recordset `SELECT v_estado AS estado_reaccion, v_total AS total_reacciones;`, cumpliendo con la regla de 0 consultas directas en código de aplicación.
- **Vistas Normalizadas**:
  - `vw_noticias_reacciones`: Proyecta `codigo_noticia`, `curp_usuario`, `created_at`.
  - `vw_noticias_comunicados_vigentes`: Incorpora proyecciones subconsultadas de `total_reacciones` y `total_comentarios`.
  - `vw_noticias_comentarios_vigentes`: Resuelve los datos de autoría uniendo `cuentas_acceso`, `personas`, `vw_inscripciones_aspirantes` y `vw_planteles_participantes_postal`.

---

## 4. Componentes y Rutas
1. **Componente Livewire `App\Livewire\Paginas\NoticiaEditorial`**:
   - Métodos: `conmutarReaccion()` y `publicarComentario()`.
   - Vista Blade: `resources/views/livewire/paginas/noticia-editorial.blade.php`.
2. **Rutas**:
   - `GET /noticias/{codigo}` y `GET /comunicados/{codigo}`.
   - `POST /noticias/{codigo}/reaccionar` y `POST /noticias/{codigo}/comentar`.
3. **Componente Livewire `App\Livewire\Paginas\Inicio`**:
   - Vista: `resources/views/livewire/paginas/inicio.blade.php` actualizada con contenedor general claro (`bg-[#f8fafc] text-slate-800`), carrusel institucional y sección de planteles en tarjeta blanca.
4. **Layout General (`components/layouts/app.blade.php`)**:
   - Botón "Iniciar Sesión" actualizado con `target="_blank" rel="noopener noreferrer"` apuntando a la ruta `login`.

---

## 5. Pruebas y Validación
- `AccesoDatosSpOnlyTest`: **0 consultas directas a tablas** en `app/` (PASS 2/2).
- `SistemaRbacInstitucionalTest`: **9/9 pruebas aprobadas** (RBAC 3 niveles, inmutabilidad de usuarios canónicos ITNN, aislamiento IDOR de directores EMS, regla de exclusión por plantel en evaluadores, restricción alumno y auditoría atómica).
