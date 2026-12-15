<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TokenRecuperacionContrasena;
use App\Models\User;
use DomainException;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RecuperacionContrasenaService
{
    /**
     * Valida los requisitos de contraseña segura institucional:
     * - Longitud estricta entre 8 y 14 caracteres.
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
            $errores[] = "La contraseña debe tener estrictamente entre 8 y 14 caracteres.";
        }

        if (!preg_match('/[A-Z]/', $contrasena)) {
            $errores[] = "La contraseña debe incluir al menos una letra mayúscula.";
        }

        if (!preg_match('/[a-z]/', $contrasena)) {
            $errores[] = "La contraseña debe incluir al menos una letra minúscula.";
        }

        if (!preg_match('/[0-9]/', $contrasena)) {
            $errores[] = "La contraseña debe incluir al menos un número.";
        }

        if (!preg_match('/[@$!%*?&#^._-]/', $contrasena)) {
            $errores[] = "La contraseña debe incluir al menos un carácter especial (@$!%*?&#^._-).";
        }

        return $errores;
    }

    /**
     * Solicita la recuperación de contraseña buscando por CURP o por correo electrónico.
     * Genera un token seguro y enlace de recuperación con vigencia de 2 horas.
     */
    public function solicitarRecuperacion(string $identificador): array
    {
        try {
            $identificador = trim($identificador);
            $esCorreo = str_contains($identificador, '@');
            $identificador = $esCorreo
                ? strtolower($identificador)
                : strtoupper(preg_replace('/\s+/', '', $identificador) ?? '');

            $filasUsuario = DB::select('CALL sp_buscar_usuario_por_identificador(?)', [$identificador]);

            if (empty($filasUsuario)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No se encontró ninguna cuenta asociada a los datos proporcionados.',
                ];
            }

            $usuario = $this->hidratarUsuario($filasUsuario[0]);

            // Generar identificador de token único sin guiones ni caracteres ambiguos
            $idToken = Str::lower(Str::random(48));

            // Invalida tokens previos no utilizados e inserta el nuevo token por SP.
            DB::select('CALL sp_preparar_token_recuperacion(?, ?, ?, ?)', [
                $idToken,
                (string) $usuario->curp,
                (string) $usuario->correo_acceso,
                now()->addHours(2)->format('Y-m-d H:i:s'),
            ]);

            $enlaceRecuperacion = url("/restablecer-contrasena/{$idToken}");

            // Envío de correo institucional con mitigación de expiración
            try {
                \Illuminate\Support\Facades\Mail::to($usuario->correo_acceso)
                    ->send(new \App\Mail\NotificacionRecuperacionMailable(
                        $usuario->curp,
                        $usuario->correo_acceso,
                        $enlaceRecuperacion,
                        '120'
                    ));
            } catch (\Throwable $mailError) {
                Log::warning("No fue posible enviar correo de recuperación a {$usuario->correo_acceso}: " . $mailError->getMessage());
            }

            Log::info("Enlace de recuperación de contraseña generado para CURP: {$usuario->curp}");

            return [
                'exito' => true,
                'mensaje' => 'Se ha enviado un correo con las instrucciones de restablecimiento (vigencia de 2 horas).',
                'enlace' => $enlaceRecuperacion,
                'correo' => $usuario->correo_acceso,
                'curp' => $usuario->curp,
            ];
        } catch (Exception $e) {
            Log::error("Error en solicitarRecuperacion: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Ocurrió un error al procesar la solicitud de recuperación. Por favor intente más tarde.',
            ];
        }
    }

    /**
     * Valida si un token existe, está vigente y no ha sido utilizado.
     */
    public function validarToken(string $idToken): ?TokenRecuperacionContrasena
    {
        $filas = DB::select('CALL sp_obtener_token_recuperacion_valido(?)', [$idToken]);

        if (empty($filas)) {
            return null;
        }

        $token = new TokenRecuperacionContrasena();
        $token->setRawAttributes((array) $filas[0], true);
        $token->exists = true;

        return $token;
    }

    /**
     * Restablece la contraseña de la cuenta asociada al token.
     */
    public function restablecerContrasena(
        string $idToken,
        string $nuevaContrasena,
        string $confirmacionContrasena
    ): array {
        try {
            if ($nuevaContrasena !== $confirmacionContrasena) {
                return [
                    'exito' => false,
                    'mensaje' => 'La contraseña y su confirmación no coinciden.',
                ];
            }

            $errores = $this->validarContrasenaSegura($nuevaContrasena);
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => implode(' ', $errores),
                ];
            }

            $tokenObj = $this->validarToken($idToken);
            if (!$tokenObj) {
                return [
                    'exito' => false,
                    'mensaje' => 'El enlace de recuperación es inválido, ya fue utilizado o ha expirado.',
                ];
            }

            $filasUsuario = DB::select('CALL sp_buscar_usuario_por_identificador(?)', [(string) $tokenObj->curp]);
            if (empty($filasUsuario)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No se encontró la cuenta de usuario vinculada a esta solicitud.',
                ];
            }

            $usuario = $this->hidratarUsuario($filasUsuario[0]);

            if ($this->contrasenaYaUtilizada($usuario, $nuevaContrasena)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No puede reutilizar una contraseña que ya haya utilizado. Elija una contraseña diferente.',
                ];
            }

            $this->registrarContrasenaAnterior($usuario, 'RECUPERACION');

            // Actualizar contraseña con Bcrypt y cerrar sesiones previas por SP.
            DB::select('CALL sp_actualizar_contrasena_usuario(?, ?)', [
                (string) $usuario->curp,
                Hash::make($nuevaContrasena),
            ]);

            // Marcar token como utilizado por SP.
            DB::select('CALL sp_marcar_token_recuperacion_usado(?)', [$idToken]);

            Log::info("Contraseña restablecida exitosamente para CURP: {$usuario->curp}");

            return [
                'exito' => true,
                'mensaje' => 'Tu contraseña ha sido actualizada con éxito. Ya puedes iniciar sesión.',
            ];
        } catch (Exception $e) {
            Log::error("Error en restablecerContrasena: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'No fue posible actualizar la contraseña en este momento. Por favor inténtalo nuevamente.',
            ];
        }
    }

    /**
     * Verifica que la nueva contraseña no sea la actual ni una de las últimas
     * registradas en el historial (comparación Bcrypt, sin texto plano).
     */
    private function contrasenaYaUtilizada(User $usuario, string $nuevaContrasena): bool
    {
        if (! empty($usuario->contrasena_hash) && Hash::check($nuevaContrasena, (string) $usuario->contrasena_hash)) {
            return true;
        }

        $hashesAnteriores = DB::select('CALL sp_listar_historial_contrasenas(?, ?)', [
            (string) $usuario->curp,
            10,
        ]);

        foreach ($hashesAnteriores as $registro) {
            if (Hash::check($nuevaContrasena, (string) $registro->contrasena_hash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Guarda el hash de la contraseña que se está reemplazando. Se conserva
     * sólo el hash Bcrypt, nunca la contraseña en texto plano.
     */
    private function registrarContrasenaAnterior(User $usuario, string $origen): void
    {
        if (empty($usuario->contrasena_hash)) {
            return;
        }

        DB::select('CALL sp_registrar_historial_contrasena(?, ?, ?, ?, ?)', [
            (string) Str::uuid(),
            (string) $usuario->curp,
            (string) $usuario->contrasena_hash,
            $origen,
            now()->format('Y-m-d H:i:s'),
        ]);
    }

    private function hidratarUsuario(object $fila): User
    {
        $usuario = new User();
        $usuario->setRawAttributes((array) $fila, true);
        $usuario->exists = true;

        return $usuario;
    }
}
