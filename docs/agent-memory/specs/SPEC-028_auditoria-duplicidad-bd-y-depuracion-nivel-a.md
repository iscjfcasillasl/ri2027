# SPEC-028 — Auditoría Completa de Duplicidades en BD (`reto_iguanas_v2`) y Depuración Segura Nivel A

- **Fecha:** 2026-12-16 | **Tipo:** Arquitectura de Datos / Refactor BD (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, local en `dev`)

## 1. Objetivo
- **Para quién:** Arquitecto de datos (`11`), DBA (`02`) y servicios backend (`03`).
- **Resultado esperado:** Auditar duplicidades estructurales en `reto_iguanas_v2`, ejecutar la depuración segura Nivel A (`-7` tablas vacías huérfanas, `-44` vistas huérfanas/alias, `-12` SPs huérfanos, `-15` índices redundantes) dejando `214/214` vistas válidas y trazar la hoja de ruta Nivel B (`B1`–`B5`).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Migración `2026_12_16_000175`, consultas a `INFORMATION_SCHEMA`, verificación `SELECT 1 LIMIT 0`.
- **Fuera de alcance:** Borrar tablas con registros activos antes de consolidar consumidores en Nivel B; prohibido `mysqldump`.
- **Candados aplicables:** Contrato `CD-010` (`Modelo v1.9.0`), cero pérdida de datos, cero vistas rotas.

## 3. Pronto Cuando
- [x] **Criterio 1:** Objetos huérfanos Nivel A retirados dejando `235` tablas, `214/214` vistas válidas y `266` SPs activos.
- [x] **Arquitectura de Datos (`11`):** Contrato `CD-010` (`v1.9.0`) y artefacto `auditoria_duplicidad_bd.md` generados.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec027Y028PublicacionesSimplificadasYDepuracionBdTest`).

## 4. Afectaciones Quirúrgicas
- **BD y Contratos (`10`):** Migración `2026_12_16_000175`, contrato `CD-010` (`v1.9.0`).

## 5. Cierre REA
- **Evidencia:** `Spec027Y028*Test` PASS y `214/214` vistas operativas.
- **Mapa:** Dio origen inmediato al plan de Consolidación Nivel B (`SPEC-029`..`SPEC-033`).
- **Límites:** Ficha regularizada en `2026-12-16` desde `05` y `10`.
- **Desconocidos / Pendientes:** Ninguno.
