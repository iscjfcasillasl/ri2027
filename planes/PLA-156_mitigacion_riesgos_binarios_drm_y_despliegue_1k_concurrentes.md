# PLA-156 — Mitigación de Riesgos de Binarios DRM y Despliegue Nativo para `>= 1,000` Usuarios Concurrentes

- **Plan ID**: `PLA-156`
- **Fecha**: `2026-12-03`
- **Responsable**: Agente DevOps (`deploy-1k-stack`) · Plataforma Reto Iguana ITNN
- **Estado**: Ejecutado y validado (entorno local XAMPP afinado + paquete productivo nativo Linux ITNN entregado)
- **Alcance exclusivo**: Reto Iguana ITNN (Olimpiada del Conocimiento + Estudio Visual v3.4 con DRM PDF). Sin módulos InnovaTec, sin Docker/Sail y sin Nginx.

---

## Pilar 1 — Rol, Contexto y Diagnóstico Real del Entorno

### 1.1 Contexto Operativo
La plataforma **Reto Iguana ITNN** debe operar de forma estable ante ráfagas de **`>= 1,000` usuarios simultáneos** (aplicación masiva de Examen Fase 1, acceso al portal, consulta de resultados y verificación pública QR de reconocimientos), manteniendo al mismo tiempo un aislamiento seguro para la generación de PDFs con DRM (Chromium headless + QPDF + Ghostscript) bajo arquitectura **100% nativa** (Apache 2.4 + PHP 8.3+ + MySQL/MariaDB + Redis + workers `systemd`).

### 1.2 Diagnóstico Real de Hardware y Límites Previos (Equipo Local Windows / XAMPP)
Inspección directa ejecutada sobre el equipo anfitrión antes de aplicar cambios:

- **Hardware detectado**: `7.89 GB` RAM física, `4` procesadores lógicos.
- **Servidor Web**: `Apache/2.4.58 (Win64)` (`mpm_winnt_module`).
  - `ThreadsPerChild` previo: **`150`** (cuello de botella crítico: rechaza o encola conexiones a partir de 150 hilos simultáneos; objetivo `>= 1,024`).
  - `KeepAliveTimeout` previo (`httpd-default.conf`): **`5s`** (retiene hilos innecesariamente bajo alta concurrencia; objetivo `2s`).
  - Módulos `mod_deflate`, `mod_headers`, `mod_expires` e `Include conf/extra/httpd-mpm.conf`: ya habilitados en `httpd.conf`.
- **Motor PHP**: `PHP 8.3.36 (cli) (ZTS Visual C++ 2019 x64)` en `C:\xampp\php\php.exe`.
  - **OPcache deshabilitado** (`;zend_extension=opcache` y bloque `[opcache]` comentado): cada petición HTTP recompilaba scripts PHP desde disco, multiplicando el uso de CPU y latencia bajo carga.
  - `realpath_cache_size` / `realpath_cache_ttl`: comentados (defaults conservadores).
  - `memory_limit=1024M`, `max_execution_time=600`, `post_max_size=512M`, `upload_max_filesize=512M`: límites excesivos por petición que permiten agotamiento rápido de RAM con alta concurrencia; `max_input_vars` comentado (`1000` por defecto, insuficiente para formularios complejos de Filament/Estudio Visual).
- **Motor de Base de Datos**: `10.4.32-MariaDB` (`C:\xampp\mysql\bin\my.ini`).
  - `max_connections` previo: **`151`** (insuficiente para 1,000+ usuarios; provoca `SQLSTATE[08004] Too many connections`).
  - `innodb_buffer_pool_size` previo: **`16 MB`** (`16777216` bytes, perfil heredado de ejemplo `my-small.cnf`; genera I/O constante a disco).
  - `innodb_flush_log_at_trx_commit`: **`1`** (fsync por cada transacción).
  - `tmp_table_size` / `max_heap_table_size`: **`16 MB`** cada uno.
  - `wait_timeout` / `interactive_timeout`: **`28800s`** (8 horas reteniendo conexiones ociosas).

---

## Pilar 2 — Objetivo y Metas Medibles

