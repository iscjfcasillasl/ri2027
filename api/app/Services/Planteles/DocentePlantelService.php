<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Servicio de dominio: docentes por materia/categoría dentro de una convocatoria.
 *
 * Reglas de negocio (PLA-046):
 *  - La identidad central es `personas.curp`: no se duplica persona ni docente.
 *  - Sólo se admiten docentes de planteles inscritos (PROP/CONF) en la convocatoria.
 *  - Cada materia (`asignaturas.codigo_eje`) debe pertenecer a un eje convocado
 *    en `convocatoria_ejes` de esa edición.
 *  - Sin autoincrementales, sin ENUM y sin JSON relacional.
 *  - El histórico de adscripción docente se cierra lógicamente (CONC + fecha_fin).
 */
class DocentePlantelService
{
    /** Estados de participación del plantel que permiten alta de docentes. */
    private const ESTADOS_PARTICIPACION_VALIDOS = ['PROP', 'CONF'];

    private const ESTADO_ACTIVO = 'ACT';

    private const ESTADO_CONCLUIDO = 'CONC';

    private const ROL_DOCENTE = 'DOC_EVAL';

    private const DIAS_VIGENCIA_TOKEN = 3;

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
     * Registra (idempotente) un docente en una convocatoria para un plantel.
     *
     * @param  array<string, mixed>  $persona   Datos de `personas` (al menos nombre/apellidos si es nueva) + `cedula_profesional`/`especialidad` opcionales.
     * @param  array<int, string|array<string, mixed>>  $materias  Códigos o filas `['codigo_asignatura' => ...]`.
     * @return array<string, mixed> Resumen de la operación.
     */
    public function registrarEnConvocatoria(
        string $codigoConvocatoria,
        string $clavePlantel,
        array $persona,
        array $materias,
        string $curpUsuario
    ): array {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $clavePlantel = trim($clavePlantel);
        $curpDocente = $this->normalizarCurp((string) ($persona['curp'] ?? ''));
        $curpUsuario = $this->normalizarCurp($curpUsuario);

        return DB::transaction(function () use ($codigoConvocatoria, $clavePlantel, $persona, $materias, $curpDocente, $curpUsuario): array {
            $this->validarUsuarioEjecutor($curpUsuario);

            $convocatoria = DB::table('vw_convocatorias_docente_servicio')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->first();

            if ($convocatoria === null) {
                throw new DomainException("La convocatoria «{$codigoConvocatoria}» no existe.");
            }

            $pivote = $this->validarPlantelEnConvocatoria($codigoConvocatoria, $clavePlantel);
            $materiasNormalizadas = $this->normalizarMaterias($materias);
            $materiasConEje = $this->validarMateriasEnEjesConvocados($codigoConvocatoria, $materiasNormalizadas);

            $personaCreada = ! DB::table('vw_personas_docente')->where('curp', $curpDocente)->exists();
            $this->persistirPersona($curpDocente, $persona, $personaCreada);

            $docenteCreado = ! DB::table('vw_docentes_docente')->where('curp', $curpDocente)->exists();
            $this->guardarDocentePlantel($curpDocente, $clavePlantel, $persona);

            $periodo = $this->asegurarPeriodoDocente($curpDocente, $clavePlantel);

            [$cuenta, $cuentaCreada, $tokenActivacion] = $this->asegurarCuentaDocente(
                $curpDocente,
                $persona,
            );

            $hoy = now()->toDateString();

            $this->vincularDocenteConvocatoria($codigoConvocatoria, $curpDocente, $clavePlantel, $hoy);
            $this->sincronizarMateriasDocente($codigoConvocatoria, $curpDocente, $materiasNormalizadas);

            return [
                'codigo_convocatoria' => $codigoConvocatoria,
                'clave_plantel' => $clavePlantel,
                'curp_docente' => $curpDocente,
                'persona_creada' => $personaCreada,
                'docente_creado' => $docenteCreado,
                'cuenta_creada' => $cuentaCreada,
                'requiere_activacion' => ! (bool) $cuenta->cuenta_confirmada,
                'correo_acceso' => $cuenta->correo_acceso,
                'token_activacion' => $tokenActivacion,
                'estado_participacion_plantel' => $pivote->codigo_estado,
                'periodo_docente' => $periodo,
                'materias' => $materiasConEje,
            ];
        });
    }

    /**
     * Sincroniza las materias de un docente ya registrado en la convocatoria.
     *
     * @param  array<int, string|array<string, mixed>>  $materias
     * @return array<string, mixed>
     */
    public function sincronizarMaterias(string $codigoConvocatoria, string $curpDocente, array $materias): array
    {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $curpDocente = $this->normalizarCurp($curpDocente);

        return DB::transaction(function () use ($codigoConvocatoria, $curpDocente, $materias): array {
            $registrado = DB::table('vw_convocatoria_docentes_plantel')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->where('curp_docente', $curpDocente)
                ->first();

            if ($registrado === null) {
                throw new DomainException(
                    "El docente «{$curpDocente}» no está registrado en la convocatoria «{$codigoConvocatoria}»."
                );
            }

            $materiasNormalizadas = $this->normalizarMaterias($materias);
            $materiasConEje = $this->validarMateriasEnEjesConvocados($codigoConvocatoria, $materiasNormalizadas);
            $this->sincronizarMateriasDocente($codigoConvocatoria, $curpDocente, $materiasNormalizadas);

            return [
                'codigo_convocatoria' => $codigoConvocatoria,
                'curp_docente' => $curpDocente,
                'clave_plantel' => $registrado->clave_plantel,
                'materias' => $materiasConEje,
                'total_materias' => count($materiasConEje),
            ];
        });
    }

