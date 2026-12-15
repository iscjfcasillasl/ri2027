# Plan de Acción - Versión 15: MFA por Correo Electrónico Institucional, Retiro de Lista Canónica en Login, Pre-Registro con Búsqueda de Localidad/CP, Cascada de Escuelas y Multi-Ejes

## 1. Contexto
El usuario establece los siguientes ajustes operativos de seguridad, usabilidad y flujo de pre-registro:
1. **MFA por Correo Institucional**: El código MFA de verificación debe enviarse al correo electrónico registrado del usuario y validarse.
2. **Diferenciación de Métodos de Acceso**:
   - Si el usuario inicia sesión con credenciales de Google Workspace, se despacha obligatoriamente el código de verificación MFA al correo registrado para su comprobación.
   - Si el usuario ingresa por contraseña, no hay necesidad de comprobación MFA (acceso directo autenticado por hash criptográfico).
   - Tras validarse el acceso, se redirige inmediatamente al panel correspondiente según el rol del usuario (`/admin`, `/director`, `/dashboard/examen`).
3. **Limpieza de la Pantalla de Acceso**: Retirar de la vista de login (`/login`) la lista de usuarios canónicos o accesos directos, ofreciendo una pantalla limpia y formal para producción.
4. **Pantalla de Registro (`/registro`) con Colores Claros y Retorno al Landing**:
   - Paleta clara institucional (blanco, gris pizarra, verde iguana, oro y azul marino).
   - Enlace y botón visible para regresar al portal de la convocatoria (`/`).
   - Preservación continua de la imagen institucional formal en todo momento.
5. **Sección de Domicilio del Estudiante**:
   - Búsqueda predictiva tipo lista ya sea por nombre de localidad/asentamiento o por los 5 dígitos del código postal en la vista correspondiente (`vista_consulta_codigo_postal`).
   - Al seleccionar una opción de la lista, se visualiza el código postal seguido por la localidad (nombre), municipio y estado.
   - En base de datos se guarda el código de la localidad (`id_asentamiento`) y el código postal (`codigo_postal`) para rehidratación fidedigna de datos.
   - Posteriormente se capturan calle y número exterior (y opcional número interior).
6. **Selección de la Escuela Perteneciente**:
   - Filtrado en cascada: Estado del plantel -> Municipio del plantel -> Escuela / Plantel donde se encuentra inscrito.
   - No se registra promedio general.
   - Según la escuela seleccionada, el aspirante puede elegir uno o más ejes de conocimiento en los cuales participará (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`), almacenados en la tabla normalizada `inscripciones_ejes`.

---

## 2. Objetivos
1. Crear la Migración 18 para añadir `calle`, `numero_exterior`, `numero_interior` a `personas`, y `codigo_mfa_correo`, `fecha_expiracion_mfa_correo` a `cuentas_acceso`.
2. Crear el Mailable `NotificacionCodigoMfaMailable` con cola asíncrona (`ShouldQueue`) y vista Blade institucional para el envío del código numérico de 6 dígitos.
3. Actualizar `LoginWebController` y `login_plataforma.blade.php`:
   - Login por contraseña: validación directa sin MFA y redirección inmediata por rol.
   - Login con Google: generación y despacho asíncrono de código MFA al correo registrado, y verificación del código de 6 dígitos en `/auth/google/verificar`.
   - Retiro de drawer y botones de usuarios canónicos.
4. Enriquecer `CatalogoPostalService` con `buscarAsentamientosPorTermino`, `obtenerEstadosPlanteles`, `obtenerMunicipiosPlanteles` y `obtenerPlantelesPorMunicipio`.
5. Refactorizar el componente reactivo Livewire `RegistroAspirante` y su vista `registro-aspirante.blade.php`:
   - Domicilio con búsqueda tipo lista por localidad o CP y captura de calle y número.
   - Cascada de escuelas (Estado -> Municipio -> Plantel).
   - Omisión del promedio general.
   - Selección múltiple de ejes de conocimiento.
   - Paleta clara con logotipos institucionales y botón de retorno al landing home.
6. Actualizar layout `app.blade.php` en paleta clara.
7. Ejecutar y validar la suite de pruebas al 100%.

---

## 3. Metas y Criterios de Aceptación
- Login con contraseña autentica directamente y redirige al panel sin solicitar MFA.
- Login con Google envía código MFA al correo registrado y no permite el acceso hasta validar dicho código de 6 dígitos.
- En `/login` no se visualiza ninguna lista de usuarios canónicos.
- En `/registro` se cuenta con colores claros, identidad formal del Reto Iguana 2027 y enlace para volver al landing home.
- El estudiante busca su localidad o CP en una lista interactiva, y al elegirla se muestran y persisten los datos requeridos junto con su calle y número.
- La escuela se selecciona en cascada (Estado -> Municipio -> Escuela).
- No se solicita ni almacena el promedio.
- El estudiante puede seleccionar uno o más ejes de conocimiento.
- 100% de las pruebas automatizadas pasando en verde.

---

## 4. Cronograma y Estado de Ejecución
1. [x] **Migración 18**: `2026_01_01_000018_agregar_calle_numeros_y_mfa_correo.php` ejecutada.
2. [x] **Modelos Actualizados**: `Persona.php` y `User.php` con nuevos fillables y casts.
3. [x] **Mailable de Código MFA**: `NotificacionCodigoMfaMailable.php` implementando `ShouldQueue` y plantilla Blade institucional.
4. [x] **Controlador de Autenticación**: `LoginWebController.php` actualizado con login por contraseña directo, flujo de MFA por correo para Google y verificación en `/auth/google/verificar`.
5. [x] **Vista de Acceso Limpia**: `login_plataforma.blade.php` renovada sin lista de canónicos, con botón Google y formulario de validación MFA por correo.
6. [x] **Servicio Postal & Cascada**: `CatalogoPostalService.php` con búsqueda libre por localidad/CP y catálogo de estados, municipios y escuelas.
7. [x] **Componente Livewire y Vista de Registro**: `RegistroAspirante.php` y `registro-aspirante.blade.php` implementando búsqueda de localidad/CP en lista, guardado de calle/número, cascada de escuelas, omisión de promedio, selección multi-eje e imagen institucional formal clara.
8. [x] **Layout Claro**: `resources/views/components/layouts/app.blade.php` actualizado a paleta clara con cabecera oficial y enlaces.
9. [x] **Pruebas Automatizadas**: 7 pruebas en `MfaCorreoGoogleYRegistroAspiranteTest.php`, 6 en `RegistroAspiranteAutocompletadoTest.php` y 9 en `LoginWebPerfilesCanonicosYExportacionTest.php`.

---

## 5. Definition of Done (DoD)
- [x] No usa claves autoincrementales.
- [x] No usa `ENUM`.
- [x] Usa entidades y atributos en español.
- [x] Usa catálogos normalizados para estados y tipos.
- [x] No usa JSON como relación estructural principal.
- [x] Respeta `CURP` como identidad principal.
- [x] Conserva histórico de cambios de afiliación.
- [x] Implementa exclusión por plantel y segmentación por subsistema.
- [x] Cuenta con pruebas automatizadas asociadas.
- [x] No expone datos sensibles ni contraseñas.
- [x] No introduce módulos de InnovaTec.
- [x] Cuenta con plan de acción versionado y registro en bitácora.
