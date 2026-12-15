# Reto Iguana ITNN — Plataforma Oficial

Plataforma de la **Olimpiada del Conocimiento "Reto Iguana"** del Instituto Tecnológico
del Norte de Nayarit (ITNN): portal público, pre-registro de aspirantes, sala de
examen cronometrada, paneles administrativos y analítica de resultados.

> Documentación operativa y manuales: [`docs/manuales/README_MANUALES.md`](docs/manuales/README_MANUALES.md) · Memoria viva y SPECs: [`docs/agent-memory/05_INDEX_PLANES_Y_SPECS.md`](docs/agent-memory/05_INDEX_PLANES_Y_SPECS.md) · Gobernanza agéntica: [`GEMINI.md`](GEMINI.md) y [`AGENTS.md`](AGENTS.md) · Planes históricos: [`planes/indice_bitacoras.md`](planes/indice_bitacoras.md).

---

## 1. Stack real (verificado · `SPEC-008`)

| Componente | Versión / Estándar | Nota |
|---|---|---|
| PHP | 8.3+ (nativo PHP-FPM / XAMPP) | Tipado estricto (`declare(strict_types=1)`), cero Docker. |
| Laravel | 13.x | Arquitectura CQRS (`sp_*` -> `vw_*`), RBAC+ABAC y CSP Enforced con nonce. |
| Filament | 5.x | Paneles `admin` y `director`. |
| Livewire | 4.x | Portal público, dashboards, examen y preferencias. |
| Base de datos | MySQL 8.0+ (Prod) / MariaDB 10.4.32 (XAMPP) | BD activa: **`reto_iguanas_v2`** (cero `ENUM`, cero `AUTO_INCREMENT` en negocio). |
| CSS/JS | Tailwind CSS v4 + Vite 8 | Tokens en `tokens.css`, tema `theme-default.css` y fuentes locales `Inter`/`Montserrat`. |
| Caché / Colas / Analítica | Redis + `systemd` + Python 3.12 (`:8005`) | Configs nativas en `deploy/produccion-nativo-1k/` para picos de 1,090 VUs. |
| Autenticación API | `tymon/jwt-auth` + Google Workspace MFA | `login-home` y `landing-home` en estado `BLOQUEADO`. |

> **Configuración oficial:** la BD de trabajo activa es **`reto_iguanas_v2`**.
> La BD histórica `retoiguana` se conserva intacta como respaldo inmutable.

## 2. Estructura del repositorio

```
retoiguana/
├── GEMINI.md                  # Instrucciones maestras Kit Agéntico v4.3
├── AGENTS.md                  # Puente de gobernanza + índice GitNexus
├── .agent/                    # Reglas permanentes, 12 subagentes y 13 skills
├── deploy/produccion-nativo-1k/ # Apache 2.4, PHP-FPM 8.3, MySQL 8, Redis, systemd y k6
├── docs/
│   ├── agent-memory/          # Mapas vivos (00..10) y registro de SPECs
│   └── manuales/              # Manuales técnicos, procesos, usuario por rol y FAQ
├── planes/                    # Archivo histórico de planes y bitácoras (PLA-001..162)
├── api/                       # Aplicación Laravel (portal, dashboards, Filament)
│   ├── app/                   # Dominio, controladores, Livewire, servicios, Filament
│   ├── resources/{css,views}  # Sistema de diseño y vistas Blade/Livewire
│   ├── database/              # Migraciones, seeders, SQL
│   ├── public/                # Assets públicos (build, css/theme-default.css, logos)
│   └── tests/                 # Pest/PHPUnit (Feature, Unit, K6)
├── python/                    # Servicios de analítica/IA (complementarios)
├── scripts/                   # Automatizaciones
├── respaldos/                 # Respaldos SQL (NO versionar; contienen datos personales)
├── scratch/                   # Utilidades temporales (no producción)
└── ejemplo/                   # Proyecto de referencia histórico (fuera de alcance)
```

## 3. Puesta en marcha (XAMPP local)

