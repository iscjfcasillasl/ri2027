<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Services\AuditoriaAtomicaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Servicio de dominio: coordinador(a) de plantel EMS.
 *
 * Reglas de negocio (PLA-046):
 *  - La identidad central es `personas.curp`; la cuenta de acceso es única por CURP.
 *  - Un coordinador vigente (ACT) sólo puede estarlo en un plantel y un plantel
 *    sólo tiene un periodo vigente; los cierres son lógicos (CONC + fecha_fin).
 *  - La validación de una inscripción es ABAC: el coordinador sólo puede
 *    validar/observar/asignar número de control a alumnos de su plantel vigente.
 *  - El número de control EMS es único por plantel y se respalda en
 *    `historial_alumnos_plantel` (histórico) + `alumnos.numero_control_ems` (vigente).
 */
class CoordinadorPlantelService
{
    private const ESTADO_ACTIVO = 'ACT';

    private const ESTADO_CONCLUIDO = 'CONC';

    private const ROL_COORDINADOR = 'COORD';

    private const DIAS_VIGENCIA_TOKEN = 3;

    private const ESTADO_INSCRIPCION_CONFIRMADA = 'CONF';

    private const ESTADO_INSCRIPCION_CANCELADA = 'IC';

    /** Campos de `personas` que el alta/actualización puede recibir. */
    private const CAMPOS_PERSONA = [
        'nombre',
        'primer_apellido',
        'segundo_apellido',
        'codigo_genero',
        'fecha_nacimiento',
        'telefono',
        'correo_electronico',
        'codigo_postal',
        'id_asentamiento',
        'calle',
        'numero_exterior',
        'numero_interior',
    ];

    /**
     * Valida la estructura oficial RENAPO de 18 caracteres de la CURP (formato, fecha calendario y entidad federativa).
     * Retorna null si es válida o el mensaje exacto de error de validación.
     */
    public function validarCurpRenapoEstricta(string $curp): ?string
    {
        $curpNorm = strtoupper(trim($curp));
        if (strlen($curpNorm) !== 18) {
            return 'La CURP oficial debe contener exactamente 18 caracteres.';
        }

        if (preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/', $curpNorm) !== 1) {
            return 'La CURP no cumple con la estructura oficial RENAPO (4 letras, fecha AAMMDD, sexo H/M, entidad, consonantes y homoclave).';
        }

        $yy = (int) substr($curpNorm, 4, 2);
        $mm = (int) substr($curpNorm, 6, 2);
        $dd = (int) substr($curpNorm, 8, 2);
        $anio = ctype_digit($curpNorm[16]) ? (1900 + $yy) : (2000 + $yy);
        if (! checkdate($mm, $dd, $anio)) {
            return 'La fecha de nacimiento codificada en la CURP no corresponde a una fecha válida de calendario.';
        }

        $entidadesValidas = [
            'AS', 'BC', 'BS', 'CC', 'CS', 'CH', 'CL', 'CM', 'DF', 'DG', 'GT', 'GR',
            'HG', 'JC', 'MC', 'MN', 'MS', 'NT', 'NL', 'OC', 'PL', 'QT', 'QR', 'SP',
            'SL', 'SR', 'TC', 'TS', 'TL', 'VZ', 'YN', 'ZS', 'NE', 'NN',
        ];
        $entidad = substr($curpNorm, 11, 2);
        if (! in_array($entidad, $entidadesValidas, true)) {
            return "El código de entidad federativa «{$entidad}» en la CURP no corresponde al catálogo oficial RENAPO.";
        }

        return null;
    }

