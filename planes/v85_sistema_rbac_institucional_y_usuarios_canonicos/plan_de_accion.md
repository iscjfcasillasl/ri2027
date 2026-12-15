# Plan de Acción PLA-085: Sistema RBAC Institucional de 3 Niveles y Protección de Usuarios Canónicos ITNN

- **Versión**: v85 (`PLA-085`)
- **Fecha**: 2026-11-03
- **Estado**: En ejecución
- **Agentes involucrados**: `orquestador`, `arquitecto-datos`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`

---

## 1. Contexto y Diagnóstico (Fase 1)

Se realizó la auditoría técnica de la arquitectura de autenticación, autorización y sesiones existente en la Plataforma Reto Iguana ITNN:

1. **Modelo de Identidad y Autenticación**:
   - `App\Models\User` (`cuentas_acceso`, PK natural `curp` `CHAR(18)`).
   - Login unificado (`AdminController::procesarLogin`) con soporte MFA y guardias `web` (sesión) y `api` (JWT).
   - 22 cuentas existentes en `cuentas_acceso`, incluyendo las cuentas canónicas institucionales del ITNN:
     - `ADMI010101HNNSXX01` (`admin_service@nortenayarit.tecnm.mx`) — Rol `ADM` / `SUPER_ADMIN`
     - `VINC010101HNNVNC01` (`vinculacion@nortenayarit.tecnm.mx`) — Rol `DPTO_VINC`
     - `PLAN010101HNNPLN01` (`planeacion@nortenayarit.tecnm.mx`) — Rol `DPTO_PLAN`
     - `ACAD010101HNNACD01` (`academico@nortenayarit.tecnm.mx`) — Rol `DPTO_ACAD`
     - `DIRE010101HNNEEE01` (`director.cbta@nortenayarit.tecnm.mx`) — Rol `DIR_PLANT` / `DIR_EMS`
     - `DOCE800101MNNRXX01` (`carlos.evaluador@cecyten.edu.mx`) — Rol `DOC_EVAL`
     - `ALUM080808HNNPRT01` (`alumno.reto@nortenayarit.tecnm.mx`) — Rol `ALUM`
2. **Brechas Detectadas**:
   - Ausencia de tablas relacionales 5NF para permisos granulares (`cat_permisos`, `rol_permisos`), multi-rol por usuario (`usuario_roles`), ámbitos de datos (`cat_ambitos_acceso`), y asignaciones explícitas (`usuario_planteles`, `usuario_ejes`).
   - `ResultadosInstitucionalesController::simularPerfil` ejecutaba `Auth::guard('web')->login($targetUser)` cambiando la sesión real de usuario en lugar de operar un contexto aislado de simulación en modo solo lectura (`MODO SIMULACIÓN`).
   - Necesidad de blindar en base de datos y backend a los usuarios canónicos ITNN contra eliminación, degradación de privilegios o auto-escalamiento.

---

## 2. Arquitectura RBAC de 3 Niveles (Fases 2 a 9)

### 2.1 Nivel 1: Catálogo Oficial de 9 Roles (`cat_roles` y `usuario_roles`)
1. `SUPER_ADMIN` (compatible con `ADM`) — Ámbito `GLOBAL`, Jerarquía `100`
2. `DIR_ITNN` — Ámbito `INSTITUTION`, Jerarquía `90`
3. `SUB_ACAD` — Ámbito `INSTITUTION`, Jerarquía `85`
4. `DPTO_ACAD` — Ámbito `INSTITUTION`, Jerarquía `75`
5. `DPTO_PLAN` — Ámbito `AGGREGATE`, Jerarquía `70`
6. `DPTO_VINC` — Ámbito `INSTITUTION`, Jerarquía `70`
7. `DIR_EMS` (compatible con `DIR_PLANT`) — Ámbito `SCHOOL`, Jerarquía `60`
8. `DOC_EVAL` — Ámbito `AXIS` (con **Exclusión Estricta por Plantel**), Jerarquía `50`
9. `ALUM` — Ámbito `OWN`, Jerarquía `10`

### 2.2 Nivel 2: Permisos Granulares (`cat_permisos` y `rol_permisos`)
- `alumnos.view`, `alumnos.view_own`, `alumnos.view_school`, `alumnos.export`
- `docentes.view`, `evaluadores.view`, `evaluadores.validate`
- `resultados.view`, `resultados.evaluate`, `resultados.approve`
- `reactivos.view`, `reactivos.review`, `reactivos.criticos`
- `convocatorias.manage`, `planteles.view`, `planteles.manage`
- `usuarios.manage`, `roles.manage`, `auditoria.view`
- `diplomas.issue`, `dictamenes.publish`, `dictamenes.approve`
- `iq_riasec.view`, `metricas.view`

### 2.3 Nivel 3: Ámbitos de Acceso (`cat_ambitos_acceso` y Scopes en Backend)
- `GLOBAL`, `INSTITUTION`, `SCHOOL`, `AXIS`, `OWN`, `AGGREGATE`.
- Prevención anti-IDOR: el servidor resuelve `clave_plantel`, `codigo_eje` y `curp` desde la sesión/contexto autenticado, ignorando parámetros manipulados por el cliente.

---

## 3. Reglas Técnicas y Cumplimiento 5NF / SP-Only

- Cero `AUTO_INCREMENT`, cero `ENUM`, cero JSON relacional, 100% español.
- Todas las lecturas desde `app/` se realizan exclusivamente mediante vistas `vw_rbac_*` y todas las escrituras mediante procedimientos almacenados `sp_rbac_*`, manteniendo el baseline de `AccesoDatosSpOnlyTest` en `0`.
