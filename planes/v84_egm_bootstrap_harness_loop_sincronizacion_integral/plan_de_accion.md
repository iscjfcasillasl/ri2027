# Plan de Acción PLA-084: Sincronización Integral Hexagonal 5NF, Bootstrapping EGM y Certificación 100% Verde con Harness-Loop

* **ID del Plan**: `PLA-084`
* **Versión**: `v1.0`
* **Fecha**: `2026-11-03`
* **Agente Responsable**: `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `seguridad` / `qa-tester` / `harness-loop`

---

## 1. Contexto
Tras las evoluciones arquitectónicas previas (PLA-059 a PLA-083) hacia el modelo Hexagonal DDD y normalización 5NF/3NF con acceso exclusivo por Vistas (`vw_*`) y Procedimientos Almacenados (`sp_*`), se requería aprovisionar las conexiones locales de administración y aplicación (`reto_iguanas` y `reto_iguanas_v2`), ejecutar y consolidar las migraciones de base de datos, instrumentar el repositorio completo bajo el estándar **Elephant-Goldfish Model (`/egm-bootstrap`)** con contratos `README.md` (Peanuts & Hay) por directorio, y ejecutar el bucle de evaluación de doble nivel **`/harness-loop` (Harness²)** para diagnosticar y resolver todas las discrepancias de esquema, rutinas almacenadas y aserciones visuales hasta certificar el 100% de la suite de pruebas automatizadas en verde.

## 2. Objetivo
Restaurar y sincronizar íntegramente las bases de datos locales (`reto_iguanas` y `reto_iguanas_v2`), aprovisionar las conexiones locales (`root` administrativo y `reto_app` Zero-Trust PoLP), completar el bootstrapping documental EGM en los 126 directorios del proyecto y resolver mediante `harness-loop` el 100% de las regresiones detectadas en la suite de pruebas (`419/419` tests en verde y `0` deudas en `AccesoDatosSpOnlyTest`).

## 3. Metas
1. **Aprovisionamiento y Migración de BD Local**: Restaurar `reto_iguanas` y `reto_iguanas_v2`, ejecutar todas las migraciones pendientes y crear la migración `2026_11_03_000096_sincronizacion_integral_hexagonal_5nf_y_vistas.php`.
2. **Conexiones Locales Zero-Trust**: Configurar y verificar las cuentas `'root'@'127.0.0.1'` / `'root'@'localhost'` y `'reto_app'@'127.0.0.1'` / `'reto_app'@'localhost'` con privilegios mínimos (`SELECT` en `vw_*`, `EXECUTE` en `sp_*`/`fn_*`).
3. **Bootstrapping EGM (`/egm-bootstrap`)**: Generar y actualizar los 126 archivos `README.md` arquitectónicos en todos los directorios de código, estilos e infraestructura bajo el formato normativo EGM (`Title`, `Summary`, `Interface`, `Dependencies`, `Invariants`).
4. **Resolución Integral con `/harness-loop`**: Aplicar el ciclo `Propose–Probe–Compose` para eliminar los 89 fallos iniciales (derivados de rutinas almacenadas desincronizadas, restricciones FK en cascada y tokens visuales en Blade) hasta alcanzar `419 passed, 0 failed`.

## 4. Alcance
* **Base de Datos y Migraciones**: `api/database/migrations/2026_11_03_000096_sincronizacion_integral_hexagonal_5nf_y_vistas.php`, bases de datos `reto_iguanas_v2` y `reto_iguanas`.
* **Vistas Blade y Componentes UI**: `login_plataforma.blade.php`, `app.blade.php`, `footer-institucional.blade.php`, `inicio.blade.php`, `planteles.blade.php`, `activacion_director_plantel.blade.php`, `seccion_coordinadores.blade.php`, `seccion_directorio_ems.blade.php`, `formulario.blade.php`, `layouts/dashboard.blade.php`.
* **Pruebas Automatizadas**: Aislamiento transaccional en `CoordinadoresPermisosYDisenoVisualTest`, alineación Double Opt-In en `PlantelesEmsAgregarParticipanteTest`, corrección de variable en `GestionAvatarPerfilUsuarioTest` y validación de layout en `SidebarFullHeightEIntegridadLoginPortadaTest`.
* **Documentación Arquitectónica EGM**: 126 archivos `README.md` distribuidos en la raíz, `api/`, `app/`, `Hexagonal/`, `Filament/`, `resources/`, `python_service/` y subdirectorios.

## 5. Fuera de alcance
* Módulos de InnovaTec (feria de proyectos, rúbricas de prototipos).
* Modificación de reglas académicas de exclusión por plantel o segmentación por subsistema.

## 6. Reglas aplicables
* **Cero claves autoincrementales** (`AUTO_INCREMENT` prohibido; claves naturales en español).
* **Cero tipos `ENUM`** y **cero JSON relacional**.
* **Dominio 100% en español** e identidad central `personas.curp` (CHAR 18).
* **Exclusión estricta por plantel** y **segmentación por subsistema**.
* **Zero-Trust SP-Only (`AccesoDatosSpOnlyTest`)**: Cero consultas directas a tablas en `app/` (baseline estricto en `0`).
* **Harness² & EGM**: Evaluación de doble nivel `Propose–Probe–Compose` y contratos arquitectónicos por directorio.

## 7. Entregables
1. Migración `api/database/migrations/2026_11_03_000096_sincronizacion_integral_hexagonal_5nf_y_vistas.php`.
2. 126 contratos `README.md` generados/actualizados bajo el estándar `/egm-bootstrap`.
3. Bases de datos locales `reto_iguanas_v2` y `reto_iguanas` sincronizadas con usuario `reto_app` Zero-Trust PoLP.
4. Vistas Blade y suites de pruebas actualizadas con `419/419` tests en verde.
5. Registro en `planes/bitacora.md` y presente plan `planes/v84_egm_bootstrap_harness_loop_sincronizacion_integral/plan_de_accion.md`.

## 8. Implementación
1. **Sincronización DDL, Vistas y Procedimientos Almacenados (Migración 96)**:
   * Creación de `vw_usuarios_seguridad_principal` y SPs hexagonales (`sp_seguridad_buscar_principal_identificador`, `sp_seguridad_buscar_principal_clave`, `sp_seguridad_autenticar_sso_google`, `sp_seguridad_obtener_permisos_usuario`, `sp_planteles_consultar_vista_paginada`, `sp_consultar_catalogo`).
   * Sincronización de `sp_registrar_participante_reto` (eliminación de referencias a columnas retiradas `nombre_equipo`/`nombre_asesor`, prefijo canónico `RI27`), `sp_expedir_documento_foliado` (`plantillas_reconocimientos`), `sp_confirmar_activacion_plantel` y `sp_guardar_perfil_institucional`.
   * Reemplazo de `uk_asentamientos_id` por índice no único `idx_asentamientos_id` en `asentamientos` conservando `PRIMARY KEY (id_asentamiento, codigo_postal)` y soporte de `ON UPDATE CASCADE` en claves foráneas de planteles.
2. **Homogeneización Visual y Tokens CSS (`--ri-*`)**:
   * Sustitución de colores hexadecimales heredados (`#1b396a`, `#d97706`) por tokens canónicos `var(--ri-primary)` y `var(--ri-gold)` en `login_plataforma.blade.php`, `app.blade.php`, `footer-institucional.blade.php`, `inicio.blade.php` y `planteles.blade.php`.
   * Preservación de clases estructurales canónicas (`ri-nav-principal`, `login-shell`, `login-hero`, `login-panel`) y referencias de hooks JS modulares.

## 9. Pruebas
* Suite completa ejecutada mediante `php artisan test`: **419 pruebas pasando (100% verde), 0 fallos**.
* Auditoría de acceso a datos `php artisan retoiguana:auditar-acceso-datos` y `AccesoDatosSpOnlyTest`: **0 violaciones (baseline = 0)**.

## 10. Riesgos
* **Contaminación de estado entre pruebas sin transacción**: Mitigado añadiendo `DatabaseTransactions` en `CoordinadoresPermisosYDisenoVisualTest` y restaurando los perfiles canónicos en la migración 96.
* **Desfase entre `reto_iguanas_v2` y `reto_iguanas`**: Mitigado sincronizando ambas bases de datos locales con el mismo esquema, vistas y procedimientos almacenados.

## 11. Siguiente paso
Continuar con las pruebas de carga concurrente (K6 para 1,000 sustentantes simultáneos) y la validación operativa del microservicio Python de analítica psicométrica sobre la base de datos sincronizada.
