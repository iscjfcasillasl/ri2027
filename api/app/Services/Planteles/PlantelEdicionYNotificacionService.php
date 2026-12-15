<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Mail\ActivacionDirectorPlantelMailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Servicio de dominio para edición de Planteles EMS, domicilio homogenizado,
 * verificación previa de CURP del Director(a), notificación dual por correo y activación a ACTIVO (PLA-150).
 * 100 % SP-Only y View-Only.
 */
final class PlantelEdicionYNotificacionService
{
    public function __construct(
        private readonly DirectorPlantelService $directorPlantelService
    ) {}

    /**
     * Descompone el texto `calle_y_numero` en los 3 campos homogenizados:
     * `calle`, `numero_exterior` y `numero_interior` (opcional).
     *
     * @return array{calle: string, numero_exterior: string, numero_interior: string}
     */
    public function descomponerDomicilio(?string $calleYNumero): array
    {
        $raw = trim((string) ($calleYNumero ?? ''));
        if ($raw === '') {
            return ['calle' => '', 'numero_exterior' => '', 'numero_interior' => ''];
        }

        $numInterior = '';
        if (preg_match('/\s+(?:INT\.?|INTERIOR)\s+(.+)$/iu', $raw, $mInt) === 1) {
            $numInterior = trim((string) $mInt[1]);
            $raw = trim((string) preg_replace('/\s+(?:INT\.?|INTERIOR)\s+.+$/iu', '', $raw));
        }

        if (preg_match('/^(.+?)\s+#\s*([^\s,].*)$/iu', $raw, $mHash) === 1) {
            return [
                'calle' => trim((string) $mHash[1]),
                'numero_exterior' => trim((string) $mHash[2]),
                'numero_interior' => $numInterior,
            ];
        }

        if (preg_match('/^(.+?)\s+(?:NO\.|NUM\.?|NÚM\.?)\s+([0-9][^\s,]*|S\/N)$/iu', $raw, $mNum) === 1) {
            return [
                'calle' => trim((string) $mNum[1]),
                'numero_exterior' => trim((string) $mNum[2]),
                'numero_interior' => $numInterior,
            ];
        }

        if (preg_match('/^(.+?)\s+(S\/N|[0-9]+[A-Z0-9\-\/]*)$/iu', $raw, $mTail) === 1) {
            return [
                'calle' => trim((string) $mTail[1]),
                'numero_exterior' => trim((string) $mTail[2]),
                'numero_interior' => $numInterior,
            ];
        }

        return [
            'calle' => $raw,
            'numero_exterior' => '',
            'numero_interior' => $numInterior,
        ];
    }

    /**
     * Compone `calle`, `numero_exterior` y `numero_interior` (opcional) en `calle_y_numero`.
     */
    public function componerDomicilio(?string $calle, ?string $numeroExterior, ?string $numeroInterior): ?string
    {
        $c = mb_strtoupper(trim((string) ($calle ?? '')), 'UTF-8');
        $ne = mb_strtoupper(trim((string) ($numeroExterior ?? '')), 'UTF-8');
        $ni = mb_strtoupper(trim((string) ($numeroInterior ?? '')), 'UTF-8');

        if ($c === '' && $ne === '' && $ni === '') {
            return null;
        }

        $partes = [];
        if ($c !== '') {
            $partes[] = $c;
        }
        if ($ne !== '') {
            $partes[] = '#' . ltrim($ne, '#');
        }
        if ($ni !== '') {
            $partes[] = 'INT. ' . $ni;
        }

        return mb_substr(implode(' ', $partes), 0, 180, 'UTF-8');
    }

