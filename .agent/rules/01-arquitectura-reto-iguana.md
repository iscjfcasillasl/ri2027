---
trigger: always_on
description: Candados arquitectónicos v4.2 de Reto Iguana: stack nativo sin Docker, reglas estrictas de MySQL 8 (CQRS, cero ENUM, JSON solo en plantillas/pantalla), concurrencia 1,090 VUs, CSP estricto, coherencia visual y RBAC+ABAC.
---

# Regla de Arquitectura: Reto Iguana (Stack Nativo, Corazón de BD MySQL 8 y Coherencia Visual)

## 1. Stack Nativo, Evolución y Alcance (Cero Docker)
- Operación nativa sobre Apache 2.4, PHP-FPM 8.3+, Laravel 13, Filament, Livewire, Tailwind CSS, MySQL 8, Redis y Python 3.12.
- Cualquier incorporación de nueva tecnología al stack exige un cuello de botella medido (ej. `k6` o `EXPLAIN`) y aprobación explícita del usuario.
- Fuera de alcance: módulo InnovaTec, Feria de proyectos, Carga de prototipos y Evaluación por rúbrica de proyectos.
- Cero datos quemados: años, claves de institución, áreas administrativas o IDs provienen de catálogos/configuración en BD.
- Blindaje de rendimiento: diseño preparado para picos de 1,000–1,090 usuarios concurrentes (VUs) en evaluación.

## 2. Reglas Estrictas de Base de Datos (Corazón del Sistema)
- **Claves primarias:** ULID `CHAR(26)` o claves naturales/compuestas descriptivas (cero `AUTO_INCREMENT`).
- **Cero `ENUM`:** Toda lista controlada debe modelarse en tablas catálogo (`cat_*`).
- **Política estricta de `JSON`:** Prohibido usar columnas o estructuras `JSON` para datos relacionales, llaves o lógica de negocio. Permitido **exclusivamente** para:
  1. Representación de datos en pantalla / directivas de renderizado visual.
  2. Almacenamiento de modelos de plantillas visuales o documentales (ej. reconocimientos, oficios, certificados).
- **CQRS estricto:** Lecturas vía `sp_*` -> `vw_*` optimizadas (`EXPLAIN`); cero `SELECT` directo a tablas base desde Eloquent. Escrituras y ediciones vía `sp_*` con transacciones ACID controladas (sin anidar `START TRANSACTION` dentro de `DB::transaction()`).
- **Integridad y Cascadas:** Relaciones explícitas con `FOREIGN KEY`, `ON UPDATE CASCADE` cuando aplique, y **triggers** para cascadas necesarias y `bitacora_sistema`.
- **Evolución sin `mysqldump`:** Verificar `01_MAPA_ESQUEMA_BD.md`, aplicar migración incremental reversible, actualizar cascada y registrar delta `[YYYY-MM-DD | SPEC-XXX]`.

## 3. Seguridad UI/UX, Sistema de Diseño y RBAC + ABAC
- **CSP estricto:** `Content-Security-Policy: default-src 'self'` (cero estilos/scripts/eventos inline y cero `.innerHTML`).
- **Coherencia Visual y Ergonomía:** Respetar estrictamente el mapa de colores, componentes de formulario acoplados, interactividad y ergonomía funcional/psicológica definidos en `docs/agent-memory/09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`. Todo cambio visual debe incrementar su versión en dicho registro.
- **Zonas protegidas:** Mantener intactas `landing-home` y `login-home`; encapsular gestión administrativa en `/dashboard`.
- **Autorización:** Validar siempre en backend (Rol + Vigencia + Ámbito ABAC + Bitácora inmutable). Prohibido habilitar `exam_answers.update`.
