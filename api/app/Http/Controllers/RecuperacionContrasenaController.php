<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Services\PerfilInstitucionalService;
use App\Services\RecuperacionContrasenaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecuperacionContrasenaController extends Controller
{
    public function __construct(
        protected RecuperacionContrasenaService $recuperacionService,
        protected PerfilInstitucionalService $perfilService
    ) {}

    /**
     * Muestra la vista de solicitud de recuperación de contraseña.
     */
    public function mostrarFormularioSolicitud(): View
    {
        $convocatoriaActiva = Convocatoria::query()
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->first();

        // PLA-059 · 2c: lectura exclusiva por SP/vista (capa 4FN de recursos).
        $perfilInstitucional = $this->perfilService->obtenerPerfil();

        $portadaConvocatoriaUrl = file_exists(public_path('img/convocatoria_2027.png'))
            ? asset('img/convocatoria_2027.png')
            : ($perfilInstitucional?->banner_url ?? asset('img/banner_convocatoria_reto_iguana_2027.png'));

        return view('auth.recuperar_contrasena', [
            'convocatoriaActiva' => $convocatoriaActiva,
            'portadaConvocatoriaUrl' => $portadaConvocatoriaUrl,
        ]);
    }

    /**
     * Normaliza el identificador y distingue entre correo y CURP.
     *
     * @return array{0: string, 1: ?string} [identificador, mensajeError]
     */
    private function normalizarIdentificador(string $identificador): array
    {
        $identificador = trim($identificador);

        if ($identificador === '') {
            return ['', 'Por favor ingrese su CURP o correo electrónico.'];
        }

        if (str_contains($identificador, '@')) {
            $correo = strtolower($identificador);

            if (strlen($correo) > 150 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                return ['', 'Ingrese un correo electrónico institucional válido.'];
            }

            return [$correo, null];
        }

        $curp = strtoupper(preg_replace('/\s+/', '', $identificador) ?? '');

        if (! preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/', $curp)) {
            return ['', 'Ingrese una CURP válida de 18 caracteres o un correo electrónico.'];
        }

        return [$curp, null];
    }

    /**
     * Determina si un identificador o CURP corresponde a un usuario del entorno sandbox demo.
     */
    protected function esUsuarioDemo(string $identificador): bool
    {
        $limpio = trim(strtolower($identificador));
        return str_starts_with($limpio, 'demo.') 
            || str_starts_with(strtoupper(trim($identificador)), 'DEMO')
            || str_contains($limpio, 'demo@')
            || str_contains($limpio, '@retoiguana.mx');
    }

    /**
     * Procesa la solicitud de recuperación por correo o CURP.
     */
    public function procesarSolicitud(Request $request): JsonResponse|RedirectResponse
    {
        $identificadorOriginal = (string) $request->input('identificador', '');
        [$identificador, $errorIdentificador] = $this->normalizarIdentificador($identificadorOriginal);

        if ($errorIdentificador !== null) {
            if ($request->wantsJson()) {
                return response()->json(['exito' => false, 'mensaje' => $errorIdentificador], 422);
            }

            return back()
                ->withInput($request->only('identificador'))
                ->withErrors(['identificador' => $errorIdentificador]);
        }

        // Restricción Demo Sandbox: Bloqueo de reseteo para perfiles de prueba
        if ($this->esUsuarioDemo($identificador)) {
            $mensajeBloqueo = 'Las cuentas de prueba operan en modo Sandbox y tienen restringido el cambio o recuperación de contraseña.';
            if ($request->wantsJson() || $request->is('api/*') || ($request->hasSession() && (bool) $request->session()->get('es_sesion_sandbox', false))) {
                return response()->json([
                    'success' => false,
                    'exito' => false,
                    'sandbox_password_locked' => true,
                    'mensaje' => $mensajeBloqueo,
                ], 403);
            }

            return back()
                ->withInput($request->only('identificador'))
                ->withErrors(['identificador' => $mensajeBloqueo]);
        }

        $resultado = $this->recuperacionService->solicitarRecuperacion($identificador);

        if ($request->wantsJson()) {
            return response()->json([
                'exito' => $resultado['exito'],
                'mensaje' => $resultado['exito'] 
                    ? 'Si los datos corresponden a una cuenta registrada, se ha enviado un enlace seguro a su correo electrónico.'
                    : $resultado['mensaje'],
            ], $resultado['exito'] ? 200 : 400);
        }

        if ($resultado['exito']) {
            return back()->with('status', 'Si los datos ingresados corresponden a una cuenta activa, hemos enviado un enlace seguro a tu correo electrónico para restablecer tu contraseña. Por seguridad, verifica tu bandeja de entrada o spam.');
        }

        return back()->withErrors(['identificador' => $resultado['mensaje']]);
    }

    /**
     * Muestra la vista para establecer la nueva contraseña a través del enlace con token.
     */
    public function mostrarFormularioRestablecer(string $token): View|RedirectResponse
    {
        $tokenValido = $this->recuperacionService->validarToken($token);

        if (!$tokenValido) {
            return redirect('/')->with('error_recuperacion', 'El enlace de recuperación es inválido, ya fue utilizado o ha expirado.');
        }

        if ($this->esUsuarioDemo((string) $tokenValido->curp) || $this->esUsuarioDemo((string) $tokenValido->correo_acceso)) {
            return redirect('/')->with('error_recuperacion', 'Las cuentas de prueba operan en modo Sandbox y tienen prohibido el cambio de contraseña.');
        }

        // PLA-140: Por seguridad y privacidad no se exponen correo ni CURP en la pantalla de restablecimiento.
        return view('auth.restablecer_contrasena', [
            'token' => $token,
            'convocatoriaActiva' => Convocatoria::query()
                ->where('activo', 1)
                ->orderByDesc('anio')
                ->first(),
        ]);
    }

    /**
     * Procesa el cambio y guardado de la nueva contraseña con hash Bcrypt.
     */
    public function procesarRestablecer(Request $request): JsonResponse|RedirectResponse
    {
        $token = (string) $request->input('token', '');
        $tokenValido = $this->recuperacionService->validarToken($token);

        if ($tokenValido && ($this->esUsuarioDemo($tokenValido->curp) || $this->esUsuarioDemo($tokenValido->correo_acceso))) {
            $mensajeBloqueo = 'Las cuentas de prueba operan en modo Sandbox y tienen restringido el cambio o recuperación de contraseña.';
            if ($request->wantsJson()) {
                return response()->json(['exito' => false, 'mensaje' => $mensajeBloqueo], 403);
            }

            return redirect('/')->with('error_recuperacion', $mensajeBloqueo);
        }

        $password = (string) $request->input('password', '');
        $passwordConfirmation = (string) $request->input('password_confirmation', '');

        $resultado = $this->recuperacionService->restablecerContrasena($token, $password, $passwordConfirmation);

        if ($request->wantsJson()) {
            return response()->json($resultado, $resultado['exito'] ? 200 : 422);
        }

        if ($resultado['exito']) {
            return redirect('/')->with('status_exito', $resultado['mensaje']);
        }

        return back()->withErrors(['password' => $resultado['mensaje']]);
    }
}
