<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AutenticacionSesionUnicaService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

final class SandboxExamenApiV1Controller extends Controller
{
    private const ROLES_GOBERNANZA = ['SUPER_ADMIN', 'ADM', 'SUB_ACAD'];

    public function sandboxLogin(Request $request): JsonResponse
    {
        $identificador = trim((string) (
            $request->input('email')
            ?? $request->input('correo_acceso')
            ?? $request->input('curp')
            ?? ''
        ));
        $password = (string) $request->input('password', '');
        $deviceFingerprint = trim((string) $request->input('device_fingerprint', ''));

        if ($identificador === '' || $password === '') {
            return response()->json([
                'success' => false,
                'message' => 'Debe proporcionar correo o CURP y contraseña.',
            ], 422);
        }

        $cuenta = DB::table('vw_v1_cuentas_sandbox')
            ->where('correo_acceso', $identificador)
            ->orWhere('curp', strtoupper($identificador))
            ->first();

        if (! $cuenta || ! Hash::check($password, (string) $cuenta->contrasena_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        if (! (bool) $cuenta->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Cuenta desactivada.',
            ], 403);
        }

        $curp = (string) $cuenta->curp;

        // ING-03: Bloqueo HTTP 409 ante sesión concurrente en dispositivo distinto + bitácora inmutable
        if ($deviceFingerprint !== '') {
            $cacheKeyFp = "v1:session:fp:{$curp}";
            $fpActiva = Cache::get($cacheKeyFp);

            if (is_string($fpActiva) && $fpActiva !== '' && ! hash_equals($fpActiva, $deviceFingerprint)) {
                $folioEvento = 'INC409-' . strtoupper(Str::random(18));
                try {
                    DB::statement('CALL sp_rbac_registrar_auditoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                        $folioEvento,
                        $curp,
                        (string) ($cuenta->codigo_rol ?? 'ALUM'),
                        null,
                        'EXAMEN_V1',
                        'CONCURRENCIA_SESION_BLOQUEADA',
                        'POST /api/v1/auth/sandbox-login',
                        'DENEGADO',
                        'ING-03: Intento de sesión simultánea desde dispositivo distinto.',
                        (string) ($request->ip() ?? '0.0.0.0'),
                        substr((string) $request->userAgent(), 0, 250),
                    ]);
                } catch (\Throwable) {
                    // Mantener bloqueo 409 incluso si el registro secundario falla
                }

                return response()->json([
                    'success' => false,
                    'code' => 'ING-03',
                    'message' => 'Sesión concurrente detectada en otro dispositivo.',
                ], 409);
            }

            Cache::put($cacheKeyFp, $deviceFingerprint, now()->addHours(4));
        }

