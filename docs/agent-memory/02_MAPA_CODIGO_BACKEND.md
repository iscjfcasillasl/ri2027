# Índice Breve de Backend y Motores (Complemento de GitNexus)

> **Regla:** No duplicar listas de métodos ni rutas aquí (eso lo resuelve GitNexus: 36,843 símbolos · 727 flujos). Mantener 1 línea por módulo/dominio (`[2026-12-08 | PLAN-000]`).

## 1. Mapa Ejecutivo por Dominio (`api/`, `python/`, `tools/`, `deploy/`)

| Módulo / Dominio | Ruta Principal | Estado | Notas Técnicas (CQRS, SPs, Integraciones) |
| :--- | :--- | :---: | :--- |
| **Domain (Núcleo Hexagonal)** | `api/app/Domain/{Entities,Exceptions,ValueObjects}/` | Activo | `AuthenticatedPrincipal`, claves naturales (`PlantelIdentityKey`, `UserIdentityKey`), cero dependencia Eloquent. |
| **Application (Puertos y UseCases)** | `api/app/Application/{DTOs,Ports,UseCases}/` | Activo (Parcial) | 5 puertos Outbound + casos de uso de examen (`IniciarOSincronizar`, `GuardarRespuesta`, `Finalizar`), aspirantes, planteles y Google SSO. |
| **Infrastructure (Adaptadores SP)** | `api/app/Infrastructure/Adapters/{Inbound,Outbound}/` | Activo | Repositorios `StoredProcedure{Examen,Plantel,Security}Repository`, `StoredProcedureUserProvider` y Livewire `PlantelDirectoryComponent`. |
| **Actions (Comandos Puntuales)** | `api/app/Actions/{Participantes,Planteles}/` | Activo | `RegistrarParticipanteAction`, `ActualizarPlantelAction`. |
| **Dominio Reconocimientos v3.4** | `api/app/Domains/Reconocimientos/` | Activo (v3.4) | `DocumentRenderService`, `DrmPasswordService`, `DynamicTokenHydratorService`, `LedgerBookService`, `RecognitionDeliveryService`, `CodigoQrService`; 100% `vw_doc_*`/`CALL sp_doc_*` + `Symfony Process` (`qpdf`/`gs`/Chromium). |
| **Dominio Publicaciones y Combos** | `api/app/Domains/Publicaciones/Services/` | Activo (v3.4) | `PublicacionComboService`, `PublicationContentValidator`, `PublicationMediaService`; 100% `vw_pub_*`/`CALL sp_pub_*` + HTMLPurifier. |
| **Services (Servicios Clásicos)** | `api/app/Services/` (+ `Planteles/`, `Rbac/`, `Workspace/`) | Activo | 39 servicios (`RbacAutorizacionService`, `ExamenCronometradoService`, `AsignadorExamenService`, `GeneradorExamenesMasivoService`, `SandboxGuardService`, `CacheInstitucionalService`, `CatalogoPostalService`). |
| **HTTP Controllers (Web + API v1)** | `api/app/Http/Controllers/` (+ `Api/V1/`) | Mixto (28) | Fachada moderna SP-Only (`SandboxExamenApiV1Controller`, `ReconocimientosStudioController`, `PublicacionesComboController`, `MisionInstintoController`, `RbacGestionController`) coexiste con legacy (`ExamController`, `EvaluatorController`, `AdminController`). |
| **HTTP Middlewares** | `api/app/Http/Middleware/` | Activo (7) | `RoleMiddleware`, `RbacPermissionMiddleware`, `BloquearEscrituraSandboxMiddleware`, `VerificarSesionUnica`, `VerificarJwtNoRevocadoMiddleware`, `NoCacheAuthMiddleware`, `SecurityHeadersMiddleware`. |
| **Filament 5 (Paneles Admin/Director)** | `api/app/Filament/{Admin,Director}/` | Híbrido | `/admin` (9 Resources) y `/director` (3 Resources); `ReactivoAuditoriaResource` e `InscripcionDirectorResource` aún mutan vía Eloquent directo. |
| **Livewire 4 (Portal y Salas)** | `api/app/Livewire/` (+ `Paginas/`, `Workspace/`) | Activo | 11 páginas públicas (`wire:navigate`), `SalaExamen`, `EvaluacionPsicometricaAspirante`, `ActivarCuenta`, `ExploradorWorkspace` (`RegistroAspirante` residual tras `PLA-117`). |
| **Models (Eloquent 5NF + Legacy)** | `api/app/Models/` (+ `Vistas/`) | Mixto (Deuda) | 68 modelos: 60 sobre PKs naturales/vistas (`User` PK `curp`, `Persona`, `Examen` -> `vw_examenes_asignados`, `Vw*`) + **8 modelos legacy en inglés** (`Exam`, `ExamSchedule`, `Category`, `Question`, `Option`, `StudentAnswer`, `ImageJustification`, `ActiveEventQuestion`). |
| **Mail (Notificaciones SMTP/CID)** | `api/app/Mail/` | Activo (7) | 7 Mailables integrados con `CorreoPlantillaInstitucionalService` (`PLA-159`). |
| **Console & Guardas Estáticas** | `api/app/Console/Commands/` y `api/app/Support/` | Activo | 10 comandos Artisan (`retoiguana:auditar-acceso-datos`, `retoiguana:publicar-tema`, `reconocimientos:verificar-entorno`), `AccesoDatosSpOnly` y `ErrorSeguro`. |
| **Rutas (`web`, `api`, `instrec_v1`, `pub_v34`)** | `api/routes/*.php` | Blindado | `[2026-12-08 | SPEC-002]` Rutas legacy `/api/examen/*` y `/api/evaluador/*` clausuradas (`410 Gone`); `/dashboard/{examen,evaluador}` redirigen a `/dashboard/admin`; nuevos endpoints `/verificador-config` y `/verificar-documento/{folio}/constancia`. |
| **Suite QA y Carga (`PHPUnit 12` + `k6`)** | `api/tests/{Feature,Unit,load}/` | Activo | 130 Feature + 7 Unit tests (incluye `Spec002ClausuraLegacyKardexPdfVerificadorYRbacTest.php` cubriendo `PLA-160..162` y `SPEC-002`) + script `api/tests/load/reto_iguana_1090.js`. |
| **Motor Python 3.12 Analítica** | `python/` (`servidor_analitica.py`, `analitica_psicometrica.py`) | Desacoplado | FastAPI (`127.0.0.1:8005`): reactivos críticos ($\ge 75\%$), Kelly 27%, biserial $r_{pbi}$, DIF subsistema y bayesiano de 5 arquetipos. (`generador_actas_constancias.py` tiene secreto fallback hardcoded). |
| **Verificador Forense y Deploy 1k** | `tools/audit_and_ranking_verifier.py` y `deploy/produccion-nativo-1k/` | Preparado | Auditoría forense `FOR-01..FOR-07` (`REPEATABLE READ + READ ONLY`) y configs nativas Apache 2.4 `mpm_event` + PHP-FPM 8.3 + MySQL 8 + Redis + `systemd` (sin Docker). |