    public function consultarCurpDirector(Request $request): JsonResponse
    {
        $curp = strtoupper(trim((string) $request->query('curp', '')));
        $clavePlantel = trim((string) $request->query('clave_plantel', ''));

        if (strlen($curp) !== 18) {
            return response()->json([
                'success' => false,
                'message' => 'La CURP oficial debe contener exactamente 18 caracteres.',
            ], 422);
        }

        $resultado = $this->directorPlantelService->consultarPorCurp($curp, $clavePlantel !== '' ? $clavePlantel : null);

        if (empty($resultado['existe_persona']) && empty($resultado['bloqueado'])) {
            $errorRenapo = $this->directorPlantelService->validarCurpRenapoEstricta($curp);
            if ($errorRenapo !== null) {
                return response()->json(['success' => false, 'message' => $errorRenapo], 422);
            }
        }

        return response()->json(array_merge(['success' => true], $resultado));
    }

    public function obtenerDetalle(string $clavePlantel, ?object $convocatoriaActiva): JsonResponse
    {
        $claveLimpia = trim($clavePlantel);
        $plantel = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', $claveLimpia)
            ->whereNull('deleted_at')
            ->first();

        if (! $plantel) {
            return response()->json(['success' => false, 'message' => 'Plantel no encontrado.'], 404);
        }

        $datosPlantel = (array) $plantel;
        $datosPlantel['ciudad'] = $datosPlantel['localidad'] ?? null;
        $datosPlantel['tipo_asentamiento'] = mb_strtoupper((string) ($datosPlantel['tipo_asentamiento'] ?? ''), 'UTF-8');

        $dom = $this->descomponerDomicilio($datosPlantel['calle_y_numero'] ?? null);
        $datosPlantel['calle'] = $dom['calle'];
        $datosPlantel['numero_exterior'] = $dom['numero_exterior'];
        $datosPlantel['numero_interior'] = $dom['numero_interior'];

        $curpDir = strtoupper(trim((string) ($datosPlantel['curp_director_actual'] ?? '')));
        $datosPlantel['director_telefono'] = '';
        $datosPlantel['director_codigo_genero'] = '';
        $datosPlantel['director_fecha_nacimiento'] = '';
        if (strlen($curpDir) === 18) {
            $personaDir = DB::table('vw_personas_docente')->where('curp', $curpDir)->first();
            if ($personaDir !== null) {
                $datosPlantel['director_nombre'] = $datosPlantel['director_nombre'] ?: (string) ($personaDir->nombre ?? '');
                $datosPlantel['director_primer_apellido'] = $datosPlantel['director_primer_apellido'] ?: (string) ($personaDir->primer_apellido ?? '');
                $datosPlantel['director_segundo_apellido'] = $datosPlantel['director_segundo_apellido'] ?: (string) ($personaDir->segundo_apellido ?? '');
                $datosPlantel['director_correo'] = $datosPlantel['director_correo'] ?: (string) ($personaDir->correo_electronico ?? '');
                $datosPlantel['director_telefono'] = (string) ($personaDir->telefono ?? '');
                $datosPlantel['director_codigo_genero'] = (string) ($personaDir->codigo_genero ?? '');
                $datosPlantel['director_fecha_nacimiento'] = $personaDir->fecha_nacimiento
                    ? substr((string) $personaDir->fecha_nacimiento, 0, 10)
                    : '';
            }
        }

        $datosPlantel['estado_participacion'] = null;
        if ($convocatoriaActiva !== null) {
            $datosPlantel['estado_participacion'] = DB::table('vw_convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', (string) $convocatoriaActiva->codigo_convocatoria)
                ->where('clave_plantel', $claveLimpia)
                ->value('codigo_estado');
        }

        $partesUbicacion = [];
        if (! empty($datosPlantel['nombre_asentamiento'])) {
            $partesUbicacion[] = mb_strtoupper((string) $datosPlantel['nombre_asentamiento'], 'UTF-8')
                . ($datosPlantel['tipo_asentamiento'] !== '' ? " ({$datosPlantel['tipo_asentamiento']})" : '');
        }
        foreach (['ciudad', 'municipio', 'estado'] as $campoUbicacion) {
            if (! empty($datosPlantel[$campoUbicacion])) {
                $partesUbicacion[] = mb_strtoupper((string) $datosPlantel[$campoUbicacion], 'UTF-8');
            }
        }
        if (! empty($datosPlantel['codigo_postal'])) {
            $partesUbicacion[] = 'CP ' . $datosPlantel['codigo_postal'];
        }
        $datosPlantel['descripcion_ubicacion'] = implode(' · ', $partesUbicacion);

        return response()->json([
            'success' => true,
            'plantel' => $datosPlantel,
        ]);
    }