```powershell
cd C:\xampp\htdocs\retoiguana\api
composer install
copy .env.example .env
php artisan key:generate
php artisan config:clear; php artisan cache:clear
npm install; npm run build
php artisan retoiguana:publicar-tema      # publica public/css/theme-default.css
```

- URL local: `http://localhost/retoiguana/api/public` (`APP_URL` en `.env`).
- BD configurada en `.env`: `DB_DATABASE=reto_iguanas_v2` (ver `docs/agent-memory/01_MAPA_ESQUEMA_BD.md`).
- Servidor alternativo: `php artisan serve` (usa `http://127.0.0.1:8000`).

## 4. Sistema de diseño visual (PLA-041)

- Documento normativo: [`docs/sistema-diseno-visual.md`](docs/sistema-diseno-visual.md).
- Fuente única de verdad: `api/resources/css/tokens.css` (paleta/semánticos) +
  `api/resources/css/themes/theme-default.css` (componentes `ri-*`).
- Bundle servido a vistas legacy: `api/public/css/theme-default.css`
  (**generado**, nunca editar). Regenerar/verificar:

```powershell
cd api
php artisan retoiguana:publicar-tema           # regenerar
php artisan retoiguana:publicar-tema --check   # CI: 0 = sincronizado
npm run build                                  # Tailwind/Vite
```

- Paleta institucional: azul marino `#11244d`, azul TecNM `#1b396a`,
  teal `#0f766e`, amarillo `#facc15`, ámbar `#f59e0b`, guinda `#9d2449`.
- Tipografía: **Inter** (texto) + **Montserrat** (títulos). Modo claro:
  superficies blancas; modo oscuro: navegación azul marino y contenido off-white.
- Los colores de la convocatoria activa (`PerfilColorConvocatoria`) sólo
  sobreescriben acentos; la navegación la definen los tokens.
- **Login home (PLA-043/044/045):** pantalla split-screen sin scroll en `/login` —
  hero con la imagen de la convocatoria (nítida arriba, scrim institucional abajo) y
  tarjeta glass con el logo del evento transparente; panel derecho angosto (29–31 %) con
  formulario detallado (logo con distintivo, chips, etiquetas legibles, botón con
  profundidad y nota de conexión segura). Layout propio `components/layouts/auth`,
  clases `login-shell/login-hero/login-panel`, inputs con `ri-input--icon-left/right` y
  capturas en `docs/capturas/`.

## 5. Pruebas

```powershell
cd api
php artisan test                  # suite completa (BD reto_iguanas_v2)
php artisan test --filter=HomogeneizacionVisual
```

La suite se ejecuta contra **`reto_iguanas_v2`** (`phpunit.xml`), la BD activa del proyecto;
muchas pruebas usan transacciones, pero la corrida puede crear datos de prueba. El
respaldo `respaldos/retoiguana_pre_reto_iguanas_*.sql` permite restaurar el estado previo
a PLA-041. **No apuntar nunca los tests a `retoiguana`** (BD histórica intacta). Se
recomienda crear una BD aislada `reto_iguanas_test` en la siguiente iteración.

## 6. Respaldos

- Directorio: `respaldos/` (excluido de VCS; contiene datos personales).
- Formato: `retoiguana_pre_reto_iguanas_<timestamp>.sql` con `--routines --triggers
  --events --single-transaction`.
- Procedimiento y evidencia: `planes/v41_homogeneizacion_visual_configuracion_reto_iguanas/evidencia_respaldo_db.md`.

## 7. Explorador del Workspace (PLA-042)

Herramienta de desarrollo integrada para **ver la estructura completa del proyecto y
analizar los cambios de los archivos editados**, con árbol, visor de código y diff
unificado al estilo de VS Code.

- URL: `http://localhost/retoiguana/api/public/workspace` (roles `SUPER_ADMIN`/`ADM`).
- Sólo lectura; `.env*` enmascarado; excluye `vendor`, `node_modules`, `storage`,
  `public/build`, `.git` y `respaldos/`.
- Instantáneas (línea base de comparación):

```powershell
cd api
php artisan retoiguana:workspace:instantanea "Cierre de sprint"   # captura estado actual
php artisan retoiguana:workspace:instantanea --listar            # historial
```

