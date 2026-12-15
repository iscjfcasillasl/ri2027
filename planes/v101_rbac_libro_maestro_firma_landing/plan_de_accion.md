# Plan de Acción PLA-101: Arquitectura RBAC/ABAC Jerárquico M:N, Exclusividad Super-Admin, Matrícula Inmutable de Alumnos, Foliación Libro Maestro 2027 (25 por Hoja), Firma Digital Institucional y Rediseño Landing & Login Home

**Fecha:** 2026-11-05  
**Autor:** Antigravity (Director Técnico / Agente Orquestador)  
**Versión:** 1.0.0  
**Estado:** Completado  

---

## 1. Contexto
A partir de la auditoría de control de accesos, el error HTTP 500 detectado en la gestión de perfiles/usuarios, y los requerimientos de identidad visual y foliación oficial de documentos para la Olimpiada del Conocimiento Reto Iguana 2027 del ITNN:
1. **Control de Accesos (RBAC/ABAC Jerárquico):** Se requería formalizar la tríada *Permiso* (atómico) -> *Rol* (conjunto de permisos) -> *Perfil de Usuario* (conjunto de roles), permitiendo la asignación y revocación flexible M:N a los usuarios del sistema.
2. **Exclusividad Super-Admin:** Los módulos de administración de "Roles y Permisos" (`tipos-usuario`) y "Usuarios y Accesos" (`usuarios`) debían ocultarse de la interfaz para todos los roles ordinarios (incluyendo Directores EMS y Alumnos), reservando su visibilidad y ejecución exclusivamente para `super-admin`, retornando HTTP 403 ante cualquier intento de acceso forzado.
3. **Resolución de Error 500:** Subsanar el error HTTP 500 en `modulo=usuarios` y `modulo=tipos-usuario` generado por inconsistencia en propiedades de asignación de roles.
4. **Regla de Inmutabilidad de Matrícula para Alumnos:** El estudiante puede actualizar su domicilio y teléfono, pero tiene estrictamente prohibido alterar su número de control o matrícula escolar (`numero_control_ems`), retornando HTTP 422 ante modificaciones no autorizadas.
5. **Libro Maestro de Documentos (Libro 2027):** Automatizar el registro de documentos y diplomas oficiales bajo la regla estricta de paginación unitaria de exactamente 25 registros por hoja (al registro 26 pasa a Hoja 2, Registro 1), con cálculo criptográfico de sello SHA-256.
6. **Buscador Público y Consulta de Folio:** Crear endpoint público `/api/public/certificados/consultar` y sección reactiva en el Landing Home para validar en tiempo real el Folio Digital y recuperar Libro, Hoja, Registro, Sello SHA-256 y descarga en formato PDF tamaño carta con QR y logotipo del ITNN centrado.
7. **Firma Autógrafa Digital y Fondo Hero:** Extender `perfil_institucional_itnn` con `firma_director` (PNG transparente/vectorizado) y `fondo_hero_url`, integrando su carga en el panel institucional y su visualización en el diploma/reconocimiento oficial.
8. **Rediseño Visual (Landing & Login):** Renovar el Login Home (`/login`) con color Azul Institucional `#1B396A` predominante y logotipos con hipervínculos interactivos; y en Landing Home (`/`) mejorar la visibilidad del Hero y sustituir la barra pesada por un menú de navegación limpio y premium.

---

## 2. Objetivos
1. Desplegar el esquema relacional DDL 5NF de perfiles (`cat_perfiles`, `perfil_roles`, `usuario_perfiles`), Stored Procedures (`sp_rbac_*`) y vistas SQL (`vw_rbac_*`).
2. Blindar el acceso a los módulos administrativos del sistema contra cualquier rol no autorizado (HTTP 403).
3. Resolver la causa raíz del error HTTP 500 en la vista de asignación de usuarios y roles.
4. Aplicar la restricción de seguridad institucional para impedir la modificación de matrícula escolar por parte de los alumnos (HTTP 422).
5. Desplegar en base de datos la foliación matemática automática de 25 registros por hoja para el Libro 2027 mediante `sp_registrar_documento_libro_maestro`.
6. Habilitar la consulta pública en tiempo real de reconocimientos por Folio Digital en el Landing Home con tarjeta de autenticidad y código QR con logotipo oficial del ITNN.
7. Implementar la gestión de la Firma Autógrafa Digital del Director y Fondo Hero en el Perfil Institucional ITNN.
8. Certificar el 100% de cumplimiento con pruebas automatizadas (`RbacJerarquicoLibroMaestroYFirmaTest` y `AccesoDatosSpOnlyTest` con 0 deuda técnica).