    /**
     * Docentes (y materias) registrados en una convocatoria, opcionalmente por plantel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function docentesDeConvocatoria(string $codigoConvocatoria, ?string $clavePlantel = null): array
    {
        $codigoConvocatoria = trim($codigoConvocatoria);
        $clavePlantel = $clavePlantel !== null ? trim($clavePlantel) : null;

        $docentes = DB::table('vw_convocatoria_docentes_plantel')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->when($clavePlantel !== null, fn ($q) => $q->where('clave_plantel', $clavePlantel))
            ->orderBy('primer_apellido')
            ->orderBy('nombre')
            ->get();

        if ($docentes->isEmpty()) {
            return [];
        }

        $materias = DB::table('vw_docente_materias')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->whereIn('curp_docente', $docentes->pluck('curp_docente')->all())
            ->orderBy('codigo_asignatura')
            ->get(['curp_docente', 'codigo_asignatura', 'codigo_eje', 'nombre'])
            ->groupBy('curp_docente');

        return $docentes
            ->map(function ($docente) use ($materias): array {
                $materiasDocente = ($materias[$docente->curp_docente] ?? collect())
                    ->map(fn ($materia): array => [
                        'codigo_asignatura' => $materia->codigo_asignatura,
                        'codigo_eje' => $materia->codigo_eje,
                        'nombre' => $materia->nombre,
                    ])
                    ->values()
                    ->all();

                return [
                    'codigo_convocatoria' => $docente->codigo_convocatoria,
                    'curp_docente' => $docente->curp_docente,
                    'clave_plantel' => $docente->clave_plantel,
                    'codigo_estado' => $docente->codigo_estado,
                    'fecha_registro' => $docente->fecha_registro,
                    'nombre_completo' => trim(implode(' ', array_filter([
                        $docente->nombre,
                        $docente->primer_apellido,
                        $docente->segundo_apellido,
                    ]))),
                    'correo_electronico' => $docente->correo_electronico,
                    'correo_acceso' => $docente->correo_acceso,
                    'codigo_rol' => $docente->codigo_rol,
                    'cuenta_confirmada' => (bool) $docente->cuenta_confirmada,
                    'cedula_profesional' => $docente->cedula_profesional,
                    'especialidad' => $docente->especialidad,
                    'materias' => $materiasDocente,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return object{codigo_estado: string}
     */
    private function validarPlantelEnConvocatoria(string $codigoConvocatoria, string $clavePlantel): object
    {
        $filas = DB::select('CALL sp_validar_plantel_convocatoria(?, ?)', [$codigoConvocatoria, $clavePlantel]);

        if (empty($filas)) {
            throw new DomainException(
                "El plantel «{$clavePlantel}» no está inscrito en la convocatoria «{$codigoConvocatoria}». "
                . 'Inscriba primero al plantel para poder registrar docentes.'
            );
        }

        $pivote = (object) $filas[0];

        if (! in_array((string) $pivote->codigo_estado, self::ESTADOS_PARTICIPACION_VALIDOS, true)) {
            throw new DomainException(
                "La participación del plantel «{$clavePlantel}» en la convocatoria «{$codigoConvocatoria}» "
                . "está en estado «{$pivote->codigo_estado}»; se requiere un estado PROP (propuesto) o CONF (confirmado)."
            );
        }

        return $pivote;
    }

