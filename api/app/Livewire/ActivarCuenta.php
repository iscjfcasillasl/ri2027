<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use App\Services\ActivacionCuentaService;
use App\Services\SeguridadMfaService;
use Exception;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Activación de Cuenta y Configuración de Seguridad MFA - Reto Iguana')]
class ActivarCuenta extends Component
{
    public string $token = '';
    public ?User $usuario = null;
    public bool $token_valido = false;

    // Campos de formulario
    public string $contrasena = '';
    public string $contrasena_confirmation = '';
    public string $codigo_totp = '';
    public string $secreto_totp = '';
    public string $uri_totp = '';

    // Estado posterior a activación
    public bool $activacion_completada = false;
    public ?string $codigo_recuperacion = null;
    public ?string $url_destino = null;

    public function mount(
        string $token,
        ActivacionCuentaService $activacionService,
        SeguridadMfaService $mfaService
    ): void {
        $this->token = $token;
        $this->usuario = $activacionService->validarToken($token);

        if ($this->usuario) {
            $guard = app(\App\Services\SandboxGuardService::class);
            if ($guard->esCurpDemo((string) $this->usuario->curp) || $guard->esCorreoDemo((string) $this->usuario->correo_acceso) || $guard->esSandboxActivo()) {
                $this->usuario = null;
                $this->token_valido = false;
                return;
            }
            $this->token_valido = true;
            $this->secreto_totp = $mfaService->generarSecreto();
            $this->uri_totp = $mfaService->generarUriTotp($this->usuario->correo_acceso, $this->secreto_totp);
        } else {
            $this->token_valido = false;
        }
    }

    public function activarCuenta(ActivacionCuentaService $activacionService): void
    {
        $this->resetErrorBag();

        if ($this->contrasena !== $this->contrasena_confirmation) {
            $this->addError('contrasena_confirmation', 'Las contraseñas no coinciden.');
            return;
        }

        $erroresContrasena = $activacionService->validarContrasenaSegura($this->contrasena);
        if (!empty($erroresContrasena)) {
            foreach ($erroresContrasena as $error) {
                $this->addError('contrasena', $error);
            }
            return;
        }

        if (strlen(trim($this->codigo_totp)) !== 6) {
            $this->addError('codigo_totp', 'El código de verificación MFA debe contener exactamente 6 dígitos.');
            return;
        }

        try {
            $resultado = $activacionService->completarActivacionConMfa(
                $this->usuario,
                $this->contrasena,
                $this->codigo_totp,
                $this->secreto_totp
            );

            $this->activacion_completada = true;
            $this->codigo_recuperacion = $resultado['codigo_recuperacion'];

            // Determinar panel de destino según rol (PLA-117: alumnos entran directo a Misión Instinto N1 en dashboard)
            $this->url_destino = match (strtoupper((string) $this->usuario->codigo_rol)) {
                'ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD' => url('/dashboard/admin'),
                'DIR_PLANT', 'DIR_EMS', 'COORD', 'COORD_EMS', 'DOC_EVAL' => url('/dashboard/admin'),
                'ALUM' => url('/dashboard/admin?modulo=mision-instinto'),
                default => url('/dashboard/admin'),
            };

            session()->flash('exito', 'Tu cuenta ha sido activada y protegida con MFA exitosamente.');
        } catch (Exception $e) {
            $this->addError('codigo_totp', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.activar-cuenta');
    }
}