Guía completa: [`docs/explorador-workspace.md`](docs/explorador-workspace.md).

## 8. Planteles participantes y actores del evento (PLA-046)

- **Inscripción por convocatoria** (Admin → Convocatorias → pestaña *Planteles participantes*):
  buscar el CCT en el padrón EMS, completar dirección/teléfono/logo y designar o crear al
  director y al coordinador del plantel. Se valida **un director activo por plantel** con
  periodos históricos y **un coordinador activo en un solo plantel**.
- **Panel Director** (`/director`): *Docentes del plantel* (alta por CURP con materias de los
  ejes convocados; crea cuenta `DOC_EVAL` con activación) y *Validación de aspirantes*
  (el coordinador `COORD` valida identidad y asigna número de control; ABAC por plantel).
- **Servicios**: `api/app/Services/Planteles/` (`InscripcionPlantelConvocatoriaService`,
  `DirectorPlantelService`, `DocentePlantelService`, `CoordinadorPlantelService`).
- **Datos**: migración `2026_10_22_000046_planteles_participantes_por_convocatoria.php`
  (`convocatoria_planteles_participantes`, `convocatoria_ejes`,
  `convocatoria_docentes_plantel`, `docente_materias`, `plantel_coordinadores`,
  columnas `vigente` con índices únicos y número de control en el historial de alumnos).
- **Pruebas**: `PlantelesParticipantesConvocatoriaTest`, `PlantelesParticipantesAdminTest`,
  `DocentesCoordinadorPlantelTest`, `DocentesCoordinadorPanelTest`.

- **UI del dashboard (PLA-047):** chrome sin líneas en header/sidebar, etiquetas de menú
  cortas y encabezados de página compactos; pantalla de Planteles EMS simplificada con
  KPIs reales, filtro por defecto «Todos los estados» y padrón nacional (32 entidades).
  Captura: `docs/capturas/planteles-ems-2027.png`.
- **Sidebar colapsado y KPIs por fase (PLA-048):** el submenú se despliega inline bajo el
  icono padre en modo colapsado (sólo iconos, sin panel flotante); Planteles EMS muestra
  **Planteles inscritos**, **Participantes activos**, **Subsistemas participantes** y el
  badge de **Fase 1/Fase 2** de la convocatoria activa. Capturas:
  `docs/capturas/sidebar-colapsado-2027.png` y `docs/capturas/planteles-ems-2027.png`.
- **Inscripción de plantel (PLA-049):** wizard ancho `7xl` en Admin → Convocatorias →
  Planteles participantes, con ubicación por catálogo postal, alta/búsqueda de director por
  CURP y correo de activación; formularios con bordes rectos (radios 2–4 px).
- **Direcciones normalizadas y convocatoria única (PLA-050):** `planteles_medio_superior` ya
  no almacena `entidad`/`municipio`/`localidad`; se hidratan por `id_asentamiento` +
  `codigo_postal` desde los catálogos geográficos. Sólo puede haber una convocatoria activa
  (hook de modelo + evento diario + comando `convocatorias:desactivar-vencidas`). El dashboard
  muestra KPIs reales del pivote y permite **Inscribir** un plantel del padrón en la
  convocatoria activa. Respaldo previo:
  `respaldos/retoiguanas_pre_plaz050_20261022_203713.sql`.

- **Recuperación y restablecimiento de contraseña (PLA-051):** ambas pantallas usan el
  mismo split-screen del login home (póster de la convocatoria + panel derecho sin scroll);
  el campo detecta CURP o correo y ajusta tipografía, longitud, teclado e icono sin
  superposición. Capturas: `docs/capturas/recuperacion-contrasena-2027.png` y
  `docs/capturas/restablecer-contrasena-2027.png`.
- **Recuperación del Super Admin y contraseñas no reutilizables (PLA-052):** la búsqueda
  por correo/CURP es insensible a mayúsculas y espacios; `historial_contrasenas` guarda
  hashes Bcrypt y bloquea la contraseña actual o cualquiera de las últimas 10 utilizadas.
  La cuenta `admin_service@nortenayarit.tecnm.mx` quedó activa con rol `ADM` (Super Admin).
