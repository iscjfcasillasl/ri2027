<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Models\Director;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * Designación de directores de plantel de Educación Media Superior.
 *
 * Reglas de negocio:
 *  - La identidad central es `personas.curp` (no se duplica la persona).
 *  - Un director solo puede estar vigente (ACT) en un plantel a la vez.
 *  - Un plantel solo puede tener un director vigente (ACT) a la vez.
 *  - El histórico nunca se borra: los periodos anteriores se cierran con
 *    `codigo_estado = 'CONC'` y `fecha_fin`.
 *  - La cuenta de acceso del director usa el rol `DIR_PLANT` (compatible con
 *    `User::canAccessPanel('director')`); `DIR_EMS` ya no se emite.
 *  - Los índices únicos `uk_hdp_plantel_vigente` / `uk_hdp_director_vigente`
 *    son la garantía final de exclusividad; la validación previa solo mejora
 *    el mensaje de negocio.
 */
class DirectorPlantelService
{
    /** Rol canónico de acceso al panel de director de plantel EMS. */
    public const ROL_DIRECTOR_PLANTEL = 'DIR_PLANT';

    /** Estado vigente del histórico de directores. */
    private const ESTADO_VIGENTE = 'ACT';

    /** Estado de cierre lógico de un periodo de mandato. */
    private const ESTADO_CONCLUIDO = 'CONC';

