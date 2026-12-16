# SPEC-018 — Unificación Relacional de Medios de Contacto (`plantel_itnn -> plantel_medios_contacto <- cat_tipos_contacto`), DataGrid Único y Validación Dinámica

- **Fecha:** 2026-12-15 | **Tipo:** Cambio Arquitectónico / Normalización (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `724088c`)
- **Origen:** Incidencia `#2` del usuario (unificar entidades dispersas de teléfonos, correos y redes sociales sin perder información).

## 1. Objetivo
- **Para quién:** Administradores de Perfil Institucional y consumidores públicos/documentales de medios de contacto del ITNN.
- **Resultado esperado:** Unificar teléfonos, correos, web y redes sociales en la relación `plantel_itnn -> plantel_medios_contacto <- cat_tipos_contacto`, mostrada en un solo DataGrid con Heroicons por tipo y validación dinámica por formato (`email`, URL red social, teléfono).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración incremental reversible en MariaDB/MySQL, SPs CQRS (`sp_plantel_medio_contacto_*`), Heroicons v2.0.0.
- **Fuera de alcance:** Pérdida de registros existentes de `perfil_telefonos_contacto` o `perfil_redes_sociales`.
- **Candados aplicables:** PK ULID `CHAR(26)` en `plantel_medios_contacto`, PK natural en `cat_tipos_contacto` (`11` tipos), cero `ENUM`/`AUTO_INCREMENT`, contrato `CD-008`.

## 3. Pronto Cuando
- [x] **Criterio 1:** Migración sin pérdida de datos y espejo de compatibilidad activo.
- [x] **Arquitectura de Datos (`11`):** Contrato `CD-008` (`v1.7.0`) registrado en `10_BITACORA_MODELO_DATOS_Y_CONTRATOS.md`.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec018*Test`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_15_000172`; `cat_tipos_contacto`, `plantel_medios_contacto`, `vw_cat_tipos_contacto`, `vw_plantel_medios_contacto`, `sp_plantel_medio_contacto_guardar`, `sp_plantel_medio_contacto_eliminar` (`CD-008`).
- **Código:** `PerfilInstitucionalController`, `routes/web.php`, `formulario.blade.php`, `perfil-institucional.js`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec018*Test` en verde; commit `724088c`.
- **Mapa:** Contrato `CD-008` activo; en `SPEC-030` se retiraron las tablas espejo heredadas.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