- **Planteles EMS operativo y diseño compacto (PLA-053):** la página muestra únicamente los
  planteles inscritos en la convocatoria activa y permite agregarlos desde el padrón con
  búsqueda por CP/subsistema/estado→municipio→localidad; el director actual se puede
  mantener, actualizar o agregar con correo de activación. Se compactaron 20 módulos del
  dashboard y el shell admin. Capturas: `docs/capturas/planteles-inscritos-2027.png` y
  `docs/capturas/planteles-agregar-2027.png`.
- **Rutas del dashboard protegidas (PLA-054):** `/dashboard/admin`, la carga modular,
  preferencias y todos los endpoints de Planteles EMS exigen sesión autenticada; una sesión
  vencida redirige al login en lugar de mostrar «Perfil Institucional» y responder 403.
- **Filtros en cascada y baja/validación de participantes (PLA-055):** Planteles EMS muestra
  localidad/municipio/estado; el alta busca por Estado→Municipio→Localidad y Subsistema en
  una sola fila, agrega por fila y cierra con **Terminar**; las filas de participantes
  permiten **Quitar** (BAJA si hay alumnos, eliminado si no) y **Validar** (CONF).
- **Edición de plantel con componente CP (PLA-056):** modal ancho sin scroll vertical con
  CCT/nombre/subsistema/régimen, componente reutilizable `componente_cp_asentamiento`,
  calle/teléfono/correo persistidos en `planteles_medio_superior`, y director/logotipo.
  Captura: `docs/capturas/planteles-editar-2027.png`.
- **Componente CP completo (PLA-057):** busca en `vista_consulta_codigo_postal` por CP,
  estado, municipio, localidad o término; devuelve id_asentamiento/código postal y la
  descripción concatenada (asentamiento, tipo, ciudad, municipio, estado, CP), hidratando
  el plantel; la búsqueda se activa al enfocar/hacer clic o pulsar **Cambiar**.
- **Componente CP reparado y preregistro filtrado (PLA-058):** el modal Editar Plantel usa
  tabs C.P./Colonia y Estado/Municipio, resumen con **Cambiar**, lista alfabética con badge
  CP y selección que hidrata id/CP; el preregistro sólo sugiere escuelas inscritas
  (PROP/CONF) en la convocatoria activa. Captura:
  `docs/capturas/planteles-componente-cp-2027.png`.
- **Normalización 5FN y atomicidad (PLA-059, Fases 1–4 y Fase 5 en curso):**
  `esquema_versiones` (`5FN-5.3` actual); listas CSV normalizadas; recursos gráficos
  institucionales como única fuente de verdad; perfil, recuperación de contraseña y docentes
  por vistas/SP; asignación de examen 5FN en `examenes_hechos` con `vw_examenes_asignados`
  (tabla legacy retirada); auditoría atómica integrada; guard de acceso a datos con baseline
  de 166 accesos directos y comando `retoiguana:auditar-acceso-datos`. Las vistas
  `vw_planteles_participantes_postal`, `vw_alumnos_inscritos_resultados` y el agregado de
  docentes ya alimentan preregistro, resultados y planteles. Quedan la migración global a
  vistas/SP y el usuario restringido en la Fase 5b
  (`planes/v59_normalizacion_5fn_atomicidad/`).

## 9. Convenciones

- Dominio en español, claves naturales (sin autoincrementales), sin `ENUM`, sin JSON
  como relación estructural, `CURP` como identidad central (ver `AGENTS.md`).
- Cada cambio técnico se registra en `planes/bitacora.md` con su plan versionado.
- No se introducen módulos de InnovaTec en esta etapa.

---

## 10. Subdirectories & System Boundaries (EGM Root Blueprint)

