# Plan de Acción - PLA-063
# Cascada Geográfica en Modal Agregar Plantel, Unificación de Botonera y Homogeneización Visual

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-063`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-28
- **Agentes Responsables**: `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Entregables Clave**: `PlantelesEmsController::disponibles()`, `seccion_directorio_ems.blade.php`, `components/layouts/auth.blade.php`, `PlantelesEmsYValidacionesSeguridadTest`

---

## 1. Contexto
En la interfaz del Directorio de Planteles EMS (`seccion_directorio_ems.blade.php`), los botones de acción (`+ Agregar plantel`, `Logotipos`, `Recargar`) estaban duplicados en la barra de título y debajo del filtro de búsqueda. Asimismo, en el modal de incorporación de escuelas (`#modalAgregarPlantelEms`), el selector de subsistemas mostraba el catálogo completo nacional de 46 subsistemas independientemente de la ubicación geográfica seleccionada, lo que generaba combinaciones imposibles y fricción operativa. Adicionalmente, se detectó que los estilos del tema institucional no se renderizaban correctamente en las vistas de autenticación (`auth.blade.php`), desaprovechando los tokens corporativos del ITNN.

---

## 2. Objetivo
Unificar la botonera de acciones del Directorio EMS en una única cabecera compacta, implementar la cascada geográfica dinámica (Estado → Municipio → Localidad) que filtre los subsistemas educativos disponibles en `#modalAgregarPlantelEms` sin autorreferencia destructiva, vincular la hoja de estilo institucional `theme-default.css` en las vistas de autenticación, y certificar el comportamiento mediante pruebas automatizadas.

---

## 3. Metas
1. Erradicar los botones duplicados de la botonera inferior de filtros en `seccion_directorio_ems.blade.php`.
2. Modificar el endpoint `PlantelesEmsController::disponibles()` para que la lista de subsistemas devuelta corresponda exclusivamente a las escuelas ubicadas en el Estado, Municipio y Localidad seleccionados.
3. Evitar el colapso autorreferencial en el selector de subsistemas, permitiendo alternar libremente entre las opciones válidas del ámbito territorial.
4. Integrar `theme-default.css` y la paleta oficial en `components/layouts/auth.blade.php` para asegurar coherencia visual en landing y login.
5. Diseñar e integrar una prueba automatizada en PHPUnit que verifique la reducción escalonada de subsistemas (Nacional: 46 subsistemas → Estado Aguascalientes: 15 → Municipio Cosío: 3).

---

## 4. Alcance
- **Backend Laravel**: `api/app/Http/Controllers/PlantelesEmsController.php` (método `disponibles()`).
- **Frontend Blade**: `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php` y `api/resources/views/components/layouts/auth.blade.php`.
- **Assets**: Compilación de estilos con Vite (`npm run build`) y limpieza de caché con `php artisan optimize:clear`.
- **QA**: Suite `PlantelesEmsYValidacionesSeguridadTest` y `PlantelesEmsCpAsentamientoTest`.

---

## 5. Fuera de alcance
- Modificación de la pantalla de asignación de exámenes o banco de reactivos.
- Alteraciones en la estructura DDL de tablas o catálogos postales.
- Funcionalidades del módulo InnovaTec (prohibido por alcance).

---

## 6. Reglas aplicables
1. **Regla de Exclusión de InnovaTec**: Proyecto acotado exclusivamente a Reto Iguana.
2. **Identidad Institucional ITNN**: Teal (`#0F766E`), Amarillo (`#FACC15`) y Navy institucional.
3. **Persistencia y Arquitectura SP/Vistas**: Cero consultas directas no autorizadas a tablas maestras.
4. **Dominio 100% en Español**: Nombres de variables y funciones de negocio en español.

---

## 7. Entregables
1. Controlador `PlantelesEmsController.php` con lógica de cálculo de subsistemas por área geográfica en `disponibles()`.
2. Vista `seccion_directorio_ems.blade.php` con botonera unificada y manejadores JS reactivos (`alCambiarLocalidadDisponiblesEms()`, etc.).
3. Layout `auth.blade.php` con inclusión de `theme-default.css`.
4. Test de regresión `test_endpoint_disponibles_filtra_subsistemas_en_cascada_por_estado_municipio_y_localidad` en `PlantelesEmsYValidacionesSeguridadTest.php`.

---

## 8. Implementación
1. **Unificación de Botones**: En `seccion_directorio_ems.blade.php`, se removieron las líneas redundantes de la botonera inferior (antiguas líneas 136-150), consolidando los botones de acción en la cabecera superior flex (`justify-between`).
2. **Cálculo de Subsistemas en Cascada**: En `PlantelesEmsController::disponibles()`, `$subsistemasQuery` se configuró clonando `$base` (que filtra por Estado, Municipio, Localidad y CP), pero omitiendo la condición de `$subsistema` para permitir que el usuario seleccione cualquier opción válida del área territorial sin que el desplegable se restrinja a sí mismo.
3. **Manejadores Reactivos en Frontend**:
   - Se añadió `onchange="alCambiarLocalidadDisponiblesEms()"` al selector `#agregarLocalidadEms`.
   - Se implementó la reconstrucción limpia del selector `#agregarSubsistemaEms` manteniendo el valor previo si sigue siendo válido en la nueva demarcación geográfica.
4. **Inclusión de Tema**: En `components/layouts/auth.blade.php` se agregó `<link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">` y `@include('partials.estilos-paleta-convocatoria')`.

---

## 9. Pruebas
- **Ejecución de PHPUnit**:
  `vendor/bin/phpunit tests/Feature/PlantelesEmsYValidacionesSeguridadTest.php`
  - Verificación de la cascada:
    - Padrón general: 46 subsistemas.
    - Estado Aguascalientes: 15 subsistemas.
    - Municipio Cosío: 3 subsistemas.
  - Resultado: **8/8 pruebas, 129 aserciones, 100% OK**.
- **Regresión Visual y de Configuración**:
  `vendor/bin/phpunit tests/Feature/HomogeneizacionVisualConfiguracionTest.php`
  - Resultado: **8/8 pruebas, 43 aserciones, 100% OK**.

---

## 10. Riesgos
- **Riesgo**: Que al seleccionar una localidad sin subsistemas asignados el combo quede en blanco.
- **Mitigación**: Fallback garantizado a la opción por defecto `TODOS` con texto orientativo `Todos los subsistemas disponibles`.

---

## 11. Siguiente paso
Implementación de los filtros del Directorio EMS exclusivos de preinscritos y restricción del pre-registro a planteles confirmados (`CONF`) (Plan `PLA-064`).
