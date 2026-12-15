# PLA-160: Catálogo Visual Primero con Miniaturas Reales, Editor Iconográfico con Zoom Continuo y Depuración de Menú/Pestañas

**Fecha:** 2026-12-07  
**Estado:** En Verificación Final  
**Referencia de Diseño:** `docs/Plantillas oficiales/estudio_de_plantillas_reto_iguana_itnn (1).html`

## Objetivo
Reconstruir la experiencia de **Ajustes → Plantillas Oficiales** siguiendo fielmente el prototipo original en un flujo limpio de **2 pantallas nativas**:
1. **Pantalla 1 (Predeterminada) — Catálogo Visual de Plantillas:** Tarjetas con miniaturas vivas escaladas, filtros por categoría y estado, búsqueda, botón **+ Nueva Plantilla** (desde cero o basada en una plantilla existente) y acciones rápidas con iconos descriptivos (**Editar**, **Vista Previa**, **Copiar**, **Activar / Desactivar** sin borrado físico).
2. **Pantalla 2 (Abierta desde el Catálogo) — Diseñador Visual Iconográfico:** Colapsa automáticamente el menú lateral del Dashboard, barra superior iconográfica (`←`, Capas, Nombre editable, Deshacer/Rehacer, Guardar, Guardar como copia nueva, **Guardar y volver**, selector de Datos Reales, Guías, Vista Previa, PDF), cinta de 4 pestañas con **Zoom siempre visible (`− 100% + Ajustar` + `Ctrl + Rueda`, 40%–200%)**, barra contextual inteligente (sin panel derecho invasivo), modal dedicado para configurar columnas de DataGrid y directorio izquierdo `ELEMENTOS DEL DOCUMENTO` (*Por Secciones* / *Orden de Capas*).
3. **Limpieza estructural:** Retiro de pestañas innecesarias 3, 4 y 5 y badges saturados; depuración del ítem redundante *Plantillas de Publicaciones* en el menú lateral (`dashboard-sidebar.blade.php`); SP `sp_doc_desactivar_plantilla` + endpoint `POST /api/reconocimientos/v34/plantillas/{id}/desactivar` garantizando cero borrado físico.
