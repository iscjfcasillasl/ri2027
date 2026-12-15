# Plan de Acción — PLA-091: Vinculación Estricta a Convocatoria Activa (Noticias y Comentarios), Corrección del Carrusel y Proporción Visual de Imagen en Título Editorial

**Versión**: 1.0  
**Fecha**: 2026-11-03  
**Responsable**: Agente Orquestador, Desarrollador Backend Laravel, Desarrollador Frontend Livewire/Filament, Arquitecto de Datos, QA / Tester.

---

## 1. Contexto
A partir de la auditoría en vivo en el navegador, se detectaron tres inconsistencias clave:
1. Las noticias y comentarios carecían de una columna y relación foránea explícita vinculándolos con la convocatoria activa (`codigo_convocatoria`).
2. El contenedor del carrusel en el Landing Home presentó una tarjeta vacía/blanca (`media_1793743279677_ca222a20.png`), derivada de etiquetas `</div>` sobrantes que cerraban prematuramente el contenedor de 500px y rompían el scope de Alpine.js, junto a un comentario `//` dentro del atributo HTML `x-data`.
3. En la vista editorial de comunicados (`/noticias/{codigo}`, `media_1793743369139_947dd59f.png`), la imagen de portada se proyectaba en un bloque masivo de 460px debajo del encabezado en lugar de situarse armónicamente a la izquierda del título en proporción al alto del mismo.

---

## 2. Objetivos
1. **Vinculación de Publicaciones y Comentarios a Convocatoria Activa**:
   - Incorporar columna `codigo_convocatoria` (FK a `convocatorias`) en `noticias_comunicados` y `noticias_comentarios`.
   - Filtrar vistas `vw_noticias_comunicados_vigentes` y `vw_noticias_comentarios_vigentes` por la convocatoria activa.
   - Reforzar `sp_insertar_comentario_estudiante` para asegurar que tanto la nota como el estudiante pertenezcan y estén confirmados para la convocatoria activa.
2. **Corrección Integral del Carrusel (Cero Cards Vacías)**:
   - Erradicar etiquetas `</div>` desbalanceadas en Slide 1 y el pie de página de `inicio.blade.php`.
   - Retirar comentarios inline de JS en atributos HTML para evitar errores de sintaxis en Livewire/Alpine.
   - Quitar `x-cloak` del Slide 0 para asegurar renderizado instantáneo sin flash en blanco.
3. **Imagen de Portada Proporcional al Título**:
   - Reubicar la imagen de publicación al lado izquierdo del título principal en [`noticia-editorial.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/noticia-editorial.blade.php) y en el modal interactivo de [`inicio.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php).
   - Eliminar el bloque de 460px desproporcionado debajo del encabezado.

---

## 3. Modelo de Datos y Procedimientos Almacenados
- **Migración 98 (`2026_11_03_000098_vinculacion_convocatoria_noticias_comentarios.php`)**:
  - `ALTER TABLE noticias_comunicados ADD COLUMN codigo_convocatoria VARCHAR(32) NOT NULL DEFAULT 'CONV2027';`
  - `ALTER TABLE noticias_comentarios ADD COLUMN codigo_convocatoria VARCHAR(32) NOT NULL DEFAULT 'CONV2027';`
  - Llaves foráneas con `ON UPDATE CASCADE` referenciando `convocatorias(codigo_convocatoria)`.
  - Reconstrucción de `vw_noticias_comunicados_vigentes` y `vw_noticias_comentarios_vigentes`.
  - Actualización de `sp_insertar_comentario_estudiante` validando `v_convocatoria_noticia = v_convocatoria_activa` y confirmación de aspirante en `vw_inscripciones_aspirantes`.

---

## 4. Pruebas y Certificación
- Suite `NoticiasConvocatoriaActivaTest`: **PASS (4/4)**.
- Suite `AccesoDatosSpOnlyTest`: **PASS (2/2)** (0 deudas).
- Suite `SistemaRbacInstitucionalTest`: **PASS (9/9)**.
