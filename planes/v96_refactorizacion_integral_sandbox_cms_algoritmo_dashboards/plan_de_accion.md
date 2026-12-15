# Plan de Acción PLA-096 — Refactorización Integral: Entorno Sandbox Demo Aislado, Saneamiento de Planteles EMS vs ITNN, CMS RichText WYSIWYG de Reactivos, Algoritmo de Dispersión Estratificada y Dashboards Diferenciados

## 1. Contexto
Tras la auditoría visual y de arquitectura de la plataforma **Reto Iguana 2027** y la recepción de requerimientos consolidados, se identifican las siguientes necesidades críticas:
1. **Perfiles de Prueba y Sandbox Aislado (Demo Isolation)**: Generar mediante seeder perfiles válidos para `Alumno`, `Director EMS` y `Coordinador EMS` con contraseña estándar `P@55word&2027` hasheada con Bcrypt, aislando sus datos de la convocatoria real y bloqueando la modificación o restablecimiento de contraseña en UI y endpoints API.
2. **Saneamiento de Planteles y Reactivos**: Excluir a la sede anfitriona ITNN (`18DIT0002Z` / `18DIT0005W`) de `planteles_configuracion`, consolidando a `planteles_medio_superior` como catálogo maestro exclusivo para escuelas EMS y a `perfil_institucional_itnn` como fuente única de verdad para la sede universitaria. Depurar reactivos corruptos o incompletos en base de datos.
3. **Identidad Visual, Login Home y Landing Home**: Maquetar `/login` en viewport lock estricto (`100vh / 100vw; overflow: hidden`), consumiendo dinámicamente la fachada de `perfil_institucional_itnn` con overlay navy-teal institucional y branding dual armónico ITNN + Reto Iguana 2027. En el Landing `/`, enlazar "Notas", verificar contraste WCAG AAA en Hero y asegurar cero enlaces rotos.
4. **CMS Editor de Reactivos (RichText WYSIWYG y Rehidratación)**: Integrar toolbar WYSIWYG con formato enriquecido, listas, tablas, fórmulas LaTeX/MathJax e inserción de imágenes descriptivas. Incorporar configuración de tipo de pregunta (`cat_tipos_pregunta`), ponderación/puntos, marcado explícito de respuestas correctas y control `requiere_evidencia_imagen`.
5. **Algoritmo de Generación y Dispersión de Exámenes**: Resolución exclusiva dentro de la sesión activa del alumno, aplicando exclusión estricta por plantel de origen (`clave_plantel_autor != alumno.clave_plantel`), coincidencia estricta de subsistema y semestre, muestreo estratificado aleatorio por asignaturas y shuffle dinámico de reactivos y opciones de respuesta preservando integridad para calificación.
6. **Motor Gamificado de Evaluación**: Paginación unitaria, temporizador armónico, barra de progreso y rehidratación inmediata de MathJax, con pruebas psicométricas (IQ y Vocacional) repetibles ilimitadamente y neutralidad diagnóstica absoluta.
7. **Dashboards Analíticos Diferenciados**: Panel Director EMS (competencias agregadas de su plantel), Panel ITNN (analítica vocacional de aspirantes y afinidad de carreras) y restricción estricta para que el alumno nunca visualice opciones administrativas ("Tipos de Usuario y Roles", fases o métricas de otros roles).

---

## 2. Objetivo
Ejecutar una refactorización integral end-to-end de la plataforma Reto Iguana 2027 cubriendo seguridad sandbox demo, saneamiento DDL/DML de planteles y reactivos, frontend responsivo sin scroll en login, editor CMS RichText con rehidratación MathJax, algoritmo de dispersión estratificada de reactivos y dashboards analíticos desacoplados por rol, cumpliendo al 100% las 14 Reglas Técnicas Absolutas y el mandato Zero-Trust SP-Only.

---