        $user = User::find($curp);
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no disponible.',
            ], 401);
        }

        $token = JWTAuth::fromUser($user);
        if (! is_string($token) || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'No fue posible emitir token de sesión.',
            ], 401);
        }

        app(AutenticacionSesionUnicaService::class)->registrarInicioSesion($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'curp' => $curp,
            'clave_plantel' => $cuenta->clave_plantel ?? null,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function iniciarExamen(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $esSandbox = $request->boolean('is_sandbox', true) ? 1 : 0;
        $limite = (int) $request->input('limite_reactivos', 10);

        try {
            $filas = DB::select('CALL sp_v1_iniciar_o_reanudar_examen(?, ?, ?)', [
                (string) $user->curp,
                $esSandbox,
                $limite > 0 ? min($limite, 30) : 10,
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => $this->extraerMensajeSp($e, 'No fue posible iniciar el examen.'),
            ], 422);
        }

        $examen = $filas[0] ?? null;
        if (! $examen) {
            return response()->json(['success' => false, 'message' => 'Examen no disponible.'], 404);
        }

        $folio = (string) $examen->folio_examen;
        $asignados = DB::table('vw_v1_examen_reactivos_asignados')
            ->where('folio_examen', $folio)
            ->orderBy('orden_presentacion')
            ->get();

        $claves = $asignados->pluck('clave_reactivo')->all();
        $opcionesPorReactivo = empty($claves)
            ? collect()
            : DB::table('vw_v1_opciones_respuesta')
                ->whereIn('clave_reactivo', $claves)
                ->orderBy('letra_opcion')
                ->get()
                ->groupBy('clave_reactivo');

        // PLT-04: DTO estrictamente sanitizado sin es_correcta, respuesta_esperada ni justificacion
        $reactivosDto = [];
        foreach ($asignados as $item) {
            $clave = (string) $item->clave_reactivo;
            $ops = [];
            foreach ($opcionesPorReactivo->get($clave, collect()) as $op) {
                $ops[] = [
                    'id' => (string) $op->letra_opcion,
                    'texto' => (string) $op->texto_opcion,
                ];
            }

            $reactivosDto[] = [
                'id' => $clave,
                'orden' => (int) $item->orden_presentacion,
                'planteamiento' => (string) $item->planteamiento,
                'nivel_dificultad' => (int) $item->nivel_dificultad,
                'requiere_evidencia' => (bool) $item->requiere_evidencia,
                'opciones' => $ops,
            ];
        }

        return response()->json([
            'success' => true,
            'intento_id' => $folio,
            'codigo_convocatoria' => (string) $examen->codigo_convocatoria,
            'codigo_estado' => (string) $examen->codigo_estado,
            'reactivos' => $reactivosDto,
        ], 200);
    }

    public function responderReactivo(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $validated = $request->validate([
            'intento_id' => ['required', 'string', 'max:30'],
            'reactivo_id' => ['required', 'string', 'max:25'],
            'opcion_id' => ['required', 'string', 'max:1'],
            'tiempo_respuesta_ms' => ['nullable', 'integer', 'min:0'],
        ]);

        $curp = (string) $user->curp;
        $folio = (string) $validated['intento_id'];
        $claveReactivo = (string) $validated['reactivo_id'];
        $letra = strtoupper((string) $validated['opcion_id']);
        $tiempoSeg = (int) floor(((int) ($validated['tiempo_respuesta_ms'] ?? 0)) / 1000);

        $examen = DB::table('vw_examenes_asignados')
            ->where('folio_examen', $folio)
            ->first();

        if (! $examen) {
            return response()->json(['success' => false, 'code' => 'USR-04', 'message' => 'Intento de examen inexistente.'], 404);
        }

        if ((string) $examen->curp_alumno !== $curp) {
            return response()->json(['success' => false, 'code' => 'USR-04', 'message' => 'El intento no pertenece al usuario autenticado.'], 403);
        }

        // USR-06: Bloqueo post-cierre inmutable (prioridad absoluta incluso sobre reintentos)
        if ($examen->fecha_finalizacion !== null || in_array((string) $examen->codigo_estado, ['ENTR', 'EVAL', 'EXPI'], true)) {
            return response()->json([
                'success' => false,
                'code' => 'USR-06',
                'message' => 'Examen cerrado o expirado; las respuestas son inmutables.',
            ], 409);
        }

        $idemKey = trim((string) $request->header('X-Idempotency-Key', ''));
        $cacheIdemKey = $idemKey !== '' ? "v1:idem:{$curp}:" . hash('sha256', $idemKey) : null;

        // USR-01: Idempotencia por X-Idempotency-Key
        if ($cacheIdemKey !== null && Cache::has($cacheIdemKey)) {
            $cached = Cache::get($cacheIdemKey);
            if (is_array($cached)) {
                return response()->json($cached['body'] ?? ['success' => true, 'idempotent_replay' => true], (int) ($cached['status'] ?? 200));
            }
        }

        // USR-03: Reloj 100% en servidor
        if ($examen->fecha_inicio !== null) {
            $limite = Carbon::parse((string) $examen->fecha_inicio)->addMinutes((int) $examen->duracion_minutos);
            if (now()->greaterThan($limite)) {
                return response()->json([
                    'success' => false,
                    'code' => 'USR-03',
                    'message' => 'El tiempo reglamentario del examen ha expirado en servidor.',
                ], 422);
            }
        }

        // USR-04: Validación estricta de pertenencia del reactivo al examen
        $asignado = DB::table('vw_v1_examen_reactivos_asignados')
            ->where('folio_examen', $folio)
            ->where('clave_reactivo', $claveReactivo)
            ->first();

        if (! $asignado) {
            return response()->json([
                'success' => false,
                'code' => 'USR-04',
                'message' => 'El reactivo no está asignado a este examen.',
            ], 403);
        }

        $opcion = DB::table('vw_v1_opciones_respuesta')
            ->where('clave_reactivo', $claveReactivo)
            ->where('letra_opcion', $letra)
            ->first();

        if (! $opcion) {
            return response()->json([
                'success' => false,
                'message' => 'Opción de respuesta inválida para este reactivo.',
            ], 422);
        }

        try {
            DB::statement('CALL sp_guardar_respuesta_examen(?, ?, ?, ?, ?)', [
                $folio,
                $claveReactivo,
                $letra,
                (int) $opcion->es_correcta,
                min($tiempoSeg, 32000),
            ]);
        } catch (QueryException $e) {
            $msg = $this->extraerMensajeSp($e, 'No fue posible registrar la respuesta.');
            $status = str_contains($msg, 'USR-06') ? 409 : 422;

            return response()->json(['success' => false, 'code' => 'USR-06', 'message' => $msg], $status);
        }

        $body = [
            'success' => true,
            'intento_id' => $folio,
            'reactivo_id' => $claveReactivo,
            'opcion_id' => $letra,
        ];

        if ($cacheIdemKey !== null) {
            Cache::put($cacheIdemKey, ['status' => 200, 'body' => $body], now()->addMinutes(15));
        }

        return response()->json($body, 200);
    }

    public function finalizarExamen(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $validated = $request->validate([
            'intento_id' => ['required', 'string', 'max:30'],
        ]);

        $folio = (string) $validated['intento_id'];
        $examen = DB::table('vw_examenes_asignados')
            ->where('folio_examen', $folio)
            ->first();

        if (! $examen) {
            return response()->json(['success' => false, 'message' => 'Examen no encontrado.'], 404);
        }

        if ((string) $examen->curp_alumno !== (string) $user->curp) {
            return response()->json(['success' => false, 'message' => 'No autorizado para finalizar este examen.'], 403);
        }

        $respuestas = DB::table('vw_v1_respuestas_alumnos')
            ->where('folio_examen', $folio)
            ->get();

        $totalReactivos = max((int) $examen->total_reactivos, 1);
        $correctas = $respuestas->where('es_correcta', 1)->count();
        $calificacion = round(($correctas / $totalReactivos) * 100, 2);

        try {
            DB::select('CALL sp_finalizar_examen(?, ?, ?)', [
                $folio,
                'EVAL',
                $calificacion,
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => $this->extraerMensajeSp($e, 'No fue posible finalizar el examen.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'intento_id' => $folio,
            'codigo_estado' => 'EVAL',
            'calificacion_obtenida' => $calificacion,
        ], 200);
    }

    public function subirEvidencia(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        if (! $request->hasFile('archivo') || ! $request->file('archivo')->isValid()) {
            return response()->json([
                'success' => false,
                'code' => 'USR-05',
                'message' => 'Debe proporcionar un archivo de imagen válido.',
            ], 422);
        }

        $archivo = $request->file('archivo');
        $rutaTmp = (string) $archivo->getRealPath();
        $contenido = (string) @file_get_contents($rutaTmp);

        // USR-05: Rechazo estricto de payloads PHP/HTML/Script y verificación finfo + getimagesize
        if (
            $contenido === ''
            || str_contains($contenido, '<?php')
            || str_contains($contenido, '<?=')
            || stripos($contenido, '<script') !== false
        ) {
            return response()->json([
                'success' => false,
                'code' => 'USR-05',
                'message' => 'Archivo rechazado por contenido malicioso o no permitido.',
            ], 422);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo ? (string) finfo_file($finfo, $rutaTmp) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
        $infoImagen = @getimagesize($rutaTmp);

        if (! in_array($mimeReal, $mimesPermitidos, true) || $infoImagen === false) {
            return response()->json([
                'success' => false,
                'code' => 'USR-05',
                'message' => 'Tipo MIME real no permitido; solo se aceptan imágenes JPEG, PNG o WEBP válidas.',
            ], 422);
        }

        $hashSha256 = hash('sha256', $contenido);
        $ext = match ($mimeReal) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $rutaRelativa = 'private/evidencias/' . date('Y/m') . '/' . $hashSha256 . '.' . $ext;
        Storage::disk('local')->put($rutaRelativa, $contenido);

        $folio = trim((string) $request->input('intento_id', ''));
        $claveReactivo = trim((string) $request->input('reactivo_id', ''));

        if ($folio !== '' && $claveReactivo !== '') {
            try {
                DB::statement('CALL sp_guardar_evidencia_respuesta_hash(?, ?, ?, ?)', [
                    $folio,
                    $claveReactivo,
                    $rutaRelativa,
                    $hashSha256,
                ]);
            } catch (QueryException $e) {
                return response()->json([
                    'success' => false,
                    'code' => 'USR-06',
                    'message' => $this->extraerMensajeSp($e, 'No fue posible asociar la evidencia.'),
                ], 409);
            }
        }

        return response()->json([
            'success' => true,
            'hash_sha256' => $hashSha256,
            'mime' => $mimeReal,
        ], 200);
    }

    public function consolidarRanking(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user || ! $this->tieneRolGobernanza($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: requiere rol SUPER_ADMIN, ADM o SUB_ACAD.'], 403);
        }

        $validated = $request->validate([
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
        ]);

        try {
            $snapshot = DB::select('CALL sp_consolidar_snapshot_ranking(?, ?)', [
                (string) $validated['codigo_convocatoria'],
                (string) $user->curp,
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => $this->extraerMensajeSp($e, 'No fue posible consolidar el snapshot de ranking.'),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'snapshot' => $snapshot[0] ?? null,
        ], 200);
    }

    public function ejecutarAuditoriaForense(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (! $user || ! $this->tieneRolGobernanza($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: requiere rol SUPER_ADMIN, ADM o SUB_ACAD.'], 403);
        }

        $validated = $request->validate([
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
        ]);

        try {
            $corrida = DB::select('CALL sp_ejecutar_auditoria_forense(?, ?)', [
                (string) $validated['codigo_convocatoria'],
                (string) $user->curp,
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => $this->extraerMensajeSp($e, 'No fue posible ejecutar la auditoría forense.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'corrida' => $corrida[0] ?? null,
        ], 200);
    }

    private function tieneRolGobernanza(object $user): bool
    {
        $rol = strtoupper((string) ($user->rol_activo ?: $user->codigo_rol ?? ''));

        return in_array($rol, self::ROLES_GOBERNANZA, true);
    }

    private function extraerMensajeSp(QueryException $e, string $fallback): string
    {
        $errorInfo = $e->errorInfo;
        if (is_array($errorInfo) && isset($errorInfo[2]) && is_string($errorInfo[2]) && $errorInfo[2] !== '') {
            return $errorInfo[2];
        }

        return $fallback;
    }
}
