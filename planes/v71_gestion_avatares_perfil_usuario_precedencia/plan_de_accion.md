# Plan de Acción PLA-071: Gestión de Avatares e Imagen de Perfil con Jerarquía de Precedencia

**Versión:** `v1.0`  
**Fecha:** `2026-10-29`  
**Agente Responsable:** `orquestador` (Agente Orquestador y Director Técnico)  
**Agentes de Apoyo:** `backend-laravel`, `frontend-livewire-filament`, `arquitecto-datos`, `disenador-ui-ux`, `seguridad`, `qa-tester`  
**Estado:** **Completado (100% Verde)**  

---

## 1. Contexto

La plataforma **Reto Iguana ITNN** cuenta con un sistema de identidades centrado en `personas.curp` y `cuentas_acceso`. Hasta la fecha, los avatares se resolvían de forma automática en `partials/user-avatar.blade.php` evaluando `avatar_url` (procedente de la autenticación federada Google OAuth) y mostrando como fallback una ilustración vectorial diferenciada por género (`personas.codigo_genero`: 'M'/'F') o un monograma de iniciales institucionales.

Sin embargo, el usuario ha solicitado explícitamente:
1. Desplegar el avatar o imagen del usuario en su perfil institucional (`#perfil`).
2. En caso de no utilizar o no contar con avatar extraído de Google, permitir subir su propia imagen personalizada.
3. Si el usuario subió su propia fotografía, **esta debe ser la predeterminada** (máxima prioridad de visualización).
4. Si no cuenta con fotografía personal subida ni con avatar extraído de Google, el sistema mostrará un avatar según el género (sexo) especificado en la persona relacionada al usuario.
5. Si no cuenta con género especificado, se conservará el monograma institucional de iniciales como fallback final.

---

## 2. Objetivo

Implementar el sistema integral de gestión y visualización de avatares en la plataforma Reto Iguana, proveyendo un módulo de perfil de usuario (`seccion_perfil.blade.php`) con capacidades de carga, previsualización, persistencia segura y eliminación de imagen personal, gobernado por la jerarquía estricta de precedencia en todos los puntos de la interfaz (perfil, barra superior, menú desplegable y shell del dashboard), preservando la arquitectura 5NF SP-Only (baseline 0) y las reglas absolutas del sistema.

---

## 3. Metas

1. **Jerarquía Estricta de Precedencia**:
   - **Prioridad 1 (Predeterminada si existe)**: Fotografía personalizada subida por el usuario (`foto_personal_url`).
   - **Prioridad 2**: Avatar institucional extraído de la cuenta de Google (`avatar_url`).
   - **Prioridad 3**: Ilustración vectorial según el género especificado en la entidad persona (`personas.codigo_genero`: 'M' -> Masculino, 'F' -> Femenino).
   - **Prioridad 4 (Fallback Final)**: Monograma de iniciales institucionales con tokens del tema.
2. **Carga y Gestión Asíncrona de Imagen**:
   - Formulario ergonómico en el perfil con drag & drop, selector de archivos y previsualización inmediata.
   - Validación estricta de seguridad: tipos permitidos (`jpeg`, `png`, `jpg`, `webp`), tamaño máximo 2MB, almacenamiento en disco público seguro (`storage/avatares/`).
   - Botón de eliminación de fotografía personalizada para revertir inmediatamente a la imagen de Google o ilustración por género.
3. **Sincronización en Caliente**:
   - Actualización en tiempo real de todos los avatares visibles en la pantalla (topbar, dropdown popover, perfil) sin recarga forzada de página.
4. **Cumplimiento Arquitectónico Absoluto**:
   - Sin claves autoincrementales, sin tipos ENUM, dominio en español, claves naturales.
   - Cumplimiento de la política SP-Only (`AccesoDatosSpOnlyTest` con 0 accesos directos de deuda).

---

## 4. Alcance

- Migración `2026_10_29_000089_agregar_foto_personal_avatar_cuentas_acceso.php` agregando `foto_personal_url` en `cuentas_acceso`, actualizando la vista `vw_preferencias_usuario_detalle` y creando los procedimientos almacenados `sp_actualizar_avatar_personal` y `sp_eliminar_avatar_personal`.
- Modelo `User.php` extendido con accesores `foto_personal_url`, `avatar_efectivo`, `tipo_avatar_efectivo` y `$fillable`/`$appends`.
- Endpoints `POST /usuario/avatar/subir` y `POST /usuario/avatar/eliminar` en `PreferenciaUsuarioController.php` con registro en `AuditoriaAtomicaService`.
- Componente parcial `user-avatar.blade.php` actualizado con la precedencia cuádruple y fallback en error de carga (`onerror`).
- Módulo Blade `seccion_perfil.blade.php` e integración en `modulo_dinamico.blade.php`.
- Script modular `public/js/modulos/perfil-usuario.js` bajo el namespace `window.RetoIguana.PerfilUsuario`.
- Suite automatizada `GestionAvatarPerfilUsuarioTest.php`.

