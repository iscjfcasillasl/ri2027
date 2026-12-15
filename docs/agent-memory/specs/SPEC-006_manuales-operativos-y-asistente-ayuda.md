# SPEC-006 — Manuales Técnicos, de Procesos, de Usuario por Rol y Base del Asistente de Ayuda Operativa

- **Estado:** `CERRADA` (`CUMPLE` — Veredicto independiente Agente `08`)
- **Fecha:** `2026-12-15`
- **Prioridad:** `P2` (Documentación Operativa Oficial en `docs/manuales/`)
- **Zonas Protegidas:** Código fuente, BD, `landing-home` y `login-home` **intactos** (`0` modificaciones).

## 1. Entregables Ejecutados
- **Índice Maestro:** `docs/manuales/README_MANUALES.md` (8/8 enlaces relativos validados).
- **Manuales Técnicos (`docs/manuales/tecnico/`):**
  - `estudio_plantillas_y_verificador_qr.md` (`CD-005 v1.1.0`, rutas reales `/api/reconocimientos/v34/verificador-config`, `DrmPasswordService`, `DocumentRenderService`).
  - `mision_instinto_neuro_inclusiva.md` (`CD-007 v2.0.0`, `mi_l1_*`/`mi_l2_*`, `neuro-inclusion.js`).
  - `arquitectura_csp_ui_y_tuning_bd.md` (Apache `setifempty`, fuentes locales, `ImagenInstitucionalService`, `<x-ui.*>`, `EXPLAIN v1.3.0`).
- **Manuales de Procesos (`docs/manuales/procesos/`):**
  - `emision_y_verificacion_documental_qr.md`
  - `operacion_mision_instinto_y_perfil_usuario.md`
- **Manuales de Usuario (`docs/manuales/usuario/`, 0 filtración técnica de BD):**
  - `administrador_plantillas_y_verificador_qr.md`
  - `estudiante_mision_instinto_y_perfil.md`
- **Asistente de Ayuda Operativa (`docs/manuales/asistente-ayuda/`, 0 filtración técnica de BD):**
  - `soporte_evento_en_vivo_faq.md`

## 2. Verificación Independiente (Agente `08`)
- `38/38` rutas citadas verificadas existentes; `8/8` enlaces válidos; `0` fugas de nombres técnicos de BD en manuales de usuario y FAQ -> Veredicto final **`CUMPLE`**.
