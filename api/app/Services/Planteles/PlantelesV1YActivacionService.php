<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Mail\ActivacionDirectorPlantelMailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Servicio de dominio para activación Double Opt-In y API V1 de Planteles EMS (PLA-147).
 * Extraído de PlantelesEmsController respetando arquitectura SP-Only y validación segura de archivos.
 */
final class PlantelesV1YActivacionService
{
    public function __construct(
        private readonly DirectorPlantelService $directorService,
        private readonly InscripcionPlantelConvocatoriaService $inscripcionService
    ) {}

    public function validarParticipante(object $user, object $convocatoria, string $clavePlantel): JsonResponse
    {
        $curpUsuario = strtoupper(trim((string) ($user->curp ?? '')));
        if ($curpUsuario === '') {
            return response()->json(['success' => false, 'message' => 'La cuenta actual no tiene CURP registrada.'], 422);
        }

        $clavePlantel = trim($clavePlantel);
        $plantel = DB::table('vw_planteles_detalle_completo')->where('clave_plantel', $clavePlantel)->first()
            ?? DB::table('vw_planteles_busqueda_completa')->where('clave_plantel', $clavePlantel)->first();

        if ($plantel === null) {
            return response()->json(['success' => false, 'message' => "El plantel {$clavePlantel} no existe en el catálogo institucional."], 404);
        }

        $nombrePlantel = (string) ($plantel->nombre_plantel ?? ($plantel->nombre ?? $clavePlantel));
        $directorVigente = $this->directorService->directorVigente($clavePlantel);
        $curpDirector = $directorVigente ? (string) $directorVigente->curp : ($plantel->curp_director_actual ?? null);
        $nombreDirector = $directorVigente
            ? trim("{$directorVigente->nombre} {$directorVigente->primer_apellido} " . ($directorVigente->segundo_apellido ?? ''))
            : ($plantel->nombre_director ?? ($plantel->nombre_director_manual ?? null));
        $correoPlantel = trim((string) (
            $plantel->correo_contacto
            ?: ($directorVigente?->correo_institucional
            ?: ($directorVigente?->correo_electronico
            ?: ($plantel->director_correo
            ?: ($plantel->correo ?? ''))))
        ));

        $tieneDirector = (! empty($curpDirector) && strlen($curpDirector) === 18 && ! empty($nombreDirector));
        $tieneCorreo = (! empty($correoPlantel) && filter_var($correoPlantel, FILTER_VALIDATE_EMAIL) !== false);

        if (! $tieneDirector || ! $tieneCorreo) {
            $missingFields = [];
            if (! $tieneCorreo) {
                $missingFields[] = 'email';
            }
            if (! $tieneDirector) {
                $missingFields[] = 'director';
            }

            if (! $tieneCorreo && ! $tieneDirector) {
                $mensaje = 'El plantel debe contar con un Director asignado y un correo electrónico registrado para proceder con la activación.';
            } elseif (! $tieneCorreo) {
                $mensaje = 'No se puede iniciar el proceso de activación: el plantel no tiene un correo electrónico registrado.';
            } else {
                $mensaje = 'No se puede iniciar el proceso de activación: el plantel no tiene un Director asignado.';
            }

            return response()->json([
                'success'               => false,
                'code'                  => 'MISSING_REQUIREMENTS',
                'missing_fields'        => $missingFields,
                'message'               => $mensaje,
                'criterios_incompletos' => true,
                'falta_director'        => ! $tieneDirector,
                'falta_correo'          => ! $tieneCorreo,
                'clave_plantel'         => $clavePlantel,
                'nombre_plantel'        => $nombrePlantel,
            ], 400);
        }

        $participacionExistente = DB::table('vw_convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', (string) $convocatoria->codigo_convocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->first();

        if ($participacionExistente === null) {
            DB::select('CALL sp_inscribir_plantel_convocatoria(?, ?, ?, ?, ?)', [
                $clavePlantel,
                (string) $convocatoria->codigo_convocatoria,
                $curpDirector,
                'Inscripción e inicio de activación Double Opt-In',
                'PROP',
            ]);
        }

        try {
            $this->inscripcionService->validar(
                (string) $convocatoria->codigo_convocatoria,
                $clavePlantel,
                $curpUsuario
            );
        } catch (Throwable $e) {
            Log::info("Aviso al validar participación: {$e->getMessage()}");
        }

        $correoEnviado = false;
        $correoDestino = $correoPlantel;
        $enlaceActivacion = null;
        $avisoActivacion = null;

        try {
            if (! $directorVigente) {
                $this->directorService->designar($clavePlantel, $curpDirector, [
                    'nombre'             => $nombreDirector,
                    'primer_apellido'    => 'EMS',
                    'segundo_apellido'   => null,
                    'correo'             => $correoPlantel,
                    'telefono'           => $plantel->telefono_contacto ?? null,
                    'oficio_designacion' => 'VAL_' . $convocatoria->codigo_convocatoria,
                ]);
            }

            $cuentaExistente = DB::table('vw_cuentas_acceso_director')->where('curp', $curpDirector)->first()
                ?? DB::table('vw_cuentas_acceso_director')->where('correo_acceso', $correoPlantel)->first();

            $tokenActivacion = Str::random(64);
            $fechaExpiracion = now()->addHours(48);
            $cuentaNueva = $cuentaExistente ? ! ((bool) $cuentaExistente->cuenta_confirmada) : true;

            DB::select('CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)', [
                $curpDirector,
                $correoPlantel,
                Hash::make(Str::random(32)),
                $tokenActivacion,
                $fechaExpiracion->toDateTimeString(),
            ]);

            DB::select('CALL sp_activar_plantel_ems(?, @cod, @msg)', [$clavePlantel]);
            DB::select('CALL sp_iniciar_activacion_plantel(?, ?, ?, ?, ?)', [
                (string) $convocatoria->codigo_convocatoria,
                $clavePlantel,
                $curpDirector,
                $tokenActivacion,
                $fechaExpiracion->toDateTimeString(),
            ]);
            DB::select('CALL sp_conmutar_participacion_plantel(?, ?)', [$clavePlantel, 1]);

            $enlaceActivacion = url('/activar-plantel/' . $tokenActivacion);
            $correoDirectorPersona = trim((string) (
                $directorVigente?->correo_institucional
                ?: ($directorVigente?->correo_electronico
                ?: ($plantel->director_correo ?? ''))
            ));
            $destinatariosCorreo = array_values(array_unique(array_filter([
                strtolower($correoPlantel),
                strtolower($correoDirectorPersona),
            ], static fn (string $c): bool => $c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL) !== false)));

            foreach ($destinatariosCorreo as $destCorreo) {
                Mail::to($destCorreo)->send(new ActivacionDirectorPlantelMailable(
                    nombreDirector: $nombreDirector,
                    curp: $curpDirector,
                    correo: $correoDirectorPersona !== '' ? $correoDirectorPersona : $correoPlantel,
                    nombrePlantel: $nombrePlantel,
                    clavePlantel: $clavePlantel,
                    codigoConvocatoria: (string) $convocatoria->codigo_convocatoria,
                    nombreConvocatoria: (string) $convocatoria->nombre,
                    enlaceActivacion: $enlaceActivacion,
                    cuentaNueva: $cuentaNueva,
                ));
            }

            $correoEnviado = count($destinatariosCorreo) > 0;
            $avisoActivacion = 'Enlace de activación enviado exitosamente a: ' . implode(', ', $destinatariosCorreo) . '. Vigencia: 48 horas.';
        } catch (Throwable $e) {
            Log::error("Error en despacho de activación para plantel {$clavePlantel}: " . $e->getMessage());
            $avisoActivacion = 'El plantel fue validado, pero se presentó una demora en el envío del correo institucional. Puedes reintentar o compartir el enlace de respaldo.';
        }

        return response()->json([
            'success'              => true,
            'code'                 => 'ACTIVATION_EMAIL_SENT',
            'codigo_resultado'     => 200,
            'mensaje_resultado'    => 'Enlace de activación enviado correctamente al Director del plantel.',
            'message'              => 'Enlace de activación enviado exitosamente al correo institucional del Director.',
            'nuevo_estado'         => 'PENDIENTE_ACTIVACION',
            'estado_participacion' => 'CONF',
            'clave_plantel'        => $clavePlantel,
            'nombre_plantel'       => $nombrePlantel,
            'director'             => $nombreDirector,
            'correo_enviado'       => $correoEnviado,
            'correo_destino'       => $correoDestino,
            'enlace_activacion'    => $enlaceActivacion,
            'aviso_activacion'     => $avisoActivacion,
        ], 200);
    }

