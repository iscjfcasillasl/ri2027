<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Models\Convocatoria;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use App\Services\CatalogoPostalService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Inscripción de planteles de Educación Media Superior a una convocatoria y
 * gestión de su participación (Fase F1/F2 · PLA-046).
 *
 * Reglas de negocio:
 *  - Un plantel puede participar en varias convocatorias a la vez (el pivote
 *    se identifica por la llave compuesta convocatoria + plantel).
 *  - La inscripción nunca duplica el pivote: si ya existe, se actualizan datos
 *    y observaciones.
 *  - La participación inicia en estado `PROP` (propuesto) y solo el Comité la
 *    confirma (`CONF`) o la da de baja lógicamente (`BAJA`).
 *  - La configuración del plantel se completa/actualiza en la misma
 *    transacción que la inscripción.
 *  - La designación del director responsable se delega a DirectorPlantelService
 *    (cuenta de acceso DIR_PLANT, exclusividad de periodo vigente).
 */
class InscripcionPlantelConvocatoriaService
{
    /** Estado inicial de una participación. */
    public const ESTADO_PROPUESTO = 'PROP';

    /** Estado de participación validada por el Comité. */
    public const ESTADO_CONFIRMADO = 'CONF';

    /** Estado de baja lógica. */
    public const ESTADO_BAJA = 'BAJA';

    /** Estado de rechazo. */
    public const ESTADO_RECHAZADO = 'RECH';

    public function __construct(
        private readonly DirectorPlantelService $directorPlantelService
    ) {}