    /**
     * Valida estrictamente la estructura oficial RENAPO de 18 caracteres de una CURP
     * (formato, fecha válida de calendario y código de entidad federativa).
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
     * Consulta una CURP en las vistas institucionales para la designación de Director(a) EMS (PLA-150).
     * Verifica existencia previa, si es alumno, o si está asignado en otro plantel como director, docente o coordinador.
     *
     * @return array<string, mixed>
     */
    public function consultarPorCurp(string $curp, ?string $clavePlantelDestino = null): array
    {
        $curpNorm = $this->normalizarCurp($curp);
        $destino = $clavePlantelDestino !== null ? trim($clavePlantelDestino) : '';

        $persona = DB::table('vw_personas_docente')
            ->where('curp', $curpNorm)
            ->first();

        $cuenta = DB::table('vw_cuentas_acceso_director')
            ->where('curp', $curpNorm)
            ->first()
            ?? DB::table('vw_cuentas_acceso_docente')
                ->where('curp', $curpNorm)
                ->first();

        $esAlumno = DB::table('vw_curp_es_alumno')
            ->where('curp', $curpNorm)
            ->exists();

        $directorVigenteOtro = DB::table('vw_historial_directores_plantel')
            ->where('curp', $curpNorm)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->when($destino !== '', static fn ($q) => $q->where('clave_plantel', '<>', $destino))
            ->first();

        $directorVigenteAqui = $destino !== ''
            ? DB::table('vw_historial_directores_plantel')
                ->where('curp', $curpNorm)
                ->where('clave_plantel', $destino)
                ->where('codigo_estado', self::ESTADO_VIGENTE)
                ->exists()
            : false;

        $docenteRow = DB::table('vw_docentes_docente')
            ->where('curp', $curpNorm)
            ->first();
        $clavePlantelDocente = trim((string) ($docenteRow->clave_plantel_adscripcion ?? ''));
        $docenteOtroPlantel = ($clavePlantelDocente !== '' && ($destino === '' || $clavePlantelDocente !== $destino))
            ? $clavePlantelDocente
            : null;

        $coordinadorOtro = DB::table('vw_plantel_coordinadores_coordinador')
            ->where('curp_coordinador', $curpNorm)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->whereNull('fecha_fin')
            ->when($destino !== '', static fn ($q) => $q->where('clave_plantel', '<>', $destino))
            ->first();

        $adscripcionOtro = DB::table('vw_usuarios_planteles_activos')
            ->where('curp', $curpNorm)
            ->where('activo', 1)
            ->when($destino !== '', static fn ($q) => $q->where('clave_plantel', '<>', $destino))
            ->first();

        $bloqueado = false;
        $mensajeBloqueo = null;
        $conflictoPlantel = null;
        $esDirectorOtroPlantel = false;
        $esDocenteOtroPlantel = false;

        if ($esAlumno) {
            $bloqueado = true;
            $mensajeBloqueo = 'Esta CURP pertenece a un estudiante registrado y no puede ser designada como Director(a) de Plantel.';
        } elseif ($directorVigenteOtro !== null) {
            $bloqueado = true;
            $esDirectorOtroPlantel = true;
            $nombreOtro = (string) ($directorVigenteOtro->nombre_plantel ?? $directorVigenteOtro->clave_plantel);
            $conflictoPlantel = [
                'clave_plantel' => (string) $directorVigenteOtro->clave_plantel,
                'nombre_plantel' => $nombreOtro,
                'rol' => 'Director(a)',
            ];
            $mensajeBloqueo = "Esta CURP ya se encuentra asignada como Director(a) vigente en el plantel [{$directorVigenteOtro->clave_plantel}] {$nombreOtro}.";
        } elseif ($docenteOtroPlantel !== null || $coordinadorOtro !== null || $adscripcionOtro !== null) {
            $claveConflicto = $docenteOtroPlantel
                ?? ($coordinadorOtro ? (string) $coordinadorOtro->clave_plantel : (string) ($adscripcionOtro->clave_plantel ?? ''));
            $rolConflicto = $docenteOtroPlantel !== null
                ? 'Docente'
                : ($coordinadorOtro !== null ? 'Coordinador(a)' : 'Personal de Plantel');
            $nombreConflicto = (string) (DB::table('vw_planteles_busqueda_completa')
                ->where('clave_plantel', $claveConflicto)
                ->value('nombre') ?? $claveConflicto);

            $bloqueado = true;
            $esDocenteOtroPlantel = true;
            $conflictoPlantel = [
                'clave_plantel' => $claveConflicto,
                'nombre_plantel' => $nombreConflicto,
                'rol' => $rolConflicto,
            ];
            $mensajeBloqueo = "Esta CURP ya se encuentra asignada como {$rolConflicto} en otro plantel ([{$claveConflicto}] {$nombreConflicto}) y no puede designarse aquí.";
        }

        // Derivar sexo y fecha de nacimiento desde la CURP como respaldo seguro
        $fechaDerivada = null;
        $generoDerivado = null;
        if (strlen($curpNorm) === 18 && ctype_digit(substr($curpNorm, 4, 6))) {
            $yy = (int) substr($curpNorm, 4, 2);
            $mm = substr($curpNorm, 6, 2);
            $dd = substr($curpNorm, 8, 2);
            $anioDerivado = ctype_digit($curpNorm[16]) ? (1900 + $yy) : (2000 + $yy);
            if (checkdate((int) $mm, (int) $dd, $anioDerivado)) {
                $fechaDerivada = sprintf('%04d-%s-%s', $anioDerivado, $mm, $dd);
            }
            $generoDerivado = $curpNorm[10] === 'H' ? 'M' : ($curpNorm[10] === 'M' ? 'F' : null);
        }

        $existePersona = $persona !== null;

        return [
            'curp' => $curpNorm,
            'existe_persona' => $existePersona,
            'es_alumno' => $esAlumno,
            'es_director_otro_plantel' => $esDirectorOtroPlantel,
            'es_docente_otro_plantel' => $esDocenteOtroPlantel,
            'bloqueado' => $bloqueado,
            'mensaje_bloqueo' => $mensajeBloqueo,
            'conflicto_plantel' => $conflictoPlantel,
            'coincide_plantel_actual' => $directorVigenteAqui,
            'datos_derivados_curp' => [
                'codigo_genero' => $generoDerivado,
                'fecha_nacimiento' => $fechaDerivada,
            ],
            'persona' => $existePersona ? [
                'curp' => $curpNorm,
                'nombre' => (string) ($persona->nombre ?? ''),
                'primer_apellido' => (string) ($persona->primer_apellido ?? ''),
                'segundo_apellido' => (string) ($persona->segundo_apellido ?? ''),
                'correo_electronico' => (string) ($persona->correo_electronico ?? ($cuenta->correo_acceso ?? '')),
                'telefono' => (string) ($persona->telefono ?? ''),
                'codigo_genero' => (string) ($persona->codigo_genero ?? ($generoDerivado ?? '')),
                'fecha_nacimiento' => $persona->fecha_nacimiento
                    ? substr((string) $persona->fecha_nacimiento, 0, 10)
                    : ($fechaDerivada ?? ''),
            ] : null,
            'cuenta_confirmada' => $cuenta !== null ? (bool) ($cuenta->cuenta_confirmada ?? false) : false,
        ];
    }

