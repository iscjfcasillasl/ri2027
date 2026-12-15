# Application Configuration (`api/config`)

## Overview
Centralizes runtime configuration arrays for the Laravel backend of the Reto Iguana ITNN platform, including application defaults, authentication guards/providers, database connections, cache/session/queue stores, JWT settings, DomPDF rendering options, Google OAuth integration, public portal navigation menus, and the read-only workspace explorer.

## Interface
- `[app.php:timezone]` — Default application timezone (`America/Mazatlan`) and encryption cipher (`AES-256-CBC`).
- `[auth.php:guards]` — Defines `web` (`session` driver) and `api` (`jwt` driver) guards, plus user providers `users` and `sp_hexagonal` (`[auth.php:providers]`).
- `[cache.php:stores]` — Configures `array`, `database`, `file`, `memcached`, `redis`, `dynamodb`, `octane`, and `failover` cache stores.
- `[database.php:connections]` — Configures `mysql` (defaulting to `reto_iguanas` with `utf8mb4_unicode_ci` and `PDO::ATTR_EMULATE_PREPARES => false`), `sqlite`, `mariadb`, `pgsql`, `sqlsrv`, and `redis` connections.
- `[dompdf.php:options]` — Configures DomPDF rendering (`pdf_backend => 'CPDF'`, `default_paper_size => 'a4'`, `enable_php => false`, `enable_remote => false`, `chroot => realpath(base_path())`).
- `[filesystems.php:disks]` — Configures `local` (`storage/app/private`), `public` (`storage/app/public`), and `s3` storage disks.
- `[jwt.php:ttl]` — Configures JWT secret, keys, `ttl` (60 min), `refresh_ttl` (20160 min), `required_claims`, and `Lcobucci` provider.
- `[logging.php:channels]` — Configures Monolog logging channels (`stack`, `single`, `daily`, `slack`, `papertrail`, `stderr`, `syslog`, `errorlog`, `null`).
- `[mail.php:mailers]` — Configures mail transports (`smtp`, `ses`, `postmark`, `resend`, `sendmail`, `log`, `array`, `failover`, `roundrobin`).
- `[portal.php:menu_principal]` — Defines single-source navigation menus (`menu_principal`, `menu_legal`, `enlaces_externos`, `redes_sociales`, `contacto`, `lema_institucional`, `grito`) for the public portal and Filament hooks.
- `[queue.php:connections]` — Configures queue backends (`sync`, `database`, `beanstalkd`, `sqs`, `redis`, `deferred`, `background`, `failover`).
- `[sanctum.php:stateful]` — Configures stateful domains, `web` guard, and CSRF/cookie middleware for Laravel Sanctum.
- `[services.php:google]` — Configures third-party credentials including Google OAuth (`client_id`, `client_secret`, `redirect`, `redirect_local`, `allowed_domain => 'nortenayarit.tecnm.mx'`).
- `[session.php:driver]` — Configures session persistence (`file` default, 120-minute lifetime, `http_only => true`, `same_site => 'lax'`).
- `[workspace.php:habilitado]` — Configures the read-only Workspace Explorer (`roles => ['SUPER_ADMIN', 'ADM']`, `almacen => storage_path('app/workspace')`, `exclusiones`, `max_bytes_contenido`, `claves_sensibles`).

## Invariants
- `[database.php:connections.mysql]` — Enforces `strict => true`, `charset => 'utf8mb4'`, `collation => 'utf8mb4_unicode_ci'`, and `PDO::ATTR_EMULATE_PREPARES => false`.
- `[dompdf.php:options]` — Disables inline PHP execution (`enable_php => false`) and remote resource fetching (`enable_remote => false`), confining file access to `chroot => realpath(base_path())`.
- `[services.php:google.allowed_domain]` — Restricts institutional Google OAuth domain to `nortenayarit.tecnm.mx` by default.
- `[workspace.php:roles]` — Restricts workspace explorer access to `SUPER_ADMIN` and `ADM` roles and masks environment keys matching `/(PASS|SECRET|TOKEN|KEY|CREDENTIAL|AUTH)/i` (`[workspace.php:claves_sensibles]`).

## Side Effects
- None (returns declarative PHP configuration arrays read at bootstrap time via `env()` and path helpers).

## Verification
- Run: `cd api && php artisan test`
