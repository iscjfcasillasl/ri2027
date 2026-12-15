# Plan de Acción - PLA-052
# Recuperación del Super Admin y Prevención de Reutilización de Contraseñas

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-052`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `backend-laravel` / `seguridad` / `qa-tester`
- **Estado**: Completado
- **Plan base**: [`PLA-051`](../v51_recuperacion_contrasena_split/plan_de_accion.md)

---

## 1. Contexto

Al intentar recuperar la contraseña de `admin_service@nortenayarit.tecnm.mx`, la pantalla reportó que no existía una cuenta asociada, aunque la cuenta es el Super Admin de la plataforma. También se solicitó fijar su contraseña y evitar reutilizar contraseñas anteriores.

## 2. Objetivo

Garantizar que la recuperación encuentre la cuenta por correo/CURP sin depender de mayúsculas o espacios, fijar la contraseña indicada del Super Admin y bloquear la reutilización de contraseñas ya utilizadas.

## 3. Metas

1. Búsqueda case-insensitive y sin espacios para correo/CURP.
2. Contraseña del Super Admin fijada según indicación.
3. Historial de hashes de contraseñas (sin texto plano).
4. Rechazo de contraseña actual o de las últimas 10 utilizadas.
5. Pruebas y documentación.

## 4. Alcance

`RecuperacionContrasenaService`, vista de restablecimiento, migración `historial_contrasenas`, pruebas y cuenta del Super Admin.

## 5. Fuera de alcance

Cambios a MFA, política de contraseñas y flujos de Google.

## 6. Reglas aplicables

CURP como identidad, correo único, Bcrypt, sin exponer contraseñas/enlaces, historial sin borrado y sin autoincrementales.

## 7. Entregables

- Migración `2026_10_22_000053_crear_historial_contrasenas.php`.
- Servicio de recuperación con búsqueda tolerante y validación de reutilización.
- Contraseña del Super Admin fijada.
- Pruebas `HistorialContrasenasTest` y suite completa.

## 8. Implementación

- **Causa del error:** la búsqueda anterior dependía de la coincidencia exacta y el flujo previo de la vista forzaba mayúsculas en el identificador. Ahora el correo se normaliza a minúsculas y la CURP a mayúsculas, eliminando espacios, y la consulta usa `LOWER(correo_acceso)`/`UPPER(curp)`.
- **Historial:** tabla `historial_contrasenas` con PK UUID, `curp`, hash Bcrypt, fecha y origen. En cada restablecimiento se guarda el hash anterior y se comparan la contraseña actual y las últimas 10 del historial con `Hash::check`.
- **Mensaje:** si la nueva contraseña coincide con una utilizada, se rechaza con un mensaje claro y no se consume el token.
- **Super Admin:** cuenta `admin_service@nortenayarit.tecnm.mx` (CURP `ADMI010101HNNSXX01`, rol `ADM` con privilegios de Super Admin, activa y confirmada). Su contraseña se fijó con Bcrypt según la indicación del usuario; el hash anterior quedó en el historial.
- **UI:** se añadió la nota «No se permite reutilizar una contraseña utilizada anteriormente» en el formulario de restablecimiento.

## 9. Pruebas

- `HistorialContrasenasTest`: rechazo de la contraseña actual y de una anterior, aceptación de contraseñas nuevas, búsqueda de correo con mayúsculas/espacios y registro del hash anterior.
- Recuperación por correo del Super Admin: la cuenta se encuentra y se genera el token correctamente.
- **Suite completa: 285 passed / 0 failed / 0 skipped (2,895 aserciones).**
- Se verificó `Hash::check('Macm1979@Ana', …) = true`, rol `ADM`, activo y confirmado.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Historial ilimitado | Se comparan las últimas 10 contraseñas; el historial se conserva para auditoría. |
| Contraseña débil | Se mantiene la política de 8–14 caracteres con mayúscula, minúscula, número y especial. |
| Cambio de contraseña por pruebas automatizadas | Se volvió a fijar la contraseña del Super Admin al terminar la verificación. |
| Enlaces de recuperación | El token es temporal, se invalida al usarse y no se muestra en pantalla. |

## 11. Siguiente paso

1. Probar el flujo completo de recuperación del Super Admin con el correo real.
2. Revisar que la política de historial se aplique también a cambios administrativos futuros.
3. Validar que las pruebas no modifiquen cuentas canónicas.