---

## 2. Brechas Críticas de Backend Detectadas en Fase 0
1. **Punto ciego en `AccesoDatosSpOnly` (`baseline = 0` parcial):** El escáner actual solo detecta `DB::table/select/insert/update/delete` y `Model::create/update/delete` estáticos, omitiendo **179 lecturas `Model::where/find/query`** y **43 escrituras de instancia `$model->save()/update()/delete()`** en `api/app/`, además de consultas `@php DB::table('vw_*')` incrustadas en vistas Blade `seccion_*.blade.php`.
2. **Endpoints legacy en inglés clausurados `[2026-12-08 | SPEC-002]`:** `/api/examen/*` y `/api/evaluador/*` ahora responden `410 Gone` (`LEGACY_ROUTE_RETIRED`), y `guardarRespuestaExamen`/`finalizarExamenSesion` exigen titularidad estricta `OWN`. *(Pendiente en futura limpieza retirar las clases muertas `ExamController`/`EvaluatorController` y modelos legacy en inglés).*
3. **Drivers locales `file`/`sync` en `api/.env`:** Incompatibles con corrida real de `1,090 VUs` (`flock` en rate-limiters/sesiones y bloqueo SMTP síncrono en `Mail::queue`); producción y pruebas `k6` exigen `SESSION_DRIVER=redis`, `CACHE_STORE=redis` y `QUEUE_CONNECTION=redis`.
4. **Riesgo de transacciones anidadas:** 24 SPs contienen `START TRANSACTION` interno (ver `01_MAPA_ESQUEMA_BD.md`); los servicios PHP nunca deben invocarlos dentro de `DB::transaction()`.
