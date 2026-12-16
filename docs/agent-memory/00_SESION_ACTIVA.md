# Sesión Activa — Reto Iguana ITNN (Kit Agéntico v4.3)

- **Última actualización:** 2026-12-16
- **Rama Git activa:** `dev` (sincronizada con `origin/dev` cubriendo `SPEC-001`..`SPEC-038`).
- **Estado de SPECs:** **`SPEC-035`**, **`SPEC-036`**, **`SPEC-037`** y **`SPEC-038`** cerradas y sincronizadas en `origin/dev` con veredicto independiente **`CUMPLE`** (Agente 08; `31 passed / 530 assertions` en regresión combinada + prueba empírica Node `appendRichTextSafely` + `AccesoDatosSpOnlyTest` = `0` nuevas violaciones + `retoiguana:publicar-tema --check` = `EXIT=0` + `gitnexus detect-changes` = `Risk level: low`).
- **Modelo de Datos vigente:** `v2.4.1` (`224` tablas base, `215/215` vistas válidas, `261` SPs, `2` funciones, `18` triggers; migraciones `000182`–`000186`; `CD-013`–`CD-016`; `institucional_recursos_graficos` depurado de duplicados de prueba y 88 archivos huérfanos eliminados, `28.25 MB` liberados).
- **Estándar UI vigente:** `tokens-y-tema-global v1.4.0` (`.ri-doc-preview-shell`/`.ri-doc-preview-frame` `1056px`), `editor-reconocimientos v1.6.0` (fondo de hoja integrado en Pestaña 4, lienzo y miniaturas + `parseSchema()` + firma RGBA transparente), `verificador-publico-qr v1.2.0` (ASCII-HEX + Sandbox `VIGENTE`/`RECTIFICADO` sin fuga CURP/DRM), `sala-examen-competitivo v1.3.0`, `mision-instinto-l1-l2 v1.6.0`, `editor-publicaciones v2.4.0`, `comites-evaluacion v1.0.0`.
- **MCP y Cómputo GPU:** `colab-mcp v1.0.1` instalado localmente (`C:\Users\jfcas\.local\bin\colab-mcp.exe`) y registrado en `.mcp.json`, `mcp_config.json`, `00-orquestador.md` y `00-orquestador-maestro.md`.
- **Zonas Protegidas (`landing-home`, `login-home`):** Intactas (`0` modificaciones).
- **Siguiente paso sugerido:** Lista para continuar nuevas SPECs o sincronizar en el segundo equipo (`git pull origin dev` + `php artisan migrate`).