    private function validarUsuarioEjecutor(string $curpUsuario): void
    {
        $this->normalizarCurp($curpUsuario);

        $existe = DB::table('vw_cuentas_acceso_docente')
            ->where('curp', $curpUsuario)
            ->where('activo', 1)
            ->exists();

        if (! $existe) {
            throw new DomainException(
                "El usuario ejecutor «{$curpUsuario}» no existe o está inactivo; no puede registrar docentes."
            );
        }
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
                "Para registrar una persona nueva (CURP {$curp}) se requieren «nombre» y «primer_apellido»."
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
     * Asegura exactamente un periodo vigente (ACT) del docente, cerrando el anterior
     * si estaba adscrito a otro plantel (histórico inmutable, sin DELETE).
     *
     * @return array{clave_plantel: string, fecha_inicio: string, creado: bool}
     */
    private function asegurarPeriodoDocente(string $curpDocente, string $clavePlantel): array
    {
        $hoy = now()->toDateString();

        $filas = DB::select('CALL sp_activar_docente_plantel(?, ?, ?)', [$curpDocente, $clavePlantel, $hoy]);
        $fila = (object) ($filas[0] ?? []);

        return [
            'clave_plantel' => (string) ($fila->clave_plantel ?? $clavePlantel),
            'fecha_inicio' => (string) ($fila->fecha_inicio ?? $hoy),
            'creado' => (bool) ($fila->creado ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $persona
     */
    private function guardarDocentePlantel(string $curpDocente, string $clavePlantel, array $persona): void
    {
        DB::select('CALL sp_guardar_docente_plantel(?, ?, ?, ?)', [
            $curpDocente,
            $clavePlantel,
            isset($persona['cedula_profesional']) ? (string) $persona['cedula_profesional'] : null,
            isset($persona['especialidad']) ? (string) $persona['especialidad'] : null,
        ]);
    }

    private function vincularDocenteConvocatoria(
        string $codigoConvocatoria,
        string $curpDocente,
        string $clavePlantel,
        string $fechaRegistro
    ): void {
        DB::select('CALL sp_vincular_docente_convocatoria(?, ?, ?, ?)', [
            $codigoConvocatoria,
            $curpDocente,
            $clavePlantel,
            $fechaRegistro,
        ]);
    }

    /**
     * @param  array<string, mixed>  $persona
     * @return array{0: object, 1: bool, 2: string|null}
     */
    private function asegurarCuentaDocente(string $curpDocente, array $persona): array
    {
        $cuenta = DB::table('vw_cuentas_acceso_docente')->where('curp', $curpDocente)->first();

        if ($cuenta !== null) {
            return [$cuenta, false, null];
        }

        $correo = trim((string) (
            $persona['correo_acceso']
            ?? $persona['correo_electronico']
            ?? ''
        ));

        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException(
                "Para crear la cuenta DOC_EVAL del docente «{$curpDocente}» se requiere un correo electrónico válido."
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
            $filas = DB::select('CALL sp_crear_cuenta_docente(?, ?, ?, ?, ?)', [
                $curpDocente,
                $correo,
                Hash::make(Str::random(48)),
                $tokenActivacion,
                now()->addDays(self::DIAS_VIGENCIA_TOKEN)->format('Y-m-d H:i:s'),
            ]);
        } catch (QueryException $excepcion) {
            if ($this->esDuplicado($excepcion)) {
                throw new DomainException(
                    "No fue posible crear la cuenta del docente «{$curpDocente}»: el correo o la CURP ya están registrados."
                );
            }

            throw $excepcion;
        }

        $cuenta = (object) ($filas[0] ?? []);

        return [$cuenta, true, $tokenActivacion];
    }

    /**
     * @param  array<int, string>  $materias
     * @return array<int, array{codigo_asignatura: string, codigo_eje: string}>
     */
    private function validarMateriasEnEjesConvocados(string $codigoConvocatoria, array $materias): array
    {
        if ($materias === []) {
            return [];
        }

        $asignaturas = DB::table('vw_asignaturas_docente')
            ->whereIn('codigo_asignatura', $materias)
            ->get(['codigo_asignatura', 'codigo_eje'])
            ->keyBy('codigo_asignatura');

        $faltantes = array_values(array_diff($materias, $asignaturas->keys()->all()));

        if ($faltantes !== []) {
            throw new DomainException(
                'Las siguientes materias no existen en el catálogo de asignaturas: ' . implode(', ', $faltantes) . '.'
            );
        }

        $ejesConvocados = DB::table('vw_convocatoria_ejes_docente')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->where('activo', 1)
            ->pluck('codigo_eje')
            ->all();

        $resultado = [];

        foreach ($materias as $codigoAsignatura) {
            $asignatura = $asignaturas[$codigoAsignatura];

            if (! in_array($asignatura->codigo_eje, $ejesConvocados, true)) {
                throw new DomainException(
                    "La materia «{$codigoAsignatura}» pertenece al eje «{$asignatura->codigo_eje}», "
                    . "que no está convocado en la convocatoria «{$codigoConvocatoria}»."
                );
            }

            $resultado[] = [
                'codigo_asignatura' => $asignatura->codigo_asignatura,
                'codigo_eje' => $asignatura->codigo_eje,
            ];
        }

        return $resultado;
    }

    /**
     * @param  array<int, string>  $materias
     */
    private function sincronizarMateriasDocente(string $codigoConvocatoria, string $curpDocente, array $materias): void
    {
        DB::select('CALL sp_asignar_materias_docente(?, ?, ?)', [
            $codigoConvocatoria,
            $curpDocente,
            implode(',', $materias),
        ]);
    }

    /**
     * @param  array<int, string|array<string, mixed>>  $materias
     * @return array<int, string>
     */
    private function normalizarMaterias(array $materias): array
    {
        $codigos = [];

        foreach ($materias as $materia) {
            if (is_array($materia)) {
                $codigo = (string) ($materia['codigo_asignatura'] ?? $materia['codigo'] ?? '');
            } else {
                $codigo = (string) $materia;
            }

            $codigo = trim($codigo);

            if ($codigo === '') {
                throw new DomainException('Cada materia debe incluir un «codigo_asignatura» válido.');
            }

            $codigos[$codigo] = $codigo;
        }

        return array_values($codigos);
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