    public function confirmarActivacionPlantel(string $token): Response|RedirectResponse|View
    {
        $token = trim($token);
        if ($token === '') {
            return response()->view('errors.activacion_invalida', [
                'titulo'     => 'Enlace de activación inválido',
                'mensaje'    => 'El enlace de activación utilizado no es válido o está vacío.',
                'esExpirado' => false,
            ], 404);
        }

        $resultado = DB::select('CALL sp_confirmar_activacion_plantel(?)', [$token]);
        $fila = $resultado[0] ?? null;

        if (! $fila || $fila->estado === 'TOKEN_INVALIDO') {
            return response()->view('errors.activacion_invalida', [
                'titulo'     => 'Enlace de activación inválido',
                'mensaje'    => 'El enlace de activación utilizado no es válido o ya fue procesado con anterioridad.',
                'esExpirado' => false,
            ], 404);
        }

        if ($fila->estado === 'EXPIRADO') {
            return response()->view('errors.activacion_invalida', [
                'titulo'        => 'Enlace de activación expirado',
                'mensaje'       => 'El enlace de activación superó el límite reglamentario de 48 horas sin confirmación. Solicite al Departamento de Vinculación la regeneración y reenvío de un nuevo enlace.',
                'esExpirado'    => true,
                'clavePlantel'  => $fila->clave_plantel,
                'nombrePlantel' => $fila->nombre_plantel,
            ], 410);
        }

        $cuentaConfirmada = (bool) ($fila->cuenta_confirmada ?? false);
        if (! $cuentaConfirmada) {
            return redirect('/activar-cuenta/' . urlencode($token))
                ->with('success', '¡Plantel validado y activado exitosamente! Ahora establezca su contraseña segura y active la autenticación de dos factores (MFA).');
        }

        return redirect('/login')
            ->with('success', "¡El plantel {$fila->nombre_plantel} y su Director han sido activados correctamente en la plataforma! Ya puede iniciar sesión.");
    }

