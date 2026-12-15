---
name: pruebas-visuales-sesion-activa
description: Ejecuta navegación y pruebas visuales de Reto Iguana usando la sesión autenticada activa vía CDP 9222 (sin incógnito) y procesa imágenes de respaldo para convertirlas en cambios quirúrgicos reutilizables.
---

# Skill: Pruebas Visuales en Sesión Activa e Interpretación de Imágenes

## 1. Conexión a Sesión Activa (Cero Incógnito)
Antes de abrir un navegador automatizado:
1. **Opción preferida (MCP `playwright-sesion-activa` / CDP):** Conecta a la sesión activa local en `http://127.0.0.1:9222` (abierta con `tools/abrir-chrome-reto-iguana.bat`).
2. **Opción alterna (Perfil persistente local):** Si no hay puerto CDP abierto, usa `chromium.launchPersistentContext('.agent/browser-profile', { headless: false })`.
3. **Verificación previa:** Confirma que `landing-home` y `login-home` no sufran regresiones, revisa cero violaciones de `Content-Security-Policy` y valida coherencia con `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.

## 2. Protocolo para Imágenes de Respaldo
Cuando el usuario entregue capturas, mockups o diagramas:
1. **Desglose estructurado:** Identifica pantalla/componente, paleta, ergonomía, falla o cambio visual pedido, y archivos Blade/Livewire/CSS responsables usando `gitnexus` y `03_MAPA_UI_UX_ELEMENTOS.md`.
2. **Detección de brecha de herramienta:** Si la tarea requiere una capacidad repetitiva y no existe en `tools/`, propón crear un script reutilizable vía `06-arquitecto-herramientas.md`.
3. **Evidencia al cierre:** Entrega capturas de verificación y reporte estilo REA confirmando cero errores de consola/CSP.
