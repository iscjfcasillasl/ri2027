# Plan de Acción v25 — Publicación de Resultados, Logos en Header, Cero Footer y CRUD Configuración de Plantel

## 1. Contexto y Diagnóstico
En la operación actual de la plataforma Reto Iguana ITNN:
1. La sección de **Publicación de Resultados** desplegaba registros no dictaminados directamente mediante Eloquent, sin una Vista SQL normalizada ni Procedimiento Almacenado de custodia que garantice que, si no se han publicado oficialmente, no se exponga información sensible de calificaciones.
2. Los paneles de administración de Filament conservaban un pie de página (`PanelsRenderHook::FOOTER`) que el usuario ha solicitado retirar en su totalidad.
3. La cabecera del `Sidebar` lateral concentraba los logotipos institucionales en la parte superior del menú lateral; la directriz institucional exige que los logotipos residan en el **Header** (barra superior / `Topbar`) de la plataforma en proporciones equilibradas (ITNN y Reto Iguana) y no en el tope del menú lateral.
4. Se requiere el módulo y CRUD de **Configuración del Plantel** para permitir a los administradores y directores cargar los activos visuales (logotipo del plantel y fotografía de fachada/instalaciones) así como gestionar los perfiles de usuarios asignados (director, enlaces académicos y docentes).

---

## 2. Metas Específicas
1. **Procedimientos y Vistas para Publicación de Resultados**:
   - `vw_resultados_oficiales_evento`: Vista SQL que consolida inscripciones, folios únicos, calificaciones y rankings únicamente cuando `verificado_comite = 1 AND resultados_publicados = 1 AND codigo_estado = 'EVAL'`. Si no hay publicación, la vista retorna 0 registros.
   - `sp_publicar_resultados_eje(IN p_codigo_eje, IN p_curp_evaluador)`: Procedimiento que formaliza la aprobación colegiada y publicación atómica.
   - `sp_ocultar_resultados_eje(IN p_codigo_eje, IN p_curp_evaluador)`: Procedimiento que revoca temporalmente la visibilidad de resultados.
   - Actualizar `PublicacionResultadosPage` para que, si no existen resultados publicados para el eje, no muestre datos simulados ni calificaciones en custodia, presentando un estado vacío institucional.
2. **Retiro Total del Footer en Admin Panels**:
   - Eliminar `PanelsRenderHook::FOOTER` en `AdminPanelProvider`, `DirectorPanelProvider` y `PortalPanelProvider`.
3. **Reubicación de Logos al Header**:
   - Retirar los logos del tope del menú lateral (`Sidebar`).
   - Inyectar en `PanelsRenderHook::TOPBAR_START` el componente `topbar-header-brand` con dimensiones equilibradas ($34 \times 34\,\text{px}$) para el logotipo del ITNN y el de Reto Iguana.
4. **CRUD de Configuración del Plantel**:
   - Tabla normalizada 5NF `planteles_configuracion` y vista `vw_planteles_configuracion_detalle`.
   - Carga de imágenes: `ruta_logotipo` y `ruta_fachada`.
   - Perfiles de usuario: `curp_director_actual`, `curp_enlace_academico`, datos de contacto.
   - Recurso Filament `PlantelConfiguracionResource` en Admin y Director panels.

---

## 3. Matriz de Componentes y Ficheros
* Base de datos:
  * Migración `2026_01_01_000025_crear_procedimientos_resultados_y_configuracion_plantel.php`
* Filament:
  * `AdminPanelProvider.php`, `DirectorPanelProvider.php`, `PortalPanelProvider.php`
  * `app/Filament/Admin/Pages/PublicacionResultadosPage.php`
  * `resources/views/filament/admin/pages/publicacion-resultados-page.blade.php`
  * `resources/views/filament/partials/topbar-header-brand.blade.php`
  * `resources/views/filament/partials/theme-styles.blade.php`
  * `app/Filament/Admin/Resources/PlantelConfiguracionResource.php`
* Pruebas:
  * `tests/Feature/PublicacionResultadosYConfiguracionPlantelTest.php`
