---
name: devops-tuning-y-sincronizacion
description: Audita y recomienda configuraciones óptimas de Apache 2.4, PHP 8.3+/PHP-FPM, MySQL 8 y Redis (local XAMPP vs. remoto producción ~1,090 VUs) y gestiona el relevo seguro entre 2 equipos vía GitHub sin corromper el repo con Google Drive.
---

# Skill: Tuning de Servidores (Local/Remoto) y Relevo entre 2 Equipos

## Parte A — Tuning de Servidores (Sin Subir Secretos ni `.ini` Reales a Git)
Antes de proponer valores, inspecciona CPU/RAM reales del servidor destino y genera plantillas en `docs/devops/` o instrucciones puntuales:
1. **PHP 8.3+ (`php.ini` / PHP-FPM):**
   - *Local (PC/Laptop):* `opcache.enable=1`, `opcache.validate_timestamps=1`, `memory_limit=512M`.
   - *Remoto (Producción):* `opcache.validate_timestamps=0` (recargar PHP-FPM en deploy), `opcache.memory_consumption=256`, calcular `pm.max_children` con RAM real disponible.
2. **MySQL 8 (`my.ini` / `my.cnf`):**
   - *Local:* `innodb_buffer_pool_size=512M–1G`, `slow_query_log=ON`, `long_query_time=0.5`.
   - *Remoto:* `innodb_buffer_pool_size` ~50–70% de RAM dedicada a BD, `innodb_flush_log_at_trx_commit=1` (ACID), `max_connections` dimensionado junto con colas Redis.
3. **Apache 2.4:** MPM `event` + PHP-FPM en producción, `KeepAlive On`, `KeepAliveTimeout 2–5`, compresión gzip/brotli y cabecera `Content-Security-Policy: default-src 'self'`.
4. **Redis:** `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`; política `allkeys-lru` para caché y `noeviction` para colas.

## Parte B — Relevo Seguro entre 2 Equipos (PC Escritorio ITNN + Laptop)
- **Prohibido sincronizar la carpeta activa (`C:\xampp\htdocs\retoiguana`) con Google Drive:** Corrompe `.git/` y bloquea `vendor/`, `node_modules/`, GitNexus y `.agent/browser-profile/`.
- **Flujo oficial de relevo:**
  1. **Al salir del Equipo A:** Actualizar `00_SESION_ACTIVA.md`, correr pre-vuelo de secretos y hacer `git push` a rama de trabajo (`dev` o `wip/<modulo>`), usando `tools/relevo-equipo-git.bat` solo tras aprobación del usuario.
  2. **Al entrar al Equipo B:** Hacer `git pull` en la misma rama, correr `composer install` / migraciones incrementales si hubo cambios, refrescar índice (`npx gitnexus analyze --index-only`) y abrir Antigravity (que lee `00_SESION_ACTIVA.md` y retoma exacto).
  3. **Google Drive solo para carpeta externa separada** (ej. `RetoIguana-Respaldos-Externos/`): PDFs pesados, `planes/` originales, `.env` de referencia privado y dumps `.sql.gz` puntuales de respaldo.
  4. **Versiones y respaldo:** Reservar `main` + tags (`v1.0.0-fase1`) exclusivamente para releases aprobados.
