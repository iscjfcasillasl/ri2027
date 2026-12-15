# Plan de Acción - PLA-076: Mecanismo Atómico de Conteo de Visitas al Portal y Reparación Integral del Header Unificado Responsivo en el Top

## 1. Contexto
En el marco de la renovación institucional de la plataforma Reto Iguana ITNN (PLA-074 y PLA-075), al remover la franja institucional del gobierno federal (`gob-bar`) del encabezado, se presentó una anomalía en el flujo del layout: el encabezado dinámico con colapso por scroll provocaba un salto de altura abrupto que hacía que el contenido del cuerpo principal (`#body-home-content`) se deslizara y ocultara por debajo del menú de navegación. Asimismo, en pantallas móviles y tabletas, la franja de logotipos sufría desbordamientos horizontales o apilamientos desordenados.
Por otra parte, se requería implementar un mecanismo atómico, fidedigno y seguro para contar y registrar las visitas al portal, almacenando las métricas en la base de datos `reto_iguanas_v2` con pleno apego a las reglas técnicas absolutas (cero autoincrementales, cero ENUMs, protección de datos personales con hashing criptográfico de IPs y consultas desacopladas mediante vistas y procedimientos almacenados).

## 2. Objetivo
1. Implementar un mecanismo de conteo y auditoría de visitas al portal público que registre atómicamente cada visita y visitante único mediante Stored Procedure y vista institucional, desplegando el padrón dinámico en el pie de página institucional.
2. Reparar y estabilizar el encabezado (`header`), unificando la franja de logotipos institucionales (SEP, TecNM, ITNN, Reto Iguana) y el menú de navegación (`site-nav`) en el top de la página (`top: 0`), eliminando brincos visuales, garantizando que el contenido nunca quede oculto ni pase debajo del menú de forma ilegible, y asegurando plena responsividad en todo tipo de dispositivo (móvil, tableta y escritorio).

## 3. Metas
- [x] Migración 91 ejecutada en `reto_iguanas_v2` creando `estadisticas_portal`, `visitas_portal`, `sp_registrar_visita_portal` y `vw_estadisticas_visitas`.
- [x] Servicio desacoplado `App\Services\VisitasPortalService` con control de sesión única, detección de dispositivo (desktop/móvil/tablet) y hash SHA-256 de IP.
- [x] Inyección reactiva del total de visitas en el pie de página institucional (`partials/footer-institucional.blade.php`) a través del view composer en `AppServiceProvider`.
- [x] Encabezado unificado y sólido situado en el top de la página (`<header class="w-full sticky top-0 z-50 bg-white shadow-md">`), suprimiendo el colapso que producía saltos de contenido.
- [x] Franja de logotipos (`header-logos.blade.php`) 100% responsiva con escalado proporcional de logos (`h-5 sm:h-7 md:h-8`), anchos máximos acotados, sin desbordamiento horizontal ni envolturas antiestéticas.
- [x] Sincronización en `theme-default.css` (en `resources` y `public`) estableciendo `.site-nav` con `position: relative` para erradicar colisiones de contextos `sticky` anidados.
- [x] Verificación HTTP 200 en Apache local y prueba de incremento en base de datos.

## 4. Alcance
- Base de datos `reto_iguanas_v2` (MariaDB 10.4.32): creación de tablas y rutinas de métricas.
- Backend Laravel: `VisitasPortalService.php`, `AppServiceProvider.php`.
- Frontend Blade & CSS: `components/layouts/app.blade.php`, `partials/header-logos.blade.php`, `partials/footer-institucional.blade.php`, `resources/css/themes/theme-default.css`, `public/css/theme-default.css`.

## 5. Fuera de alcance
- Módulos del concurso InnovaTec (prohibición estricta de convocatoria).
- Inserción de analítica intrusiva externa (Google Analytics / Pixel) que viole la privacidad de los aspirantes.
- Modificación de la lógica académica de los bancos de reactivos o salas de examen.

## 6. Reglas aplicables
- **Regla 1 (Cero Autoincrementales)**: `estadisticas_portal.clave_estadistica` VARCHAR(50) y `visitas_portal.folio_visita` VARCHAR(36) con folio natural alfanumérico.
- **Regla 2 (Cero ENUMs)**: Dispositivos y estados modelados con tipos VARCHAR normalizados.
- **Regla 3 (Cero JSON Relacional)**: Datos normalizados en maestro-detalle y tablas dedicadas.
- **Regla 4 (Dominio en Español)**: `visitas_portal`, `estadisticas_portal`, `sp_registrar_visita_portal`, `vw_estadisticas_visitas`.
- **Regla 5 (Protección de Datos / OWASP)**: La dirección IP jamás se almacena en texto plano; se registra mediante hash criptográfico SHA-256 salteado con `app.key`.
- **Reglas 8 y 9**: Preservación intacta del principio de exclusión por plantel y subsistema.