1. **Afinar con seguridad el entorno local XAMPP Windows** (respaldando cada archivo con sufijo `.bak.pla156`) para elevar la capacidad concurrente a `>= 1,024` hilos Apache, activar Zend OPcache en PHP 8.3 y ampliar MariaDB a `1,200` conexiones con caché InnoDB acorde a los `7.89 GB` de RAM.
2. **Entregar el paquete completo de despliegue productivo nativo Linux ITNN** en `deploy/produccion-nativo-1k/` con configuraciones listas para producción (`Apache 2.4 mpm_event + PHP-FPM 8.3 + MySQL 8 + Redis + systemd workers + script Ubuntu + prueba K6 de 1,000 VUs`).
3. **Mitigar riesgos de saturación por binarios DRM** (Chromium headless, QPDF, Ghostscript) aislando su ejecución en colas dedicadas (`documents`) con límites estrictos de memoria y CPU vía `systemd` (`MemoryHigh=1200M`, `MemoryMax=1536M`), evitando que afecten el pool web de exámenes.

---

## Pilar 3 — Restricciones y Reglas Absolutas

- **Prohibido Docker, Laravel Sail y Nginx**: toda la infraestructura es nativa Linux/Windows sobre Apache 2.4, PHP 8.3+, MySQL 8/MariaDB y Redis.
- **Zonas intocables preservadas**: sin modificaciones en `api/app/`, `api/config/reconocimientos.php`, `api/.env`, `/login` ni `landing-home`.
- **Seguridad y CSP estricto**: `Content-Security-Policy` sin `'unsafe-inline'` en `script-src`, compatible con Vite, Livewire 4, Filament 5 y fuentes locales del Estudio Visual v3.4 (`/fonts/studio/*.woff2`).
- **Respaldo obligatorio previo**: toda edición en `C:\xampp\` genera copia `.bak.pla156` antes de modificar el archivo original.
- **Cero secretos en repositorio**: contraseñas de Redis, certificados TLS y credenciales `.env` se parametrizan fuera de Git.

---

## Pilar 4 — Matriz Comparativa Antes / Después y Arquitectura Nativa ITNN

### 4.1 Tabla Antes / Después — Entorno Local XAMPP Windows

| Componente / Archivo | Parámetro | Antes (Real) | Después (PLA-156) | Impacto Técnico |
| :--- | :--- | :--- | :--- | :--- |
| **Apache 2.4** (`httpd-mpm.conf`) | `ThreadLimit` (`mpm_winnt`) | No definido | `1024` | Habilita techo de hilos en WinNT MPM |
| **Apache 2.4** (`httpd-mpm.conf`) | `ThreadsPerChild` (`mpm_winnt`) | `150` | `1024` | Soporta `>= 1,000` conexiones simultáneas |
| **Apache 2.4** (`httpd-mpm.conf`) | `MaxConnectionsPerChild` | `0` | `0` | Sin reinicios forzados del proceso hijo WinNT |
| **Apache 2.4** (`httpd-default.conf`) | `KeepAlive` / `MaxKeepAliveRequests` | `On` / `100` | `On` / `100` | Reutilización controlada de sockets TCP |
| **Apache 2.4** (`httpd-default.conf`) | `KeepAliveTimeout` | `5` | `2` | Libera hilos 2.5× más rápido bajo ráfaga |
| **Apache 2.4** (`httpd.conf`) | `mod_deflate`, `mod_headers`, `mod_expires`, `httpd-mpm.conf` | Activos | Activos (verificados) | Compresión, cabeceras y MPM habilitados |
| **PHP 8.3** (`php.ini`) | `memory_limit` | `1024M` | `512M` | Previene agotamiento de RAM en picos concurrentes |
| **PHP 8.3** (`php.ini`) | `max_execution_time` | `600` | `120` | Evita hilos colgados prolongados |
| **PHP 8.3** (`php.ini`) | `max_input_vars` | `;1000` (default) | `5000` | Soporta formularios extensos de Filament/Estudio |
| **PHP 8.3** (`php.ini`) | `upload_max_filesize` / `post_max_size` | `512M` / `512M` | `20M` / `25M` | Mitiga abuso de memoria por payloads grandes |
| **PHP 8.3** (`php.ini`) | `realpath_cache_size` / `realpath_cache_ttl` | `;4096k` / `;120` | `4096K` / `600` | Reduce llamadas `stat()` en Windows NTFS |
| **PHP 8.3** (`php.ini`) | `zend_extension=opcache` + `opcache.enable` | Deshabilitado | Habilitado (`On`) | Elimina recompilación PHP por petición |
| **PHP 8.3** (`php.ini`) | `opcache.memory_consumption` / `interned_strings_buffer` | `;128` / `;8` | `256` / `32` | Espacio suficiente para Laravel 13 + Filament 5 |
| **PHP 8.3** (`php.ini`) | `opcache.max_accelerated_files` / `validate_timestamps` | `;10000` / `;1` | `20000` / `1` | Cubre todo `vendor/` manteniendo recarga local |
| **MariaDB 10.4** (`my.ini` + vivo) | `max_connections` | `151` | `1200` (vivo + `my.ini`) | Elimina error `Too many connections` en 1k VUs |
| **MariaDB 10.4** (`my.ini` + vivo) | `thread_cache_size` | `151` | `128` (vivo + `my.ini`) | Recicla hilos de conexión eficientemente |
| **MariaDB 10.4** (`my.ini`) | `table_open_cache` | `2000` | `2000` | Mantiene descriptores abiertos en caché |
| **MariaDB 10.4** (`my.ini`) | `innodb_buffer_pool_size` | `16M` | `512M` (aplica al reiniciar) | 32× más caché InnoDB segura para host 7.89 GB RAM |
| **MariaDB 10.4** (`my.ini` + vivo) | `innodb_flush_log_at_trx_commit` | `1` | `2` (vivo + `my.ini`) | Reduce contención de disco en escrituras de examen |
| **MariaDB 10.4** (`my.ini` + vivo) | `tmp_table_size` / `max_heap_table_size` | `16M` / `16M` | `64M` / `64M` | Evita tablas temporales en disco |
| **MariaDB 10.4** (`my.ini` + vivo) | `wait_timeout` / `interactive_timeout` | `28800` / `28800` | `120` / `120` | Cierra conexiones inactivas rápidamente |

### 4.2 Arquitectura de Despliegue Nativo Producción Linux ITNN (`>= 1,000` VUs)

```text
[Clientes 1,000+ VUs (HTTPS / HTTP/2)]
               │
               ▼