    /**
     * Designa (o ratifica) a una persona como director(a) vigente de un plantel.
     *
     * @param  array<string, mixed>  $opciones  nombre, primer_apellido, segundo_apellido,
     *                                          correo (o correo_electronico), telefono,
     *                                          fecha_nacimiento, codigo_genero,
     *                                          oficio_designacion (u oficio), fecha_inicio.
     * @return array{accion: string, curp: string, correo: string, cuenta_creada: bool, token_activacion: ?string, mensaje: string}
     */
    public function designar(string $clavePlantel, string $curp, array $opciones = []): array
    {
        $clavePlantel = trim($clavePlantel);
        $curp = $this->normalizarCurp($curp);
        $this->validarDatosEntrada($clavePlantel, $curp);

        $plantel = PlantelMedioSuperior::query()
            ->where('clave_plantel', $clavePlantel)
            ->whereNull('deleted_at')
            ->first();

        if ($plantel === null) {
            throw new DomainException(
                "El plantel con CCT {$clavePlantel} no existe o se encuentra dado de baja en el catálogo institucional."
            );
        }

        try {
            return DB::transaction(fn (): array => $this->ejecutarDesignacion($plantel, $curp, $opciones));
        } catch (QueryException $excepcion) {
            if ($this->esConflictoDeUnicidad($excepcion)) {
                throw new DomainException($this->mensajeConflictoVigencia($curp, $clavePlantel), 0, $excepcion);
            }

            throw $excepcion;
        }
    }

    /**
     * Cierra lógicamente el periodo vigente (ACT) del plantel.
     * Si se indica $curp, se conserva intacto el periodo vigente de esa persona
     * (útil para ratificaciones) y se cierra cualquier otro periodo anterior.
     */
    public function cerrarPeriodoVigente(string $clavePlantel, ?string $curp = null): void
    {
        $clavePlantel = trim($clavePlantel);
        if ($clavePlantel === '') {
            throw new DomainException('Debe indicar la clave del plantel para cerrar su periodo de dirección.');
        }

        DB::statement('CALL sp_cerrar_periodo_director(?, ?)', [
            $clavePlantel,
            $curp !== null ? $this->normalizarCurp($curp) : null,
        ]);
    }

