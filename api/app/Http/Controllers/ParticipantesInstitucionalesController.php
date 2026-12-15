<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use App\Services\AsignadorExamenService;
use App\Services\RegistroParticipanteService;
use App\Services\SandboxGuardService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * PLA-117: Inscripción institucional de participantes (individual y CSV masiva) desde el Plantel EMS
 * y disparo controlado del ensamble de examen con exclusión por plantel y aislamiento por subsistema.
 * Reemplaza por completo el auto pre-registro estudiantil público conforme a "Misión Instinto".
 */
class ParticipantesInstitucionalesController extends Controller
{
    public function __construct(
        protected RegistroParticipanteService $registroService,
        protected AsignadorExamenService $asignadorService
    ) {}

    /**
     * Registra e inscribe un participante (alumno) directamente desde su Plantel EMS o Administración ITNN.
     */
    public function registrarParticipantePlantel(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $rolesPlantel = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'];
        $rolesAdmin = ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD'];
        if (! $user->esSuperAdmin() && ! in_array($rol, array_merge($rolesPlantel, $rolesAdmin), true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo directores, coordinadores de plantel EMS o administración ITNN pueden inscribir participantes.',
            ], 403);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        if ($enSandbox && $guard->solicitaCambioContrasena($request)) {
            return $guard->respuestaBloqueoContrasena();
        }

        $claveSolicitada = strtoupper(trim((string) $request->input('clave_plantel', '')));
        if ($enSandbox) {
            if ($claveSolicitada !== '' && $claveSolicitada !== SandboxGuardService::PLANTEL_DEMO_PRINCIPAL) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes inscribir alumnos en el plantel Demo (' . SandboxGuardService::PLANTEL_DEMO_PRINCIPAL . ').');
            }
            $request->merge(['clave_plantel' => SandboxGuardService::PLANTEL_DEMO_PRINCIPAL]);
        } elseif (in_array($rol, $rolesPlantel, true)) {
            $plantelUsuario = strtoupper(trim((string) ($user->clave_plantel_asignada ?? '')));
            if ($plantelUsuario === '') {
                return response()->json(['success' => false, 'message' => 'Tu cuenta de plantel no tiene una CCT asignada vigente.'], 403);
            }
            if ($claveSolicitada !== '' && $claveSolicitada !== $plantelUsuario) {
                return response()->json(['success' => false, 'message' => 'ABAC: No puedes inscribir alumnos en un plantel distinto al tuyo.'], 403);
            }
            $request->merge(['clave_plantel' => $plantelUsuario]);
        }

        $validator = Validator::make($request->all(), [
            'curp'                => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/i'],
            'nombre'              => ['required', 'string', 'min:2', 'max:100'],
            'primer_apellido'     => ['required', 'string', 'min:2', 'max:100'],
            'segundo_apellido'    => ['nullable', 'string', 'max:100'],
            'codigo_genero'       => ['nullable', 'string', 'in:M,F,H'],
            'fecha_nacimiento'    => ['nullable', 'date'],
            'codigo_postal'       => ['nullable', 'string', 'max:10'],
            'id_asentamiento'     => ['nullable', 'string', 'max:30'],
            'calle'               => ['nullable', 'string', 'max:150'],
            'numero_exterior'     => ['nullable', 'string', 'max:30'],
            'numero_interior'     => ['nullable', 'string', 'max:30'],
            'foto_base64'         => ['nullable', 'string', 'max:4500000'],
            'correo'              => ['required', 'email', 'max:150'],
            'telefono'            => ['nullable', 'string', 'max:20'],
            'numero_control'      => ['required', 'string', 'min:3', 'max:50'],
            'semestre'            => ['required', 'integer', 'min:1', 'max:6'],
            'clave_plantel'       => ['required', 'string', 'max:30', 'exists:planteles_medio_superior,clave_plantel'],
            'codigo_convocatoria' => ['nullable', 'string', 'max:20', 'exists:convocatorias,codigo_convocatoria'],
            'codigo_eje'          => ['nullable', 'string', 'max:20', 'exists:ejes_conocimiento,codigo_eje'],
        ], [
            'curp.regex'           => 'La CURP debe tener exactamente 18 caracteres con el formato oficial mexicano.',
            'clave_plantel.exists' => 'La clave de plantel EMS no existe en el padrón oficial.',
            'semestre.min'         => 'El semestre debe estar entre 1 y 6.',
            'semestre.max'         => 'El semestre debe estar entre 1 y 6.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Revisa los campos de inscripción del participante.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $convActiva = $data['codigo_convocatoria'] ?? (string) (DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria') ?? 'CONV2027');
        $curp = strtoupper(trim((string) $data['curp']));
        $clavePlantelFinal = strtoupper(trim((string) $data['clave_plantel']));