    public function confirmarActivacionPlantelApi(Request $request): JsonResponse
    {
        $token = trim((string) $request->input('token', $request->query('token', '')));
        if ($token === '') {
            return response()->json([
                'success' => false,
                'code'    => 'TOKEN_REQUIRED',
                'message' => 'Debe proporcionar el token de activación.',
            ], 400);
        }

        $resultado = DB::select('CALL sp_confirmar_activacion_plantel(?)', [$token]);
        $fila = $resultado[0] ?? null;

        if (! $fila || $fila->estado === 'TOKEN_INVALIDO') {
            return response()->json([
                'success' => false,
                'code'    => 'INVALID_TOKEN',
                'message' => 'El token de activación no es válido o no existe.',
            ], 404);
        }

        if ($fila->estado === 'EXPIRADO') {
            return response()->json([
                'success'       => false,
                'code'          => 'ACTIVATION_EXPIRED',
                'message'       => 'El enlace superó el tiempo límite de 48 horas sin confirmación.',
                'nuevo_estado'  => 'EXPIRADO',
                'clave_plantel' => $fila->clave_plantel,
            ], 410);
        }

        return response()->json([
            'success'           => true,
            'code'              => 'PLANTEL_ACTIVATED',
            'message'           => 'El plantel y su Director han sido activados correctamente en la plataforma.',
            'nuevo_estado'      => 'ACTIVO',
            'clave_plantel'     => $fila->clave_plantel,
            'nombre_plantel'    => $fila->nombre_plantel,
            'curp_director'     => $fila->curp,
            'cuenta_confirmada' => (bool) $fila->cuenta_confirmada,
        ], 200);
    }