    public function guardarPlantel(Request $request, string $clavePlantel, ?object $user, ?object $convocatoriaActiva): JsonResponse
    {
        $clavePlantel = trim($clavePlantel);
        $plantel = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', $clavePlantel)
            ->whereNull('deleted_at')
            ->first();

        if (! $plantel) {
            return response()->json(['success' => false, 'message' => 'El plantel especificado no existe.'], 404);
        }

        $request->validate([
            'nombre' => 'nullable|string|max:350',
            'nombre_corto' => 'nullable|string|max:100',
            'tipo_sostenimiento' => 'nullable|string|max:20',
            'codigo_subsistema' => 'nullable|string|max:50',
            'codigo_postal' => 'nullable|string|digits:5',
            'id_asentamiento' => 'nullable|string|size:5|exists:asentamientos,id_asentamiento',
            'calle' => 'nullable|string|max:120',
            'numero_exterior' => 'nullable|string|max:30',
            'numero_interior' => 'nullable|string|max:30',
            'calle_y_numero' => 'nullable|string|max:180',
            'telefono_contacto' => 'nullable|string|max:25',
            'correo_contacto' => 'sometimes|required|email|max:150',
            'sitio_web' => 'nullable|string|max:255',
            'curp_director_actual' => 'nullable|string|size:18',
            'nombre_director_manual' => 'nullable|string|max:180',
            'director_nombre' => 'nullable|string|max:100',
            'director_primer_apellido' => 'nullable|string|max:100',
            'director_segundo_apellido' => 'nullable|string|max:100',
            'director_correo' => 'nullable|email|max:150',
            'director_telefono' => 'nullable|string|max:20',
            'director_codigo_genero' => 'nullable|string|max:1|in:M,F,H,X',
            'director_fecha_nacimiento' => 'nullable|date',
            'logo_plantel' => 'nullable|image|max:3072',
        ]);

        if ($request->filled('codigo_postal') && $request->filled('id_asentamiento')) {
            $cpDeclarado = trim((string) $request->input('codigo_postal'));
            $cpAsentamiento = DB::table('vista_consulta_codigo_postal')
                ->where('id_asentamiento', trim((string) $request->input('id_asentamiento')))
                ->value('codigo_postal');
            if ($cpAsentamiento === null || (string) $cpAsentamiento !== $cpDeclarado) {
                return response()->json([
                    'success' => false,
                    'message' => 'El asentamiento seleccionado no corresponde al código postal indicado.',
                ], 422);
            }
        }

        $nombreFinal = $request->filled('nombre')
            ? mb_strtoupper(trim((string) $request->input('nombre')), 'UTF-8')
            : (string) ($plantel->nombre ?? '');
        $nombreCortoFinal = $request->filled('nombre_corto')
            ? mb_strtoupper(trim((string) $request->input('nombre_corto')), 'UTF-8')
            : ($plantel->nombre_corto ?? null);
        $tipoSostenimientoFinal = $request->filled('tipo_sostenimiento')
            ? strtoupper(trim((string) $request->input('tipo_sostenimiento')))
            : (string) ($plantel->tipo_sostenimiento ?? 'PUBLICO');
        $codigoSubsistemaFinal = $request->filled('codigo_subsistema')
            ? trim((string) $request->input('codigo_subsistema'))
            : (string) ($plantel->codigo_subsistema ?? '');
        $idAsentamientoFinal = $request->filled('id_asentamiento')
            ? trim((string) $request->input('id_asentamiento'))
            : ($plantel->id_asentamiento ?? null);
        $codigoPostalActualizado = $request->filled('codigo_postal')
            ? trim((string) $request->input('codigo_postal'))
            : null;
        if ($idAsentamientoFinal !== null && $codigoPostalActualizado === null) {
            $codigoPostalActualizado = DB::table('vista_consulta_codigo_postal')
                ->where('id_asentamiento', $idAsentamientoFinal)
                ->value('codigo_postal');
        }
        if ($codigoPostalActualizado === null) {
            $codigoPostalActualizado = $plantel->codigo_postal ?? null;
        }
        $participaEventoFinal = $request->has('participa_evento')
            ? ((bool) $request->input('participa_evento') ? 1 : 0)
            : ((bool) ($plantel->participa_evento ?? 0) ? 1 : 0);

        $tieneCamposDomicilioSeparados = $request->has('calle') || $request->has('numero_exterior') || $request->has('numero_interior');
        if ($tieneCamposDomicilioSeparados) {
            $calleYNumeroFinal = $this->componerDomicilio(
                $request->input('calle'),
                $request->input('numero_exterior'),
                $request->input('numero_interior')
            );
        } elseif ($request->has('calle_y_numero')) {
            $calleYNumeroFinal = trim((string) $request->input('calle_y_numero')) !== ''
                ? mb_strtoupper(trim((string) $request->input('calle_y_numero')), 'UTF-8')
                : null;
        } else {
            $calleYNumeroFinal = $plantel->calle_y_numero ?? null;
        }

        $telefonoContactoFinal = $request->has('telefono_contacto')
            ? (trim((string) $request->input('telefono_contacto')) !== '' ? trim((string) $request->input('telefono_contacto')) : null)
            : ($plantel->telefono_contacto ?? null);
        $correoContactoFinal = $request->has('correo_contacto')
            ? (trim((string) $request->input('correo_contacto')) !== '' ? strtolower(trim((string) $request->input('correo_contacto'))) : null)
            : ($plantel->correo_contacto ?? null);
        $sitioWebFinal = $request->filled('sitio_web')
            ? trim((string) $request->input('sitio_web'))
            : ($plantel->sitio_web ?? null);

        $curpInput = strtoupper(trim((string) $request->input('curp_director_actual', '')));
        $dirNomInput = mb_strtoupper(trim((string) $request->input('director_nombre', '')), 'UTF-8');
        $dirApe1Input = mb_strtoupper(trim((string) $request->input('director_primer_apellido', '')), 'UTF-8');
        $dirApe2Input = mb_strtoupper(trim((string) $request->input('director_segundo_apellido', '')), 'UTF-8');
        $dirCorreoInput = strtolower(trim((string) $request->input('director_correo', '')));
        $dirTelInput = trim((string) $request->input('director_telefono', ''));
        $dirGeneroInput = strtoupper(trim((string) $request->input('director_codigo_genero', '')));
        $dirFechaNacInput = trim((string) $request->input('director_fecha_nacimiento', ''));
        $dirManualInput = mb_strtoupper(trim((string) $request->input('nombre_director_manual', '')), 'UTF-8');

        $enviaDatosDirector = $curpInput !== ''
            || $dirNomInput !== ''
            || $dirApe1Input !== ''
            || $dirCorreoInput !== ''
            || $dirManualInput !== '';

        $nombreDirectorManualFinal = $plantel->nombre_director_manual ?? null;
        $curpDirectorFinal = $plantel->curp_director_actual ?? null;
        $correoDirectorFinal = null;
        $nombreDirectorCompleto = null;

        if ($enviaDatosDirector) {
            if ($curpInput === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'La CURP del Director(a) (18 caracteres RENAPO) es obligatoria para registrar o actualizar la designación.',
                ], 422);
            }