[Apache 2.4 Nativo — mpm_event]
  • ServerLimit 32 · StartServers 4 · ThreadsPerChild 64
  • MaxRequestWorkers 1536 · KeepAliveTimeout 2 · deflate + expires + CSP estricto
               │ (Unix Socket: /run/php/php8.3-fpm-retoiguana.sock via mod_proxy_fcgi)
               ▼
[PHP-FPM 8.3 — Pool dedicado `retoiguana`]
  • pm=dynamic · max_children=160 · start=24 · min_spare=16 · max_spare=48 · max_requests=1000
  • OPcache 256M + JIT tracing 128M + validate_timestamps=0
        │                                  │
        ▼                                  ▼
[MySQL 8.0 Nativo]                [Redis Server Dedicado]
  • max_connections=1500            • Sesiones (DB 0), Caché (DB 1), Colas (DB 2)
  • innodb_buffer_pool_size=6G      • maxmemory=1536mb · noeviction · AOF+RDB
  • table_open_cache=4000                         │
  • slow_query_log=1                              ▼
                                  [Workers systemd aislados]
                                    • retoiguana-queue-documents@{1..3} (MemoryMax=1536M → Chromium + QPDF + GS)
                                    • retoiguana-queue-notifications (MemoryMax=512M → Correos)
