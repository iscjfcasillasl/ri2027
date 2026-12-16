# SPEC-020 — Publicaciones, Mensajería Simplificada y Catálogo Completo de 10 Notificaciones Directas

- **Fecha:** 2026-12-15 | **Tipo:** Mejora Funcional y BD (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `724088c`)
- **Origen:** Solicitud `#6` del usuario (simplificar publicaciones y cubrir todas las posibilidades de notificación directa a alumno/usuario/plantel).

## 1. Objetivo
- **Para quién:** Administradores editoriales, coordinadores, docentes y alumnos destinatarios.
- **Resultado esperado:** Entregar módulo de publicaciones con listado por defecto, editor avanzado multicanal (portal web + correo institucional) y catálogo completo de `10` tipos de eventos de notificación directa en BD (`cat_tipos_evento_outbox`).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `000173`, `NotificacionDirectaEventoService`, `PublicacionesComboController`, rutas `publicaciones_v34.php`.
- **Fuera de alcance:** Modificar correos transaccionales fuera del catálogo institucional o saltarse `sp_outbox_encolar`.
- **Candados aplicables:** Cero `ENUM`, contrato `CD-009` (`v1.7.0`), CSP-safe y RBAC estricto.

## 3. Pronto Cuando
- [x] **Criterio 1:** Catálogo `cat_tipos_evento_outbox` con 10 eventos directos cubiertos y encolados vía `sp_outbox_encolar`.
- [x] **Arquitectura de Datos (`11`):** Contrato `CD-009` registrado en `10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec020*Test`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_15_000173`; `cat_tipos_evento_outbox`, `vw_cat_tipos_evento_outbox`, `vw_notification_outbox`, `sp_outbox_encolar`, `sp_outbox_actualizar_estado` (`CD-009`).
- **Código:** `NotificacionDirectaEventoService`, `PublicacionesComboController`, `routes/publicaciones_v34.php`, `seccion_publicaciones_combo.blade.php`, `publicaciones-v34.js`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec020*Test` en verde; commit `724088c`.
- **Mapa:** Evolucionada posteriormente en `SPEC-027` y `SPEC-034`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