            $diagnosticoDirector = $this->directorPlantelService->consultarPorCurp($curpInput, $clavePlantel);
            if (! empty($diagnosticoDirector['bloqueado'])) {
                return response()->json([
                    'success' => false,
                    'message' => (string) ($diagnosticoDirector['mensaje_bloqueo'] ?? 'La CURP del Director(a) presenta un conflicto de adscripción.'),
                ], 422);
            }

            if (empty($diagnosticoDirector['existe_persona'])) {
                $errorRenapo = $this->directorPlantelService->validarCurpRenapoEstricta($curpInput);
                if ($errorRenapo !== null) {
                    return response()->json(['success' => false, 'message' => $errorRenapo], 422);
                }
            }

            $nombreDir = $dirNomInput;
            $primerApellidoDir = $dirApe1Input;
            $segundoApellidoDir = $dirApe2Input !== '' ? $dirApe2Input : null;

            if (($nombreDir === '' || $primerApellidoDir === '') && $dirManualInput !== '') {
                $partes = preg_split('/\s+/', $dirManualInput) ?: [];
                $nombreDir = $nombreDir !== '' ? $nombreDir : ($partes[0] ?? '');
                $primerApellidoDir = $primerApellidoDir !== '' ? $primerApellidoDir : ($partes[1] ?? '');
                if ($segundoApellidoDir === null && isset($partes[2])) {
                    $segundoApellidoDir = implode(' ', array_slice($partes, 2));
                }
            }

