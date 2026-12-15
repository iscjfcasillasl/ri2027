# Plan de Acción Técnico - Versión 12: Landing Convocatoria Oficial 2027, Modelo ER, Recuperación de Contraseña y Calibración K6

**Identificador**: `PLA-012`  
**Versión**: `v1.0`  
**Fecha de Planificación y Ejecución**: 2026-10-15  
**Agente Responsable**: `orquestador` / `disenador-ui-ux` / `arquitecto-datos` / `backend-laravel` / `qa-tester`  
**Estado**: **Completado**  

---

## 1. Contexto
A partir de la entrega formal de la Convocatoria Oficial del certamen (`docs/Convocatoria Oficial_ Reto Iguana 2027.docx` y `docs/Convocatoria_.png`), se requirió trasladar toda la riqueza temática y operativa del documento normativo a la base de datos relacional de la plataforma, crear la vitrina pública institucional en la landing page principal con un logotipo oficial del ITNN de mayor presencia visual, incorporar el apartado de pre-registro de aspirantes, habilitar el mecanismo seguro de recuperación y restablecimiento de contraseña para todos los roles con contraseñas fuertes (8-14 caracteres), calibrar el simulador de carga concurrente K6 para la jornada de aplicación oficial (1,000 sustentantes) y realizar la verificación visual en el navegador.

---

## 2. Objetivo
Diseñar el modelo ER relacional de la Convocatoria Oficial 2027, implementarlo en MySQL mediante migración y seeders normativos, renovar integralmente la landing home con el logotipo oficial del ITNN aumentado, tracks hacia ingenierías ITNN, fases, cronograma, estímulos, visor de póster oficial, servicio de recuperación de contraseñas con tokens criptográficos de un solo uso y calibración del simulador de carga concurrente K6.

---

## 3. Metas y Criterios de Aceptación
1. **Modelo ER Convocatoria 2027 Normalizado**:
   - Ampliación de `convocatorias` con lema, periodo, objetivo general, campus sede, etc.
   - Creación de entidades hijas con claves primarias cortas: `tracks_convocatoria`, `fases_convocatoria`, `cronograma_convocatoria`, `estimulos_convocatoria`.
   - Cero autoincrementales, cero ENUMs, dominio 100% en español.
2. **Identidad Institucional y Landing Home Renovada**:
   - Logotipo oficial del ITNN ampliado significativamente (`max-w-[240px]`) en barra de navegación y tarjeta de acceso.
   - Publicación dinámica de la Convocatoria 2027 desde Eloquent.
   - Apartado y banner interactivo de Pre-registro enlazado a `/registro`.
   - Visor Lightbox para consultar y descargar el póster oficial (`img/convocatoria_2027.png`).
3. **Mecanismo de Recuperación de Contraseña**:
   - Solicitud por CURP o correo electrónico registrado.
   - Token criptográfico de 48 caracteres con expiración de 2 horas e invalidación tras su uso en `tokens_recuperacion_contrasena`.
   - Validación estricta de contraseña segura: 8 a 14 caracteres, al menos una mayúscula, una minúscula, un dígito y un carácter especial (`@$!%*?&#^._-`).
   - Cero fuga de errores técnicos en pantalla y en respuestas JSON.
4. **Calibración del Simulador K6**:
   - Script `tests/k6/simulacro_jornada_examen.js` con soporte para modo `smoke` (5 VUs) y modo `oficial` (1,000 VUs en etapas ramp-up, sostenido y ramp-down).
   - Umbrales definidos: tasa de error `< 1%`, p(95) `< 800ms`.
5. **Verificación Visual Browser**:
   - Prueba automatizada en navegador real con subagente registrando screenshots y video.

---

## 4. Entregables Técnicos
1. **Migración 16**: `database/migrations/2026_01_01_000016_crear_tablas_convocatoria2027_y_recuperacion_contrasena.php`.
2. **Modelos Eloquent**:
   - `app/Models/Convocatoria.php`
   - `app/Models/TrackConvocatoria.php`
   - `app/Models/FaseConvocatoria.php`
   - `app/Models/CronogramaConvocatoria.php`
   - `app/Models/EstimuloConvocatoria.php`
   - `app/Models/TokenRecuperacionContrasena.php`
3. **Seeder Normativo**: `database/seeders/Convocatoria2027Seeder.php`.
4. **Servicio y Controlador de Recuperación**:
   - `app/Services/RecuperacionContrasenaService.php`
   - `app/Http/Controllers/RecuperacionContrasenaController.php`
5. **Vistas Blade**:
   - `resources/views/auth/login.blade.php` (Landing home renovada).
   - `resources/views/auth/recuperar_contrasena.blade.php`
   - `resources/views/auth/restablecer_contrasena.blade.php`
6. **Rutas**: Actualización en `routes/web.php` y `routes/api.php`.
7. **Simulador K6**: `tests/k6/simulacro_jornada_examen.js`.
8. **Pruebas Automatizadas**: `tests/Feature/Convocatoria2027YRecuperacionContrasenaTest.php` (6 tests, 42 aserciones).
9. **Evidencia Visual**: Grabación y capturas en el subagente de navegación.

---

## 5. Pruebas y Resultados
- Suite de pruebas completa: **46 tests ejecutados exitosamente con 348 aserciones sin ningún fallo**.
- Simulador K6 ejecutado en modo calibración: **100% de verificaciones funcionales superadas (119 de 119 checks)**.
- Verificación visual en navegador: Navegación completa, apertura del Lightbox del póster oficial, conmutación de pestañas de inicio de sesión y recuperación de clave, visualización responsiva del logotipo aumentado del ITNN y renderizado de todos los tracks, fases y cronograma.
