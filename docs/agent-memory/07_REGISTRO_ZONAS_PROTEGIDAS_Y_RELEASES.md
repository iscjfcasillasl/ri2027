# Registro de Zonas Protegidas y Releases

> **Regla (`00-orquestador-maestro.md` §6):** Todo módulo `BLOQUEADO` o `PROTEGIDO` exige autorización explícita del usuario + **Justificación técnica** + **Matriz de Cascada (7 capas)** antes de editar una sola línea.

| Módulo / Zona | Ruta / Componentes Protegidos | Estado | Fecha | Motivo / Candado Técnico |
| :--- | :--- | :---: | :--- | :--- |
| `landing-home` | `GET /` · `api/app/Livewire/Paginas/Inicio.php` · `api/resources/views/livewire/paginas/inicio.blade.php` · `components/layouts/app.blade.php` · `partials/footer-institucional.blade.php` | `BLOQUEADO` | `2026-12-08` (`PLA-122/139`) | Portada institucional pública zero-scroll, carrusel separado y mapa footer aprobados. |
| `login-home` | `GET /login` · `api/app/Http/Controllers/LoginWebController.php` · `api/resources/views/auth/login_plataforma.blade.php` · `public/js/modulos/auth-portal.js` | `BLOQUEADO` | `2026-12-08` (`PLA-133/138`) | Acceso split-screen 70/30 sin scroll + Google Workspace MFA + CSP Nonce estricto aprobados. |
| `cuentas-canonicas-itnn` | Tabla `cuentas_acceso` (`es_canonico = 1`) · `trg_cuentas_acceso_proteger_canonicos_del` · `CuentasCanonicasItnnSeeder.php` | `BLOQUEADO` | `2026-12-08` (`PLA-124/138`) | Cuentas institucionales oficiales del ITNN protegidas contra eliminación física en BD y código. |
| `estudio-reconocimientos-v34` | `api/app/Domains/Reconocimientos/*` · `estudio_visual_v34.blade.php` · `seccion_plantillas_documentos.blade.php` · `estudio-visual-v34.css` · tablas `doc_*` | `DESIGN-LOCK v3.4` | `2026-12-08` (`PLA-155..162`) | Paleta (`#1B396A`, `#0F766E`, `#D4AF37`), 17 fuentes, DRM AES-256 QPDF/GS, versiones congeladas en `doc_convocatoria_plantillas` y Libro Maestro 25 reg/hoja. |
| `verificador-publico-qr` | `GET /verificar-documento/{folio?}` · `QrVerificationController.php` · `publico/verificar_documento.blade.php` | `PROTEGIDO` | `2026-12-08` (`PLA-155/162`) | Prohibición absoluta de exponer `CURP` o claves DRM en HTML/JSON público o correos. |
| `kit-modal-y-sepomex` | `components/wizard-tabs.blade.php` · `components/buscador-domicilio-sepomex.blade.php` · `public/js/core/sepomex-unificado.js` · `.ri-modal-shell` | `ESTÁNDAR OFICIAL` | `2026-12-08` (`PLA-145/148/149`) | Estándar único obligatorio para modales acoplados y captura de domicilio postal en toda la plataforma. |
