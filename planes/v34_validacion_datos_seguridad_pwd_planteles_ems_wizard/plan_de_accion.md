# Plan de Acción: PLA-034
## Validación Estricta de Entradas, Seguridad en Recuperación de Contraseñas, Directorio y Gestión de Planteles EMS y Reordenamiento del Pre-Registro

### 1. Contexto y Diagnóstico
En cumplimiento de las directrices de la Olimpiada del Conocimiento Reto Iguana 2027 del ITNN y requerimientos de auditoría de seguridad:
1. **Seguridad Crítica en Restablecimiento de Credenciales**: Previamente, el enlace temporal de restablecimiento era expuesto en la sesión web flash (`enlace_temporal`) y renderizado en pantalla en la vista pública bajo la etiqueta de simulación, comprometiendo la confidencialidad. Debe ser confinado exclusivamente al buzón de correo del usuario sin exponer enlaces ni tokens en pantalla.
2. **Validación Estricta de Tipos de Datos y Formatos**: La captura en formularios debe validar rigurosamente el formato estándar RENAPO para CURP (18 caracteres, estructura de fecha y claves de entidad federativa), números telefónicos a 10 dígitos puramente numéricos, códigos postales a 5 dígitos, correos electrónicos con formato RFC válido y nombres/apellidos con caracteres alfabéticos.
3. **Gestión y Directorio de Planteles EMS**: En la base de datos nacional existen 13,642 escuelas de Educación Media Superior categorizadas por subsistema y régimen de sostenimiento (Público / Privado). La plataforma requiere un módulo administrativo reactivo con filtros multicriterio (Estado, Municipio, Subsistema, Régimen, Participación en Reto Iguana y búsqueda en tiempo real), conmutador instantáneo de participación (`participa_evento`), edición integral de información y contacto, designación oficial de directores escolares (CURP y nombre) y gestión de logotipos institucionales del plantel y de los subsistemas educativos (`cat_subsistemas.ruta_logotipo`).
4. **Arquitectura de Componentes Reutilizables**:
   - Componente `<x-tab-menu-panel>` basado en el stepper y tabulación del pre-registro como estándar universal para paneles tabulados.
   - Componente `<x-buscador-codigo-postal>` para selección predictiva y retorno de `id_asentamiento` y `codigo_postal`.
   - Componente `<x-buscador-plantel-procedencia>` para búsqueda predictiva y selección de escuelas participantes con CCT, municipio, estado y logotipo.
5. **Reordenamiento Estratégico del Pre-Registro de Aspirantes**:
   - **PASO 1**: DATOS PERSONALES E IDENTIDAD (`curp`, `nombre`, `primer_apellido`, `segundo_apellido`, `codigo_genero`, `fecha_nacimiento`).
   - **PASO 2**: DOMICILIO Y CONTACTO (`codigo_postal`, `id_asentamiento`, `calle`, `numero_exterior`, `numero_interior`, `telefono`, `correo_electronico`).
   - **PASO 3**: PROCEDENCIA ACADÉMICA, CATEGORÍAS Y CONFIRMACIÓN (`clave_plantel` restringida a `participa_evento = 1`, semestre, categorías disciplinares y aceptación de términos).

---

### 2. Objetivos
1. Erradicar cualquier exposición de enlaces de restablecimiento en interfaz o sesión.
2. Diseñar e implementar el módulo dinámico de Directorio y Gestión de Planteles EMS con filtros avanzados por Estado, Municipio, Subsistema y Sostenimiento.
3. Permitir la acreditación y conmutación de participación de escuelas (`participa_evento`), actualización de directores y carga de logotipos institucionales y de subsistemas.
4. Estandarizar componentes Blade reutilizables (`<x-tab-menu-panel>`, `<x-buscador-codigo-postal>`, `<x-buscador-plantel-procedencia>`).
5. Reordenar el flujo del wizard de registro en 3 pasos secuenciales estrictos con validación de tipos de datos.

---

### 3. Alcance
- Migración DDL `2026_01_01_000029_planteles_ems_participacion_subsistemas_logos.php` agregando `participa_evento`, `tipo_sostenimiento` y `ruta_logotipo` a tablas maestras.
- Modelos Eloquent `PlantelMedioSuperior` y `CatSubsistema`.
- Controlador `RecuperacionContrasenaController` y vista `resources/views/auth/recuperar_contrasena.blade.php`.
- Controlador `PlantelesEmsController` con endpoints RESTful/JSON para filtros, listado paginado, conmutación de participación, edición y carga de logotipos.
- Componentes Blade reutilizables en `resources/views/components/`.
- Componente Livewire `RegistroAspirante` y vista Blade `resources/views/livewire/registro-aspirante.blade.php`.
- Vista modular `resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`.
- Rutas registradas en `routes/web.php`.
- Pruebas automatizadas en `tests/Feature/PlantelesEmsYValidacionesSeguridadTest.php`.

---

### 4. Fuera de Alcance
- Módulos de InnovaTec y ferias de proyectos.
- Emisión de reconocimientos PDF (cubierto en PLA-026).
- Creación de claves autoincrementales o enums en base de datos.

---

### 5. Definición de Hecho (DoD)
- [x] Zero claves autoincrementales y zero enums (modelado 5NF con claves naturales).
- [x] Enlace de recuperación de contraseña 100% oculto en pantalla y sesión.
- [x] Pre-registro reordenado estrictamente en Paso 1 (Identidad), Paso 2 (Domicilio), Paso 3 (Procedencia).
- [x] Selección de escuela de procedencia restringida a `participa_evento = 1`.
- [x] Padrón de 13,642 escuelas con filtros dinámicos por Estado, Municipio, Subsistema y Régimen.
- [x] Conmutación de participación y edición con salvaguarda de integridad referencial para directores.
- [x] Componentes `<x-tab-menu-panel>`, `<x-buscador-codigo-postal>` y `<x-buscador-plantel-procedencia>`.
- [x] Cobertura de pruebas automatizadas al 100% en verde.