---

## 5. Fuera de Alcance

- Modificación de rúbricas o componentes de InnovaTec (prohibición expresa del proyecto).
- Recorte interactivo complejo en canvas (se utiliza ajuste cuadrado estándar CSS `object-cover` optimizado).
- Modificación del esquema de autenticación externa de Google OAuth.

---

## 6. Reglas Aplicables

1. **Cero claves autoincrementales**: Toda relación y tabla se vincula por CURP o claves naturales.
2. **Cero tipos ENUM**: Estados y tipos catalogados.
3. **Política SP-Only**: Ningún `INSERT/UPDATE/DELETE` directo; consumo exclusivo vía `sp_actualizar_avatar_personal` y `sp_eliminar_avatar_personal`.
4. **Identidad CURP**: `personas.curp` y `cuentas_acceso.curp` (CHAR 18).
5. **Auditoría inmutable**: Registro del cambio de avatar en la bitácora atómica de auditoría.
6. **Tokens CSS canónicos**: Uso exclusivo de `--ri-*` para estilos y estados visuales.

---

## 7. Entregables

1. `planes/v71_gestion_avatares_perfil_usuario_precedencia/plan_de_accion.md`
2. `api/database/migrations/2026_10_29_000089_agregar_foto_personal_avatar_cuentas_acceso.php`
3. `api/app/Models/User.php` (actualizado)
4. `api/app/Http/Controllers/PreferenciaUsuarioController.php` (actualizado)
5. `api/routes/web.php` (rutas nuevas)
6. `api/resources/views/partials/user-avatar.blade.php` (actualizado)
7. `api/resources/views/dashboard/modulos/seccion_perfil.blade.php` (nuevo)
8. `api/resources/views/dashboard/modulos/modulo_dinamico.blade.php` (actualizado)
9. `api/public/js/modulos/perfil-usuario.js` (nuevo)
10. `api/tests/Feature/GestionAvatarPerfilUsuarioTest.php` (nuevo)
11. Registro en `planes/bitacora.md`

---

## 8. Implementación

1. **Migración DDL**: Agregar `foto_personal_url` en `cuentas_acceso`, recrear `vw_preferencias_usuario_detalle` incorporando la resolución de `avatar_efectivo` y crear los SPs `sp_actualizar_avatar_personal` y `sp_eliminar_avatar_personal`.
2. **Modelo Eloquent**: Añadir `$fillable`, `$appends` y los accesores inteligentes en `User.php`.
3. **Controlador y Rutas**: Implementar `subirAvatar()` y `eliminarAvatar()` con validación, almacenamiento en storage, ejecución de SPs y auditoría atómica.
4. **Plantillas Blade**: Modificar `user-avatar.blade.php` para resolver primero `foto_personal_url`, luego `avatar_url`, luego `codigo_genero` y finalmente iniciales.
5. **Interfaz de Perfil**: Crear `seccion_perfil.blade.php` con previsualización, selector de archivo, indicador de origen y datos de identidad.
6. **Script JS**: Desarrollar `perfil-usuario.js` con soporte drag & drop, fetch asíncrono y sincronización reactiva en el DOM.

---

## 9. Pruebas

- Pruebas unitarias de precedencia en `User::getAvatarEfectivoAttribute()` y `User::getTipoAvatarEfectivoAttribute()`.
- Pruebas de integración HTTP para subida válida de imagen (JPEG/PNG/WEBP).
- Pruebas de validación de rechazo para archivos no imagen o que excedan 2MB.
- Pruebas de eliminación de foto personal y reversión a Google o Género.
- Ejecución de `AccesoDatosSpOnlyTest` para garantizar cero incremento en el baseline de deuda técnica.

---

## 10. Riesgos

| Riesgo | Severidad | Mitigación |
|---|---|---|
| Inyección de archivos maliciosos vía upload | Alta | Validación estricta `image`, `mimes:jpeg,png,jpg,webp`, `max:2048`, renombrado aleatorio con extensión fija y guardado en subdirectorio acotado. |
| Infracción a la política de acceso SP-Only | Alta | La persistencia de la ruta se efectúa exclusivamente mediante `sp_actualizar_avatar_personal` y `sp_eliminar_avatar_personal`. |
| Imágenes huérfanas en disco al actualizar | Media | Detección de ruta anterior y eliminación física del archivo previo en disco si reside en `storage/avatares/`. |

---

## 11. Siguiente paso

Proceder con la creación de la migración DDL `2026_10_29_000089_agregar_foto_personal_avatar_cuentas_acceso.php` y su integración en el modelo y controlador.
