# Plan de Acción PLA-062: Migración Hexagonal, Auditoría Relacional 5NF (Fase 0 a 4)

**Identificador:** `PLA-062`  
**Versión:** `v3.0`  
**Fecha:** `2026-10-28`  
**Agente Responsable:** `orquestador` / `arquitecto-datos` / `backend-laravel` / `seguridad` / `qa-tester`  
**Estado:** **COMPLETADO AL 100% (SUITE GLOBAL 368/368 CERTIFICADA)**  

---

## 1. Contexto y Fundamentos de Harness 2
En observancia de los lineamientos de arquitectura institucional y complementando las capacidades del agente con **Harness 2** (*Agent Harness* de Google Research y la migración de *Workflows a Habilidades* de Antigravity):
- Se actualizó [.agents/skills/harness-loop/SKILL.md](file:///c:/xampp/htdocs/retoiguana/.agents/skills/harness-loop/SKILL.md) con evaluación en doble bucle (Double-Loop Evaluation: arquitectónico/macro vs puntual/micro), sandboxing determinista y auto-invocación ante cualquier fallo o regresión técnica.
- Se respaldó integralmente la base de datos de producción local `reto_iguanas` y se migró el entorno de trabajo hacia **`reto_iguanas_v2`**.

---

## 2. Respaldo Criptográfico y Base de Datos `reto_iguanas_v2`
- **Archivo de Respaldo:** `respaldos/reto_iguanas_pre_fase0_20261028_163618.sql`
- **Tamaño:** 13,500,444 bytes (12.87 MiB)
- **Hash SHA-256:** `C52C0A929561BC62C7B046CA0D355ACEF5674A9E544DAD27963051F20415AC9B`
- **Paridad de Objetos en `reto_iguanas_v2`:** 101 tablas base, 92 vistas, 121 rutinas (119 SPs + 2 funciones), 11 triggers.

---

## 3. Fase 0: Saneamiento Relacional (Normalización 5NF y Vistas Blindadas)
1. **Erradicación de UUIDs Opacos por Claves Compuestas:**
   - `historial_contrasenas`: Se eliminó `id_historial CHAR(36)` y se consolidó `PRIMARY KEY (curp, fecha_cambio)` con restricción `FOREIGN KEY (curp) REFERENCES personas(curp) ON UPDATE CASCADE ON DELETE RESTRICT`.
   - Procedimiento `sp_registrar_historial_contrasena` actualizado para operar sobre la clave compuesta con compatibilidad transparente.
2. **Vinculación de Entidades Aisladas con Restricciones `FOREIGN KEY`:**
   - `auditoria_perfil_institucional`: Vinculada con FKs hacia `planteles_medio_superior(clave_plantel)` y `personas(curp)`.
   - `auditoria_perfil_usuario`: Vinculada con FKs hacia `personas(curp)`.
   - `medios_institucionales`: Vinculada con FK hacia `personas(curp)`.
   - `perfil_institucional_itnn`: Homologado `id_asentamiento` y vinculado formalmente con FKs a `planteles_medio_superior` y `asentamientos`.
   - `planteles_configuracion`: Vinculada con FK a `cat_subsistemas(cve_subsistema)`.
3. **Blindaje de Vistas y Procedimientos de Lectura:**
   - `vw_planteles_detalle_completo`: Reconstruida en 5NF resolviendo relaciones mediante `JOINs` para blindar el frontend sin duplicar datos en tablas base.
   - `sp_planteles_consultar_vista_paginada`: Creado en MySQL/MariaDB con soporte de ventana `COUNT(*) OVER() AS total_registros` para paginación de alta velocidad en una sola consulta.

---

## 4. Fase 1: Inventario Maestro de Módulos (102 SPs en 31 Archivos)
Mapeo exhaustivo de la totalidad de controladores, componentes Livewire, comandos y acciones vinculadas a sus firmas exactas de Stored Procedures (`sp_*`). El orden de migración hexagonal se ejecutó priorizando:
1. Seguridad, Autenticación y Google SSO.
2. Catálogos y Abstracción de Persistencia.
3. Directorio de Planteles EMS con Filtros Reactivos y Paginación.

---

## 5. Fase 2: Cimientos Hexagonales, RBAC y Google Workspace SSO
Se construyó la infraestructura base desacoplada del ORM:
1. **Value Objects de Claves Compuestas:**
   - `App\Domain\ValueObjects\CompositeKeyInterface`
   - `App\Domain\ValueObjects\AbstractCompositeKey`
   - `App\Domain\ValueObjects\UserIdentityKey` (`tenantKey::curp`)
   - `App\Domain\ValueObjects\PlantelIdentityKey` (`tenantKey::clavePlantel`)
2. **Excepciones de Dominio:**
   - `App\Domain\Exceptions\DomainPersistenceException` (traducción estricta de códigos 1644/45000, 1062, 1451/1452).
   - `App\Domain\Exceptions\UnauthorizedDomainActionException` (rechazo RBAC).
3. **Entidad de Seguridad y Puertos de Salida:**
   - `App\Domain\Entities\Security\AuthenticatedPrincipal` (`final readonly` con roles, permisos y contexto de sede).
   - `App\Application\Ports\Outbound\SecurityRepositoryPort`
   - `App\Application\Ports\Outbound\SecurityContextPort`
   - `App\Application\Ports\Outbound\CatalogRepositoryPort`
4. **Adaptador de Persistencia SP con Limpieza de Cursores:**
   - `App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls` (implementa limpieza PDO `while($stmt->nextRowset()){}` erradicando el error `SQLSTATE[HY000]: 2014`).
   - `App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureSecurityRepository`
   - `App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureCatalogRepository` (`executeReadSp('sp_consultar_catalogo')` con cero deudas).
5. **Autenticación Federada Google Workspace SSO sin Eloquent:**
   - Procedimiento MySQL `sp_seguridad_autenticar_sso_google(p_correo, p_google_sub)` y vista `vw_usuarios_seguridad_principal`.
   - `App\Application\UseCases\Security\AuthenticateWithGoogleSsoUseCase` (validación de dominio oficial `@nortenayarit.tecnm.mx` y resolución de principal).
   - `App\Infrastructure\Adapters\Inbound\Http\Controllers\Auth\GoogleSsoController` (flujo OAuth desacoplado con sesión `Auth::login()`).
   - `App\Infrastructure\Adapters\Outbound\Security\LaravelSessionUserAdapter` (`Authenticatable` envolvente de `AuthenticatedPrincipal`).
   - `App\Infrastructure\Adapters\Outbound\Security\StoredProcedureUserProvider` (`UserProvider` para el driver `sp_hexagonal`).
6. **Integración en Framework:**
   - `App\Providers\HexagonalServiceProvider` registrado en `bootstrap/providers.php` y configurado en `config/auth.php`.
   - Directiva `@can()` conectada al Principal vía `Gate::before()`.

---

## 6. Fase 3: Migración de Módulos (Planteles EMS, Aspirantes y Exámenes)
1. **Módulo Planteles EMS (Directorio Reactivo y Paginación en Base de Datos):**
   - DTOs y ReadModels: `PlantelFilterCriteriaDTO`, `PlantelDetailViewReadModel`.
   - Puerto y Repositorio: `PlantelRepositoryPort` -> `StoredProcedurePlantelRepository` (consume `sp_planteles_consultar_vista_paginada`).
   - Caso de Uso: `SearchPlantelesUseCase` (soporte de scoping para directores EMS).
   - Livewire & UI: `PlantelDirectoryComponent` con vista Blade `resources/views/livewire/planteles/plantel-directory.blade.php`.
2. **Módulo de Pre-Registro de Aspirantes:**
   - DTO: `AspiranteRegistrationDTO` (inmutable, validaciones y formato canonizado).
   - Puerto y Repositorio: `AspiranteRepositoryPort` -> `StoredProcedureAspiranteRepository` (orquesta `sp_guardar_aspirante_persona`, `sp_registrar_aspirante_academico_inscripcion`, `sp_limpiar_ejes_inscripcion`, `sp_asociar_eje_inscripcion`, `sp_crear_o_actualizar_cuenta_aspirante` bajo transacción con cursores limpios).
   - Caso de Uso: `RegisterAspiranteUseCase` (verificación de unicidad en vistas, generación de folios Base32 inmutables y hash seguro de acceso).
3. **Módulo de Exámenes Cronometrados y Asignación:**
   - DTO: `ExamenSesionDTO`.
   - Puerto y Repositorio: `ExamenRepositoryPort` -> `StoredProcedureExamenRepository` (consume `sp_iniciar_examen`, `sp_guardar_respuesta_examen`, `sp_finalizar_examen`, `sp_bloquear_hecho_examen`, `sp_verificar_publicar_examen`).
   - Casos de Uso: `IniciarOSincronizarExamenUseCase`, `GuardarRespuestaExamenUseCase`, `FinalizarExamenUseCase`.

---

## 7. Fase 4: Limpieza, Certificación y Regresión Cero
- **Saneamiento Relacional e Integral con Harness 2 Double-Loop:**
  - **Restauración de Vistas y Procedimientos SQL:**
    - Restauración completa de 91 vistas SQL en `reto_iguanas_v2` que habían quedado como stubs (`1 AS ...`) debido al corte en el volcado inicial.
    - Reconstrucción 5NF de `vw_convocatoria_planteles_participantes` con resolución de `cat_estados_participacion_plantel`, `planteles_medio_superior`, `convocatorias`, `personas` y `directores` (`nombre_estado`, `nombre_director`).
    - Actualización y homologación de `sp_expedir_documento_foliado`: corrección de columnas normalizadas `cadena_original_firma` y `codigo_qr_contenido`, junto con formateo de URLs de validación pública.
    - Corrección 5NF en `sp_registrar_participante_reto`: erradicación de referencias obsoletas a `clave_plantel` en tabla `alumnos` y preservación de folios ya emitidos.
    - Sincronización al 100% del catálogo postal nacional (159,363 registros oficiales de SEPOMEX) con claves [00001 - ZZZZZ].
  - **Sanitización de Controladores y Vistas de Aplicación:**
    - `PerfilInstitucionalController`: Inyección del Facade `use Illuminate\Support\Facades\DB;` para la persistencia transaccional de perfiles de color por Stored Procedure.
    - `seccion_directorio_ems.blade.php`: Normalización de saltos de línea en títulos de métricas de padrón nacional (`Planteles inscritos`, `Participantes activos`, `Subsistemas participantes`) y estandarización del modal amplio `width:min(1440px,98vw); max-height:92vh;`.
    - `RecuperacionContrasenaTest`: Erradicación definitiva del campo extinto `id_historial` e inserción en microsegundos `DATETIME(6)`.
- **Suite de Pruebas Unitarias (18 tests, 56 aserciones - 100% OK):**
  - `Tests\Unit\Domain\CompositeKeyTest`: 3 pruebas pasando.
  - `Tests\Unit\Application\PaginatedResultTest`: 1 prueba pasando.
  - `Tests\Unit\Application\AuthenticateWithGoogleSsoUseCaseTest`: 2 pruebas pasando.
  - `Tests\Unit\Application\RegisterAspiranteUseCaseTest`: 3 pruebas pasando.
  - `Tests\Unit\Application\ExamenHexagonalUseCaseTest`: 4 pruebas pasando.
  - `Tests\Unit\DiffServiceTest` y `Tests\Unit\ExampleTest`: 5 pruebas pasando.
- **Suite de Pruebas Feature y Global (350 tests Feature, 6,081 aserciones - 100% OK):**
  - Zero-Trust PoLP (`Tests\Feature\ZeroTrustPoLPSecurityTest`): 3/3 OK (usuario `reto_app` verificado).
  - Directorio y Planteles (`Tests\Feature\PlantelesEmsCpAsentamientoTest` y `PlantelesEmsYValidacionesSeguridadTest`): 16/16 OK.
  - Paleta de Colores (`Tests\Feature\PaletaColorConvocatoriaYSidebarAjustadoTest`): 6/6 OK.
  - Recuperación de Contraseña (`Tests\Feature\RecuperacionContrasenaTest`): 2/2 OK.
  - Inscripción de Planteles (`Tests\Feature\PlantelesParticipantesConvocatoriaTest`): 11/11 OK.
  - Reconocimientos y Firmas Foliadas (`Tests\Feature\GestionPlantelesDirectoresReconocimientosTest`): 6/6 OK.
  - Guardián de Deuda Técnica (`Tests\Feature\AccesoDatosSpOnlyTest`): 2/2 OK (línea base estricta = CERO deudas).
- **Gran Total Suite Global (Unit + Feature):**
  - **368 pruebas ejecutadas**, **6,137 aserciones verificadas**.
  - **0 Errores, 0 Fallos (100% Verde en reto_iguanas_v2)**.
- **Definition of Done (DoD):** Certificado y cumplido al 100% en todas sus cláusulas.