```

---

## Pilar 5 — Plan de Ejecución y Entregables

### 5.1 Respaldos Locales Creados (`.bak.pla156`)
- `C:\xampp\apache\conf\httpd.conf.bak.pla156`
- `C:\xampp\apache\conf\extra\httpd-mpm.conf.bak.pla156`
- `C:\xampp\apache\conf\extra\httpd-default.conf.bak.pla156`
- `C:\xampp\php\php.ini.bak.pla156`
- `C:\xampp\mysql\bin\my.ini.bak.pla156`

### 5.2 Paquete Productivo Nativo (`deploy/produccion-nativo-1k/`)
1. `deploy/produccion-nativo-1k/README.md` — Guía paso a paso, orden de recarga y checklist de validación.
2. `deploy/produccion-nativo-1k/apache2/mpm_event.conf` — MPM Event afinado (`MaxRequestWorkers 1536`, `KeepAliveTimeout 2`).
3. `deploy/produccion-nativo-1k/apache2/retoiguana-vhost.conf` — VirtualHost HTTPS/HTTP2 + `mod_proxy_fcgi` + compresión + caché estática + CSP estricto compatible con Estudio Visual v3.4.
4. `deploy/produccion-nativo-1k/php-fpm/www-retoiguana.conf` — Pool PHP-FPM 8.3 dedicado (`max_children = 160`).
5. `deploy/produccion-nativo-1k/php-fpm/99-retoiguana-opcache.ini` — OPcache 256M + JIT `tracing` + `validate_timestamps=0`.
6. `deploy/produccion-nativo-1k/mysql/99-retoiguana-1k.cnf` — MySQL 8.0 (`max_connections = 1500`, `innodb_buffer_pool_size = 6G`, `slow_query_log = 1`).
7. `deploy/produccion-nativo-1k/redis/redis-retoiguana.conf` — Redis dedicado para sesiones, caché y colas `documents`/`notifications`.
8. `deploy/produccion-nativo-1k/systemd/retoiguana-queue-documents@.service` — Worker plantilla con `MemoryMax=1536M` para Chromium/QPDF/GS.
9. `deploy/produccion-nativo-1k/systemd/retoiguana-queue-notifications.service` — Worker dedicado para notificaciones.
10. `deploy/produccion-nativo-1k/scripts/instalar-stack-nativo-ubuntu.sh` — Script reproducible de instalación nativa Ubuntu (sin Docker ni Nginx).
11. `deploy/produccion-nativo-1k/k6/prueba_carga_1000_usuarios.js` — Escenario K6 escalonado a 1,000 VUs (Portal, Login, Examen Fase 1 y Verificación QR; umbrales `p(95) < 800ms` y `http_req_failed < 1%`).

---

## Pilar 6 — Criterios de Aceptación, Verificación y Riesgos

### 6.1 Evidencia de Validación Local Ejecutada
- **`C:\xampp\apache\bin\httpd.exe -t`**: `Syntax OK`.
- **`php -v`**: `PHP 8.3.36 (cli) ... with Zend OPcache v8.3.36` (sin warnings).
- **`php -i`**: confirmados `memory_limit => 512M`, `max_input_vars => 5000`, `upload_max_filesize => 20M`, `post_max_size => 25M`, `realpath_cache_size => 4096K`, `realpath_cache_ttl => 600`, `opcache.enable => On`, `opcache.memory_consumption => 256`, `opcache.interned_strings_buffer => 32`, `opcache.max_accelerated_files => 20000`, `opcache.validate_timestamps => On`.
- **MariaDB en vivo**: `SET GLOBAL max_connections = 1200` ejecutado y verificado con `SHOW VARIABLES LIKE 'max_connections'` → **`1200`**; `thread_cache_size` → **`128`**; `innodb_flush_log_at_trx_commit` → **`2`**.

### 6.2 Nota Operativa de Reinicio Controlado (XAMPP Local)
Para que `ThreadsPerChild 1024`, `KeepAliveTimeout 2`, `opcache` bajo `mod_php` y `innodb_buffer_pool_size = 512M` entren en vigor en procesos persistentes de Apache/MariaDB, basta con reiniciar Apache y MySQL desde el Panel de Control de XAMPP en la siguiente ventana conveniente (no se reiniciaron forzosamente para no interrumpir sesiones activas de otros agentes).

### 6.3 Riesgos y Mitigaciones
- **Contención de memoria por Chromium headless en emisión masiva**: mitigado aislando `documents` en 3 workers `systemd` con `MemoryMax=1536M` y `--max-jobs=200`.
- **Pérdida de trabajos de cola por desalojo de Redis**: mitigado con `maxmemory-policy noeviction` y persistencia híbrida `AOF + RDB`.
- **Regresión en entorno local XAMPP**: mitigado con respaldos `.bak.pla156` listos para rollback inmediato.