## 3. Metas
1. Sembrar las 3 cuentas demo (`demo.alumno@retoiguana.mx`, `demo.director@retoiguana.mx`, `demo.coordinador@retoiguana.mx`) con contraseña `P@55word&2027` y bloquear cualquier intento de reseteo o alteración de contraseña.
2. Depurar de `planteles_configuracion` cualquier registro de la sede ITNN (`18DIT0005W`/`18DIT0002Z`), garantizando que aplique exclusivamente a planteles EMS.
3. Asegurar que `/login` opere con `100vh / 100vw`, `overflow: hidden`, imagen de fondo dinámica de la entidad `perfil_institucional_itnn` y proporciones visuales anti-colapso.
4. Dotar al panel de reactivos (`seccion_banco_reactivos.blade.php`) de un editor RichText completo con toolbar WYSIWYG, soporte para fórmulas LaTeX, selección de tipo de pregunta, ponderación y evidencia de imagen.
5. Garantizar en `ExamenCronometradoService` y `AsignadorExamenService` la exclusión estricta por plantel de autoría, coincidencia de subsistema y balanceo estratificado por asignatura con shuffle determinista de reactivos y opciones.
6. Restringir radicalmente el dashboard y sidebar del alumno: 0 accesos o menciones a administración de roles, visualización única de su portal escolar y evaluaciones.
7. Todas las suites de pruebas unitarias y de integración (`AccesoDatosSpOnlyTest`, `AlumnoTableroYPsicometricoTest`, `SalaExamenCronometradoTest` y nuevas pruebas sandbox) ejecutadas al 100% en verde.

---

## 4. Alcance
- `api/database/seeders/UsuariosDemoSandboxSeeder.php`
- `api/database/seeders/DatabaseSeeder.php`
- `api/app/Http/Controllers/RecuperacionContrasenaController.php`
- `api/app/Http/Controllers/BancoReactivosController.php`
- `api/app/Http/Controllers/PreferenciaUsuarioController.php`
- `api/app/Services/ExamenCronometradoService.php`
- `api/app/Services/AsignadorExamenService.php`
- `api/resources/views/auth/login_plataforma.blade.php`
- `api/resources/views/livewire/paginas/inicio.blade.php`
- `api/resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php`
- `api/resources/views/partials/dashboard-sidebar.blade.php`
- `api/resources/views/dashboard/modulos/seccion_dashboard_alumno.blade.php`
- `api/resources/views/dashboard/modulos/seccion_departamentos_itnn.blade.php`
- `api/tests/Feature/RefactorizacionIntegralSandboxCmsTest.php`

---

## 5. Fuera de Alcance
- Módulo InnovaTec (feria presencial, rúbricas de prototipos y jurados de innovación).
- Modificación de credenciales canónicas del ITNN (`admin_service@nortenayarit.tecnm.mx`, etc.).
- Modificación del esquema de base de datos histórico `retoiguana` (permanece como respaldo inmutable).

---

## 6. Reglas Aplicables
- **Regla 1**: Cero claves autoincrementales (`id BIGINT AUTO_INCREMENT`). Todas las PK son naturales y significativas (`curp`, `clave_plantel`, `folio_examen`, etc.).
- **Regla 2**: Cero ENUMs en base de datos.
- **Regla 3**: Cero JSON relacional principal (maestro-detalle normalizado).
- **Regla 4**: Dominio 100% en español.
- **Regla 5**: Cero contraseñas en texto plano.
- **Regla 6**: Persona e Identidad Central basada en `personas.curp` (18 caracteres).
- **Regla 8**: Exclusión estricta por plantel: ningún alumno puede recibir reactivos redactados por docentes de su mismo plantel.
- **Regla 9**: Segmentación estricta por subsistema y grado.
- **Regla 11**: Mandato Zero-Trust Data Layer (lecturas por `vw_*`, mutaciones por `sp_*`).
- **Regla 13**: Desacoplamiento Frontend y CSP sin `'unsafe-inline'`.
- **Regla 14**: Preparación y tipado estricto PHP 8.3+ / Laravel 13 (`declare(strict_types=1);`).

---

## 7. Entregables
1. **Seeder Demo Sandbox**: `UsuariosDemoSandboxSeeder.php` con 3 perfiles funcionales listos con password `P@55word&2027`.
2. **Controlador de Seguridad Blindado**: `RecuperacionContrasenaController.php` con intercepción y rechazo explícito a cuentas demo.
3. **Script/Migración de Saneamiento DDL**: Saneamiento de `planteles_configuracion` excluyendo registros ITNN y normalización de reactivos corruptos.
4. **Vistas Renovadas**:
   - `login_plataforma.blade.php`: Viewport lock `100vh / 100vw`, fondo dinámico institucional y branding armonizado.
   - `inicio.blade.php`: Enlace de navegación "Notas", datos reales de convocatoria y contraste WCAG AAA en Hero.
   - `seccion_banco_reactivos.blade.php`: Toolbar WYSIWYG RichText, tipos de reactivo, ponderación y soporte de justificación con imagen.
   - `dashboard-sidebar.blade.php`: Erradicación definitiva de opciones de administración para alumnos sustentantes y botón de colapso esférico.