    /**
     * Consulta una CURP en las vistas institucionales para hidratar el Wizard de Coordinadores
     * sin exponer datos sensibles de contraseña y detectando adscripción vigente actual.
     *
     * @return array<string, mixed>
     */
    public function consultarPorCurp(string $curp, ?string $clavePlantelDestino = null): array
    {
        $curpNormalizada = $this->normalizarCurp($curp);
        $destino = $clavePlantelDestino !== null ? trim($clavePlantelDestino) : '';

        $persona = DB::table('vw_personas_docente')
            ->where('curp', $curpNormalizada)
            ->first();

        $cuenta = DB::table('vw_cuentas_acceso_docente')
            ->where('curp', $curpNormalizada)
            ->first();

        $periodoActivo = DB::table('vw_plantel_coordinadores_coordinador')
            ->where('curp_coordinador', $curpNormalizada)
            ->where('codigo_estado', self::ESTADO_ACTIVO)
            ->whereNull('fecha_fin')
            ->orderByDesc('fecha_inicio')
            ->first();

        $esAlumno = DB::table('vw_curp_es_alumno')
            ->where('curp', $curpNormalizada)
            ->exists();

        $existePersona = $persona !== null;
        $clavePlantelActivo = $periodoActivo !== null ? trim((string) $periodoActivo->clave_plantel) : '';
        $coincidePlantelActual = $clavePlantelActivo !== '' && $destino !== '' && $clavePlantelActivo === $destino;
        $requiereTraslado = $clavePlantelActivo !== '' && ($destino === '' || $clavePlantelActivo !== $destino);

        // Derivar sexo y fecha de nacimiento desde CURP como respaldo seguro
        $yy = (int) substr($curpNormalizada, 4, 2);
        $mm = substr($curpNormalizada, 6, 2);
        $dd = substr($curpNormalizada, 8, 2);
        $anioDerivado = ctype_digit($curpNormalizada[16]) ? (1900 + $yy) : (2000 + $yy);
        $fechaDerivada = checkdate((int) $mm, (int) $dd, $anioDerivado) ? sprintf('%04d-%s-%s', $anioDerivado, $mm, $dd) : null;
        $generoDerivado = $curpNormalizada[10] === 'H' ? 'M' : ($curpNormalizada[10] === 'M' ? 'F' : null);

        // Resolver resumen georreferenciado SEPOMEX si existe id_asentamiento
        $domicilioResumen = null;
        if ($existePersona && ! empty($persona->id_asentamiento)) {
            $asent = DB::table('vista_consulta_codigo_postal')
                ->where('id_asentamiento', (string) $persona->id_asentamiento)
                ->first();
            if ($asent !== null) {
                $asentNom = mb_strtoupper(trim((string) $asent->asentamiento), 'UTF-8');
                $tipoNom = mb_strtoupper(trim((string) $asent->tipo_asentamiento), 'UTF-8');
                $ciudadNom = mb_strtoupper(trim((string) ($asent->ciudad ?: $asent->municipio)), 'UTF-8');
                $munNom = mb_strtoupper(trim((string) $asent->municipio), 'UTF-8');
                $estNom = mb_strtoupper(trim((string) $asent->estado), 'UTF-8');
                $cpNom = trim((string) $asent->codigo_postal);
                $domicilioResumen = "{$asentNom} ({$tipoNom}) · {$ciudadNom} · {$munNom} · {$estNom} · CP {$cpNom}";
            }
        }

        return [
            'existe_persona'                  => $existePersona,
            'es_alumno'                       => $esAlumno,
            'bloqueado'                       => $esAlumno,
            'mensaje_bloqueo'                 => $esAlumno
                ? 'Esta CURP pertenece a un estudiante registrado y no puede ser designada como Coordinador de Plantel.'
                : null,
            'coincide_plantel_actual'         => $coincidePlantelActual,
            'requiere_confirmacion_traslado'  => $requiereTraslado,
            'plantel_activo_actual'           => $periodoActivo !== null ? [
                'clave_plantel'      => $clavePlantelActivo,
                'nombre_plantel'     => (string) ($periodoActivo->nombre_plantel ?? $clavePlantelActivo),
                'fecha_inicio'       => (string) ($periodoActivo->fecha_inicio ?? ''),
                'oficio_designacion' => $periodoActivo->oficio_designacion ?? null,
            ] : null,
            'persona'                         => $existePersona ? [
                'curp'               => $curpNormalizada,
                'nombre'             => (string) ($persona->nombre ?? ''),
                'primer_apellido'    => (string) ($persona->primer_apellido ?? ''),
                'segundo_apellido'   => $persona->segundo_apellido ?? null,
                'codigo_genero'      => $persona->codigo_genero ?: $generoDerivado,
                'fecha_nacimiento'   => $persona->fecha_nacimiento ?: $fechaDerivada,
                'correo_electronico' => (string) ($cuenta->correo_acceso ?? $persona->correo_electronico ?? ''),
                'telefono'           => $persona->telefono ?? null,
                'codigo_postal'      => $persona->codigo_postal ?? null,
                'id_asentamiento'    => $persona->id_asentamiento ?? null,
                'domicilio_resumen'  => $domicilioResumen,
                'calle'              => $persona->calle ?? null,
                'numero_exterior'    => $persona->numero_exterior ?? null,
                'numero_interior'    => $persona->numero_interior ?? null,
            ] : null,
            'datos_derivados_curp'            => [
                'codigo_genero'    => $generoDerivado,
                'fecha_nacimiento' => $fechaDerivada,
            ],
            'oficio_actual'                   => $periodoActivo?->oficio_designacion ?? null,
        ];
    }