    /**
     * Busca planteles de EMS por clave (CCT) o por nombre, con su subsistema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarPlantel(string $termino, int $limite = 20): array
    {
        $termino = trim($termino);
        if ($termino === '') {
            return [];
        }

        $limite = max(1, min($limite, 50));
        $patron = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $termino) . '%';

        $registros = DB::table('vw_planteles_busqueda_completa')
            ->whereNull('deleted_at')
            ->where('activo', 1)
            ->where(function ($consulta) use ($patron): void {
                $consulta->where('clave_plantel', 'like', $patron)
                    ->orWhere('nombre', 'like', $patron);
            })
            ->orderByRaw('CASE WHEN clave_plantel = ? THEN 0 ELSE 1 END', [$termino])
            ->orderBy('nombre')
            ->limit($limite)
            ->get();

        return $registros->map(static fn (object $registro): array => (array) $registro)->all();
    }

    /**
     * Inscribe un plantel en una convocatoria (estado PROP) y, opcionalmente,
     * designa a su director responsable.
     *
     * @param  array<string, mixed>  $datos  calle_y_numero, telefono_contacto,
     *                                       telefono_principal (10 dígitos),
     *                                       correo_contacto, sitio_web, ruta_logotipo,
     *                                       fecha_verificacion_datos, observaciones.
     * @param  array<string, mixed>|null  $director  ['curp' => ..., nombre, primer_apellido,
     *                                               segundo_apellido, correo, telefono,
     *                                               fecha_nacimiento, codigo_genero,
     *                                               oficio_designacion]
     * @return array{codigo_convocatoria: string, clave_plantel: string, estado: string, configuracion_creada: bool, director: array<string, mixed>|null}
     */
    public function inscribir(
        string $codigoConvocatoria,
        string $clavePlantel,
        array $datos = [],
        ?array $director = null
    ): array {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $clavePlantel = trim($clavePlantel);
        $this->validarConvocatoriaYPlantel($codigoConvocatoria, $clavePlantel);

        return DB::transaction(function () use ($codigoConvocatoria, $clavePlantel, $datos, $director): array {
            $configuracionExistente = DB::table('vw_planteles_configuracion_detalle')
                ->where('clave_plantel', $clavePlantel)
                ->exists();

            $this->sincronizarConfiguracion($clavePlantel, $datos);

            $participacion = DB::table('vw_convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->where('clave_plantel', $clavePlantel)
                ->first();

            $nuevoEstado = self::ESTADO_PROPUESTO;
            $observaciones = $this->limpiarTexto($datos['observaciones'] ?? null);

            if ($participacion !== null) {
                if (array_key_exists('observaciones', $datos)) {
                    $observaciones = $this->limpiarTexto($datos['observaciones']);
                } else {
                    $observaciones = $participacion->observaciones;
                }

                if (! in_array($participacion->codigo_estado, [self::ESTADO_BAJA, self::ESTADO_RECHAZADO], true)) {
                    $nuevoEstado = $participacion->codigo_estado;
                }
            }

            DB::select('CALL sp_inscribir_plantel_convocatoria(?, ?, ?, ?, ?)', [
                $clavePlantel,
                $codigoConvocatoria,
                null,
                $observaciones,
                $nuevoEstado,
            ]);

            $resultadoDirector = null;

            if ($director !== null) {
                $resultadoDirector = $this->designarDirectorResponsable($codigoConvocatoria, $clavePlantel, $director);
            }

            $estado = (string) DB::table('vw_convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->where('clave_plantel', $clavePlantel)
                ->value('codigo_estado');

            return [
                'codigo_convocatoria' => $codigoConvocatoria,
                'clave_plantel' => $clavePlantel,
                'estado' => $estado,
                'configuracion_creada' => ! $configuracionExistente,
                'director' => $resultadoDirector,
            ];
        });
    }

    /**
     * Valida (confirma) la participación de un plantel en una convocatoria.
     */
    public function validar(string $codigoConvocatoria, string $clavePlantel, string $curpUsuario): void
    {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $clavePlantel = trim($clavePlantel);
        $curpUsuario = strtoupper(trim($curpUsuario));

        $this->validarConvocatoriaYPlantel($codigoConvocatoria, $clavePlantel);
        $this->exigirParticipacion($codigoConvocatoria, $clavePlantel);

        if ($curpUsuario === '' || ! User::query()->where('curp', $curpUsuario)->exists()) {
            throw new DomainException(
                "La CURP {$curpUsuario} no corresponde a una cuenta de acceso vigente; no es posible registrar la validación."
            );
        }

        DB::select('CALL sp_validar_participacion_plantel(?, ?, ?)', [
            $codigoConvocatoria,
            $clavePlantel,
            $curpUsuario,
        ]);
    }

    /**
     * Actualiza la ubicación oficial del plantel usando el catálogo postal
     * (código postal + id de asentamiento). El catálogo resuelve asentamiento,
     * municipio, ciudad y entidad; la configuración del plantel se sincroniza
     * en la misma transacción.
     *
     * @return array{clave_plantel: string, codigo_postal: string, id_asentamiento: string, asentamiento: string, municipio: string, estado: string, ciudad: string}
     */
    public function actualizarUbicacionPlantel(string $clavePlantel, string $codigoPostal, string $idAsentamiento): array
    {
        $clavePlantel = trim($clavePlantel);
        $codigoPostal = trim($codigoPostal);
        $idAsentamiento = trim($idAsentamiento);

        if ($clavePlantel === '') {
            throw new DomainException('Debe indicar la clave del plantel (CCT).');
        }

        if (! preg_match('/^[0-9]{5}$/', $codigoPostal)) {
            throw new DomainException('El código postal debe contener exactamente 5 dígitos numéricos.');
        }

        if ($idAsentamiento === '') {
            throw new DomainException('Debe seleccionar un asentamiento del catálogo postal.');
        }

        $plantel = PlantelMedioSuperior::query()
            ->where('clave_plantel', $clavePlantel)
            ->whereNull('deleted_at')
            ->first();

        if ($plantel === null) {
            throw new DomainException(
                "El plantel con CCT {$clavePlantel} no existe o se encuentra dado de baja en el catálogo institucional."
            );
        }

        $detalle = app(CatalogoPostalService::class)->obtenerDetalleAsentamiento($idAsentamiento);

        if ($detalle === null) {
            throw new DomainException(
                "El asentamiento {$idAsentamiento} no existe en el catálogo postal."
            );
        }

        if ((string) $detalle['codigo_postal'] !== $codigoPostal) {
            throw new DomainException(
                "El asentamiento {$idAsentamiento} no corresponde al código postal {$codigoPostal}."
            );
        }

        return DB::transaction(function () use ($clavePlantel, $codigoPostal, $idAsentamiento, $detalle): array {
            DB::select('CALL sp_actualizar_ubicacion_plantel_postal(?, ?, ?)', [
                $clavePlantel,
                $codigoPostal,
                $idAsentamiento,
            ]);

            return [
                'clave_plantel' => $clavePlantel,
                'codigo_postal' => $codigoPostal,
                'id_asentamiento' => $idAsentamiento,
                'asentamiento' => (string) $detalle['asentamiento'],
                'municipio' => (string) $detalle['municipio'],
                'estado' => (string) $detalle['estado'],
                'ciudad' => (string) $detalle['ciudad'],
            ];
        });
    }

    /**
     * Da de baja lógicamente la participación de un plantel (no borra el registro).
     */
    public function darDeBaja(
        string $codigoConvocatoria,
        string $clavePlantel,
        ?string $curpUsuario = null,
        string $motivo = ''
    ): void {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $clavePlantel = trim($clavePlantel);

        $this->validarConvocatoriaYPlantel($codigoConvocatoria, $clavePlantel);
        $participacion = $this->exigirParticipacion($codigoConvocatoria, $clavePlantel);

        $actualizaciones = ['codigo_estado' => self::ESTADO_BAJA];

        if ($curpUsuario !== null && trim($curpUsuario) !== '') {
            $curpUsuario = strtoupper(trim($curpUsuario));
            if (! User::query()->where('curp', $curpUsuario)->exists()) {
                throw new DomainException(
                    "La CURP {$curpUsuario} no corresponde a una cuenta de acceso vigente; no es posible registrar la baja."
                );
            }

            $actualizaciones['curp_valido_por'] = $curpUsuario;
        }

        $motivo = $this->limpiarTexto($motivo);
        if ($motivo !== null) {
            $observacionPrevia = $this->limpiarTexto($participacion->observaciones ?? null);
            $actualizaciones['observaciones'] = $observacionPrevia !== null
                ? mb_substr($observacionPrevia . ' | ' . $motivo, 0, 500)
                : mb_substr($motivo, 0, 500);
        }

        DB::select('CALL sp_dar_de_baja_participacion_plantel(?, ?, ?, ?)', [
            $codigoConvocatoria,
            $clavePlantel,
            $curpUsuario,
            $motivo,
        ]);
    }

    /**
     * Devuelve la participación del plantel en la convocatoria (o null).
     */
    public function participacion(string $codigoConvocatoria, string $clavePlantel): ?object
    {
        return DB::table('vw_convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', trim($codigoConvocatoria))
            ->where('clave_plantel', trim($clavePlantel))
            ->first();
    }

    /**
     * Delegación de la designación del director responsable de la participación.
     *
     * @param  array<string, mixed>  $director
     * @return array<string, mixed>
     */
    private function designarDirectorResponsable(string $codigoConvocatoria, string $clavePlantel, array $director): array
    {
        $curpDirector = strtoupper(trim((string) ($director['curp'] ?? '')));
        if ($curpDirector === '') {
            throw new DomainException(
                'Para designar al director responsable del plantel se requiere la CURP en el arreglo $director.'
            );
        }

        $opciones = isset($director['opciones']) && is_array($director['opciones'])
            ? $director['opciones']
            : $director;

        unset($opciones['curp'], $opciones['opciones']);

        $resultado = $this->directorPlantelService->designar($clavePlantel, $curpDirector, $opciones);

        DB::select('CALL sp_actualizar_director_responsable_participacion(?, ?, ?)', [
            $codigoConvocatoria,
            $clavePlantel,
            $curpDirector,
        ]);

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function sincronizarConfiguracion(string $clavePlantel, array $datos): void
    {
        $campos = ['deleted_at' => null];

        foreach (['calle_y_numero', 'telefono_contacto', 'correo_contacto', 'sitio_web', 'ruta_logotipo'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $campos[$campo] = $this->limpiarTexto($datos[$campo]);
            }
        }

        if (array_key_exists('telefono_principal', $datos)) {
            $telefono = preg_replace('/\D+/', '', (string) ($datos['telefono_principal'] ?? ''));
            if ($telefono !== null && strlen($telefono) === 10) {
                $campos['telefono_principal'] = $telefono;
            }
        }

        $campos['fecha_verificacion_datos'] = array_key_exists('fecha_verificacion_datos', $datos) && $datos['fecha_verificacion_datos'] !== null
            ? CarbonImmutable::parse((string) $datos['fecha_verificacion_datos'])
            : CarbonImmutable::now();

        DB::select('CALL sp_sincronizar_configuracion_plantel_inscripcion(?, ?, ?, ?, ?, ?, ?, ?)', [
            $clavePlantel,
            $campos['calle_y_numero'] ?? null,
            $campos['telefono_contacto'] ?? null,
            $campos['correo_contacto'] ?? null,
            $campos['sitio_web'] ?? null,
            $campos['ruta_logotipo'] ?? null,
            $campos['telefono_principal'] ?? null,
            isset($campos['fecha_verificacion_datos'])
                ? CarbonImmutable::parse($campos['fecha_verificacion_datos'])->toDateTimeString()
                : CarbonImmutable::now()->toDateTimeString(),
        ]);
    }

    private function validarConvocatoriaYPlantel(string $codigoConvocatoria, string $clavePlantel): void
    {
        if ($codigoConvocatoria === '') {
            throw new DomainException('Debe indicar el código de la convocatoria.');
        }

        if (! Convocatoria::query()->where('codigo_convocatoria', $codigoConvocatoria)->exists()) {
            throw new DomainException(
                "La convocatoria {$codigoConvocatoria} no existe en el catálogo institucional."
            );
        }

        if ($clavePlantel === '') {
            throw new DomainException('Debe indicar la clave del plantel (CCT).');
        }

        $existePlantel = PlantelMedioSuperior::query()
            ->where('clave_plantel', $clavePlantel)
            ->whereNull('deleted_at')
            ->exists();

        if (! $existePlantel) {
            throw new DomainException(
                "El plantel con CCT {$clavePlantel} no existe o se encuentra dado de baja en el catálogo institucional."
            );
        }
    }

    private function exigirParticipacion(string $codigoConvocatoria, string $clavePlantel): object
    {
        $participacion = DB::table('vw_convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->first();

        if ($participacion === null) {
            throw new DomainException(
                "El plantel {$clavePlantel} no está inscrito en la convocatoria {$codigoConvocatoria}."
            );
        }

        return $participacion;
    }

    private function limpiarTexto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }
}