            if (mb_strlen($nombreDir, 'UTF-8') < 2 || mb_strlen($primerApellidoDir, 'UTF-8') < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los campos Nombre(s) y Primer Apellido del Director(a) son obligatorios (mínimo 2 caracteres).',
                ], 422);
            }

            $correoDirectorFinal = $dirCorreoInput !== ''
                ? $dirCorreoInput
                : ($diagnosticoDirector['persona']['correo_electronico'] ?? ($correoContactoFinal ?? ''));
            $correoDirectorFinal = strtolower(trim((string) $correoDirectorFinal));
            if ($correoDirectorFinal === '' || filter_var($correoDirectorFinal, FILTER_VALIDATE_EMAIL) === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'El correo electrónico asociado al Director(a) es obligatorio y debe tener formato válido.',
                ], 422);
            }

            $telDirector = $dirTelInput !== '' ? $dirTelInput : ($telefonoContactoFinal ?? '');
            $derivados = $diagnosticoDirector['datos_derivados_curp'] ?? [];
            $genero = $dirGeneroInput !== '' ? $dirGeneroInput : (string) ($derivados['codigo_genero'] ?? 'X');
            $fechaNac = $dirFechaNacInput !== '' ? $dirFechaNacInput : ($derivados['fecha_nacimiento'] ?? null);

            DB::statement('CALL sp_guardar_persona_director(?, ?, ?, ?, ?, ?, ?, ?)', [
                $curpInput,
                $nombreDir,
                $primerApellidoDir,
                $segundoApellidoDir,
                $correoDirectorFinal,
                $telDirector !== '' ? $telDirector : null,
                $genero !== '' ? $genero : 'X',
                $fechaNac ?: null,
            ]);

            DB::statement('CALL sp_asegurar_director(?, ?, ?)', [
                $curpInput,
                $correoDirectorFinal,
                $telDirector !== '' ? $telDirector : null,
            ]);

            $curpDirectorFinal = $curpInput;
            $nombreDirectorCompleto = trim(implode(' ', array_filter([$nombreDir, $primerApellidoDir, $segundoApellidoDir])));
            $nombreDirectorManualFinal = $nombreDirectorCompleto;
        } elseif ($request->has('curp_director_actual') && empty($request->input('curp_director_actual'))) {
            $curpDirectorFinal = null;
        }

        $rutaLogotipoFinal = $plantel->logo_plantel ?? null;
        if ($request->hasFile('logo_plantel')) {
            $request->validate(['logo_plantel' => 'file|mimes:png,jpg,jpeg,webp|max:2048']);
            $archivo = $request->file('logo_plantel');
            $extSegura = strtolower((string) ($archivo->guessExtension() ?: 'png'));
            if (! in_array($extSegura, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                return response()->json(['success' => false, 'message' => 'Formato de logotipo no permitido.'], 422);
            }
            $directorioDestino = public_path('images/planteles');
            if (! File::isDirectory($directorioDestino)) {
                File::makeDirectory($directorioDestino, 0755, true);
            }
            $nombreArchivo = 'logo_' . strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $clavePlantel)) . '_' . time() . '.' . $extSegura;
            $archivo->move($directorioDestino, $nombreArchivo);
            $rutaLogotipoFinal = 'images/planteles/' . $nombreArchivo;
        }

        $resSpAct = DB::select('CALL sp_actualizar_plantel_ems(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @cod, @msg)', [
            $clavePlantel,
            $nombreFinal,
            $nombreCortoFinal,
            $codigoSubsistemaFinal,
            $tipoSostenimientoFinal,
            $idAsentamientoFinal,
            $codigoPostalActualizado,
            $calleYNumeroFinal,
            $telefonoContactoFinal,
            $correoContactoFinal,
            $sitioWebFinal,
            $curpDirectorFinal,
            $nombreDirectorManualFinal,
        ]);
        $codigoSp = (int) ($resSpAct[0]->codigo_resultado ?? 500);
        if ($codigoSp !== 200) {
            $mensajeSp = (string) ($resSpAct[0]->mensaje_resultado ?? 'No se pudo actualizar el plantel.');
            Log::warning("sp_actualizar_plantel_ems rechazó la actualización de {$clavePlantel}: [{$codigoSp}] {$mensajeSp}");
            return response()->json([
                'success' => false,
                'codigo_resultado' => $codigoSp,
                'mensaje_resultado' => $mensajeSp,
                'message' => $mensajeSp,
            ], in_array($codigoSp, [400, 404, 422], true) ? $codigoSp : 500);
        }

        if (! empty($rutaLogotipoFinal)) {
            DB::select('CALL sp_actualizar_logotipo_plantel(?, ?)', [$clavePlantel, $rutaLogotipoFinal]);
        }
        if ($request->has('participa_evento')) {
            DB::select('CALL sp_conmutar_participacion_plantel(?, ?)', [$clavePlantel, $participaEventoFinal ? 1 : 0]);
        }

        $notificacionEnviada = false;
        $correosNotificados = [];
        $avisoNotificacion = null;
        $estadoValidacionFinal = null;
        $debeActivarYNotificar = $enviaDatosDirector
            && $curpDirectorFinal !== null
            && strlen($curpDirectorFinal) === 18
            && $correoContactoFinal !== null
            && filter_var($correoContactoFinal, FILTER_VALIDATE_EMAIL) !== false
            && $participaEventoFinal === 1;

        if ($debeActivarYNotificar) {
            $codigoConv = (string) ($convocatoriaActiva->codigo_convocatoria ?? 'CONV2027');
            $nombreConv = (string) ($convocatoriaActiva->nombre ?? 'Reto Iguana ITNN');
            $curpValidador = strtoupper(trim((string) ($user->curp ?? '')));

            try {
                if ($convocatoriaActiva !== null) {
                    $participacion = DB::table('vw_convocatoria_planteles_participantes')
                        ->where('codigo_convocatoria', $codigoConv)
                        ->where('clave_plantel', $clavePlantel)
                        ->first();
                    if ($participacion === null) {
                        DB::select('CALL sp_inscribir_plantel_convocatoria(?, ?, ?, ?, ?)', [
                            $clavePlantel,
                            $codigoConv,
                            $curpDirectorFinal,
                            'Activado al completar expediente y designar Director(a)',
                            'CONF',
                        ]);
                    }
                    DB::select('CALL sp_actualizar_director_responsable_participacion(?, ?, ?)', [
                        $codigoConv,
                        $clavePlantel,
                        $curpDirectorFinal,
                    ]);
                    DB::select('CALL sp_validar_participacion_plantel(?, ?, ?)', [
                        $codigoConv,
                        $clavePlantel,
                        $curpValidador !== '' ? $curpValidador : null,
                    ]);
                    $estadoValidacionFinal = 'ACTIVO';
                }

                DB::select('CALL sp_conmutar_participacion_plantel(?, ?)', [$clavePlantel, 1]);

                $correoCuentaDirector = $correoDirectorFinal ?: $correoContactoFinal;
                $cuentaPrev = DB::table('vw_cuentas_acceso_director')->where('curp', $curpDirectorFinal)->first();
                $cuentaNueva = $cuentaPrev === null || ! ((bool) ($cuentaPrev->cuenta_confirmada ?? false));
                $tokenActivacion = Str::random(64);
                $fechaExp = now()->addHours(48)->toDateTimeString();

                DB::select('CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)', [
                    $curpDirectorFinal,
                    $correoCuentaDirector,
                    Hash::make(Str::random(32)),
                    $tokenActivacion,
                    $fechaExp,
                ]);

                $enlaceActivacion = $cuentaNueva ? url('/activar-cuenta/' . $tokenActivacion) : null;
                $destinatarios = array_values(array_unique(array_filter([
                    strtolower(trim((string) $correoContactoFinal)),
                    strtolower(trim((string) $correoCuentaDirector)),
                ], static fn (string $c): bool => $c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL) !== false)));

                foreach ($destinatarios as $destCorreo) {
                    try {
                        Mail::to($destCorreo)->send(new ActivacionDirectorPlantelMailable(
                            nombreDirector: $nombreDirectorCompleto ?: (string) ($nombreDirectorManualFinal ?? 'Director(a) de Plantel'),
                            curp: $curpDirectorFinal,
                            correo: $correoCuentaDirector,
                            nombrePlantel: $nombreFinal !== '' ? $nombreFinal : $clavePlantel,
                            clavePlantel: $clavePlantel,
                            codigoConvocatoria: $codigoConv,
                            nombreConvocatoria: $nombreConv,
                            enlaceActivacion: $enlaceActivacion,
                            cuentaNueva: $cuentaNueva,
                        ));
                        $correosNotificados[] = $destCorreo;
                    } catch (Throwable $mailErr) {
                        Log::warning("Demora al enviar notificación de activación a {$destCorreo} para plantel {$clavePlantel}: " . $mailErr->getMessage());
                    }
                }

                $notificacionEnviada = count($correosNotificados) > 0;
                $avisoNotificacion = $notificacionEnviada
                    ? 'Plantel activado (ACTIVO). Notificación/invitación enviada a: ' . implode(', ', $correosNotificados) . '.'
                    : 'Plantel activado (ACTIVO), pero el servicio de correo reportó demora al despachar la notificación.';
            } catch (Throwable $actErr) {
                Log::warning("Aviso al activar/notificar plantel {$clavePlantel}: " . $actErr->getMessage());
            }
        }

        // SPEC-019: Invalidar cachés dependientes de planteles, convocatorias y analítica para propagación inmediata
        try {
            $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            app(\App\Services\ConvocatoriaPublicadaService::class)->invalidarCache();
        } catch (\Throwable) {
            // Sin caché activa
        }

        $plantelActualizado = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', $clavePlantel)
            ->first();
        Log::info("Plantel {$clavePlantel} actualizado con éxito mediante sp_actualizar_plantel_ems.");

        $mensajeFinal = "La información del plantel {$plantelActualizado->nombre} ha sido guardada exitosamente.";
        if ($avisoNotificacion !== null) {
            $mensajeFinal .= ' ' . $avisoNotificacion;
        }

        return response()->json([
            'success' => true,
            'codigo_resultado' => 200,
            'mensaje_resultado' => $mensajeFinal,
            'message' => $mensajeFinal,
            'estado_validacion' => $estadoValidacionFinal,
            'notificacion_enviada' => $notificacionEnviada,
            'correos_notificados' => $correosNotificados,
            'aviso_notificacion' => $avisoNotificacion,
            'plantel' => $plantelActualizado,
            'configuracion' => $plantelActualizado,
        ]);
    }
}