## 7. Entregables
1. `api/database/migrations/2026_10_29_000091_crear_mecanismo_conteo_visitas_sitio.php`
2. `api/app/Services/VisitasPortalService.php`
3. `api/app/Providers/AppServiceProvider.php` (registro de visita y variable `$totalVisitasPortal`)
4. `api/resources/views/partials/header-logos.blade.php` (logotipos fluidos responsivos)
5. `api/resources/views/partials/footer-institucional.blade.php` (conteo dinámico del padrón de visitas)
6. `api/resources/views/components/layouts/app.blade.php` (header estable en el top sin saltos de scroll)
7. `api/resources/css/themes/theme-default.css` y `api/public/css/theme-default.css` (estilos responsivos para `.ids-band` y `.site-nav`)
8. Registro en `planes/bitacora.md`.

## 8. Implementación
1. **Migración DDL & Stored Procedure**:
   - `estadisticas_portal`: Clave primaria `TOTAL_VISITAS`, acumulador atómico `valor_conteo` y `valor_unicos` inicializados en el baseline histórico (21,745 / 15,420).
   - `visitas_portal`: Registro histórico de visitas auditadas por folio unívoco, ruta, dispositivo y hash SHA-256 de IP.
   - `sp_registrar_visita_portal`: Procedimiento almacenado que realiza la inserción y el incremento atómico en una sola transacción.
   - `vw_estadisticas_visitas`: Capa desacoplada de lectura Zero-Trust.
2. **Servicio Centralizado**:
   - `VisitasPortalService::registrarVisita()`: Detecta si la sesión web ya fue contabilizada para no saturar registros repetitivos en la misma sesión; ejecuta el SP y devuelve el total actualizado.
   - `VisitasPortalService::obtenerTotalVisitas()`: Consulta la vista con fallback seguro.
3. **Encabezado Estable y Responsivo**:
   - Se eliminó la clase reactiva de Alpine `:class="scrolleado ? 'max-h-0 opacity-0...' : ..."` que colapsaba la franja de logos y provocaba el salto brusco donde el contenido del body pasaba debajo del menú.
   - El `<header>` es ahora un contenedor unificado sticky en `top: 0` con fondo blanco y sombra sutil, albergando la franja de logos en la parte superior y la barra de navegación institucional (`site-nav`) inmediatamente debajo.
   - `.site-nav` en CSS se cambió de `position: sticky; top: 0;` a `position: relative;`, evitando conflictos de doble contexto sticky anidado.
   - En `header-logos.blade.php`, se eliminó el sub-contenedor con scroll horizontal `overflow-x-auto` y se implementó una fila flex unificada (`justify-between`), con escalado adaptativo de logotipos (`h-5 sm:h-7 md:h-8`) y restricciones de ancho máximo que garantizan perfecta legibilidad en pantallas desde 320px hasta 4K.
4. **Despliegue Dinámico en Footer**:
   - En `footer-institucional.blade.php`, el texto estático `21,745` se sustituyó por `{{ number_format($totalVisitasPortal ?? \App\Services\VisitasPortalService::obtenerTotalVisitas()) }}`, acompañado por el icono institucional de estadísticas.

## 9. Pruebas
1. **Ejecución DDL vía HTTP**: Invocación y confirmación de creación de tablas `estadisticas_portal`, `visitas_portal`, vista `vw_estadisticas_visitas` y procedimiento `sp_registrar_visita_portal`.
2. **Prueba de Inserción Atómica e Incremento**: Registro de visitas mediante llamadas controladas, verificando que `valor_conteo` incrementó de 21,745 a 21,747 y `valor_unicos` a 15,422.
3. **Prueba de Renderizado Web (Apache HTTP 200)**: Peticiones a `http://localhost/retoiguana/api/public/` y `http://localhost/retoiguana/api/public/convocatoria`, confirmando el renderizado correcto del header con los 4 logotipos educativos, la barra de navegación azul marino con mascota iguana y el conteo dinámico en el footer.
4. **Inspección de Responsividad**: Verificación de reglas CSS para dispositivos móviles (`@media (max-width: 640px)`), garantizando ausencia de overflow horizontal.

## 10. Riesgos
- *Riesgo*: Ataques de denegación de servicio inflando artificialmente el contador de visitas.
- *Mitigación*: Control de sesión web activa (`session()->has('retoiguana_visita_registrada')`), registro estrictamente de una visita por sesión y hashing de IP para auditar procedencias sin violar privacidad.

## 11. Siguiente paso
- Continuar con los siguientes requerimientos modulares solicitados por el usuario para la plataforma de la olimpiada Reto Iguana.
