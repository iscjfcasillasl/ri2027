# SPEC-008 — Cierre Integral de Brechas Fase 0 (FKs `usuario_planteles`, Secreto Python, `systemd` Analítica `:8005`, `README.md` y `0 onchange=`)

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P1` (Integridad BD `v1.4.0`, Seguridad Python, Operación Nativa Ubuntu y CSP)
- **Zonas Protegidas:** `landing-home` y `login-home` **intactos** (`0` modificaciones).

## 1. Entregables Ejecutados
1. **Integridad Referencial ABAC (`usuario_planteles` · Modelo `v1.4.0`):**
   - Migración reversible `api/database/migrations/2026_12_15_000167_spec008_fks_usuario_planteles_integridad_abac.php` (`75.15ms DONE`): creadas `fk_usuario_planteles_persona` (`curp -> personas.curp`) y `fk_usuario_planteles_plantel` (`clave_plantel -> planteles_medio_superior.clave_plantel`).
2. **Eliminación de Secreto Quemado en Python:**
   - `python/generador_actas_constancias.py`: retirado `"ITNN_RETO_IGUANA_2026_STEM_SECRET"`; exige `RETO_IGUANA_ACTAS_SECRET` o parámetro explícito (lanza `ValueError` si está vacío).
3. **Servicio Nativo `systemd` Analítica (`:8005`):**
   - `deploy/produccion-nativo-1k/systemd/retoiguana-analitica-py.service`: unidad hardened (`127.0.0.1:8005`, `PrivateTmp=true`, `NoNewPrivileges=true`, `ProtectSystem=full`, `Restart=always`, cero Docker).
4. **Sincronización de `README.md` Raíz:**
   - Actualizado al stack real (`PHP 8.3+`, `Laravel 13.x`, `MySQL 8 / MariaDB 10.4`, `DB_DATABASE=reto_iguanas_v2`, `Vite 8`, Kit v4.3 y `docs/manuales/README_MANUALES.md`).
5. **Hardening CSP Residual en Test Vocacional L1:**
   - `api/resources/views/dashboard/modulos/seccion_test_vocacional.blade.php`: migrado el último `onchange=` (L249) a delegación `data-voc-change-opcion="1"` (`0` `onclick=`, `0` `onchange=`).

## 2. Verificación y Evidencia
- Corrida integral (`Spec002`, `Spec003`, `Spec004`, `Spec007`, `Spec008`, `AccesoDatosSpOnlyTest`): **20 passed (470 assertions)**, `0` accesos directos a BD.
- **Agente `08` (Validador Independiente):** `INFORMATION_SCHEMA` + `compile()` Python + `Spec008*Test` (`3/3`) -> Veredicto **`CUMPLE`**.
