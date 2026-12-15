---
name: refinamiento-instrucciones-quirurgicas
description: Transforma ideas generales, ambiguas o con imágenes de respaldo en instrucciones técnicas quirúrgicas con herramientas, rutas, tokens UI y criterios binarios exactos para los subagentes.
---

# Skill: Refinamiento Quirúrgico de Instrucciones

## Cuándo Ejecutar
Solo cuando la instrucción recibida sea abierta, ambigua, multisistema, incluya imágenes de respaldo o haya causado confusión en un subagente.

## Protocolo en 4 Pasos
1. **Aterrizar intención:** Extrae qué problema resuelve, qué rol lo usa y qué resultado verificable espera el usuario.
2. **Localizar sin barrido:** Usa `gitnexus` (`query`/`context`) y los Mapas Vivos (`01`–`04` y `09`) para adjuntar rutas, símbolos, objetos SQL y tokens de diseño exactos.
3. **Elegir herramientas mínimas:** Define qué agente(s) y comandos exactos participan evitando activar agentes innecesarios.
4. **Emitir Orden Quirúrgica:** Redacta un bloque breve con: (a) Objetivo exacto, (b) Archivos/Tablas/Componentes a tocar, (c) Qué NO tocar y (d) Criterios binarios de validación para `08-validador-cumplimiento.md`.
