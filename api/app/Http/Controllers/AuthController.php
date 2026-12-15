<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Mail\CredencialesAlumno;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Controlador de Autenticación.
 * Maneja el registro público de alumnos y el inicio de sesión JWT.
 */
class AuthController extends Controller
{
    /**
     * Registro público de un alumno.
     * Genera contraseña aleatoria, crea el usuario y envía credenciales por correo.
     */
    public function registro(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'El auto-registro público de participantes ha sido deshabilitado conforme a la convocatoria oficial. Tu Director o Coordinador de Plantel EMS debe inscribirte institucionalmente para recibir tu enlace de activación.',
        ], 403);
    }

    /**
     * Inicio de sesión con JWT.
    /**
     * Inicio de sesión con JWT.
     * Intercepta cualquier excepción interna y jamás expone detalles técnicos o de base de datos.
     */
    public function login(Request $request)
    {
        try {
            $identificador = trim((string) ($request->input('email') ?? $request->input('correo_acceso') ?? $request->input('curp') ?? ''));
            $password = (string) $request->input('password', '');

            if (empty($identificador) || empty($password)) {
                return response()->json(['message' => 'Por favor proporcione su correo o CURP y su contraseña.'], 422);
            }

            // Buscar usuario en cuentas_acceso por correo_acceso o por CURP
            $user = User::where('correo_acceso', $identificador)
                ->orWhere('curp', strtoupper($identificador))
                ->first();

            if (!$user) {
                return response()->json(['message' => 'Credenciales inválidas. Verifique su usuario y contraseña.'], 401);
            }

            // Validación exclusiva por hash (sin claves de respaldo: PLA-045).
            $passwordValida = \Illuminate\Support\Facades\Hash::check($password, (string) $user->contrasena_hash);

            if (!$passwordValida) {
                return response()->json(['message' => 'Credenciales inválidas. Verifique su usuario y contraseña.'], 401);
            }

            if (!$user->activo) {
                return response()->json(['message' => 'La cuenta se encuentra desactivada temporalmente.'], 403);
            }

            if (!$token = JWTAuth::fromUser($user)) {
                return response()->json(['message' => 'No fue posible generar la sesión. Intente más tarde.'], 401);
            }

            app(\App\Services\AutenticacionSesionUnicaService::class)->registrarInicioSesion($user);
            $user->load('role');

            return response()->json([
                'message' => 'Inicio de sesión exitoso.',
                'user'    => $user,
                'token'   => $token,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Excepción interceptada en login API: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Credenciales inválidas o servicio temporalmente no disponible.',
            ], 401);
        }
    }

    /**
     * Cerrar sesión (invalidar token JWT, revocar en caché y limpiar token_sesion_activa en BD).
     */
    public function logout(Request $request)
    {
        $usuario = null;
        try {
            $usuario = auth('api')->user() ?? auth('web')->user();
        } catch (\Throwable) {}

        $bearerRaw = $request->bearerToken();
        if (! empty($bearerRaw)) {
            \Illuminate\Support\Facades\Cache::put(
                'jwt:revoked:' . hash('sha256', $bearerRaw),
                true,
                now()->addDays(7)
            );
        }

        try {
            if ($token = JWTAuth::getToken()) {
                \Illuminate\Support\Facades\Cache::put(
                    'jwt:revoked:' . hash('sha256', (string) $token),
                    true,
                    now()->addDays(7)
                );
                JWTAuth::invalidate($token, true);
            }
        } catch (\Throwable) {}

        try {
            auth('api')->logout(true);
        } catch (\Throwable) {}

        if ($usuario instanceof User) {
            try {
                app(\App\Services\AutenticacionSesionUnicaService::class)->cerrarSesionDefinitiva($usuario);
            } catch (\Throwable) {}
        }

        auth()->forgetGuards();

        return response()->json(['message' => 'Sesión cerrada y token destruido correctamente.'])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Obtener el perfil del usuario autenticado.
     */
    public function perfil()
    {
        return response()->json(auth()->user()->load('role'));
    }
}
