# Plan de Acción PLA-103: Restauración del Header Institucional, Telemetría de Visitas en Vivo y Persistencia de Medios Institucionales (Firma y Fondo Hero)

**Fecha:** 2026-11-06  
**Responsable:** Agente Orquestador, Arquitecto de Datos, Desarrollador Backend Laravel & Diseñador UI/UX  
**Estado:** Concluido (DoD Cumplido)  

---

## 1. Contexto
En la sesión anterior, la unificación del menú en una sola fila eliminó la visualización de la franja superior de identidades institucionales (SEP · TecNM · ITNN · Reto Iguana). Adicionalmente, el intento de carga de la firma del director desde el formulario del perfil institucional provocó la excepción `SQLSTATE[23000]: 1452 Cannot add or update a child row: foreign key constraint fails (medios_institucionales, fk_medios_itnn_tipo REFERENCES cat_tipos_medio_institucional)`. Asimismo, el contador de visitas al portal se encontraba confinado al pie de página sin visibilidad ni realce en el Hero o Landing-Home.

---

## 2. Objetivos
1. **Restaurar la Franja Superior Institucional:** Incorporar `@include('partials.header-logos')` en `components/layouts/app.blade.php`, manteniendo la banda oficial en color blanco con logos de SEP, TecNM, ITNN y Reto Iguana en el tope, preservando el anclaje sticky del menú azul.
2. **Eliminar el Error 1452 de Clave Foránea en `medios_institucionales`:** Registrar en el catálogo `cat_tipos_medio_institucional` los tipos `FIRMA_DIRECTOR`, `FONDO_HERO`, `LOGO_CONVOCATORIA`, `LOGO_TECNM`, `LOGO_SEP` y `PLANTILLA_DIPLOMA`.
3. **Persistencia y Acceso a Medios Especiales:** Actualizar `PerfilInstitucionalService.php` para sincronizar `firma_director` y `fondo_hero_url` mediante sus respectivos Stored Procedures (`sp_actualizar_firma_director` y `sp_actualizar_fondo_hero`), e incluir `p.fondo_hero_url` en las vistas `vw_perfil_institucional_completo` y `vw_perfil_institucional_publico`.
4. **Potenciar el Contador de Visitas en el Landing-Home:** Integrar tanto una píldora métrica en el Hero de la convocatoria activa como una Barra de Telemetría Oficial completa en `inicio.blade.php`, consumiendo `VisitasPortalService::obtenerEstadisticas()`.
5. **Mitigar Errores 404 de Assets:** Asegurar la disponibilidad de `firma_director_itnn.png` y `firma_director_sample.png` para evitar loops de error en vistas previas.
6. **Verificación Automatizada:** Desarrollar suite de pruebas `PerfilInstitucionalMediosYTelemetriaTest.php` y validar cero regresiones en `AccesoDatosSpOnlyTest`.

---

## 3. Cambios Implementados
- **Base de Datos:**
  - Migración `2026_11_06_000104_completar_cat_tipos_medio_institucional_pla103.php` ejecutada.
  - Vistas `vw_perfil_institucional_completo` y `vw_perfil_institucional_publico` actualizadas con `fondo_hero_url`.
- **Backend Laravel:**
  - `PerfilInstitucionalService.php`: Sincronización atómica de `firma_director` y `fondo_hero_url`.
  - `PerfilInstitucionalItnn.php`: Atributos fillable `firma_director` y `fondo_hero_url`, y accessors tolerantes a rutas absolutas, relativas y storage.
- **Frontend & Vistas:**
  - `components/layouts/app.blade.php`: `@include('partials.header-logos')` restaurado.
  - `partials/header-logos.blade.php`: Línea suave inferior `border-b border-slate-200/80` y sombra sutil.
  - `livewire/paginas/inicio.blade.php`: Píldora de visitas en Hero y Barra de Telemetría Oficial tras carrusel.
  - `dashboard/perfil_institucional/formulario.blade.php`: Previsualizadores actualizados a rutas reales con fallback a assets locales.
- **Tests Automatizados:**
  - `tests/Feature/PerfilInstitucionalMediosYTelemetriaTest.php`: 4/4 pruebas aprobadas.
  - `tests/Feature/AccesoDatosSpOnlyTest.php`: 2/2 pruebas aprobadas (0 deuda técnica).
  - `tests/Feature/PerfilInstitucionalRecursosIntegracionTest.php`: 5/5 pruebas aprobadas.
