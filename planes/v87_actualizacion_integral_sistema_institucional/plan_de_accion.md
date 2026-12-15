# Plan de Acción PLA-087: Actualización Integral del Sistema Institucional (RBAC, Guardado de Perfiles, Corrección de Rutas y Analítica Psicométrica de Reactivos Críticos)

## 1. Contexto y Diagnóstico Raíz
A partir de la auditoría sobre las capturas de pantalla reportadas por el usuario y el prompt maestro de actualización integral, se identificaron 4 anomalías concretas:
1. **Captura 1 (`media_1793737402xxx` - Perfil de Usuario)**:
   - *Error*: `Aviso del Sistema: Unexpected token '<', "<!DOCTYPE "... is not valid JSON`.
   - *Causa raíz*: El endpoint de avatar o subida devolvía páginas de error o respuesta no JSON cuando fallaba o resolvía rutas desfasadas, y `res.json()` intentaba parsear el HTML crudo.
   - *Solución*: Blindaje de parsing seguro en `perfil-usuario.js`, `perfil-institucional.js` y `dashboard-shell.js` validando `Content-Type: application/json` antes de parsear, con captura graceful y mensaje de error institucional.
2. **Captura 2 (`media_1793735274507_e439ba1f.png` - Perfil Institucional)**:
   - *Error*: `The route institucional/perfil-institucional/guardar could not be found.`
   - *Causa raíz*: En `routes/web.php` las rutas estaban registradas como `/institucional/perfil/guardar` y `/institucional/perfil/guardar-paleta`, mientras que `perfil-institucional.js` enviaba la petición a `/institucional/perfil-institucional/guardar` y `/institucional/perfil-institucional/paleta/guardar`.
   - *Solución*: Registro dual de las rutas en `api/routes/web.php` (`/institucional/perfil/guardar` y `/institucional/perfil-institucional/guardar`, `/institucional/perfil/guardar-paleta` y `/institucional/perfil-institucional/paleta/guardar`) garantizando compatibilidad total.
3. **Captura 3 (`media_1793735287494_f4a2d38a.png` - Módulo Coordinadores / Configuración 500)**:
   - *Error*: `Error al Cargar el Módulo: No se pudo cargar el módulo solicitado (500)`.
   - *Causa raíz*: En `seccion_coordinadores.blade.php:1`, la etiqueta HTML `<div ... data-es-director="{{ $esDirectorEms ? 'true' : 'false' }}">` evaluaba `$esDirectorEms` en la línea 1 antes de que el bloque `@php` en las líneas 2-8 inicializara la variable.
   - *Solución*: Reposicionamiento del bloque `@php` en la parte superior antes del nodo HTML contenedor.
4. **Captura 4 (`media_1793736518888_d19248c5.png` - Módulo Reactivos Críticos Incompleto)**:
   - *Error*: La vista renderizaba 3 tarjetas estáticas de KPI y el contenedor inferior quedaba totalmente vacío.
   - *Causa raíz*: Faltaba el padrón analítico, la datagrid interactiva, el selector de umbral configurable (25%, 50%, 75%, todos) y la ficha pedagógica solicitada en la Fase 4 del prompt maestro.
   - *Solución*: Adición del método `obtenerReactivosCriticosDetalle()` en `ResultadosInstitucionalesService` consultando `vista_reactivos_criticos` y `vw_reactivos_stem_catalogo`, inyección en `PreferenciaUsuarioController::cargarModulo`, e implementación de la datagrid responsiva con filtros por umbral, eje temático, búsqueda rápida, modal de ficha pedagógica y exportación a CSV/impresión.

## 2. Acciones Técnicas Realizadas
- `api/routes/web.php`: Adición de alias de rutas `/institucional/perfil-institucional/guardar` y `/institucional/perfil-institucional/paleta/guardar`.
- `api/public/js/modulos/perfil-institucional.js`: Blindaje universal de todas las invocaciones `fetch` para parsear JSON de forma segura y evitar `SyntaxError: Unexpected token '<'`.
- `api/public/js/core/dashboard-shell.js`: Manejo seguro de respuestas no-JSON en `cargarModuloAsincrono`.
- `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php`: Corrección de precedencia de inicialización de `$esDirectorEms` y `$clavePlantelUser`.
- `api/app/Services/ResultadosInstitucionalesService.php`: Implementación de `obtenerReactivosCriticosDetalle()` sobre `vista_reactivos_criticos` y `vw_reactivos_stem_catalogo`.
- `api/app/Http/Controllers/PreferenciaUsuarioController.php`: Suministro de `$reactivosCriticos` delimitado por el rol y plantel del usuario autenticado.
- `api/resources/views/dashboard/modulos/seccion_departamentos_itnn.blade.php`: Interfaz completa del Padrón de Reactivos Críticos, filtros por umbral dinámico, modal de ficha pedagógica y exportador analítico CSV.

## 3. Verificación y Calidad
- 0 accesos directos a tablas en `app/` (`php artisan retoiguana:auditar-acceso-datos`).
- Módulos `configuracion`, `coordinadores`, `perfil-institucional`, `perfil` y `reactivos-criticos` renderizan al 100% sin excepciones (HTTP 200).
- Suite de pruebas de regresión: 10/10 en `PerfilInstitucionalItnnTest` y 2/2 en `AccesoDatosSpOnlyTest`.
