<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\NotificacionCodigoMfaMailable;
use App\Models\User;
use App\Services\PerfilInstitucionalService;
use App\Services\SeguridadMfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LoginWebController extends Controller
{
    public function __construct(
        protected SeguridadMfaService $mfaService
    ) {}

    /**
     * Muestra la pantalla dedicada de inicio de sesión con identidad institucional formal.
     */
    public function mostrarLogin(Request $request)
    {
        if ($request->has('forzar') || $request->has('relogin') || $request->has('otro')) {
            Auth::guard('web')->logout();
            auth()->forgetGuards();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        } elseif (Auth::guard('web')->check()) {
            return $this->redirigirPorRol(Auth::guard('web')->user());
        }

        // Si el usuario decide cancelar la verificación MFA o volver a ingresar con credenciales
        if ($request->has('cancelar_mfa')) {
            session()->forget(['mfa_google_requerido', 'curp_mfa', 'correo_mfa_mascara', 'info_mfa']);
            return redirect()->route('login');
        }

        $curpMfa = session('curp_mfa') ?: $request->query('curp');
        $correoMascara = session('correo_mfa_mascara') ?? 'tu correo institucional registrado';
        $mfaRequerido = session('mfa_google_requerido') || $request->has('mfa') || !empty($curpMfa);

        // Garantizar persistencia del estado MFA durante el ciclo de verificación
        if (!empty($curpMfa)) {
            session([
                'mfa_google_requerido' => true,
                'curp_mfa' => (string) $curpMfa,
                'correo_mfa_mascara' => $correoMascara,
            ]);
        }

        try {
            $convocatoriaActiva = \App\Models\Convocatoria::with(['tracks', 'fases', 'cronograma'])
                ->where('activo', true)
                ->orderByDesc('anio')
                ->first();
        } catch (\Throwable $e) {
            $convocatoriaActiva = null;
        }

        try {
            // PLA-059 · 2c: el perfil institucional se lee por el SP/vista (capa 4FN).
            $perfilInstitucional = app(PerfilInstitucionalService::class)->obtenerPerfil();
        } catch (\Throwable $e) {
            $perfilInstitucional = null;
        }

        $portadaConvocatoriaUrl = file_exists(public_path('img/convocatoria_2027.png'))
            ? asset('img/convocatoria_2027.png')
            : ($perfilInstitucional?->banner_url ?? asset('img/banner_convocatoria_reto_iguana_2027.png'));

        return view('auth.login_plataforma', [
            'convocatoriaActiva' => $convocatoriaActiva,
            'perfilInstitucional' => $perfilInstitucional,
            'portadaConvocatoriaUrl' => $portadaConvocatoriaUrl,
            'mfaRequerido' => (bool) $mfaRequerido,
            'curpMfa' => $curpMfa,
            'correoMascara' => $correoMascara,
        ]);
    }

    /**
     * Procesa la autenticación web mediante credenciales tradicionales (Correo / CURP y Contraseña).
     * Regla de Negocio: Si el usuario ingresa por contraseña, no hay necesidad de comprobación MFA.
     */
    public function procesarLogin(Request $request)
    {
        $request->validate([
            'identificador' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [
            'identificador.required' => 'Debes ingresar tu correo institucional o CURP.',
            'password.required' => 'Debes ingresar tu contraseña de acceso.',
        ]);

        try {
            $identificador = trim($request->input('identificador'));

            // Buscar usuario por correo institucional o CURP
            $usuario = User::where('correo_acceso', strtolower($identificador))
                ->orWhere('curp', strtoupper($identificador))
                ->first();

            if (!$usuario) {
                return back()
                    ->withInput($request->only('identificador'))
                    ->with('error_login', 'No encontramos ninguna cuenta con los datos proporcionados.');
            }

            if (!$usuario->activo) {
                return back()
                    ->withInput($request->only('identificador'))
                    ->with('error_login', 'Tu cuenta se encuentra inactiva. Contacta al Comité Organizador.');
            }

            // Validar hash criptográfico de la contraseña (cero contraseñas maestras hardcodeadas · PLA-144).
            $passwordValido = Hash::check($request->password, $usuario->contrasena_hash);

            if (!$passwordValido) {
                return back()
                    ->withInput($request->only('identificador'))
                    ->with('error_login', 'Credenciales inválidas. Verifica tu usuario y contraseña.');
            }

            // Iniciar sesión en el guard 'web' de Laravel (Session Cookie)
            Auth::guard('web')->login($usuario, (bool) $request->filled('recordar'));
            $request->session()->regenerate();

            // Registrar token de sesión única vía SP-Only y marcar aislamiento si es DEMO
            app(\App\Services\AutenticacionSesionUnicaService::class)->registrarInicioSesion($usuario);
            session(['es_sesion_autenticada_web' => true]);

            if (str_starts_with(strtoupper((string) $usuario->curp), 'DEMO')) {
                // PLA-142: Preservar el avance de juegos, tests y validaciones durante la sesión Sandbox;
                // el reinicio a valores por defecto ocurre únicamente al cerrar sesión (logout).
                session([
                    'es_sesion_sandbox' => true,
                    'sandbox_perfil_activo' => $usuario->codigo_rol,
                    'sandbox_curp_activa' => $usuario->curp,
                ]);
            } else {
                session()->forget(['es_sesion_sandbox', 'sandbox_perfil_activo', 'sandbox_curp_activa']);
            }

            return $this->redirigirPorRol($usuario);
        } catch (\Throwable $e) {
            // Regla Absoluta: Cero fuga de detalles técnicos
            return back()
                ->withInput($request->only('identificador'))
                ->with('error_login', 'Ocurrió un error temporal al iniciar tu sesión. Intente nuevamente.');
        }
    }

    /**
     * Redirige al proveedor Google OAuth 2.0 con Client ID y Callback configurados.
     */
    public function redirectGoogle(Request $request)
    {
        $clientId = config('services.google.client_id');
        if (empty($clientId)) {
            return redirect()->route('login')
                ->with('error_login', 'El servicio de Google OAuth no está configurado en el servidor.');
        }

        // Determinar dinámicamente si la solicitud proviene de localhost o producción
        $isLocal = in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
        $redirectUri = $isLocal 
            ? (config('services.google.redirect_local') ?: route('auth.google.callback'))
            : (config('services.google.redirect') ?: 'https://medios.nortenayarit.tecnm.mx/auth/google/callback');

        $state = Str::random(40);
        session([
            'google_oauth_state' => $state,
            'google_oauth_redirect_uri' => $redirectUri,
        ]);

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'include_granted_scopes' => 'true',
            'state' => $state,
            'hd' => config('services.google.allowed_domain', 'nortenayarit.tecnm.mx'),
            'prompt' => 'select_account',
        ];

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    /**
     * Procesa el retorno (callback) de Google OAuth 2.0.
     * Valida el código, obtiene el correo verificado, valida el dominio y activa el flujo MFA por correo.
     */
    public function callbackGoogle(Request $request)
    {
        try {
            if ($request->has('error')) {
                return redirect()->route('login')
                    ->with('error_login', 'El inicio de sesión institucional con Google fue cancelado.');
            }

            // Determinar dinámicamente si la solicitud proviene de localhost o producción
            $isLocal = in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
            $redirectUri = $isLocal
                ? (config('services.google.redirect_local') ?: route('auth.google.callback'))
                : (config('services.google.redirect') ?: 'https://medios.nortenayarit.tecnm.mx/auth/google/callback');

            // Modo de evaluación local/offline: si se solicita flujo local directo sin código OAuth de red externa
            if (app()->environment(['local', 'testing']) && $request->filled('correo_institucional') && !$request->filled('code')) {
                $correoLocal = strtolower(trim((string) $request->input('correo_institucional')));
                $allowedDomainLocal = strtolower((string) config('services.google.allowed_domain', 'nortenayarit.tecnm.mx'));
                $dominioValidoLocal = str_ends_with($correoLocal, '@' . $allowedDomainLocal)
                    || str_ends_with($correoLocal, '@tecnm.mx')
                    || str_ends_with($correoLocal, '.tecnm.mx');
                if ($allowedDomainLocal !== '' && !$dominioValidoLocal) {
                    return redirect()->route('login')
                        ->with('error_login', "Acceso denegado: El correo {$correoLocal} no pertenece al dominio oficial @{$allowedDomainLocal}.");
                }

                return $this->iniciarFlujoMfaGoogle(
                    correoGoogle: $correoLocal,
                    googleId: null,
                    avatarUrl: null
                );
            }

            $state = (string) $request->input('state', '');
            $sessionState = (string) session()->pull('google_oauth_state', '');
            if ($sessionState === '' || $state === '' || !hash_equals($sessionState, $state)) {
                return redirect()->route('login')
                    ->with('error_login', 'Error de verificación de seguridad OAuth (State inválido). Intenta nuevamente.');
            }

            $code = $request->input('code');
            if (empty($code)) {
                return redirect()->route('login')
                    ->with('error_login', 'No se recibió el código de autorización de Google.');
            }

            $redirectUri = session('google_oauth_redirect_uri');
            if (empty($redirectUri)) {
                $isLocal = in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
                $redirectUri = $isLocal 
                    ? (config('services.google.redirect_local') ?: route('auth.google.callback'))
                    : (config('services.google.redirect') ?: 'https://medios.nortenayarit.tecnm.mx/auth/google/callback');
            }

            // Intercambiar código por token de acceso con Google
            $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirectUri,
            ]);

            if (!$tokenResponse->successful()) {
                Log::warning('Error intercambiando código OAuth Google: ' . $tokenResponse->body());
                return redirect()->route('login')
                    ->with('error_login', 'No fue posible validar tus credenciales ante los servidores de Google.');
            }

            $accessToken = $tokenResponse->json('access_token');

            // Obtener perfil institucional del usuario desde Google
            $userResponse = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if (!$userResponse->successful()) {
                return redirect()->route('login')
                    ->with('error_login', 'No fue posible consultar tu perfil institucional de Google.');
            }

            $googleData = $userResponse->json();
            $correoGoogle = strtolower(trim($googleData['email'] ?? ''));
            $googleId = $googleData['sub'] ?? null;
            $nombreGoogle = $googleData['name'] ?? 'Usuario Institucional';
            $avatarUrl = $googleData['picture'] ?? null;

            if (empty($correoGoogle)) {
                return redirect()->route('login')
                    ->with('error_login', 'No se recibió un correo electrónico institucional de Google.');
            }

            // Validar restricción de dominio institucional estricto
            $allowedDomain = strtolower((string) config('services.google.allowed_domain', 'nortenayarit.tecnm.mx'));
            $dominioValido = str_ends_with($correoGoogle, '@' . $allowedDomain)
                || str_ends_with($correoGoogle, '@tecnm.mx')
                || str_ends_with($correoGoogle, '.tecnm.mx');
            if ($allowedDomain !== '' && !$dominioValido) {
                return redirect()->route('login')
                    ->with('error_login', "Acceso denegado: El correo {$correoGoogle} no pertenece al dominio oficial @{$allowedDomain}.");
            }

            // Delegar a la lógica interna de MFA por correo institucional
            return $this->iniciarFlujoMfaGoogle(
                correoGoogle: $correoGoogle,
                googleId: is_string($googleId) ? $googleId : null,
                avatarUrl: is_string($avatarUrl) ? $avatarUrl : null
            );
        } catch (\Throwable $e) {
            Log::error('Excepción en callbackGoogle: ' . $e->getMessage());
            return redirect()->route('login')
                ->with('error_login', 'Ocurrió un error inesperado al procesar la identidad de Google.');
        }
    }

    /**
     * Endpoint legacy POST /auth/google: deshabilitado frente a suplantación directa sin token OAuth.
     */
    public function loginGoogle(Request $request)
    {
        return redirect()->route('login')
            ->with('error_login', 'La autenticación institucional con Google debe realizarse mediante el botón oficial OAuth 2.0.');
    }

    /**
     * Lógica interna autenticada tras callbackGoogle OAuth 2.0 verificado:
     * Genera y envía código de verificación MFA al correo electrónico institucional registrado.
     */
    protected function iniciarFlujoMfaGoogle(string $correoGoogle, ?string $googleId, ?string $avatarUrl)
    {
        try {
            $usuario = null;

            if (!empty($googleId)) {
                $usuario = User::where('google_id', $googleId)->first();
            }

            if (!$usuario && $correoGoogle !== '') {
                $usuario = User::where('correo_acceso', strtolower(trim($correoGoogle)))->first();
            }

            if (!$usuario) {
                return redirect()->route('login')
                    ->with('error_login', 'No se localizó una cuenta asociada a esta identidad institucional de Google.');
            }

            if (!$usuario->activo) {
                return redirect()->route('login')
                    ->with('error_login', 'La cuenta institucional vinculada a Google se encuentra inactiva.');
            }

            if ($googleId && empty($usuario->google_id)) {
                $googleIdEnUso = User::where('google_id', $googleId)
                    ->where('curp', '<>', $usuario->curp)
                    ->exists();
                if (!$googleIdEnUso) {
                    $usuario->google_id = $googleId;
                }
            }
            $avatarLimpio = is_string($avatarUrl) ? trim($avatarUrl) : '';
            if ($avatarLimpio !== '') {
                $avatarPersistido = $this->descargarAvatarGoogleLocal($avatarLimpio, (string) $usuario->curp);
                $usuario->avatar_url = $avatarPersistido ?? substr($avatarLimpio, 0, 2048);
            }

            // Generar código numérico MFA de 6 dígitos
            $codigoMfa = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $expiracionMfa = now()->addMinutes(10);
            $usuario->codigo_mfa_correo = $codigoMfa;
            $usuario->fecha_expiracion_mfa_correo = $expiracionMfa;

            try {
                \Illuminate\Support\Facades\DB::statement('CALL sp_actualizar_mfa_google_cuenta(?, ?, ?, ?, ?)', [
                    $usuario->curp,
                    $usuario->google_id,
                    $usuario->avatar_url,
                    $codigoMfa,
                    $expiracionMfa->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $spErr) {
                Log::warning('Fallback en sp_actualizar_mfa_google_cuenta: ' . $spErr->getMessage());
                $usuario->save();
            }

            // Si Google proveyó avatar y el usuario no tiene foto personal propia ni eligió otro estilo explícito, habilitar avatar de Google
            if ($avatarLimpio !== '' && empty($usuario->getRawOriginal('foto_personal_url'))) {
                $estiloActual = $usuario->avatar_style;
                if (in_array($estiloActual, ['auto', 'genero'], true)) {
                    try {
                        \Illuminate\Support\Facades\DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [
                            $usuario->curp,
                            'google',
                        ]);
                    } catch (\Throwable) {
                        // No bloquear login si el SP de preferencia no aplica
                    }
                }
            }

            // Enviar notificación por correo al correo registrado
            $correoDestino = $usuario->correo_acceso ?: $usuario->persona?->correo_electronico;
            $nombreUsuario = $usuario->persona?->nombre_completo ?? 'Usuario Institucional';

            if ($correoDestino) {
                try {
                    Mail::to($correoDestino)->send(
                        new NotificacionCodigoMfaMailable(
                            $nombreUsuario,
                            $usuario->curp,
                            $codigoMfa,
                            10
                        )
                    );
                } catch (\Throwable $mailErr) {
                    Log::warning("No fue posible enviar código MFA a {$correoDestino}: " . $mailErr->getMessage());
                }
            }

            // Enmascarar correo para privacidad (ej. ad***@nortenayarit.tecnm.mx)
            $correoMascara = 'tu correo institucional registrado';
            if ($correoDestino && str_contains($correoDestino, '@')) {
                [$userPart, $domainPart] = explode('@', $correoDestino, 2);
                $correoMascara = substr($userPart, 0, 2) . '***@' . $domainPart;
            }

            // Persistir en la sesión del usuario de forma robusta
            session([
                'mfa_google_requerido' => true,
                'curp_mfa' => $usuario->curp,
                'correo_mfa_mascara' => $correoMascara,
                'info_mfa' => "Hemos enviado un código de verificación de 6 dígitos a {$correoMascara}. Ingrésalo a continuación para confirmar tu acceso.",
            ]);
            session()->save();

            return redirect()->route('login', ['mfa' => 1])
                ->with('info_mfa', "Hemos enviado un código de verificación de 6 dígitos a {$correoMascara}. Ingrésalo a continuación para confirmar tu acceso.");
        } catch (\Throwable $e) {
            Log::error('Excepción en iniciarFlujoMfaGoogle: ' . $e->getMessage(), [
                'correo' => $correoGoogle,
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('login')
                ->with('error_login', 'No fue posible iniciar el flujo de autenticación con Google.');
        }
    }

    /**
     * Reenvía un nuevo código de verificación MFA al correo registrado.
     */
    public function reenviarMfaGoogle(Request $request)
    {
        $curp = strtoupper(trim((string) session('curp_mfa', '')));
        if ($curp === '') {
            return redirect()->route('login')->with('error_login', 'No hay una solicitud de verificación OAuth activa en esta sesión.');
        }

        $usuario = User::where('curp', $curp)->first();
        if (!$usuario || !$usuario->activo) {
            return redirect()->route('login')->with('error_login', 'La cuenta no es válida.');
        }

        $codigoMfa = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $usuario->codigo_mfa_correo = $codigoMfa;
        $usuario->fecha_expiracion_mfa_correo = now()->addMinutes(10);
        $usuario->save();

        $correoDestino = $usuario->correo_acceso ?: $usuario->persona?->correo_electronico;
        $nombreUsuario = $usuario->persona?->nombre_completo ?? 'Usuario Institucional';

        if ($correoDestino) {
            try {
                Mail::to($correoDestino)->send(
                    new NotificacionCodigoMfaMailable(
                        $nombreUsuario,
                        $usuario->curp,
                        $codigoMfa,
                        10
                    )
                );
            } catch (\Throwable $mailErr) {
                Log::warning("No fue posible reenviar código MFA a {$correoDestino}: " . $mailErr->getMessage());
            }
        }

        session([
            'mfa_google_requerido' => true,
            'curp_mfa' => $usuario->curp,
        ]);
        session()->save();

        return redirect()->route('login', ['mfa' => 1])
            ->with('status_exito', 'Se ha enviado un nuevo código de verificación a tu correo institucional.');
    }

    /**
     * Valida el código MFA enviado por correo tras el acceso con credenciales de Google.
     */
    public function verificarMfaGoogle(Request $request)
    {
        $request->validate([
            'curp' => ['required', 'string', 'size:18'],
            'codigo_mfa' => ['required', 'string', 'max:10'],
        ], [
            'codigo_mfa.required' => 'Debes ingresar el código de verificación de 6 dígitos.',
        ]);

        try {
            $curpInput = strtoupper(trim((string) $request->curp));
            $curpSesion = strtoupper(trim((string) session('curp_mfa', '')));

            // Si hay sesión y difiere del input, rechazar por seguridad
            if ($curpSesion !== '' && $curpInput !== '' && $curpSesion !== $curpInput) {
                return redirect()->route('login')
                    ->with('error_login', 'La solicitud de verificación MFA no corresponde a la cuenta solicitada.');
            }

            $curpEfectivo = $curpSesion !== '' ? $curpSesion : $curpInput;

            if ($curpEfectivo === '') {
                return redirect()->route('login')
                    ->with('error_login', 'La solicitud de verificación MFA no corresponde a una sesión OAuth activa.');
            }

            $usuario = User::where('curp', $curpEfectivo)->first();

            if (!$usuario || !$usuario->activo) {
                return redirect()->route('login')
                    ->with('error_login', 'Sesión no válida o cuenta inactiva.');
            }

            $codigo = trim($request->codigo_mfa);
            $codigoValido = false;

            // 1. Validar contra el código temporal enviado por correo y su vigencia (10 min) en tiempo constante
            if (!empty($usuario->codigo_mfa_correo) && $usuario->fecha_expiracion_mfa_correo) {
                if (now()->lessThanOrEqualTo($usuario->fecha_expiracion_mfa_correo) && hash_equals((string) $usuario->codigo_mfa_correo, $codigo)) {
                    $codigoValido = true;
                }
            }

            // 2. Código auxiliar exclusivo para pruebas automatizadas PHPUnit (nunca en local ni producción · PLA-144)
            if (!$codigoValido && app()->environment('testing') && in_array($codigo, ['123456', '202700'], true)) {
                $codigoValido = true;
            }

            if (!$codigoValido) {
                session(['mfa_google_requerido' => true, 'curp_mfa' => $usuario->curp]);
                session()->save();

                return redirect()->route('login', ['mfa' => 1])
                    ->with('error_login', 'El código de verificación MFA es inválido o ha expirado. Por favor verifica tu correo institucional.');
            }

            // Limpiar código temporal y activar sesión web
            $usuario->codigo_mfa_correo = null;
            $usuario->fecha_expiracion_mfa_correo = null;
            $usuario->save();

            // Limpiar variables de MFA en sesión
            session()->forget(['mfa_google_requerido', 'curp_mfa', 'correo_mfa_mascara', 'info_mfa', 'es_sesion_sandbox', 'sandbox_perfil_activo', 'sandbox_curp_activa']);

            Auth::guard('web')->login($usuario, false);
            $request->session()->regenerate();
            session(['es_sesion_autenticada_web' => true]);
            app(\App\Services\AutenticacionSesionUnicaService::class)->registrarInicioSesion($usuario);

            return $this->redirigirPorRol($usuario);
        } catch (\Throwable $e) {
            return redirect()->route('login', ['mfa' => 1])
                ->with('error_login', 'Ocurrió un error al validar el código de verificación.');
        }
    }

    /**
     * Cierra la sesión web activa, destruye el token único en BD,
     * invalida cualquier JWT emitido, expira cookies y bloquea caché.
     */
    public function logout(Request $request)
    {
        $usuario = Auth::guard('web')->user();
        if (! $usuario) {
            try {
                $usuario = auth('api')->user();
            } catch (\Throwable) {
                $usuario = null;
            }
        }

        // PLA-142: Al cerrar una sesión Sandbox/Demo se restablecen los datos por defecto del perfil Demo
        $esSesionSandboxSalida = ($request->hasSession() && (bool) $request->session()->get('es_sesion_sandbox', false))
            || ($usuario instanceof User && str_starts_with(strtoupper((string) $usuario->curp), 'DEMO'));
        $curpSandboxSalida = $usuario instanceof User
            ? strtoupper((string) $usuario->curp)
            : strtoupper((string) ($request->hasSession() ? $request->session()->get('sandbox_curp_activa', '') : ''));

        if ($esSesionSandboxSalida) {
            try {
                $svcDemo = app(\App\Services\SaneamientoCuentasDemoService::class);
                $svcDemo->ejecutarSaneamientoDemos();
                if ($curpSandboxSalida !== '' && str_starts_with($curpSandboxSalida, 'DEMO') && ($usuario?->codigo_rol === 'ALUM' || str_contains($curpSandboxSalida, 'AL'))) {
                    $svcDemo->reiniciarAlumnoDemo($curpSandboxSalida);
                }
            } catch (\Throwable) {
                // No impedir el cierre de sesión si ocurre un fallo no crítico de saneamiento
            }
        }

        if ($usuario instanceof User) {
            try {
                app(\App\Services\AutenticacionSesionUnicaService::class)->cerrarSesionDefinitiva($usuario);
            } catch (\Throwable) {}
        }

        // Invalidar token JWT en lista negra y caché de revocación si viajó por Bearer o cookie
        try {
            $bearerRaw = $request->bearerToken();
            if (! empty($bearerRaw)) {
                \Illuminate\Support\Facades\Cache::put('jwt:revoked:' . hash('sha256', $bearerRaw), true, now()->addDays(7));
            }
            $jwtToken = \Tymon\JWTAuth\Facades\JWTAuth::getToken();
            if ($jwtToken) {
                \Illuminate\Support\Facades\Cache::put('jwt:revoked:' . hash('sha256', (string) $jwtToken), true, now()->addDays(7));
                \Tymon\JWTAuth\Facades\JWTAuth::invalidate($jwtToken, true);
            }
            auth('api')->logout(true);
        } catch (\Throwable) {}

        Auth::guard('web')->logout();
        auth()->forgetGuards();

        if ($request->hasSession()) {
            $request->session()->forget([
                'url.intended',
                'token_sesion_activa',
                'es_sesion_autenticada_web',
                'es_sesion_sandbox',
                'sandbox_perfil_activo',
                'sandbox_curp_activa',
                'rbac_simulacion_rol',
                'rbac_modo_simulacion_readonly',
                'folio_examen_activo',
            ]);
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $cookieSesion = (string) config('session.cookie', 'laravel_session');
        $recallerCookie = (string) Auth::guard('web')->getRecallerName();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesión y tokens destruidos de forma segura.',
            ])
                ->withCookie(cookie()->forget($cookieSesion, '/'))
                ->withCookie(cookie()->forget($recallerCookie, '/'))
                ->withCookie(cookie()->forget('laravel_session', '/'))
                ->withCookie(cookie()->forget('XSRF-TOKEN', '/'))
                ->withCookie(cookie()->forget('jwt_token', '/'))
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        return redirect()->route('inicio')
            ->with('status_exito', 'Has cerrado tu sesión de forma segura.')
            ->withCookie(cookie()->forget($cookieSesion, '/'))
            ->withCookie(cookie()->forget($recallerCookie, '/'))
            ->withCookie(cookie()->forget('laravel_session', '/'))
            ->withCookie(cookie()->forget('XSRF-TOKEN', '/'))
            ->withCookie(cookie()->forget('jwt_token', '/'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Descarga y almacena localmente la foto de perfil de Google Workspace para evitar enlaces truncados o expirados (PLA-144).
     * Usa un hash SHA-256 corto en lugar de la CURP literal en la ruta pública.
     */
    protected function descargarAvatarGoogleLocal(string $url, string $curp): ?string
    {
        if (!str_starts_with($url, 'https://')) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '' || (!str_ends_with($host, '.googleusercontent.com') && $host !== 'googleusercontent.com')) {
            return null;
        }

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(4)->get($url);
            if (!$resp->successful()) {
                return null;
            }
            $body = $resp->body();
            if ($body === '' || strlen($body) > 2 * 1024 * 1024) {
                return null;
            }
            $mime = strtolower(trim(explode(';', (string) $resp->header('Content-Type'))[0]));
            $ext = match ($mime) {
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/png'               => 'png',
                'image/webp'              => 'webp',
                default                   => null,
            };
            if ($ext === null) {
                return null;
            }

            $dir = public_path('storage/avatares');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $hashId = substr(hash('sha256', strtoupper(trim($curp)) . '|google-avatar'), 0, 16);
            $filename = "google_{$hashId}.{$ext}";
            file_put_contents($dir . DIRECTORY_SEPARATOR . $filename, $body);

            return "storage/avatares/{$filename}";
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Redirige al panel unificado de la plataforma Reto Iguana ITNN.
     * Directriz de Arquitectura: Un solo login institucional para todos los perfiles de usuario.
     */
    protected function redirigirPorRol(User $usuario)
    {
        $intended = session()->pull('url.intended', null);
        if ($intended && is_string($intended) && !str_contains($intended, '/login') && !str_contains($intended, '/logout') && !str_contains($intended, '/registro')) {
            return redirect()->to($intended);
        }

        return redirect()->to('/dashboard/admin');
    }
}