    /**
     * Designa (o redesigna) al coordinador vigente de un plantel.
     *
     * Opciones soportadas:
     *  - `persona` (array): datos de `personas` cuando la CURP es nueva.
     *  - `correo_acceso` (string): correo de la cuenta cuando hay que crearla.
     *  - `oficio_designacion` (string): oficio institucional (máx. 100).
     *  - `fecha_inicio` (string Y-m-d): inicio del periodo (por defecto hoy).
     *  - Cualquier otro campo de `personas` también puede venir en el array raíz.
     *
     * @param  array<string, mixed>  $opciones
     * @return array<string, mixed>
     */
    public function designar(string $clavePlantel, string $curp, array $opciones = []): array
    {
        $clavePlantel = trim($clavePlantel);
        $curp = $this->normalizarCurp($curp);
        $persona = $this->extraerDatosPersona($opciones);
        $fechaInicio = $this->normalizarFecha((string) ($opciones['fecha_inicio'] ?? now()->toDateString()));
        $oficio = $opciones['oficio_designacion'] ?? null;
        $correoExplicito = isset($opciones['correo_acceso']) ? (string) $opciones['correo_acceso'] : null;

        if ($oficio !== null) {
            $oficio = trim((string) $oficio);

            if (mb_strlen($oficio) > 100) {
                throw new DomainException('El oficio de designación no puede exceder 100 caracteres.');
            }
        }

        return DB::transaction(function () use ($clavePlantel, $curp, $persona, $fechaInicio, $oficio, $correoExplicito, $opciones): array {
            $plantel = DB::table('vw_planteles_coordinador_servicio')
                ->where('clave_plantel', $clavePlantel)
                ->whereNull('deleted_at')
                ->first();

            if ($plantel === null) {
                throw new DomainException("El plantel «{$clavePlantel}» no existe en el padrón de planteles de EMS.");
            }

            if (DB::table('vw_curp_es_alumno')->where('curp', $curp)->exists()) {
                throw new DomainException('Esta CURP pertenece a un estudiante registrado y no puede ser designada como Coordinador de Plantel.');
            }

            $personaCreada = ! DB::table('vw_personas_docente')->where('curp', $curp)->exists();
            if (! $personaCreada && empty($opciones['permitir_edicion_identidad'])) {
                $personaExistente = DB::table('vw_personas_docente')->where('curp', $curp)->first();
                if ($personaExistente !== null) {
                    $persona['nombre'] = $personaExistente->nombre;
                    $persona['primer_apellido'] = $personaExistente->primer_apellido;
                    $persona['segundo_apellido'] = $personaExistente->segundo_apellido;
                    $persona['codigo_genero'] = $personaExistente->codigo_genero ?: ($persona['codigo_genero'] ?? null);
                    $persona['fecha_nacimiento'] = $personaExistente->fecha_nacimiento ?: ($persona['fecha_nacimiento'] ?? null);
                    $persona['codigo_postal'] = !empty($persona['codigo_postal']) ? $persona['codigo_postal'] : $personaExistente->codigo_postal;
                    $persona['id_asentamiento'] = !empty($persona['id_asentamiento']) ? $persona['id_asentamiento'] : $personaExistente->id_asentamiento;
                    $persona['calle'] = !empty($persona['calle']) ? $persona['calle'] : $personaExistente->calle;
                    $persona['numero_exterior'] = !empty($persona['numero_exterior']) ? $persona['numero_exterior'] : $personaExistente->numero_exterior;
                    $persona['numero_interior'] = !empty($persona['numero_interior']) ? $persona['numero_interior'] : $personaExistente->numero_interior;
                    if (empty($persona['telefono'])) {
                        $persona['telefono'] = $personaExistente->telefono;
                    }
                    if (empty($persona['correo_electronico'])) {
                        $persona['correo_electronico'] = $personaExistente->correo_electronico;
                    }
                }
            }
            $this->persistirPersona($curp, $persona, $personaCreada);

            [$cuenta, $cuentaCreada, $tokenActivacion] = $this->asegurarCuentaCoordinador($curp, $persona, $correoExplicito);

            // Exclusividad 1:1 — una persona solo puede estar vigente en un plantel a la vez.
            $otroPlantel = DB::table('vw_plantel_coordinadores_coordinador')
                ->where('curp_coordinador', $curp)
                ->where('codigo_estado', self::ESTADO_ACTIVO)
                ->where('clave_plantel', '!=', $clavePlantel)
                ->whereNull('fecha_fin')
                ->first();

            $trasladadoDesde = null;
            if ($otroPlantel !== null) {
                if (empty($opciones['confirmar_traslado'])) {
                    throw new DomainException(
                        "La persona «{$curp}» ya es coordinadora vigente del plantel «{$otroPlantel->clave_plantel}»; "
                        . 'cierre ese periodo antes de designarla en otro plantel.'
                    );
                }
                $trasladadoDesde = (string) $otroPlantel->clave_plantel;
            }

            $filasPeriodo = DB::select('CALL sp_guardar_periodo_coordinador(?, ?, ?, ?)', [
                $clavePlantel,
                $curp,
                $fechaInicio,
                $oficio,
            ]);
            $periodo = (object) ($filasPeriodo[0] ?? []);

            return [
                'clave_plantel' => $clavePlantel,
                'curp_coordinador' => $curp,
                'fecha_inicio' => $fechaInicio,
                'codigo_estado' => self::ESTADO_ACTIVO,
                'oficio_designacion' => $oficio,
                'persona_creada' => $personaCreada,
                'cuenta_creada' => $cuentaCreada,
                'requiere_activacion' => ! (bool) $cuenta->cuenta_confirmada,
                'correo_acceso' => $cuenta->correo_acceso,
                'token_activacion' => $tokenActivacion,
                'periodos_cerrados' => (int) ($periodo->periodos_cerrados ?? 0),
                'trasladado_desde' => $trasladadoDesde,
            ];
        });
    }