        if (! $enSandbox && (str_starts_with($curp, 'DEMO') || str_starts_with($curp, 'SBX') || str_starts_with($clavePlantelFinal, '18DEMO') || str_starts_with($clavePlantelFinal, 'DEMO'))) {
            return response()->json([
                'success' => false,
                'message' => 'Los datos y planteles Demo/Sandbox están excluidos del padrón oficial.',
            ], 422);
        }

        $folioParticipante = $this->registroService->generarFolioParticipante($convActiva, $curp);
        $folioInscripcion = $this->registroService->generarFolioInscripcionHex($clavePlantelFinal, $curp);
        if (DB::table('vw_inscripciones_aspirantes')->where('folio_inscripcion', $folioInscripcion)->exists()) {
            $folioInscripcion = substr($folioInscripcion, 0, 21) . strtoupper(bin2hex(random_bytes(2)));
        }
        $hashContrasena = Hash::make(Str::password(20));
        $tokenActivacion = Str::random(40);

        // Guardar fotografía procesada sin fondo si se envió en base64 PNG/JPG/WebP
        $rutaFotoGuardada = null;
        $fotoBase64 = trim((string) ($data['foto_base64'] ?? ''));
        if ($fotoBase64 !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/i', $fotoBase64, $m)) {
            $binario = base64_decode($m[2], true);
            if ($binario !== false && strlen($binario) <= 3 * 1024 * 1024) {
                $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                $dirAvatares = public_path('images/avatares/alumnos');
                if (! is_dir($dirAvatares)) {
                    @mkdir($dirAvatares, 0755, true);
                }
                $nombreArchivo = $curp . '_' . time() . '.' . $ext;
                if (@file_put_contents($dirAvatares . DIRECTORY_SEPARATOR . $nombreArchivo, $binario) !== false) {
                    $rutaFotoGuardada = 'images/avatares/alumnos/' . $nombreArchivo;
                }
            }
        }

        try {
            $res = DB::selectOne('CALL sp_inscribir_alumno_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $curp,
                trim((string) $data['nombre']),
                trim((string) $data['primer_apellido']),
                trim((string) ($data['segundo_apellido'] ?? '')),
                strtolower(trim((string) $data['correo'])),
                trim((string) ($data['telefono'] ?? '')),
                trim((string) $data['numero_control']),
                (int) $data['semestre'],
                $clavePlantelFinal,
                $convActiva,
                trim((string) ($data['codigo_eje'] ?? '')),
                $folioInscripcion,
                $folioParticipante,
                $hashContrasena,
                $tokenActivacion,
            ]);

