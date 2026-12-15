# Outbound Persistence Adapters (`App\Infrastructure\Adapters\Outbound\Persistence`)

## Overview
Implementaciones de los puertos de repositorio de salida utilizando procedimientos almacenados y vistas de solo lectura en MySQL/MariaDB.

## Interface
- `[StoredProcedureAspiranteRepository.php:StoredProcedureAspiranteRepository]` (`final class implements AspiranteRepositoryPort`)
  - `yaInscritoEnConvocatoria(string $curp, string $codigoConvocatoria): bool`
  - `correoRegistradoPorOtroUsuario(string $correo, string $curp): bool`
  - `registrarAspiranteAtomico(AspiranteRegistrationDTO $dto, string $folioInscripcion, string $folioParticipante, string $hashContrasena): array`
- `[StoredProcedureCatalogRepository.php:StoredProcedureCatalogRepository]` (`class implements CatalogRepositoryPort`)
  - `getByView(string $viewName): array`
- `[StoredProcedureExamenRepository.php:StoredProcedureExamenRepository]` (`final class implements ExamenRepositoryPort`)
  - `obtenerExamenPorFolio(string $folioExamen): ?object`
  - `iniciarExamenSp(string $folioExamen): ?object`
  - `guardarRespuestaSp(string $folioExamen, string $claveReactivo, string $letraOpcion, bool $esCorrecta, ?int $tiempoSegundos): void`
  - `finalizarExamenSp(string $folioExamen, string $nuevoEstado, float $calificacion): ?object`
  - `bloquearExamenParaFinalizacion(string $folioExamen): ?object`
  - `verificarYPublicarPorComite(string $folioExamen, string $curpEvaluador): ?object`
- `[StoredProcedurePlantelRepository.php:StoredProcedurePlantelRepository]` (`class implements PlantelRepositoryPort`)
  - `searchPaginatedFromView(PlantelFilterCriteriaDTO $criteria): PaginatedResult`
  - `findByClave(string $clavePlantel): ?PlantelDetailViewReadModel`
- `[StoredProcedureSecurityRepository.php:StoredProcedureSecurityRepository]` (`class implements SecurityRepositoryPort`)
  - `findByIdentifier(string $identifier): ?AuthenticatedPrincipal`
  - `findByIdentityKey(UserIdentityKey $identityKey): ?AuthenticatedPrincipal`
  - `verifyAndFetchPrincipalByGoogleSso(string $email, string $googleSub): ?AuthenticatedPrincipal`
  - `recordAccessLog(UserIdentityKey $identityKey, string $ipAddress, string $userAgent): void`
- **Concerns**: [`./Concerns/README.md`](./Concerns/README.md) - Trait `HandlesStoredProcedureCalls` para invocación PDO de procedimientos almacenados y traducción de excepciones.

## Invariants
- `[StoredProcedureCatalogRepository.php:getByView]`: Sanitiza `$viewName` con `preg_replace('/[^a-zA-Z0-9_]/', '', $viewName)` y lanza `InvalidArgumentException` si el resultado queda vacío.
- `[StoredProcedureAspiranteRepository.php:registrarAspiranteAtomico]`: Ejecuta la secuencia completa de alta de persona, inscripción académica, limpieza/asociación de ejes y creación de cuenta dentro de `DB::transaction(...)`.
- `[StoredProcedureSecurityRepository.php:hydratePrincipal]`: Hidrata cada `AuthenticatedPrincipal` consultando adicionalmente sus permisos efectivos mediante `sp_seguridad_obtener_permisos_usuario`.

## Side Effects
- `[StoredProcedureAspiranteRepository.php]`: Consulta las vistas `vw_inscripciones_aspirantes`, `vw_cuentas_acceso_identidad`, `vw_personas_identidad` e invoca `CALL sp_guardar_aspirante_persona`, `CALL sp_registrar_aspirante_academico_inscripcion`, `CALL sp_limpiar_ejes_inscripcion`, `CALL sp_asociar_eje_inscripcion` y `CALL sp_crear_o_actualizar_cuenta_aspirante`.
- `[StoredProcedureCatalogRepository.php]`: Invoca `CALL sp_consultar_catalogo(?)`.
- `[StoredProcedureExamenRepository.php]`: Consulta la vista `vw_examenes_asignados` e invoca `CALL sp_iniciar_examen`, `CALL sp_guardar_respuesta_examen`, `CALL sp_finalizar_examen`, `CALL sp_bloquear_hecho_examen` y `CALL sp_verificar_publicar_examen`.
- `[StoredProcedurePlantelRepository.php]`: Invoca `CALL sp_planteles_consultar_vista_paginada(?, ?, ?, ?, ?)`.
- `[StoredProcedureSecurityRepository.php]`: Invoca `CALL sp_seguridad_buscar_principal_identificador`, `CALL sp_seguridad_buscar_principal_clave`, `CALL sp_seguridad_autenticar_sso_google` y `CALL sp_seguridad_obtener_permisos_usuario`.

## Verification
- Run: `cd api && php artisan test`
