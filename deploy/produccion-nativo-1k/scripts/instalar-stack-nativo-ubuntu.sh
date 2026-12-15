#!/usr/bin/env bash
# ==============================================================================
# Instalación Nativa Producción ITNN — Reto Iguana (>= 1,000 usuarios simultáneos)
# SO objetivo: Ubuntu 22.04 LTS / 24.04 LTS
# Stack 100% nativo (SIN Docker, SIN Nginx):
#   Apache 2.4 (mpm_event + mod_proxy_fcgi + HTTP/2)
#   PHP-FPM 8.3 + extensiones Laravel/Filament/Redis
#   MySQL 8.0 + Redis Server
#   Chromium headless + QPDF + Ghostscript (Estudio Visual v3.4 + DRM PDF)
# ==============================================================================
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
  echo "ERROR: Ejecuta este script como root (sudo bash $0)." >&2
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DEPLOY_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"

echo "[1/7] Actualizando repositorios e instalando utilidades base..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y --no-install-recommends \
  software-properties-common ca-certificates curl gnupg lsb-release unzip git acl

echo "[2/7] Instalando Apache 2.4 y PHP-FPM 8.3 (PPA ondrej/php)..."
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y \
  apache2 \
  php8.3-fpm php8.3-cli php8.3-common php8.3-mysql php8.3-redis \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath \
  php8.3-intl php8.3-gd php8.3-opcache

echo "[3/7] Instalando MySQL 8.0 y Redis Server nativos..."
apt-get install -y mysql-server redis-server

echo "[4/7] Instalando binarios nativos DRM y renderizado (QPDF, Ghostscript, Chromium)..."
apt-get install -y qpdf ghostscript fonts-liberation fonts-dejavu-core
if apt-cache show chromium >/dev/null 2>&1; then
  apt-get install -y chromium
elif apt-cache show chromium-browser >/dev/null 2>&1; then
  apt-get install -y chromium-browser
else
  echo "AVISO: Instala Chromium nativo o Google Chrome estable según el repositorio de Ubuntu."
fi

echo "[5/7] Desplegando archivos de configuración afinados (>= 1,000 concurrentes)..."
install -d -m 0755 -o www-data -g www-data /var/log/retoiguana

# Apache 2.4 mpm_event + VirtualHost
a2dismod -f php8.3 mpm_prefork mpm_worker 2>/dev/null || true
cp "${DEPLOY_ROOT}/apache2/mpm_event.conf" /etc/apache2/mods-available/mpm_event.conf
cp "${DEPLOY_ROOT}/apache2/retoiguana-vhost.conf" /etc/apache2/sites-available/retoiguana-vhost.conf
a2enmod mpm_event http2 proxy proxy_fcgi rewrite headers deflate expires ssl setenvif
a2dissite 000-default.conf 2>/dev/null || true
a2ensite retoiguana-vhost.conf

# PHP-FPM 8.3 Pool + OPcache/JIT
cp "${DEPLOY_ROOT}/php-fpm/www-retoiguana.conf" /etc/php/8.3/fpm/pool.d/www-retoiguana.conf
cp "${DEPLOY_ROOT}/php-fpm/99-retoiguana-opcache.ini" /etc/php/8.3/fpm/conf.d/99-retoiguana-opcache.ini

# MySQL 8.0 + Redis
cp "${DEPLOY_ROOT}/mysql/99-retoiguana-1k.cnf" /etc/mysql/mysql.conf.d/99-retoiguana-1k.cnf
if [[ ! -f /etc/redis/redis.conf.bak.pla156 ]]; then
  cp /etc/redis/redis.conf /etc/redis/redis.conf.bak.pla156
fi
cp "${DEPLOY_ROOT}/redis/redis-retoiguana.conf" /etc/redis/redis.conf

# Workers systemd para colas documents y notifications
cp "${DEPLOY_ROOT}/systemd/retoiguana-queue-documents@.service" /etc/systemd/system/
cp "${DEPLOY_ROOT}/systemd/retoiguana-queue-notifications.service" /etc/systemd/system/
systemctl daemon-reload

echo "[6/7] Validando sintaxis de Apache, PHP-FPM y binarios DRM..."
apache2ctl configtest
php-fpm8.3 -t
php -v
qpdf --version
gs --version
which chromium chromium-browser google-chrome 2>/dev/null || true

echo "[7/7] Habilitando servicios en orden seguro (MySQL -> Redis -> PHP-FPM -> Apache -> Workers)..."
systemctl enable --now mysql
systemctl enable --now redis-server
systemctl enable --now php8.3-fpm
systemctl enable --now apache2
systemctl enable --now retoiguana-queue-documents@{1..3}.service
systemctl enable --now retoiguana-queue-notifications.service

echo "Despliegue nativo ITNN completado. Verifica certificados TLS y credenciales en /var/www/retoiguana/api/.env."