- [api](./api/README.md) — Aplicación principal Laravel 13 / PHP 8.3+ que aloja la arquitectura hexagonal (`Domain`, `Application`, `Infrastructure`), paneles Filament v5 (`Admin` y `Director`), componentes Livewire 4, vistas Blade, migraciones 5NF, procedimientos almacenados (`sp_*`) y vistas de lectura (`vw_*`).
- [python](./python/README.md) — Servicios analíticos y scripts ETL en Python 3.11+ para detección psicométrica de reactivos críticos (índice de error $\ge 75\%$), extracción del catálogo nacional SEP de planteles EMS y generación documental oficial (`.docx`).
- [scripts](./scripts/README.md) — Scripts de administración DevOps y respaldos transaccionales automatizados de MySQL/MariaDB (`backup_mysql.sh`) con verificación criptográfica SHA-256.

## 11. Global Invariants

- **Identidad Natural y 5NF Estricta**: Prohibido el uso de claves primarias autoincrementales (`AUTO_INCREMENT`), tipos `ENUM` o estructuras relacionales en JSON. Toda entidad del dominio se nombra 100% en español y se articula en torno a claves naturales (`personas.curp` de 18 caracteres, `clave_plantel`, `codigo_subsistema`, `codigo_convocatoria`, `folio_inscripcion`, `folio_examen`, `clave_reactivo`).
- **Exclusión Estricta por Plantel y Segmentación por Subsistema**: En el ensamble de exámenes (`AsignadorExamenService`, `sp_ensamblar_examen_alumno`) y en la calificación por docentes (`trg_validar_exclusion_plantel_evaluador`), ningún alumno puede recibir ni ser evaluado en reactivos cuyo autor o evaluador pertenezca al mismo plantel activo del sustentante (`clave_plantel_autor <> clave_plantel_alumno`), filtrando exclusivamente reactivos aprobados del subsistema correspondiente.
- **Preservación Histórica e Inmutabilidad**: Los cambios de adscripción de alumnos, docentes, coordinadores y directores de plantel se conservan en tablas históricas (`historial_alumnos_plantel`, `historial_docentes_plantel`, `historial_directores_plantel`, `plantel_coordinadores`, `historial_titularidad_cuentas`) cerrando periodos previos sin borrado físico.
- **Zero-Trust PoLP y Acceso Soberano vía SP/Vistas**: La capa de aplicación (`api/app/`) ejecuta mutaciones exclusivamente mediante procedimientos almacenados (`CALL sp_*`) y lecturas mediante vistas inmutables (`vw_*`), auditado estáticamente por `AccesoDatosSpOnly` (0 deuda técnica) y respaldado por el usuario de base de datos de mínimo privilegio (`reto_app`).
- **Seguridad de Credenciales y Sesión Única**: Todas las contraseñas se almacenan con hash Bcrypt/Argon2 verificando el historial de las últimas 10 contraseñas (`historial_contrasenas`); los inicios de sesión concurrentes invalidan sesiones previas mediante `token_sesion_activa` preservando el progreso de exámenes en curso.

## 12. Global Side Effects

- **Persistencia Transaccional MySQL/MariaDB**: Ejecución de procedimientos almacenados (`CALL sp_*`), triggers de auditoría atómica 5NF (`bitacora_auditoria_sistema`, `eventos_auditoria`) y consultas sobre vistas consolidadas en la base de datos `reto_iguanas` / `reto_iguanas_v2`.
- **Despacho de Correo Institucional y OAuth 2.0**: Envío de notificaciones transaccionales SMTP/Queue (`ActivacionDirectorPlantelMailable`, `NotificacionPreRegistroMailable`, `NotificacionCodigoMfaMailable`, `NotificacionRecuperacionMailable`) e intercambio de tokens OAuth 2.0 con Google Workspace (`@nortenayarit.tecnm.mx` / `@tecnm.mx`).
- **Almacenamiento en Disco Público y Snapshots**: Escritura de logotipos institucionales, portadas, plantillas de diplomas, avatares de usuario, paquetes CSS compilados (`api/public/css/theme-default.css`) e instantáneas de comparación del workspace (`api/storage/app/workspace-snapshots`).

## 13. System Verification

```powershell
cd C:\xampp\htdocs\retoiguana\api
php artisan migrate --force
php artisan retoiguana:publicar-tema --check
php artisan retoiguana:auditar-acceso-datos
php artisan test
```

"# ri2027" 