    /**
     * Periodo vigente del coordinador (o `null` si no tiene uno).
     *
     * @return array<string, mixed>|null
     */
    public function coordinadorVigente(string $curpCoordinador): ?array
    {
        $curpCoordinador = $this->normalizarCurp($curpCoordinador);

        $periodo = DB::table('vw_plantel_coordinadores_coordinador')
            ->where('curp_coordinador', $curpCoordinador)
            ->where('codigo_estado', self::ESTADO_ACTIVO)
            ->whereNull('fecha_fin')
            ->orderByDesc('fecha_inicio')
            ->first();

        if ($periodo === null) {
            return null;
        }

        return (array) $periodo;
    }

    /**
     * Valida (ABAC) una inscripción desde el coordinador vigente y, si se recibe,
     * asigna el número de control EMS del plantel.
     *
     * @param  array<string, mixed>  $datos  `numero_control_ems` y `observaciones` opcionales.
     * @return array{folio: string, estado: string, numero_control_ems: string|null}
     */
    public function validarInscripcion(string $folioInscripcion, string $curpCoordinador, array $datos = []): array
    {
        $folioInscripcion = trim($folioInscripcion);
        $curpCoordinador = $this->normalizarCurp($curpCoordinador);

        return DB::transaction(function () use ($folioInscripcion, $curpCoordinador, $datos): array {
            $periodo = $this->coordinadorVigente($curpCoordinador);

            if ($periodo === null) {
                throw new DomainException(
                    "La persona «{$curpCoordinador}» no tiene un periodo vigente como coordinador de plantel; "
                    . 'no puede validar inscripciones.'
                );
            }

            $filasInscripcion = DB::select('CALL sp_obtener_inscripcion_coordinador(?)', [$folioInscripcion]);
            $inscripcion = $filasInscripcion !== [] ? (object) $filasInscripcion[0] : null;

            if ($inscripcion === null) {
                throw new DomainException("La inscripción «{$folioInscripcion}» no existe.");
            }

            if ($inscripcion->clave_plantel !== $periodo['clave_plantel']) {
                throw new DomainException(
                    "La inscripción «{$folioInscripcion}» pertenece al plantel «{$inscripcion->clave_plantel}»; "
                    . "el coordinador vigente pertenece al plantel «{$periodo['clave_plantel']}» (control de acceso ABAC)."
                );
            }

            if ($inscripcion->codigo_estado === self::ESTADO_INSCRIPCION_CANCELADA) {
                throw new DomainException(
                    "La inscripción «{$folioInscripcion}» está cancelada y no puede validarse."
                );
            }

            $numeroControl = $this->normalizarNumeroControl($datos['numero_control_ems'] ?? null);

            if ($numeroControl !== null) {
                $this->validarNumeroControlDisponible(
                    $numeroControl,
                    $periodo['clave_plantel'],
                    $inscripcion->curp_alumno,
                    $folioInscripcion,
                );

                $this->guardarNumeroControl(
                    $inscripcion,
                    $periodo['clave_plantel'],
                    $numeroControl,
                    $curpCoordinador,
                );
            }

            DB::select('CALL sp_confirmar_inscripcion_coordinador(?, ?)', [
                $folioInscripcion,
                self::ESTADO_INSCRIPCION_CONFIRMADA,
            ]);

            $this->registrarAuditoria($inscripcion, $curpCoordinador, $numeroControl, $datos);

            $numeroVigente = $numeroControl;

            if ($numeroVigente === null) {
                $numeroVigente = DB::table('vw_alumnos_coordinador')
                    ->where('curp', $inscripcion->curp_alumno)
                    ->value('numero_control_ems');
            }

            return [
                'folio' => $folioInscripcion,
                'estado' => self::ESTADO_INSCRIPCION_CONFIRMADA,
                'numero_control_ems' => $numeroVigente !== null ? (string) $numeroVigente : null,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $opciones
     * @return array<string, mixed>
     */
    private function extraerDatosPersona(array $opciones): array
    {
        if (isset($opciones['persona']) && is_array($opciones['persona'])) {
            $persona = $opciones['persona'];
        } else {
            $persona = array_diff_key($opciones, array_flip([
                'persona',
                'correo_acceso',
                'oficio_designacion',
                'fecha_inicio',
            ]));
        }

        $persona['curp'] = $persona['curp'] ?? null;

        return $persona;
    }

    /**
     * @param  array<string, mixed>  $persona
     */
    private function persistirPersona(string $curp, array $persona, bool $esNueva): void
    {
        if ($esNueva
            && (trim((string) ($persona['nombre'] ?? '')) === ''
                || trim((string) ($persona['primer_apellido'] ?? '')) === '')) {
            throw new DomainException(
                "Para designar coordinador con una persona nueva (CURP {$curp}) se requieren «nombre» y «primer_apellido»."
            );
        }

        if (array_key_exists('codigo_genero', $persona) && $persona['codigo_genero'] !== null && $persona['codigo_genero'] !== '') {
            $generoValido = DB::table('vw_cat_generos_docente')
                ->where('codigo_genero', $persona['codigo_genero'])
                ->exists();

            if (! $generoValido) {
                throw new DomainException("El código de género «{$persona['codigo_genero']}» no existe en el catálogo.");
            }
        }

        if (array_key_exists('id_asentamiento', $persona) && $persona['id_asentamiento'] !== null && $persona['id_asentamiento'] !== '') {
            $asentamientoValido = DB::table('vw_asentamientos_docente')
                ->where('id_asentamiento', $persona['id_asentamiento'])
                ->exists();

            if (! $asentamientoValido) {
                throw new DomainException("El asentamiento «{$persona['id_asentamiento']}» no existe en el catálogo.");
            }
        }

        $valores = [];
        foreach (self::CAMPOS_PERSONA as $campo) {
            $valor = $persona[$campo] ?? null;

            if ($valor === '') {
                $valor = null;
            }

            if ($valor instanceof \DateTimeInterface) {
                $valor = $valor->format('Y-m-d');
            }

            $valores[] = $valor;
        }

        $parametros = array_merge([$curp], $valores);

        try {
            if ($esNueva) {
                DB::select('CALL sp_insertar_persona_docente(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $parametros);
            } else {
                DB::select('CALL sp_actualizar_persona_docente(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $parametros);
            }
        } catch (QueryException $excepcion) {
            if ($this->esDuplicado($excepcion)) {
                throw new DomainException(
                    "No fue posible guardar la persona «{$curp}»: la CURP o un dato único ya están registrados."
                );
            }

            throw $excepcion;
        }
    }

    /**
     * @param  array<string, mixed>  $persona
     * @return array{0: object, 1: bool, 2: string|null}
     */
    private function asegurarCuentaCoordinador(string $curp, array $persona, ?string $correoExplicito): array
    {
        $cuenta = DB::table('vw_cuentas_acceso_docente')->where('curp', $curp)->first();

        if ($cuenta !== null) {
            return [$cuenta, false, null];
        }

        $correo = trim((string) (
            $correoExplicito
            ?? $persona['correo_acceso']
            ?? $persona['correo_electronico']
            ?? ''
        ));

        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException(
                "Para crear la cuenta COORD del coordinador «{$curp}» se requiere un correo electrónico válido."
            );
        }

        $correoOcupado = DB::table('vw_cuentas_acceso_docente')
            ->where('correo_acceso', $correo)
            ->exists();

        if ($correoOcupado) {
            throw new DomainException(
                "El correo «{$correo}» ya está registrado por otra cuenta de acceso; use un correo institucional distinto."
            );
        }

        $tokenActivacion = Str::random(60);

        try {
            $filas = DB::select('CALL sp_crear_cuenta_coordinador(?, ?, ?, ?, ?)', [
                $curp,
                $correo,
                Hash::make(Str::random(48)),
                $tokenActivacion,
                now()->addDays(self::DIAS_VIGENCIA_TOKEN)->format('Y-m-d H:i:s'),
            ]);
        } catch (QueryException $excepcion) {
            if ($this->esDuplicado($excepcion)) {
                throw new DomainException(
                    "No fue posible crear la cuenta del coordinador «{$curp}»: el correo o la CURP ya están registrados."
                );
            }

            throw $excepcion;
        }

        $cuenta = (object) ($filas[0] ?? []);

        return [$cuenta, true, $tokenActivacion];
    }

    private function normalizarNumeroControl(mixed $numeroControl): ?string
    {
        if ($numeroControl === null) {
            return null;
        }

        $numero = trim((string) $numeroControl);

        if ($numero === '') {
            return null;
        }

        if (mb_strlen($numero) > 50) {
            throw new DomainException('El número de control EMS no puede exceder 50 caracteres.');
        }

        return $numero;
    }

    private function validarNumeroControlDisponible(
        string $numeroControl,
        string $clavePlantel,
        string $curpAlumno,
        string $folioInscripcion
    ): void {
        $duplicado = DB::table('vw_historial_alumnos_plantel_coordinador')
            ->where('clave_plantel', $clavePlantel)
            ->where('numero_control_ems', $numeroControl)
            ->where('curp', '!=', $curpAlumno)
            ->exists();

        if ($duplicado) {
            throw new DomainException(
                "El número de control EMS «{$numeroControl}» ya está asignado a otro alumno del plantel "
                . "«{$clavePlantel}»; no puede reutilizarse en la inscripción «{$folioInscripcion}»."
            );
        }
    }

    private function guardarNumeroControl(
        object $inscripcion,
        string $clavePlantel,
        string $numeroControl,
        string $curpCoordinador
    ): void {
        try {
            DB::select('CALL sp_asignar_historial_alumno_plantel(?, ?, ?, ?, ?)', [
                (string) $inscripcion->curp_alumno,
                $clavePlantel,
                $numeroControl,
                $curpCoordinador,
                now()->format('Y-m-d H:i:s'),
            ]);

            DB::select('CALL sp_actualizar_numero_control_alumno(?, ?)', [
                (string) $inscripcion->curp_alumno,
                $numeroControl,
            ]);
        } catch (QueryException $excepcion) {
            if ($this->esDuplicado($excepcion)) {
                throw new DomainException(
                    "El número de control EMS «{$numeroControl}» ya está asignado en el plantel «{$clavePlantel}»."
                );
            }

            throw $excepcion;
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function registrarAuditoria(object $inscripcion, string $curpCoordinador, ?string $numeroControl, array $datos): void
    {
        $descripcion = "Inscripción «{$inscripcion->folio_inscripcion}» validada por coordinador de plantel «{$curpCoordinador}».";

        if ($numeroControl !== null) {
            $descripcion .= " Número de control EMS asignado: «{$numeroControl}».";
        }

        if (! empty($datos['observaciones'])) {
            $descripcion .= ' Observaciones: ' . Str::limit((string) $datos['observaciones'], 300) . '.';
        }

        $hashEvento = hash('sha256', implode('|', [
            (string) $inscripcion->folio_inscripcion,
            (string) $inscripcion->codigo_estado,
            self::ESTADO_INSCRIPCION_CONFIRMADA,
            (string) $curpCoordinador,
            (string) ($numeroControl ?? ''),
            now()->toIso8601String(),
        ]));

        // Bitácora legacy (compatibilidad con la UI existente).
        if (Schema::hasTable('bitacora_auditoria_sistema')) {
            try {
                DB::select('CALL sp_registrar_bitacora_legacy_coordinador(?, ?, ?, ?, ?, ?, ?, ?)', [
                    (string) Str::uuid(),
                    $hashEvento,
                    'inscripciones',
                    'VALIDACION_COORDINADOR_PLANTEL',
                    (string) $inscripcion->folio_inscripcion,
                    (string) $inscripcion->folio_inscripcion,
                    $descripcion,
                    $this->ipCliente(),
                ]);
            } catch (Throwable) {
                // La compatibilidad legacy es best-effort; la auditoría atómica es obligatoria.
            }
        }

        // Auditoría atómica 5FN (Fase 4b).
        $campos = [[
            'nombre_campo' => 'codigo_estado',
            'valor_anterior' => (string) $inscripcion->codigo_estado,
            'valor_nuevo' => self::ESTADO_INSCRIPCION_CONFIRMADA,
        ]];

        if ($numeroControl !== null) {
            $campos[] = [
                'nombre_campo' => 'numero_control_ems',
                'valor_anterior' => null,
                'valor_nuevo' => $numeroControl,
            ];
        }

        app(AuditoriaAtomicaService::class)->registrarEvento(
            'inscripciones',
            'UPDATE',
            (string) $inscripcion->folio_inscripcion,
            $curpCoordinador,
            $this->ipCliente(),
            substr((string) request()->userAgent(), 0, 255),
            $descripcion,
            $campos
        );
    }

    private function ipCliente(): ?string
    {
        try {
            if (app()->bound('request') && request()->server('REMOTE_ADDR') !== null) {
                return request()->ip();
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function normalizarFecha(string $fecha): string
    {
        $fecha = trim($fecha);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
            throw new DomainException(
                "La fecha de inicio del periodo «{$fecha}» no es válida; use el formato AAAA-MM-DD."
            );
        }

        return $fecha;
    }

    private function normalizarCurp(string $curp): string
    {
        $normalizada = strtoupper(trim($curp));

        if (preg_match('/^[A-Z0-9]{18}$/', $normalizada) !== 1) {
            throw new DomainException(
                "La CURP «{$curp}» no es válida: debe contener exactamente 18 caracteres alfanuméricos."
            );
        }

        return $normalizada;
    }

    private function esDuplicado(QueryException $excepcion): bool
    {
        return (int) ($excepcion->errorInfo[1] ?? 0) === 1062;
    }
}