            // Persistir identidad complementaria, domicilio y fotografía procesada vía SP-Only (PLA-140)
            $genero = ! empty($data['codigo_genero']) ? ($data['codigo_genero'] === 'H' ? 'M' : $data['codigo_genero']) : null;
            DB::statement('CALL sp_actualizar_domicilio_y_foto_participante(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $curp,
                $genero,
                ! empty($data['fecha_nacimiento']) ? $data['fecha_nacimiento'] : null,
                ! empty($data['codigo_postal']) ? trim((string) $data['codigo_postal']) : null,
                ! empty($data['id_asentamiento']) ? trim((string) $data['id_asentamiento']) : null,
                ! empty($data['calle']) ? trim((string) $data['calle']) : null,
                ! empty($data['numero_exterior']) ? trim((string) $data['numero_exterior']) : null,
                ! empty($data['numero_interior']) ? trim((string) $data['numero_interior']) : null,
                $rutaFotoGuardada,
            ]);

            $folioFinal = (string) ($res->folio_inscripcion ?? $folioInscripcion);
            if ($enSandbox) {
                $guard->registrarArtefacto('ALUMNO', $curp, $user->curp);
                $guard->registrarArtefacto('INSCRIPCION', $folioFinal, $user->curp);
            }

            return response()->json([
                'success'             => true,
                'sandbox_isolated'    => $enSandbox,
                'message'             => $enSandbox
                    ? 'Participante Demo registrado en el entorno Sandbox. La contraseña queda bloqueada en modo prueba.'
                    : 'Participante inscrito correctamente. Comparte el enlace de activación para iniciar su evaluación Misión Instinto.',
                'folio_inscripcion'   => $folioFinal,
                'folio_participante'  => $res->folio_participante_evento ?? $folioParticipante,
                'codigo_convocatoria' => $res->codigo_convocatoria ?? $convActiva,
                'url_activacion'      => $enSandbox ? null : url('/activar-cuenta/' . $tokenActivacion),
            ], 201);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'ParticipantesInstitucionalesController@registrarParticipantePlantel',
                'No fue posible registrar al participante en este momento.',
                422
            );
        }
    }

    /**
     * Carga masiva CSV de participantes desde un Plantel EMS autorizado.
     * Encabezados esperados: curp,nombre,primer_apellido,segundo_apellido,correo,telefono,numero_control,semestre,codigo_eje
     */
    public function importarParticipantesCsvPlantel(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $rolesPlantel = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'];
        $rolesAdmin = ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD'];
        if (! $user->esSuperAdmin() && ! in_array($rol, array_merge($rolesPlantel, $rolesAdmin), true)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para importar padrón CSV.'], 403);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        $clavePlantel = strtoupper(trim((string) $request->input('clave_plantel', '')));
        if ($enSandbox) {
            if ($clavePlantel !== '' && $clavePlantel !== SandboxGuardService::PLANTEL_DEMO_PRINCIPAL) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes importar participantes CSV hacia el plantel Demo.');
            }
            $clavePlantel = SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
        } elseif (in_array($rol, $rolesPlantel, true)) {
            $plantelUsuario = strtoupper(trim((string) ($user->clave_plantel_asignada ?? '')));
            if ($plantelUsuario === '' || ($clavePlantel !== '' && $clavePlantel !== $plantelUsuario)) {
                return response()->json(['success' => false, 'message' => 'ABAC: Solo puedes importar participantes hacia tu propio plantel.'], 403);
            }
            $clavePlantel = $plantelUsuario;
        }

        $validator = Validator::make($request->all(), [
            'archivo_csv'         => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'clave_plantel'       => ['nullable', 'string', 'max:30'],
            'codigo_convocatoria' => ['nullable', 'string', 'max:20', 'exists:convocatorias,codigo_convocatoria'],
        ]);

        if ($validator->fails() || $clavePlantel === '') {
            return response()->json([
                'success' => false,
                'message' => 'Debes seleccionar el archivo CSV y el plantel destino.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $convActiva = trim((string) ($request->input('codigo_convocatoria') ?: (DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria') ?? 'CONV2027')));
        $archivo = $request->file('archivo_csv');
        $contenido = @file_get_contents($archivo->getRealPath());
        if ($contenido === false || trim($contenido) === '') {
            return response()->json(['success' => false, 'message' => 'El archivo CSV está vacío.'], 422);
        }

        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido;
        $lineas = preg_split('/\r\n|\r|\n/', trim($contenido)) ?: [];
        if (count($lineas) < 2) {
            return response()->json(['success' => false, 'message' => 'El archivo CSV debe incluir fila de encabezados y al menos un participante.'], 422);
        }

        $headersRaw = str_getcsv(array_shift($lineas));
        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $headersRaw);
        $requeridos = ['curp', 'nombre', 'primer_apellido', 'correo', 'numero_control', 'semestre'];
        foreach ($requeridos as $reqCol) {
            if (! in_array($reqCol, $headers, true)) {
                return response()->json([
                    'success' => false,
                    'message' => "Falta la columna obligatoria '{$reqCol}' en los encabezados del CSV.",
                ], 422);
            }
        }

        $registrados = [];
        $errores = [];
        $filaNum = 1;

        foreach ($lineas as $linea) {
            $filaNum++;
            if (trim($linea) === '') {
                continue;
            }
            $valores = str_getcsv($linea);
            if (count($valores) !== count($headers)) {
                $errores[] = ['fila' => $filaNum, 'curp' => $valores[0] ?? 'N/D', 'error' => 'Número de columnas no coincide con el encabezado.'];
                continue;
            }
            $row = array_combine($headers, $valores);
            $curp = strtoupper(trim((string) ($row['curp'] ?? '')));

            $rowVal = Validator::make([
                'curp'            => $curp,
                'nombre'          => trim((string) ($row['nombre'] ?? '')),
                'primer_apellido' => trim((string) ($row['primer_apellido'] ?? '')),
                'correo'          => strtolower(trim((string) ($row['correo'] ?? ''))),
                'numero_control'  => trim((string) ($row['numero_control'] ?? '')),
                'semestre'        => (int) ($row['semestre'] ?? 0),
            ], [
                'curp'            => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/'],
                'nombre'          => ['required', 'string', 'max:100'],
                'primer_apellido' => ['required', 'string', 'max:100'],
                'correo'          => ['required', 'email', 'max:150'],
                'numero_control'  => ['required', 'string', 'max:50'],
                'semestre'        => ['required', 'integer', 'min:1', 'max:6'],
            ]);

            if ($rowVal->fails()) {
                $errores[] = ['fila' => $filaNum, 'curp' => $curp, 'error' => implode(' ', $rowVal->errors()->all())];
                continue;
            }

            try {
                $folioParticipante = $this->registroService->generarFolioParticipante($convActiva, $curp);
                $folioInscripcion = $this->registroService->generarFolioInscripcionHex($clavePlantel, $curp);
                if (DB::table('vw_inscripciones_aspirantes')->where('folio_inscripcion', $folioInscripcion)->exists()) {
                    $folioInscripcion = substr($folioInscripcion, 0, 21) . strtoupper(bin2hex(random_bytes(2)));
                }
                $tokenActivacion = Str::random(40);

                DB::selectOne('CALL sp_inscribir_alumno_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $curp,
                    trim((string) ($row['nombre'] ?? '')),
                    trim((string) ($row['primer_apellido'] ?? '')),
                    trim((string) ($row['segundo_apellido'] ?? '')),
                    strtolower(trim((string) ($row['correo'] ?? ''))),
                    trim((string) ($row['telefono'] ?? '')),
                    trim((string) ($row['numero_control'] ?? '')),
                    (int) ($row['semestre'] ?? 1),
                    $clavePlantel,
                    $convActiva,
                    trim((string) ($row['codigo_eje'] ?? '')),
                    $folioInscripcion,
                    $folioParticipante,
                    Hash::make(Str::password(20)),
                    $tokenActivacion,
                ]);

                if ($enSandbox) {
                    $guard->registrarArtefacto('ALUMNO', $curp, $user->curp);
                    $guard->registrarArtefacto('INSCRIPCION', $folioInscripcion, $user->curp);
                }

                $registrados[] = [
                    'fila'               => $filaNum,
                    'curp'               => $curp,
                    'folio_inscripcion'  => $folioInscripcion,
                    'folio_participante' => $folioParticipante,
                ];
            } catch (\Throwable $e) {
                $errores[] = [
                    'fila'  => $filaNum,
                    'curp'  => $curp,
                    'error' => \App\Support\ErrorSeguro::mensajeSeguro($e, 'No fue posible procesar el registro de esta fila.'),
                ];
            }
        }

        $status = (count($registrados) === 0 && count($errores) > 0) ? 422 : 200;

        return response()->json([
            'success'       => count($registrados) > 0,
            'message'       => count($registrados) . ' participantes inscritos; ' . count($errores) . ' filas con observaciones.',
            'registrados'   => $registrados,
            'errores'       => $errores,
            'total_exito'   => count($registrados),
            'total_errores' => count($errores),
        ], $status);
    }

    /**
     * Dispara el ensamble estricto del examen para una inscripción aplicando
     * exclusión de autoría por plantel y aislamiento absoluto por subsistema EMS.
     */
    public function ensamblarExamenParticipante(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'folio_inscripcion' => ['required', 'string', 'max:25'],
            'codigo_eje'        => ['nullable', 'string', 'max:20', 'exists:ejes_conocimiento,codigo_eje'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $folio = trim((string) $validator->validated()['folio_inscripcion']);
        $inscripcion = Inscripcion::with('ejesInscritos')->where('folio_inscripcion', $folio)->first();
        if (! $inscripcion) {
            return response()->json(['success' => false, 'message' => 'Inscripción no encontrada.'], 404);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $rolesPlantel = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'];
        if ($rol === 'ALUM' && strtoupper((string) $inscripcion->curp_alumno) !== strtoupper((string) $user->curp)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para generar examen de otro estudiante.'], 403);
        }
        if ($enSandbox && (! $guard->esInscripcionSandbox($folio) || ! $guard->esPersonaSandbox((string) $inscripcion->curp_alumno))) {
            return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes ensamblar exámenes para alumnos e inscripciones Demo.');
        }
        if (in_array($rol, $rolesPlantel, true) && strtoupper((string) $inscripcion->clave_plantel) !== strtoupper((string) ($user->clave_plantel_asignada ?? ''))) {
            return response()->json(['success' => false, 'message' => 'ABAC: La inscripción pertenece a otro plantel educativo.'], 403);
        }

        $codigoEje = trim((string) ($validator->validated()['codigo_eje'] ?? ''));
        if ($codigoEje === '') {
            $codigoEje = (string) ($inscripcion->ejesInscritos->first()?->codigo_eje
                ?? DB::table('vw_cat_asignaturas')->value('codigo_eje')
                ?? 'MAT');
        }

        try {
            $examen = $this->asignadorService->asignarExamenParaInscripcion($folio, $codigoEje);
            if ($enSandbox) {
                $guard->registrarArtefacto('EXAMEN', $examen->folio_examen, $inscripcion->curp_alumno);
            }

            return response()->json([
                'success'          => true,
                'sandbox_isolated' => $enSandbox,
                'message'          => 'Examen ensamblado con exclusión de plantel y segmentación por subsistema verificadas.',
                'folio_examen'     => $examen->folio_examen,
                'total_reactivos'  => $examen->examenesReactivos()->count(),
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'ParticipantesInstitucionalesController@ensamblarExamenParticipante',
                'No fue posible ensamblar el examen en este momento.',
                500
            );
        }
    }
}
