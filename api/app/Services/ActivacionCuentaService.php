<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ActivacionCuentaService
{
    public function __construct(
        protected SeguridadMfaService $mfaService,
        protected AutenticacionSesionUnicaService $sesionService
    ) {}

    /**
     * Genera un token criptográfico y enlace de confirmación y activación de cuenta por correo.
     */
    public function generarEnlaceActivacion(User $usuario): string
    {
        $token = Str::random(60);

        $usuario->token_activacion = $token;
        $usuario->fecha_expiracion_token = now()->addDays(3);
        $usuario->cuenta_confirmada = false;
        $usuario->save();

        return url("/activar-cuenta/{$token}");
    }

    /**
     * Valida que el token de activación exista y no haya expirado.
     */
    public function validarToken(string $token): ?User
    {
        return User::where('token_activacion', $token)
            ->where('fecha_expiracion_token', '>=', now())
            ->first();
    }

    /**
     * Valida las reglas de contraseña fuerte reglamentaria:
     * - Longitud estricta: entre 8 y 14 caracteres alfanuméricos.
     * - Al menos una letra mayúscula (A-Z).
     * - Al menos una letra minúscula (a-z).
     * - Al menos un dígito numérico (0-9).
     * - Al menos un carácter especial (@$!%*?&#^._-).
     */
    public function validarContrasenaSegura(string $contrasena): array
    {
        $errores = [];
        $longitud = strlen($contrasena);

        if ($longitud < 8 || $longitud > 14) {
            $errores[] = "La contraseña debe tener estrictamente entre 8 y 14 caracteres (longitud actual: {$longitud}).";
        }

        if (!preg_match('/[A-Z]/', $contrasena)) {
            $errores[] = "La contraseña debe contener al menos una letra mayúscula (A-Z).";
        }

        if (!preg_match('/[a-z]/', $contrasena)) {
            $errores[] = "La contraseña debe contener al menos una letra minúscula (a-z).";
        }

        if (!preg_match('/[0-9]/', $contrasena)) {
            $errores[] = "La contraseña debe contener al menos un dígito numérico (0-9).";
        }

        if (!preg_match('/[@$!%*?&#^._-]/', $contrasena)) {
            $errores[] = "La contraseña debe contener al menos un carácter especial (@$!%*?&#^._-).";
        }

        return $errores;
    }

    /**
     * Completa el proceso de activación:
     * 1. Valida la contraseña fuerte.
     * 2. Valida el código TOTP ingresado por el usuario.
     * 3. Hashea la contraseña con Bcrypt.
     * 4. Activa MFA y genera código de recuperación.
     * 5. Confirma la cuenta y genera sesión única activa.
     */
    public function completarActivacionConMfa(
        User $usuario,
        string $contrasena,
        string $codigoTotp,
        string $secretoTotp
    ): array {
        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esCurpDemo((string) $usuario->curp) || $guard->esCorreoDemo((string) $usuario->correo_acceso) || $guard->esSandboxActivo()) {
            throw new DomainException('Operación bloqueada: En cuentas Demo o entorno Sandbox está prohibido modificar contraseñas.');
        }

        $erroresContrasena = $this->validarContrasenaSegura($contrasena);
        if (!empty($erroresContrasena)) {
            throw new DomainException(implode(' ', $erroresContrasena));
        }

        // Validar código TOTP de 6 dígitos
        if (!$this->mfaService->verificarCodigoTotp($secretoTotp, $codigoTotp)) {
            throw new DomainException("El código de verificación MFA ingresado es inválido o ha expirado. Verifica el reloj de tu dispositivo.");
        }

        // Generar código de recuperación de emergencia
        $codigoRecuperacionPlano = $this->mfaService->generarCodigoRecuperacion();

        $usuario->contrasena_hash = Hash::make($contrasena);
        $usuario->mfa_activo = true;
        $usuario->mfa_secreto = $secretoTotp;
        $usuario->mfa_codigo_recuperacion = Hash::make($codigoRecuperacionPlano);
        $usuario->cuenta_confirmada = true;
        $usuario->token_activacion = null;
        $usuario->fecha_expiracion_token = null;
        $usuario->save();

        // PLA-151: Al confirmar la activación de un alumno, generar automáticamente su(s) examen(es)
        // respetando estrictamente Exclusión por Plantel y Segmentación por Subsistema.
        $examenesGenerados = [];
        $examenesOmitidos = [];
        if (strtoupper((string) $usuario->codigo_rol) === 'ALUM') {
            $asignador = app(AsignadorExamenService::class);
            $inscripciones = DB::table('vw_inscripciones_aspirantes')
                ->where('curp_alumno', $usuario->curp)
                ->orderByDesc('fecha_inscripcion')
                ->get();

            foreach ($inscripciones as $ins) {
                $folioIns = trim((string) ($ins->folio_inscripcion ?? ''));
                if ($folioIns === '') {
                    continue;
                }

                $ejesInscritos = DB::table('vw_inscripciones_ejes')
                    ->where('folio_inscripcion', $folioIns)
                    ->pluck('codigo_eje')
                    ->filter()
                    ->values()
                    ->all();

                if ($ejesInscritos === []) {
                    $ejeDefault = DB::table('vw_cat_ejes_conocimiento_activos')
                        ->orderBy('codigo_eje')
                        ->value('codigo_eje');
                    if ($ejeDefault) {
                        $ejesInscritos = [(string) $ejeDefault];
                    }
                }

                foreach ($ejesInscritos as $codigoEje) {
                    try {
                        $examen = $asignador->asignarExamenParaInscripcion($folioIns, (string) $codigoEje);
                        $examenesGenerados[] = [
                            'folio_examen'      => $examen->folio_examen,
                            'folio_inscripcion' => $folioIns,
                            'codigo_eje'        => (string) $codigoEje,
                            'total_reactivos'   => (int) $examen->total_reactivos,
                        ];
                    } catch (\Throwable $exErr) {
                        $examenesOmitidos[] = [
                            'folio_inscripcion' => $folioIns,
                            'codigo_eje'        => (string) $codigoEje,
                            'motivo'            => $exErr->getMessage(),
                        ];
                        Log::info("ActivacionCuentaService: examen diferido para {$folioIns}/{$codigoEje}: " . $exErr->getMessage());
                    }
                }
            }
        }

        // Registrar inicio de sesión única activa
        $tokenSesion = $this->sesionService->registrarInicioSesion($usuario);

        return [
            'exito' => true,
            'codigo_recuperacion' => $codigoRecuperacionPlano,
            'token_sesion' => $tokenSesion,
            'correo' => $usuario->correo_acceso,
            'rol' => $usuario->codigo_rol,
            'examenes_generados' => $examenesGenerados,
            'examenes_omitidos' => $examenesOmitidos,
        ];
    }
}