---

## 3. Metas y Criterios de Aceptación (DoD)
- [x] Esquema relacional RBAC Jerárquico con 6 perfiles canónicos y asignación M:N por Stored Procedures.
- [x] Acceso exclusivo de `super-admin` a la administración de usuarios y roles (HTTP 403 para alumnos y directores EMS).
- [x] Corrección definitiva del Error 500 en `modulo=usuarios` / `modulo=tipos-usuario`.
- [x] Alumnos imposibilitados de modificar su `numero_control_ems` en su portal.
- [x] Libro Maestro folia automáticamente 25 registros por hoja (al 26 salta a Hoja 2 Reg 1).
- [x] Buscador público de reconocimientos integrado en Landing Home y API de consulta.
- [x] Carga y persistencia de Firma Autógrafa Digital del Director y Fondo Hero en Perfil Institucional ITNN con simulador en vivo.
- [x] Login con Azul Institucional `#1B396A`, logos oficiales con redirección interactiva y Landing con navbar refinado.
- [x] Botón de alta de docente habilitado en el estado vacío del panel del Director EMS.
- [x] Suite de pruebas automatizadas en verde (`RbacJerarquicoLibroMaestroYFirmaTest`, 5 tests, 30 aserciones).
- [x] Suite de gobernanza de datos `AccesoDatosSpOnlyTest` en verde (0 accesos directos fuera de baseline).

---

## 4. Entregables Técnicos
1. **DDL y Capa de Datos:**
   - Tablas: `cat_perfiles`, `perfil_roles`, `usuario_perfiles`, `cat_categorias_documento`.
   - Modificaciones de tabla: columnas de libro maestro en `documentos_expedidos`, `fondo_hero_url` en `perfil_institucional_itnn`.
   - Vistas: `vw_cat_perfiles`, `vw_perfil_roles`, `vw_usuario_perfiles`, `vw_libro_maestro_documentos`, `vw_alumnos_perfil` (con `numero_control_ems`).
   - Stored Procedures: `sp_rbac_crear_perfil`, `sp_rbac_asignar_rol_a_perfil`, `sp_rbac_asignar_perfil_usuario`, `sp_rbac_revocar_perfil_usuario`, `sp_registrar_documento_libro_maestro`, `sp_actualizar_fondo_hero`, `sp_actualizar_firma_director`.
2. **Servicios y Controladores Backend:**
   - `RbacAutorizacionService`: métodos para listar, crear perfiles y gestionar asignación M:N.
   - `RbacGestionController`: endpoints de gestión de perfiles de usuario.
   - `PreferenciaUsuarioController`: control estricto de visibilidad por rol (403), protección de matrícula escolar (422) y resolución de Error 500.
   - `PsicometricoEstudianteController`: método `consultarFolioLibroMaestro` con respuesta enriquecida de autenticidad.
   - `PerfilInstitucionalService` y `PerfilInstitucionalController`: soporte de carga segura de firma y fondo hero.
3. **Frontend y Vistas Blade:**
   - `login_plataforma.blade.php`: Azul Institucional `#1B396A`, logotipos interactivos hacia portal ITNN y Home Reto Iguana.
   - `app.blade.php`: Rediseño del menú superior de navegación con tipografía moderna y microinteracciones limpias.
   - `inicio.blade.php` & `Inicio.php`: Buscador reactivo de reconocimientos en el Libro Maestro 2027 y fondo hero dinámico de mayor contraste.
   - `formulario.blade.php`: Carga y previsualización de Firma Autógrafa Digital y Fondo Hero, y simulador de diploma oficial.
   - `seccion_docentes_plantel.blade.php`: Botón directo en estado vacío y modal multipaso de registro.
4. **Pruebas Automatizadas:**
   - `tests/Feature/RbacJerarquicoLibroMaestroYFirmaTest.php` (5 tests, 30 aserciones, 100% pasando).
   - `tests/Feature/AccesoDatosSpOnlyTest.php` (2 tests, 8 aserciones, 100% pasando).
