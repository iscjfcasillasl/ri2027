# Plan de Acción PLA-086: Depuración Integral de la Plataforma, Resiliencia Frontend, Desacoplamiento de Logos y Optimización de Rendimiento

## 1. Contexto
En la Plataforma Reto Iguana ITNN se presentaron fallos de experiencia de usuario al subir fotografías de avatar o guardar modificaciones en el perfil: una alerta de sistema desplegando `Unexpected token '<', "<!DOCTYPE "... is not valid JSON`. Asimismo, se identificaron procesos asíncronos que no concluían, parpadeos y lentitud en los logotipos de cabecera/pie/portada al depender de URLs externas (`https://www.nortenayarit.tecnm.mx/images/optimized/...`), consultas repetitivas de visitas en cada vista parcial, y excepciones `SQLSTATE[42S02]: Table 'exams' doesn't exist` en sondeos periódicos de ranking en segundo plano.

## 2. Objetivo
Depurar integralmente la plataforma para alcanzar máxima fluidez, estabilidad y velocidad (10x en tiempo de respuesta visual), erradicar cualquier error de parseo JSON o llamada a endpoints inexistentes, blindar los módulos cliente con prefijado universal de rutas relativas y alojar localmente todos los activos visuales institucionales.

## 3. Metas
- Eliminar el 100% de los errores `Unexpected token '<'` en subida de avatar, validación de aspirantes, designación de coordinadores y cambios de paleta institucional.
- Migrar todos los recursos WebP remotos a almacenamiento local estático (`public/images/logos/`).
- Modernizar los endpoints de ranking y catálogos en `AdminController` para usar vistas normalizadas 5NF (`vw_resultados_oficiales_evento`, `vw_cat_ejes_conocimiento_activos`).
- Memoizar consultas de visitas en `VisitasPortalService` para reducir la carga de base de datos en rendering de vistas.
- Preservar la suite de pruebas al 100% en verde y la regla estricta de 0 accesos directos a tablas en `app/`.

## 4. Alcance
- JavaScript de módulos cliente en `api/public/js/modulos/` y layouts Blade en `api/resources/views/`.
- Descarga y alojamiento de logotipos e imágenes institucionales en `api/public/images/logos/`.
- Controlador `AdminController` y servicio `VisitasPortalService`.
- Pruebas y repositorio `StoredProcedureSecurityRepository`.

## 5. Fuera de alcance
- Modificación del modelo ER central o adición de tablas redundantes.
- Alteración de cuentas canónicas institucionales (RBAC PLA-085).

## 6. Reglas aplicables
- Reglas Técnicas Absolutas del Reto Iguana (Cero autoincrementales, cero ENUMs, cero JSON relacional, 100% en español).
- `AccesoDatosSpOnlyTest` con línea base en 0 accesos directos a tablas.

## 7. Entregables
- Módulos JavaScript actualizados con `window.BASE_URL` y manejo seguro de respuestas HTTP.
- Recursos visuales descargados localmente: `logo-sep.webp`, `logo-tecnm.webp`, `logo-itnn.webp`, `logo-iguana.webp`, `teki-blanco.webp`, `footer-campus.webp`.
- `AdminController::ranking()` leyendo de `vw_resultados_oficiales_evento`.
- `VisitasPortalService::$totalVisitasMemo` para caché en ciclo de vida del request.
- Suite con 428 pruebas pasando.

## 8. Implementación
1. Prefijado con `(window.BASE_URL || '')` en `perfil-usuario.js`, `alumnos.js`, `coordinadores.js`, `perfil-institucional.js`, `tipos-usuario.js`, `banco-reactivos.js`, `directorio-ems.js`.
2. Descarga de imágenes oficiales e inyección local `asset('images/logos/...')` con fallbacks `onerror` en `header-logos.blade.php`, `footer-institucional.blade.php`, `login_plataforma.blade.php`, `app.blade.php` e `inicio.blade.php`.
3. Refactorización de `AdminController::ranking()`, `listarCategorias()`, `listarExamenes()` y `listarPreguntas()`.
4. Memoización estática de visitas en `VisitasPortalService`.
5. Adaptación de `StoredProcedureSecurityRepository` para formato `permisos_csv`.

## 9. Pruebas
- `php artisan test`: 428 pruebas exitosas (6,678 aserciones, 0 fallos).
- `php artisan retoiguana:auditar-acceso-datos`: 0 accesos directos a tablas en `app/`.

## 10. Riesgos
- **Riesgo**: Entornos donde `window.BASE_URL` pudiera no estar definido si se carga una vista sin layout principal.
  - **Mitigación**: Fallback a cadena vacía `(window.BASE_URL || '')` y definición global inyectada en `<head>` de todos los layouts base (`dashboard.blade.php`, `app.blade.php`, `components/layouts/app.blade.php`).

## 11. Siguiente paso
Entrega al usuario y verificación interactiva en el navegador en `http://localhost/retoiguana/api/public/usuario/perfil` y el dashboard principal.