    public function activarPlantelV1(Request $request): JsonResponse
    {
        $clavePlantel = trim((string) ($request->input('clave_plantel', $request->input('p_cct', $request->input('p_plantel_id', '')))));
        if ($clavePlantel === '') {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => 400,
                'mensaje_resultado' => 'Debe proporcionar la clave CCT del plantel a activar.',
            ], 400);
        }

        $resultados = DB::select('CALL sp_activar_plantel_ems(?, @cod, @msg)', [$clavePlantel]);
        $resultado = $resultados[0] ?? null;
        $codigoResultado = (int) ($resultado->codigo_resultado ?? 500);
        $mensajeResultado = (string) ($resultado->mensaje_resultado ?? 'Error interno al procesar la activación.');

        if ($codigoResultado !== 200) {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => $codigoResultado,
                'mensaje_resultado' => $mensajeResultado,
                'message'           => $mensajeResultado,
                'code'              => $codigoResultado === 400 ? 'MISSING_REQUIREMENTS' : 'ACTIVATION_ERROR',
                'clave_plantel'     => $clavePlantel,
            ], $codigoResultado);
        }

        $correoDestino = $resultado->correo_contacto ?? null;
        $curpDirector = $resultado->curp_director ?? null;
        $nombreDirector = $resultado->nombre_director ?? 'Director del Plantel';
        $codigoConvocatoria = $resultado->codigo_convocatoria ?? 'CONV2027';
        $tokenActivacion = Str::random(64);
        $fechaExpiracion = now()->addHours(48);

        if ($curpDirector && $correoDestino) {
            try {
                DB::select('CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)', [
                    $curpDirector,
                    $correoDestino,
                    Hash::make(Str::random(32)),
                    $tokenActivacion,
                    $fechaExpiracion->toDateTimeString(),
                ]);
                DB::select('CALL sp_iniciar_activacion_plantel(?, ?, ?, ?, ?)', [
                    $codigoConvocatoria,
                    $clavePlantel,
                    $curpDirector,
                    $tokenActivacion,
                    $fechaExpiracion->toDateTimeString(),
                ]);

                $enlaceActivacion = url('/activar-plantel/' . $tokenActivacion);
                Mail::to($correoDestino)->send(new ActivacionDirectorPlantelMailable(
                    nombreDirector: $nombreDirector,
                    curp: $curpDirector,
                    correo: $correoDestino,
                    nombrePlantel: $clavePlantel,
                    clavePlantel: $clavePlantel,
                    codigoConvocatoria: $codigoConvocatoria,
                    nombreConvocatoria: 'Reto Iguana Convocatoria Oficial',
                    enlaceActivacion: $enlaceActivacion,
                    cuentaNueva: true,
                ));
            } catch (Throwable $e) {
                Log::error("Aviso al despachar correo de activación para {$clavePlantel}: " . $e->getMessage());
            }
        }

        return response()->json([
            'success'           => true,
            'codigo_resultado'  => 200,
            'mensaje_resultado' => $mensajeResultado,
            'message'           => $mensajeResultado,
            'nuevo_estado'      => 'PENDIENTE_ACTIVACION',
            'clave_plantel'     => $clavePlantel,
            'correo_destino'    => $correoDestino,
        ], 200);
    }

    public function actualizarPlantelV1(Request $request): JsonResponse
    {
        $clavePlantel = trim((string) ($request->input('clave_plantel', $request->input('p_cct', $request->input('p_plantel_id', '')))));
        if ($clavePlantel === '') {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => 400,
                'mensaje_resultado' => 'Debe proporcionar la clave CCT del plantel.',
            ], 400);
        }

        $nombreOficial = $request->filled('nombre_oficial') ? trim((string) $request->input('nombre_oficial')) : ($request->filled('nombre') ? trim((string) $request->input('nombre')) : null);
        $nombreCorto = $request->filled('nombre_corto') ? trim((string) $request->input('nombre_corto')) : null;
        $codigoSubsistema = $request->filled('codigo_subsistema') ? trim((string) $request->input('codigo_subsistema')) : null;
        $tipoSostenimiento = $request->filled('tipo_sostenimiento') ? strtoupper(trim((string) $request->input('tipo_sostenimiento'))) : null;
        $idAsentamiento = $request->filled('id_asentamiento') ? trim((string) $request->input('id_asentamiento')) : ($request->filled('p_id_asentamiento') ? trim((string) $request->input('p_id_asentamiento')) : null);
        $codigoPostal = $request->filled('codigo_postal') ? trim((string) $request->input('codigo_postal')) : ($request->filled('p_codigo_postal') ? trim((string) $request->input('p_codigo_postal')) : null);
        $calleYNumero = $request->filled('calle_y_numero') ? trim((string) $request->input('calle_y_numero')) : null;
        $telefono = $request->filled('telefono') ? trim((string) $request->input('telefono')) : ($request->filled('telefono_contacto') ? trim((string) $request->input('telefono_contacto')) : null);
        $correo = $request->filled('correo') ? trim((string) $request->input('correo')) : ($request->filled('correo_contacto') ? trim((string) $request->input('correo_contacto')) : null);

        if ($request->exists('correo') || $request->exists('correo_contacto')) {
            if ($correo === null || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                return response()->json([
                    'success'           => false,
                    'codigo_resultado'  => 422,
                    'mensaje_resultado' => 'Debe proporcionar un correo electrónico institucional válido.',
                ], 422);
            }
        }

        $sitioWeb = $request->filled('sitio_web') ? trim((string) $request->input('sitio_web')) : null;
        $curpDirector = $request->filled('curp_director') ? strtoupper(trim((string) $request->input('curp_director'))) : ($request->filled('curp_director_actual') ? strtoupper(trim((string) $request->input('curp_director_actual'))) : null);
        $nombreDirectorManual = $request->filled('nombre_director_manual') ? trim((string) $request->input('nombre_director_manual')) : null;

        $resultados = DB::select('CALL sp_actualizar_plantel_ems(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @cod, @msg)', [
            $clavePlantel,
            $nombreOficial,
            $nombreCorto,
            $codigoSubsistema,
            $tipoSostenimiento,
            $idAsentamiento,
            $codigoPostal,
            $calleYNumero,
            $telefono,
            $correo,
            $sitioWeb,
            $curpDirector,
            $nombreDirectorManual,
        ]);

        $resultado = $resultados[0] ?? null;
        $codigoResultado = (int) ($resultado->codigo_resultado ?? 500);
        $mensajeResultado = (string) ($resultado->mensaje_resultado ?? 'Error interno al actualizar el plantel.');

        if ($codigoResultado !== 200) {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => $codigoResultado,
                'mensaje_resultado' => $mensajeResultado,
                'message'           => $mensajeResultado,
            ], $codigoResultado);
        }

        if ($request->hasFile('logo_plantel')) {
            $request->validate([
                'logo_plantel' => ['file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            ]);
            $archivo = $request->file('logo_plantel');
            $directorioDestino = public_path('images/planteles');
            if (! File::isDirectory($directorioDestino)) {
                File::makeDirectory($directorioDestino, 0755, true);
            }
            $ext = strtolower((string) $archivo->getClientOriginalExtension());
            $extSegura = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) ? $ext : 'png';
            $nombreArchivo = 'logo_' . strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $clavePlantel)) . '_' . time() . '.' . $extSegura;
            $archivo->move($directorioDestino, $nombreArchivo);
            $rutaLogotipoFinal = 'images/planteles/' . $nombreArchivo;
            DB::select('CALL sp_actualizar_logotipo_plantel(?, ?)', [$clavePlantel, $rutaLogotipoFinal]);
        }

        return response()->json([
            'success'           => true,
            'codigo_resultado'  => 200,
            'mensaje_resultado' => $mensajeResultado,
            'message'           => $mensajeResultado,
            'clave_plantel'     => $clavePlantel,
        ], 200);
    }
}
