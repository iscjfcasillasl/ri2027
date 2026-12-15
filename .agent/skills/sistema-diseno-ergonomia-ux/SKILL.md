---
name: sistema-diseno-ergonomia-ux
description: Analiza, guarda y aplica preferencias de diseño UI (paleta de colores oficial, formularios acoplados, interactividad, ergonomía funcional y psicológica) y lleva el registro versionado de cada elemento visual de la plataforma.
---

# Skill: Sistema de Diseño, Ergonomía Cognitiva/Funcional y Versionamiento UI

## 1. Captura y Resguardo de Preferencias
Cada vez que el usuario defina o ajuste un criterio visual (en texto o mediante capturas de respaldo), extrae y registra en `docs/agent-memory/09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`:
- **Mapa de colores y tokens:** Colores primarios, secundarios, acentos, estados semánticos (éxito, alerta, error, info), superficies y texto con contraste >= WCAG AA. Prohibido introducir hexadecimales o clases fuera del mapa vigente.
- **Formularios acoplados:** Estructura única de labels, inputs, ayudas contextuales, validación inline clara, estados de carga/deshabilitado y alineación consistente de botones.
- **Interactividad inteligente:** Micro-feedback inmediato (sin parpadeos ni bloqueos mudos), acciones destructivas protegidas, autocompletado/valores por defecto sensatos y atajos donde aporten valor.
- **Ergonomía funcional y psicológica:** Jerarquía visual clara (ley de Hick / reducción de carga cognitiva), agrupamiento por proximidad (Gestalt), objetivos clicables cómodos (ley de Fitts), mensajes empáticos y accionables (sin códigos técnicos crudos al usuario final), modo dislexia y TTS cuando aplique.

## 2. Auditoría Previa y Versionamiento por Elemento
Antes de aprobar cualquier cambio en `landing-home`, `login-home`, `/dashboard`, navegación, tablas, formularios, editores o micro-juegos:
1. Verifica que **0 colores** salgan del mapa oficial y **0 formularios** queden desacoplados del estándar.
2. Verifica cumplimiento de `Content-Security-Policy: default-src 'self'` y pruebas en 4 viewports vía CDP `9222`.
3. Registra o incrementa la versión semántica (`MAJOR.MINOR.PATCH`) del elemento/pantalla en la tabla de versionamiento de `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md` con fecha, `SPEC-XXX`, estado (`BLOQUEADO` / `ACTIVO`) y resumen del cambio.
