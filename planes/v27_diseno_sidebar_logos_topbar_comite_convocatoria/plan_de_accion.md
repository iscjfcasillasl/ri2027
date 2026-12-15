# Plan de Acción PLA-027
## Versión: v1.0
## Agentes: orquestador, disenador-ui-ux, arquitecto-datos, backend-laravel, frontend-livewire-filament
## Fecha: 2026-10-16

---

### 1. Contexto
En los paneles administrativos de Filament para la Plataforma Reto Iguana ITNN se identificaron tres incidencias de interfaz y diseño estructural:
1. Un contenedor redundante `.fi-sidebar-header` de 4rem de alto que genera un rectángulo blanco vacío arriba de "Escritorio" en el menú lateral.
2. Inconsistencia de fondos entre el lienzo principal (`.fi-main`, `.fi-body`), la barra superior (`.fi-topbar`) y el menú lateral (`.fi-sidebar`), así como texto redundante ("ITNN / RETO IGUANA") en el encabezado.
3. Ambos registros en la tabla de Identidad Institucional mostraban el mismo escudo circular del ITNN debido al fallback genérico del componente `ImageColumn`.

Asimismo, se requiere la arquitectura relacional e interfaces para:
- La **Configuración Institucional Diferenciada**: Sede anfitriona ITNN (`18DIT0002Z`) con portada institucional y director de sede vs. Planteles de Nivel Medio Superior (NMS) participantes con logotipo propio, sin portada ni logotipos del ITNN.
- La **Sección del Comité del Evento Vinculada a la Convocatoria Oficial**: Estructura relacional en 5NF con catálogo normalizado de cargos (`cat_cargos_comite`), catálogo de tipos de comité (`cat_tipos_comite` para erradicar ENUMs), tabla intermedia `det_convocatoria_comite`, vistas de consumo (`vw_convocatoria_comite_detalle`), procedimientos almacenados (`sp_registrar_integrante_comite`, `sp_actualizar_integrante_comite`, `sp_eliminar_integrante_comite`, `sp_guardar_configuracion_plantel`) y el `ComiteRelationManager` con modal asíncrono en Filament.

---

### 2. Objetivo
Eliminar el rectángulo blanco del sidebar, homogenizar la cromática institucional (`#f4f6f9` en lienzo, `#ffffff` en barras con línea `#1b396a`), desplegar estrictamente los dos logotipos oficiales en el Topbar, implementar la arquitectura 5NF sin ENUMs para configuración institucional y comités del evento con Stored Procedures, y habilitar la gestión integral del comité en modal dentro de la Convocatoria Oficial.

---

### 3. Metas y Entregables
1. **Reglas CSS en `theme-styles.blade.php`**:
   - `.fi-sidebar-header { display: none !important; height: 0 !important; padding: 0 !important; border: none !important; }`
   - `.fi-sidebar { top: 4rem !important; height: calc(100vh - 4rem) !important; background-color: #ffffff !important; border-right: 1px solid #e2e8f0 !important; }`
   - `.fi-sidebar-nav { padding-top: 1rem !important; }`
   - `body.fi-body, .fi-main-ctn, .fi-main { background-color: #f4f6f9 !important; }`
   - `.fi-topbar > nav { height: 4rem !important; border-bottom: 2px solid #1b396a !important; }`
2. **Topbar Limpio en `topbar-header-brand.blade.php`**:
   - Únicamente los dos logotipos oficiales separados por pleca vertical (sin texto lateral).
   - Adaptación por contexto: en planteles NMS se muestra su logo propio + Reto Iguana; en la sede ITNN / administración se muestra Logo ITNN + Reto Iguana.
3. **Corrección de Emblemas en Identidad Institucional**:
   - `RETO_IGUANA` exhibe `images/logos/logo-reto-iguana.png` y `ITNN` exhibe `images/logos/logo_itnn.png`.
4. **Migración DDL 5NF en MySQL 8 (`2026_01_01_000024_crear_comite_convocatoria_y_configuracion_itnn.php`)**:
   - `cat_tipos_comite`: Eliminación total de ENUMs.
   - `cat_cargos_comite`: Cargos jerárquicos vinculados a tipos.
   - `det_convocatoria_comite`: Clave primaria natural compuesta `(cve_convocatoria, curp, cve_cargo_comite)`.
   - Extensión de `planteles_configuracion` con soporte sede ITNN (`es_sede_itnn`, `ruta_portada_itnn`, contacto y director).
   - Vistas: `vw_convocatoria_comite_detalle`, `vw_planteles_configuracion_detalle`.
   - Procedimientos Almacenados: `sp_guardar_configuracion_plantel`, `sp_registrar_integrante_comite`, `sp_actualizar_integrante_comite`, `sp_eliminar_integrante_comite`.
5. **Modelos Eloquent**:
   - `CatTipoComite`, `CatCargoComite`, `DetConvocatoriaComite`, actualización de `Convocatoria` y `PlantelConfiguracion`.
6. **Componentes Filament**:
   - `ComiteRelationManager` con modal asíncrono integrado en `ConvocatoriaResource`.
   - Formulario condicional en `PlantelConfiguracionResource` diferenciando Sede ITNN de Planteles NMS.
7. **Pruebas Automatizadas**:
   - Suite `tests/Feature/ComiteConvocatoriaYDisenoSidebarTest.php` validando estilos, SPs, vistas e integridad relacional.