    /**
     * Devuelve el director vigente del plantel (o null si no tiene).
     */
    public function directorVigente(string $clavePlantel): ?object
    {
        $clavePlantel = trim($clavePlantel);
        if ($clavePlantel === '') {
            return null;
        }

        return DB::table('vw_historial_directores_plantel')
            ->where('clave_plantel', $clavePlantel)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $opciones
     * @return array{accion: string, curp: string, correo: string, cuenta_creada: bool, token_activacion: ?string, mensaje: string}
     */
    private function ejecutarDesignacion(PlantelMedioSuperior $plantel, string $curp, array $opciones): array
    {
        $clavePlantel = (string) $plantel->clave_plantel;

        // Validar conflictos de rol / adscripción en otro plantel antes de escribir (PLA-150)
        $diagnosticoCurp = $this->consultarPorCurp($curp, $clavePlantel);
        if (! empty($diagnosticoCurp['bloqueado'])) {
            throw new DomainException((string) ($diagnosticoCurp['mensaje_bloqueo'] ?? "La CURP {$curp} no es elegible para ser designada como Director(a) en el plantel {$clavePlantel}."));
        }

        $persona = Persona::query()->where('curp', $curp)->first();

        $correo = $this->correoDesdeOpciones($opciones) ?? $persona?->correo_electronico;
        if ($correo !== null) {
            $correo = $this->normalizarCorreo($correo);
            $this->verificarCorreoDisponible($correo, $curp);
        }

        $persona = $this->sincronizarPersona($curp, $persona, $opciones);

        $correo = $correo ?? ($persona->correo_electronico !== null ? $this->normalizarCorreo((string) $persona->correo_electronico) : null);

        if ($correo === null || $correo === '') {
            throw new DomainException(
                "Para designar a la persona con CURP {$curp} se requiere un correo institucional de contacto."
            );
        }

        $this->verificarCorreoDisponible($correo, $curp);

        DB::statement('CALL sp_asegurar_director(?, ?, ?)', [
            $curp,
            $correo,
            $opciones['telefono'] ?? ($persona?->telefono),
        ]);

        // Exclusividad: la persona no puede estar vigente en otro plantel.
        $periodoEnOtroPlantel = DB::table('vw_historial_directores_plantel')
            ->where('curp', $curp)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->where('clave_plantel', '<>', $clavePlantel)
            ->select(['clave_plantel', 'nombre_plantel'])
            ->first();

        if ($periodoEnOtroPlantel !== null) {
            throw new DomainException(
                "La persona con CURP {$curp} ya es director(a) vigente del plantel "
                . "{$periodoEnOtroPlantel->clave_plantel} ({$periodoEnOtroPlantel->nombre_plantel}). "
                . 'Debe concluir ese periodo antes de ser designada en otro plantel.'
            );
        }

        $periodoVigenteAqui = DB::table('vw_historial_directores_plantel')
            ->where('curp', $curp)
            ->where('clave_plantel', $clavePlantel)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->exists();

        if ($periodoVigenteAqui) {
            $accion = 'sin_cambios';
            $mensaje = "La persona con CURP {$curp} ya era director(a) vigente del plantel {$clavePlantel}; se ratificó su designación.";
        } else {
            [$accion] = $this->registrarPeriodoVigente($clavePlantel, $curp, $opciones);
            $mensaje = $accion === 'reactivado'
                ? "Se reactivó el periodo de dirección del plantel {$clavePlantel} para la CURP {$curp}."
                : "Director(a) designado(a) correctamente en el plantel {$clavePlantel} para la CURP {$curp}.";
        }

        [$cuentaCreada, $tokenActivacion, $correoCuenta] = $this->asegurarCuentaAcceso($curp, $correo);
        $this->sincronizarConfiguracionPlantel($clavePlantel, $curp);

        return [
            'accion' => $accion,
            'curp' => $curp,
            'correo' => $correoCuenta,
            'cuenta_creada' => $cuentaCreada,
            'token_activacion' => $tokenActivacion,
            'mensaje' => $mensaje,
        ];
    }

    /**
     * Cierra el periodo anterior del plantel e inserta/reactiva el nuevo periodo ACT.
     *
     * @param  array<string, mixed>  $opciones
     * @return array{0: string, 1: ?string}  [accion, oficio_designacion]
     */
    private function registrarPeriodoVigente(string $clavePlantel, string $curp, array $opciones): array
    {
        $this->cerrarPeriodoVigente($clavePlantel, $curp);

        $fechaInicio = $this->normalizarFecha($opciones['fecha_inicio'] ?? null) ?? CarbonImmutable::now()->toDateString();
        $oficio = $this->limpiarTexto($opciones['oficio_designacion'] ?? $opciones['oficio'] ?? null);

        $filas = DB::select(
            'CALL sp_registrar_periodo_director(?, ?, ?, ?)',
            [$clavePlantel, $curp, $fechaInicio, $oficio]
        );

        $accion = (string) ($filas[0]->accion ?? 'designado');

        return [$accion, $oficio];
    }

    /**
     * Crea la cuenta de acceso DIR_PLANT o reutiliza la existente sin destruir
     * contraseña/confirmación previas.
     *
     * @return array{0: bool, 1: ?string, 2: string}  [cuenta_creada, token_activacion, correo]
     */
    private function asegurarCuentaAcceso(string $curp, string $correo): array
    {
        $cuenta = DB::table('vw_cuentas_acceso_director')->where('curp', $curp)->first();

        if ($cuenta !== null) {
            if (in_array($cuenta->codigo_rol, ['DIR_EMS', 'DIR_PLANT'], true) && $cuenta->codigo_rol !== self::ROL_DIRECTOR_PLANTEL) {
                DB::statement('CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)', [
                    $curp, $correo, Hash::make(Str::random(40)), Str::random(60), CarbonImmutable::now()->addDays(3)->toDateTimeString()
                ]);
            }

            return [false, $cuenta->token_activacion !== null ? (string) $cuenta->token_activacion : null, (string) $cuenta->correo_acceso];
        }

        $this->verificarCorreoDisponible($correo, $curp);

        try {
            $filas = DB::select(
                'CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)',
                [
                    $curp,
                    $correo,
                    Hash::make(Str::random(40)),
                    Str::random(60),
                    CarbonImmutable::now()->addDays(3)->toDateTimeString(),
                ]
            );
        } catch (QueryException $excepcion) {
            if ($this->esConflictoDeUnicidad($excepcion)) {
                throw new DomainException(
                    "El correo institucional {$correo} ya está registrado en otra cuenta de acceso. Proporcione un correo distinto.",
                    0,
                    $excepcion
                );
            }

            throw $excepcion;
        }

        $row = $filas[0] ?? null;

        return [
            (bool) ($row->cuenta_creada ?? 1),
            $row !== null && $row->token_activacion !== null && $row->token_activacion !== '' ? (string) $row->token_activacion : null,
            (string) ($row->correo_acceso ?? $correo),
        ];
    }

    private function sincronizarConfiguracionPlantel(string $clavePlantel, string $curp): void
    {
        DB::statement('CALL sp_sincronizar_director_configuracion(?, ?)', [$clavePlantel, $curp]);
    }

    /**
     * @param  array<string, mixed>  $opciones
     */
    private function sincronizarPersona(string $curp, ?Persona $persona, array $opciones): Persona
    {
        $atributos = [];

        foreach (['nombre', 'primer_apellido', 'segundo_apellido', 'telefono'] as $campo) {
            if (array_key_exists($campo, $opciones)) {
                $valor = $this->limpiarTexto($opciones[$campo]);
                if ($valor !== null) {
                    $atributos[$campo] = $valor;
                }
            }
        }

        if (array_key_exists('codigo_genero', $opciones) && $opciones['codigo_genero'] !== null && $opciones['codigo_genero'] !== '') {
            $atributos['codigo_genero'] = strtoupper(trim((string) $opciones['codigo_genero']));
        }

        if (array_key_exists('fecha_nacimiento', $opciones)) {
            $fechaNacimiento = $this->normalizarFecha($opciones['fecha_nacimiento']);
            if ($fechaNacimiento !== null) {
                $atributos['fecha_nacimiento'] = $fechaNacimiento;
            }
        }

        $correo = $this->correoDesdeOpciones($opciones);
        if ($correo !== null) {
            $atributos['correo_electronico'] = $this->normalizarCorreo($correo);
        }

        if ($persona === null) {
            if (!isset($atributos['nombre'], $atributos['primer_apellido'])) {
                throw new DomainException(
                    "Para designar a la persona con CURP {$curp} se requieren al menos nombre y primer apellido."
                );
            }
        }

        DB::statement('CALL sp_guardar_persona_director(?, ?, ?, ?, ?, ?, ?, ?)', [
            $curp,
            $atributos['nombre'] ?? ($persona?->nombre),
            $atributos['primer_apellido'] ?? ($persona?->primer_apellido),
            $atributos['segundo_apellido'] ?? ($persona?->segundo_apellido),
            $atributos['correo_electronico'] ?? ($persona?->correo_electronico),
            $atributos['telefono'] ?? ($persona?->telefono),
            $atributos['codigo_genero'] ?? ($persona?->codigo_genero),
            $atributos['fecha_nacimiento'] ?? ($persona?->fecha_nacimiento),
        ]);

        return Persona::query()->where('curp', $curp)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $opciones
     */
    private function correoDesdeOpciones(array $opciones): ?string
    {
        foreach (['correo', 'correo_electronico', 'correo_institucional'] as $llave) {
            if (array_key_exists($llave, $opciones)) {
                $correo = $this->limpiarTexto($opciones[$llave]);
                if ($correo !== null) {
                    return $correo;
                }
            }
        }

        return null;
    }

    private function normalizarCorreo(string $correo): string
    {
        $correo = strtolower(trim($correo));

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException("El correo institucional proporcionado ({$correo}) no es válido.");
        }

        return $correo;
    }

    private function verificarCorreoDisponible(string $correo, string $curp): void
    {
        $ocupado = DB::table('vw_cuentas_acceso_director')
            ->where('correo_acceso', $correo)
            ->where('curp', '<>', $curp)
            ->exists();

        if ($ocupado) {
            throw new DomainException(
                "El correo institucional {$correo} ya está registrado en otra cuenta de acceso. Proporcione un correo distinto."
            );
        }
    }

    private function normalizarCurp(string $curp): string
    {
        return strtoupper(trim($curp));
    }

    private function validarDatosEntrada(string $clavePlantel, string $curp): void
    {
        if ($clavePlantel === '') {
            throw new DomainException('Debe indicar la clave del plantel (CCT) para la designación.');
        }

        if (strlen($curp) !== 18 || preg_match('/^[A-Z0-9]{18}$/', $curp) !== 1) {
            throw new DomainException(
                "La CURP proporcionada ({$curp}) debe contener exactamente 18 caracteres alfanuméricos."
            );
        }
    }

    private function limpiarTexto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    private function normalizarFecha(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse((string) $valor)->toDateString();
        } catch (Throwable) {
            throw new DomainException("La fecha proporcionada ({$valor}) no tiene un formato válido (AAAA-MM-DD).");
        }
    }

    private function esConflictoDeUnicidad(QueryException $excepcion): bool
    {
        $sqlState = (string) $excepcion->getCode();
        $mensaje = strtolower($excepcion->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            || str_contains($mensaje, 'duplicate entry')
            || str_contains($mensaje, '1062');
    }

    private function mensajeConflictoVigencia(string $curp, string $clavePlantel): string
    {
        $otroPlantel = DB::table('vw_historial_directores_plantel')
            ->where('curp', $curp)
            ->where('codigo_estado', self::ESTADO_VIGENTE)
            ->where('clave_plantel', '<>', $clavePlantel)
            ->value('clave_plantel');

        if ($otroPlantel !== null) {
            return "La persona con CURP {$curp} ya cuenta con un periodo de dirección vigente en el plantel {$otroPlantel}.";
        }

        return "No fue posible registrar la designación: el plantel {$clavePlantel} ya tiene un director(a) vigente. "
            . 'Cierre el periodo anterior antes de designar a otra persona.';
    }
}
