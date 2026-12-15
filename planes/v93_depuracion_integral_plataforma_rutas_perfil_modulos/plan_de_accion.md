# Plan de Acción PLA-093
## Depuración Integral de la Plataforma: Corrección de Cargas Asíncronas, Rutas del Perfil Institucional, Renderizado de Módulos y Tarjetas Editoriales

### 1. Contexto y Diagnóstico
Durante la auditoría visual y de ejecución en el entorno local (`http://localhost/retoiguana/api/public/`), se detectaron las siguientes incidencias puntuales:
1. **Fallo en carga de avatar personal:** En la sección "PERFIL", el guardado de la fotografía personal arrojaba el diálogo `Aviso del Sistema: Unexpected token '<', "<!DOCTYPE "... is not valid JSON`. Esto ocurría porque las peticiones `fetch` no enviaban los encabezados de autorización JWT/CURP ni resolvían el subdirectorio de Apache `/retoiguana/api/public/`, provocando que Laravel devolviera la página de Login o un error 419 CSRF en formato HTML.
2. **Error de ruta en Perfil Institucional:** Al guardar cambios en `institucional/perfil`, el banner rojo alertaba `The route institucional/perfil-institucional/guardar could not be found.` debido a que la URL relativa no consideraba la base del proyecto cuando se cargaba de forma asíncrona o aislada sin `window.BASE_URL`.
3. **Fallo HTTP 500 en Módulo Configuración:** En el panel de navegación modular, la carga de `configuracion` retornaba error 500 si la sesión web sufría desfase respecto al JWT o ante excepciones no controladas en el controlador `PreferenciaUsuarioController`.
4. **Padrón de Reactivos Críticos Incompleto:** La visualización de reactivos con error $\ge 75\%$ requería confirmar que el padrón de 3 reactivos críticos, sus índices psicométricos y su discriminación biserial se inyectaran con la tabla y filtros interactivos completos.
5. **Composición de Tarjetas de Comunicados en Landing Home:** En la grilla de comunicados, se solicitó eliminar tarjetas sin información y alinear la imagen de la publicación al lado izquierdo del título de forma proporcional a su altura.

---

### 2. Acciones Realizadas

#### A. Módulo de Perfil de Usuario y Avatar (`perfil-usuario.js`)
- Incorporación del resolvedor infalible `getBaseUrl()` que detecta la subcarpeta `/public` o la variable de entorno del navegador.
- Incorporación de `getAuthHeaders()` que suministra automáticamente el token CSRF, el bearer token JWT y el encabezado `X-User-Curp`.
- Validación de tipo de contenido (`application/json`) con captura de errores para responder con mensajes institucionales amigables ante expiraciones de sesión (419/401).

#### B. Módulo de Perfil Institucional (`formulario.blade.php`, `perfil-institucional.js`, `web.php`, `api.php`)
- Inyección preventiva de `window.BASE_URL` y `window.API_URL` en `formulario.blade.php`.
- Reescritura de los métodos `enviarFormularioPerfil()` y `guardarPaletaConvocatoria()` para usar `this.getBaseUrl()`, enviar tokens JWT y CURP de respaldo, y garantizar compatibilidad con `/institucional/perfil-institucional/guardar` y `/institucional/perfil/guardar`.
- Homologación de rutas con alias en `routes/web.php` y `routes/api.php`.

#### C. Control y Resiliencia en Carga Modular (`PreferenciaUsuarioController.php` y `dashboard-shell.js`)
- Envoltura del renderizado de vistas dinámicas en `try...catch` dentro de `cargarModulo()`, registrando en el log el error exacto y devolviendo una respuesta JSON estructurada.
- Suministro de tokens de autenticación en `cargarModuloAsincrono()` de `dashboard-shell.js`.

#### D. Diseño Editorial de Tarjetas de Noticias (`inicio.blade.php`)
- Reestructuración de la cuadrícula de comunicados: reubicación de la imagen de portada a la izquierda del título en contenedor compacto (`size-14` a `size-16`, `object-contain`), eliminando la caja superior de altura fija y filtrando cualquier registro sin datos válidos.

---

### 3. Resultados de Pruebas
- `AccesoDatosSpOnlyTest`: **PASS (2/2)** — Cero consultas directas a tablas maestras (0 deudas).
- `NoticiasConvocatoriaActivaTest`: **PASS (4/4)** — Validación estricta a convocatoria activa y formato editorial.
- `ConsultaFolioAspiranteTest`: **PASS (3/3)** — Búsqueda de aspirantes en tiempo real con CURP.
- `php artisan retoiguana:publicar-tema`: Bundle de 60,737 bytes actualizado.
