# Plan de Acción - PLA-054
# Protección de Rutas del Dashboard y Autorización del Super Admin

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-054`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `seguridad` / `backend-laravel` / `qa-tester`
- **Estado**: Completado

---

## 1. Contexto

Estando con el perfil de Super Admin, el botón **Agregar al evento** respondía «No autorizado para inscribir planteles». La pantalla mostraba además «Usuario / Perfil Institucional», señal de que la sesión no tenía un usuario autenticado real: las rutas `/dashboard/admin`, `/dashboard/modulo/{modulo}` y los endpoints de Planteles no estaban protegidos por el middleware `auth`.

## 2. Objetivo

Exigir autenticación en las páginas y endpoints del dashboard para que el Super Admin autenticado opere con todos sus privilegios y un visitante sin sesión no pueda ver ni modificar datos.

## 3. Metas

1. Proteger `/dashboard/admin`, evaluador, examen y carga modular con `auth`.
2. Proteger endpoints de Planteles EMS y preferencias de usuario.
3. Mantener el acceso del rol `ADM`/Super Admin y del personal autorizado.
4. Actualizar las pruebas que consultaban esos endpoints como invitados.
5. Verificar sesión y contraseña del Super Admin.

## 4. Alcance

`routes/web.php`, pruebas de Planteles/Sidebar, verificación de cuenta del Super Admin.

## 5. Fuera de alcance

Rediseño del login, cambios a MFA/Google y permisos por módulo del dashboard.

## 6. Reglas aplicables

Mínimo privilegio, autenticación obligatoria, CURP como identidad, sin exponer credenciales y sin romper el acceso del Super Admin.

## 7. Entregables

- Rutas del dashboard y de Planteles EMS con `Authenticate`.
- Pruebas actualizadas con `actingAs` donde corresponde.
- Cuenta del Super Admin verificada (`ADM`, activa, contraseña vigente).
- Bitácora y este plan.

## 8. Implementación

- Se añadió `->middleware('auth')` a:
  - `GET /dashboard/admin`, `/dashboard/evaluador`, `/dashboard/examen`.
  - `GET /dashboard/modulo/{modulo}` y preferencias de usuario.
  - Todos los endpoints `GET/POST /dashboard/planteles-ems/*`.
- Las pruebas de endpoints de Planteles y la carga asíncrona de módulos ahora autentican con el usuario `ADM`; las pruebas de recuperación/pre-registro permanecen como invitados.
- Se confirmó que la cuenta `admin_service@nortenayarit.tecnm.mx` existe, está activa, tiene rol `ADM` (Super Admin) y su contraseña actual es válida.
- El síntoma «Usuario / Perfil Institucional» correspondía al fallback de una sesión sin usuario autenticado; al proteger las rutas, el sistema redirige al login en lugar de permitir acciones anónimas.

## 9. Pruebas

- `route:list -v` confirma `Illuminate\Auth\Middleware\Authenticate` en dashboard y Planteles.
- Pruebas actualizadas: `PlantelesEmsAgregarParticipanteTest` (setUp autenticado), endpoints de `PlantelesEmsYValidacionesSeguridadTest` y carga modular de `SidebarColapsableModoOscuroYAvatarTest`.
- **Suite completa: 290 passed / 0 failed / 0 skipped (3,056 aserciones).**
- Contraseña del Super Admin verificada con `Hash::check` = true; rol `ADM`, activo.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Sesión expirada durante una acción | Las rutas ahora redirigen al login en lugar de ejecutar como anónimo. |
| Pruebas que esperaban acceso invitado al dashboard | Se actualizaron para autenticarse. |
| Roles distintos de ADM | La autorización del controlador mantiene su lista de roles institucionales. |

## 11. Siguiente paso

1. Cerrar sesión y volver a entrar con la cuenta Super Admin para refrescar la sesión.
2. Reintentar **Agregar al evento**.
3. Revisar que el resto de endpoints del dashboard tengan el mismo middleware.
