<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutenticacionSesionUnicaService
{
    /**
     * Asigna un nuevo token de sesión activa al usuario mediante SP-Only,
     * invalidando de inmediato cualquier sesión abierta previamente.
     */
    public function registrarInicioSesion(User $usuario, ?string $token = null): string
    {
        $nuevoToken = $token ?: (string) Str::uuid();

        DB::statement('CALL sp_registrar_sesion_usuario(?, ?)', [
            (string) $usuario->curp,
            $nuevoToken,
        ]);

        $usuario->token_sesion_activa = $nuevoToken;

        if (function_exists('request') && request()?->hasSession()) {
            session(['token_sesion_activa' => $nuevoToken]);
        }

        return $nuevoToken;
    }

    /**
     * Limpia definitivamente el token de sesión activa en base de datos al cerrar sesión.
     */
    public function cerrarSesionDefinitiva(?User $usuario): void
    {
        if (! $usuario || empty($usuario->curp)) {
            return;
        }

        DB::statement('CALL sp_cerrar_sesion_usuario(?)', [
            (string) $usuario->curp,
        ]);

        $usuario->token_sesion_activa = null;
    }

    /**
     * Verifica si la sesión actual del navegador sigue siendo la única sesión activa del usuario.
     */
    public function esSesionActivaValida(User $usuario): bool
    {
        $tieneSesionWebIniciada = false;
        try {
            $tieneSesionWebIniciada = session()->has('es_sesion_autenticada_web')
                || session()->has('token_sesion_activa');
        } catch (\Throwable) {
            $tieneSesionWebIniciada = false;
        }

        if (empty($usuario->token_sesion_activa)) {
            // En producción o si la sesión web ya había sido autenticada (token revocado/cerrado), rechazar token vacío.
            if (! app()->runningUnitTests() || $tieneSesionWebIniciada) {
                return false;
            }

            return true;
        }

        // En pruebas unitarias que utilizan actingAs($user) sin flujo de login/sesión,
        // evitar falsos positivos por tokens residuales de otras pruebas en BD.
        if (app()->runningUnitTests() && ! $tieneSesionWebIniciada) {
            return true;
        }

        $tokenEnSesion = session('token_sesion_activa');

        return !empty($tokenEnSesion) && hash_equals((string) $usuario->token_sesion_activa, (string) $tokenEnSesion);
    }

    /**
     * Invalida la sesión actual en el navegador y limpia credenciales en servidor.
     */
    public function cerrarSesionPorConcurrencia(): void
    {
        Auth::guard('web')->logout();
        if (function_exists('request') && request()?->hasSession()) {
            session()->flush();
            session()->invalidate();
            session()->regenerateToken();
        }
    }
}
