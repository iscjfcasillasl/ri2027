# Paquete de Despliegue Nativo Producción ITNN (`>= 1,000` Usuarios Simultáneos)

Arquitectura **100% nativa en Linux (Ubuntu 22.04/24.04 LTS)** para la plataforma **Reto Iguana ITNN** y el **Estudio Visual v3.4 con DRM PDF**.  
**Sin Docker, sin Laravel Sail y sin Nginx** (conforme a la regla permanente de stack nativo ITNN).

---

## 1. Arquitectura y Componentes

| Capa | Servicio Nativo | Archivo en este paquete | Objetivo 1,000+ VUs |
| :--- | :--- | :--- | :--- |
| Servidor Web | Apache 2.4 (`mpm_event` + HTTP/2 + `mod_proxy_fcgi`) | `apache2/mpm_event.conf`, `apache2/retoiguana-vhost.conf` | Hasta `1,536` workers asíncronos, KeepAlive corto (`2s`), CSP estricto |
| Aplicación PHP | PHP-FPM 8.3 + OPcache + JIT (`tracing`) | `php-fpm/www-retoiguana.conf`, `php-fpm/99-retoiguana-opcache.ini` | Hasta `160` hijos FPM vía socket Unix, cero stat de disco (`validate_timestamps=0`) |
| Base de Datos | MySQL 8.0 (InnoDB afinado) | `mysql/99-retoiguana-1k.cnf` | `max_connections=1500`, `innodb_buffer_pool_size=6G`, `table_open_cache=4000` |
| Sesiones/Caché/Colas | Redis Server dedicado | `redis/redis-retoiguana.conf` | `maxmemory=1536mb`, `noeviction`, persistencia AOF + RDB |
| Workers DRM/Correo | `systemd` workers dedicados | `systemd/retoiguana-queue-documents@.service`, `systemd/retoiguana-queue-notifications.service` | Aislamiento de memoria (`MemoryMax=1536M`) para Chromium/QPDF/GS |
| Aprovisionamiento | Script Bash nativo | `scripts/instalar-stack-nativo-ubuntu.sh` | Instalación reproducible sin contenedores |
| Pruebas de Estrés | K6 (`1,000` VUs escalonados) | `k6/prueba_carga_1000_usuarios.js` | `p(95) < 800ms`, `http_req_failed < 1%` |

---

## 2. Requisitos Mínimos del Servidor Linux ITNN

- **CPU**: 8 vCPU (recomendado 12 vCPU si se emiten reconocimientos PDF masivos durante examen).
- **RAM**: 16 GB mínimo (6 GB InnoDB + ~6-8 GB PHP-FPM/Workers + 1.5 GB Redis + SO/Apache).
- **Disco**: SSD / NVMe con al menos 80 GB libres (logs, PDFs generados, respaldos).
- **SO**: Ubuntu Server 22.04 LTS o 24.04 LTS.

---

## 3. Guía Paso a Paso de Despliegue

### Paso 1: Ejecutar instalador nativo
```bash
sudo bash deploy/produccion-nativo-1k/scripts/instalar-stack-nativo-ubuntu.sh
```

### Paso 2: Configurar secretos y entorno Laravel (sin commitear credenciales)
1. En `/etc/redis/redis.conf`, descomentar y fijar `requirepass <SECRETO_FUERTE>`.
2. En `/var/www/retoiguana/api/.env`, configurar:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`
   - `REDIS_PASSWORD=<SECRETO_FUERTE>`
   - Rutas nativas de binarios DRM (`qpdf`, `gs`, `chromium`).
3. Generar cachés de producción Laravel:
   ```bash
   cd /var/www/retoiguana/api
   sudo -u www-data php artisan config:cache
   sudo -u www-data php artisan route:cache
   sudo -u www-data php artisan view:cache
   sudo -u www-data php artisan event:cache
   ```

### Paso 3: Certificados TLS
Emitir o instalar certificados en `/etc/letsencrypt/live/retoiguana.itnn.edu.mx/` antes de habilitar el VirtualHost 443.

---

## 4. Orden Obligatorio de Recarga de Servicios

Siempre reiniciar/recargar en este orden para evitar tormentas de reconexión o caché obsoleta:

```bash
# 1. Base de datos y Redis
sudo systemctl restart mysql
sudo systemctl restart redis-server

# 2. PHP-FPM (recarga OPcache tras cada deploy)
sudo php-fpm8.3 -t && sudo systemctl reload php8.3-fpm

# 3. Apache 2.4 (solo si configtest es Syntax OK)
sudo apache2ctl configtest && sudo systemctl reload apache2

# 4. Workers de colas (drenado limpio)
sudo -u www-data php /var/www/retoiguana/api/artisan queue:restart
sudo systemctl restart retoiguana-queue-documents@{1..3}.service
sudo systemctl restart retoiguana-queue-notifications.service
```

---

## 5. Checklist de Validación Post-Despliegue

- [ ] `apache2ctl -M | grep -E "mpm_event|http2|proxy_fcgi|headers|deflate|expires"` muestra todos los módulos activos.
- [ ] `apache2ctl configtest` devuelve `Syntax OK`.
- [ ] `php-fpm8.3 -t` devuelve `test is successful`.
- [ ] `php -i | grep -E "opcache.enable|opcache.jit|memory_limit"` confirma OPcache y JIT activos.
- [ ] `mysql -e "SHOW VARIABLES WHERE Variable_name IN ('max_connections','innodb_buffer_pool_size','thread_cache_size','table_open_cache');"` confirma `max_connections = 1500`.
- [ ] `redis-cli ping` responde `PONG` y `redis-cli CONFIG GET maxmemory-policy` (o inspección del conf) confirma `noeviction`.
- [ ] `qpdf --version`, `gs --version` y `chromium --version` responden sin error.
- [ ] `systemctl status retoiguana-queue-documents@1 retoiguana-queue-notifications` muestra `active (running)`.
- [ ] Prueba K6 ejecutada con éxito:
  ```bash
  BASE_URL=https://retoiguana.nortenayarit.tecnm.mx k6 run deploy/produccion-nativo-1k/k6/prueba_carga_1000_usuarios.js
  ```
  Verificando `p(95) < 800ms` y `http_req_failed < 1%`.