5. **Servicio de Examen y Dispersión Estratificada**: `ExamenCronometradoService.php` con muestreo estratificado aleatorio y exclusión validada.
6. **Suite de Pruebas Automatizadas**: `RefactorizacionIntegralSandboxCmsTest.php` verificando todos los requerimientos y el DoD.

---

## 8. Implementación

### Paso 1: Perfiles Demo Sandbox y Bloqueo de Contraseñas
- Crear `api/database/seeders/UsuariosDemoSandboxSeeder.php` implementando el sembrado de:
  - Alumno: `demo.alumno@retoiguana.mx` / `DEMO010101HNNSAL01`
  - Director EMS: `demo.director@retoiguana.mx` / `DEMO010101HNNSDR02`
  - Coordinador EMS: `demo.coordinador@retoiguana.mx` / `DEMO010101HNNSCO03`
  - Password Bcrypt: `P@55word&2027`
- En `RecuperacionContrasenaController.php`, agregar validación `esUsuarioDemo()` bloqueando la solicitud con HTTP 403 / error en sesión.

### Paso 2: Saneamiento de `planteles_configuracion` y Reactivos
- Depurar de `planteles_configuracion` cualquier registro con clave `18DIT0005W` o `18DIT0002Z`.
- Depurar reactivos corruptos o sin opciones de respuesta en `reactivos`.

### Paso 3: Login Home Dinámico y Landing Home
- Parametrizar en `login_plataforma.blade.php` la imagen de fachada desde `perfil_institucional_itnn` con fallback a `img/building_itnn.png`.
- Asegurar contenedor `100vh / 100vw; overflow: hidden;` con proporciones exactas.
- En `inicio.blade.php`, asegurar enlace de "Notas", actualización de datos de la convocatoria y contraste de Hero.

### Paso 4: CMS Editor RichText en Banco de Reactivos
- En `seccion_banco_reactivos.blade.php`, dotar al modal de edición de una barra WYSIWYG completa con botones de negrita, cursiva, listas, tablas, fórmulas LaTeX `$...$` e inserción de imagen descriptiva.
- Añadir controles para `codigo_tipo_pregunta` (`cat_tipos_pregunta`), ponderación/puntos y toggle `requiere_evidencia_imagen`.
- Actualizar `BancoReactivosController.php` para almacenar y retornar dichos atributos.

### Paso 5: Algoritmo de Generación y Dispersión Estratificada
- En `ExamenCronometradoService.php` y `AsignadorExamenService.php`, verificar que la selección de reactivos filtre estrictamente:
  - `clave_plantel_autor != alumno.clave_plantel`
  - Coincidencia de `codigo_subsistema` y `semestre`
  - Muestreo balanceado por asignaturas con shuffle dinámico de preguntas y opciones.

### Paso 6: Blindaje del Sidebar y Tablero del Alumno
- En `dashboard-sidebar.blade.php`, asegurar que cuando el rol sea `ALUM` se excluya completamente `ADMINISTRACIÓN DEL SISTEMA` y cualquier menú administrativo.
- Mantener la forma circular perfecta del botón `#sidebarCenterToggle` (`32x32px`).

---

## 9. Pruebas
1. Ejecutar seeder `UsuariosDemoSandboxSeeder`.
2. Probar autenticación de los 3 usuarios demo con `P@55word&2027`.
3. Probar solicitud de recuperación de contraseña para `demo.alumno@retoiguana.mx` verificando bloqueo.
4. Verificar que `planteles_configuracion` no contenga `18DIT0005W` ni `18DIT0002Z`.
5. Ejecutar la suite de pruebas unitarias y de regresión:
   - `AccesoDatosSpOnlyTest`
   - `RefactorizacionIntegralSandboxCmsTest`
   - `AlumnoTableroYPsicometricoTest`
   - `SalaExamenCronometradoTest`

---

## 10. Riesgos
| Riesgo | Impacto | Mitigación |
|---|---|---|
| Colisión de CURPs o identificadores de usuarios demo | Medio | Uso de prefijo reservado `DEMO010101` unívoco. |
| Regresión en el test de deuda `AccesoDatosSpOnlyTest` | Alto | Mantener lecturas por vistas `vw_*` y escrituras por `sp_*` sin llamadas directas a tablas base en `app/`. |
| Desconfiguración del layout en pantallas pequeñas | Medio | Contenedores adaptativos con scroll interno en modales y viewports controlados. |

---

## 11. Siguiente paso
Ejecutar la implementación paso a paso, compilar los estilos institucionales con `php artisan retoiguana:publicar-tema`, validar con la suite de pruebas automatizadas y registrar en `planes/bitacora.md`.
