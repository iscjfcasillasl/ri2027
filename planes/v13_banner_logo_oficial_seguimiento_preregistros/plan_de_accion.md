# Plan de Acción Técnico - Versión 13: Logotipo Oficial Reto Iguana, Banner Horizontal 2027, Seguimiento de Pre-Registros en Filament y Calibración K6

**Identificador**: `PLA-013`  
**Versión**: `v1.0`  
**Fecha de Planificación y Ejecución**: 2026-10-15  
**Agente Responsable**: `orquestador` / `disenador-ui-ux` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester`  
**Estado**: **Completado**  

---

## 1. Contexto
A solicitud del usuario, se incorporó como activo oficial supremo la mascota y logotipo gráfico normativo `docs/Reto Iguana_ Descubre tu talento.png`, transformando el póster vertical `docs/Convocatoria_.png` en un formato de banner horizontal de alto impacto visual utilizando estrictamente la paleta de colores de Reto Iguana (Verde Lima `#84CC16`, Azul Marino Profundo `#001F3F`, Oro `#FACC15` y Cian `#06B6D4`). Asimismo, se requirió continuar la calibración del simulador K6 para la jornada oficial de 1,000 alumnos concurrentes con mitigación del pico transitorio de CPU por Bcrypt, monitorear los recursos de MySQL y Redis, e integrar el panel de seguimiento de pre-registros en tiempo real para el Comité Organizador en Filament junto con las notificaciones por correo institucional y la mitigación de expiración de tokens a 2 horas.

---

## 2. Objetivo
Consolidar la identidad visual oficial integrando el logotipo de Reto Iguana en la plataforma y generando el banner horizontal de la Convocatoria 2027; construir el panel de seguimiento de pre-registros en tiempo real para el Comité Organizador en Filament (`/admin`); desplegar el sistema de notificaciones por correo institucional con advertencia de caducidad y facilidad de regeneración; calibrar la simulación K6 con ramp-up escalonado mitigando la saturación por hashing y realizar la verificación visual completa en navegador real.

---

## 3. Metas y Criterios de Aceptación
1. **Logotipo Oficial Supremo**:
   - Integración de `Reto Iguana_ Descubre tu talento.png` en `public/img/logo_reto_iguana_oficial.png`.
   - Presencia destacada en navbar, hero principal, tarjeta de acceso y footer.
2. **Banner Horizontal Convocatoria 2027**:
   - Generación de `banner_convocatoria_reto_iguana_2027.png` (2200x700 px) integrando el logo de la iguana, tracks, premios, requisitos y fechas clave con la paleta oficial.
   - Sección de exhibición en landing home con visualizador modal Lightbox interactivo.
3. **Panel de Seguimiento en Tiempo Real (Filament /admin)**:
   - Resource `SeguimientoPreRegistroResource` con búsqueda por CURP, nombre, folio, plantel y subsistema.
   - Widget `EstadisticasPreRegistroOverview` con métricas en vivo: total pre-registros, aspirantes 2027, candidatos a pase directo (6º semestre) y planteles representados.
   - Acciones colegiadas: reenvío de correo oficial y visualización de diagnóstico vocacional RIASEC.
4. **Notificaciones Institucionales por Correo**:
   - Mailables `NotificacionPreRegistroMailable` y `NotificacionRecuperacionMailable`.
   - Plantillas HTML corporativas con logotipo oficial de Reto Iguana.
   - Mitigación explícita de expiración a 2 horas con enlace directo para regeneración inmediata.
5. **Calibración y Mitigación K6 (1,000 Sustentantes)**:
   - Ramp-up escalonado por bloques de planteles EMS (CBTA/CETIS $\rightarrow$ CECyTE/CBTIS $\rightarrow$ COBAEN/Prepas UAN $\rightarrow$ Particulares).
   - Reutilización de token JWT por sesión activa para evitar recálculos continuos de Bcrypt durante el examen.
   - Script de telemetría de recursos MySQL/Redis `scripts/monitoreo_recursos_jornada.py`.
6. **Verificación Visual Browser**:
   - Inspección automatizada en navegador real con captura de pantalla y grabación de sesión WebP.

---

## 4. Entregables Técnicos
1. **Activos Gráficos**:
   - `api/public/img/logo_reto_iguana_oficial.png`
   - `api/public/img/banner_convocatoria_reto_iguana_2027.png`
   - `scripts/generar_banner_convocatoria.py`
2. **Panel Filament Admin**:
   - `app/Filament/Admin/Resources/SeguimientoPreRegistroResource.php`
   - `app/Filament/Admin/Resources/SeguimientoPreRegistroResource/Pages/ListSeguimientoPreRegistros.php`
   - `app/Filament/Admin/Widgets/EstadisticasPreRegistroOverview.php`
3. **Sistema de Correo Institucional**:
   - `app/Mail/NotificacionPreRegistroMailable.php`
   - `app/Mail/NotificacionRecuperacionMailable.php`
   - `resources/views/emails/notificacion_pre_registro.blade.php`
   - `resources/views/emails/recuperacion_contrasena.blade.php`
4. **Vistas Blade Actualizadas**:
   - `resources/views/auth/login.blade.php` (Banner horizontal, logo oficial, modales Lightbox y aviso de vigencia).
5. **Calibración K6 y Telemetría**:
   - `tests/k6/simulacro_jornada_examen.js`
   - `scripts/monitoreo_recursos_jornada.py`
6. **Suite de Pruebas y Evidencias**:
   - 46 pruebas automatizadas aprobadas (348 aserciones).
   - 100% checks superados en K6 (360 de 360).
   - Grabación de navegación `verificacion_visual_banner_y_logo_oficial`.

---

## 5. Pruebas y Resultados
- Suite de pruebas de regresión: **46 tests ejecutados exitosamente con 348 aserciones (100% PASS)**.
- Simulador K6 ejecutado con 25 VUs concurrentes: **100% de verificaciones funcionales superadas (360 de 360 checks)**, 0% de fallos de negocio.
- Telemetría de recursos: Base de datos MySQL 8.0 operando con hilos controlados y pool balanceado; capa de sesiones lista para el escalamiento VPS.
- Verificación visual en navegador: Logotipo oficial de Reto Iguana nítido y prominente, banner horizontal de alta resolución visible con modal Lightbox operativo, conmutación fluida entre login y recuperación de clave, y aviso de seguridad de 2 horas validado.
