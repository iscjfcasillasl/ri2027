<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Guardia central de aislamiento y seguridad para el Entorno Sandbox (PLA-125).
 * Cumplimiento estricto 100% SP-Only / View-Only: solo consulta vistas `vw_*` y ejecuta `CALL sp_*`.
 */
class SandboxGuardService
{
    public const PLANTEL_DEMO_PRINCIPAL = '18DEMO0001D';

    /** @var array<int, string> */
    private const CAMPOS_CONTRASENA = [
        'password',
        'contrasena',
        'new_password',
        'current_password',
        'password_confirmation',
        'contrasena_confirmation',
        'clave_acceso',
    ];

    public function resolverUsuarioActivo(): ?User
    {
        $web = Auth::guard('web')->user();
        if ($web instanceof User) {
            return $web;
        }

        try {
            $api = auth('api')->user();
            if ($api instanceof User) {
                return $api;
            }
        } catch (\Throwable) {
            // Token JWT ausente o inválido en ruta pública.
        }

        return null;
    }

    public function esSandboxActivo(?Request $request = null, ?User $user = null): bool
    {
        $req = $request ?? request();
        $actor = $user ?? $this->resolverUsuarioActivo();

        $porSesion = $req->hasSession() && (bool) $req->session()->get('es_sesion_sandbox', false);
        $porBanderaBd = $actor !== null && (int) ($actor->es_sandbox ?? 0) === 1;
        $porCurpDemo = $actor !== null && $this->esCurpDemo((string) $actor->curp);

        return $porSesion || $porBanderaBd || $porCurpDemo;
    }

    public function esCurpDemo(?string $curp): bool
    {
        $norm = strtoupper(trim((string) $curp));
        return $norm !== '' && (str_starts_with($norm, 'DEMO') || str_starts_with($norm, 'SBX'));
    }

    public function esCorreoDemo(?string $correo): bool
    {
        $norm = strtolower(trim((string) $correo));
        return $norm !== '' && (
            str_starts_with($norm, 'demo.')
            || str_starts_with($norm, 'sandbox.')
            || str_ends_with($norm, '@sandbox.retoiguana.mx')
        );
    }

    public function solicitaCambioContrasena(Request $request): bool
    {
        if (
            $request->is('recuperar-contrasena*')
            || $request->is('restablecer-contrasena*')
            || $request->is('api/recuperar-contrasena*')
            || $request->is('api/restablecer-contrasena*')
            || $request->is('password/*')
            || $request->is('activar-cuenta*')
            || $request->is('api/evaluador/alumnos/*/reenviar-credenciales')
            || $request->is('admin/usuarios/*/reenviar-credenciales')
        ) {
            return true;
        }

        foreach (self::CAMPOS_CONTRASENA as $campo) {
            $valor = $request->input($campo);
            if ($valor !== null && trim((string) $valor) !== '') {
                return true;
            }
        }

        return false;
    }

    public function estaEnRegistroTemporal(string $tipoEntidad, string $clave): bool
    {
        $claveNorm = strtoupper(trim($clave));
        $tipoNorm = strtoupper(trim($tipoEntidad));
        if ($claveNorm === '' || $tipoNorm === '') {
            return false;
        }

        return DB::table('vw_sandbox_registros_temporales')
            ->where('tipo_entidad', $tipoNorm)
            ->where('clave_registro', $claveNorm)
            ->exists();
    }

    public function registrarArtefacto(string $tipoEntidad, string $claveRegistro, ?string $curpCreador = null): void
    {
        DB::statement('CALL sp_sandbox_registrar_artefacto(?, ?, ?)', [
            strtoupper(trim($tipoEntidad)),
            strtoupper(trim($claveRegistro)),
            $curpCreador ? strtoupper(trim($curpCreador)) : null,
        ]);
    }

    public function esPersonaSandbox(string $curp): bool
    {
        $curpNorm = strtoupper(trim($curp));
        if ($curpNorm === '') {
            return false;
        }

        if ($this->esCurpDemo($curpNorm) || str_starts_with($curpNorm, 'TEST')) {
            return true;
        }

        return $this->estaEnRegistroTemporal('ALUMNO', $curpNorm)
            || $this->estaEnRegistroTemporal('DOCENTE', $curpNorm);
    }

    public function esInscripcionSandbox(string $folioInscripcion): bool
    {
        $folioNorm = strtoupper(trim($folioInscripcion));
        if ($folioNorm === '') {
            return false;
        }

        if (
            str_starts_with($folioNorm, 'INS-DEMO')
            || str_starts_with($folioNorm, 'INSSBX')
            || $this->estaEnRegistroTemporal('INSCRIPCION', $folioNorm)
        ) {
            return true;
        }

        $row = DB::table('vw_inscripciones_aspirantes')
            ->where('folio_inscripcion', trim($folioInscripcion))
            ->first(['curp_alumno', 'clave_plantel']);

        if ($row === null) {
            return false;
        }

        $curpRow = strtoupper(trim((string) ($row->curp_alumno ?? '')));
        if ($this->esPersonaSandbox($curpRow)) {
            return true;
        }

        // Permitir validación/edición en Sandbox de cuentas prueba/demo vinculadas al plantel Demo principal
        $plantelRow = strtoupper(trim((string) ($row->clave_plantel ?? '')));
        if ($plantelRow === self::PLANTEL_DEMO_PRINCIPAL && $curpRow !== '') {
            $correoPersona = strtolower(trim((string) (DB::table('vw_personas_identidad')
                ->where('curp', $curpRow)
                ->value('correo_electronico') ?? '')));
            if ($this->esCorreoDemo($correoPersona) || str_contains($correoPersona, 'prueba')) {
                return true;
            }
        }

        return false;
    }

    public function esExamenSandbox(string $folioExamen): bool
    {
        $folioNorm = strtoupper(trim($folioExamen));
        if ($folioNorm === '') {
            return false;
        }

        if (
            str_starts_with($folioNorm, 'EX-SIM-DEMO')
            || str_starts_with($folioNorm, 'EXMATEAL0')
            || str_starts_with($folioNorm, 'EXFISIAL0')
            || str_starts_with($folioNorm, 'EXQUIMAL0')
            || $this->estaEnRegistroTemporal('EXAMEN', $folioNorm)
        ) {
            return true;
        }

        $row = DB::table('vw_examenes_asignados')
            ->where('folio_examen', trim($folioExamen))
            ->first(['curp_alumno']);

        return $row !== null && $this->esPersonaSandbox((string) ($row->curp_alumno ?? ''));
    }

    public function esReactivoSandbox(string $seccion, string $clave): bool
    {
        $claveNorm = strtoupper(trim($clave));
        if ($claveNorm === '') {
            return false;
        }

        if ($seccion === 'psicometrico' || $seccion === 'iq') {
            return str_starts_with($claveNorm, 'IQDEM')
                || str_starts_with($claveNorm, 'IQSBX')
                || str_starts_with($claveNorm, 'VOCDEM')
                || str_starts_with($claveNorm, 'VOCSBX')
                || $this->estaEnRegistroTemporal('REACTIVO_PSI', $claveNorm);
        }

        if (
            str_starts_with($claveNorm, 'READEM')
            || str_starts_with($claveNorm, 'REASBX')
            || $this->estaEnRegistroTemporal('REACTIVO_STEM', $claveNorm)
        ) {
            return true;
        }

        $row = DB::table('vw_reactivos_stem_catalogo')
            ->where('clave', trim($clave))
            ->first(['curp_autor']);

        return $row !== null && $this->esPersonaSandbox((string) ($row->curp_autor ?? ''));
    }

    public function respuestaBloqueoContrasena(string $mensaje = 'En el entorno Sandbox está estrictamente prohibido modificar o restablecer contraseñas.'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'sandbox_isolated' => true,
            'sandbox_password_locked' => true,
            'message' => $mensaje,
        ], 403);
    }

    public function respuestaAislamiento(string $mensaje = 'Operación bloqueada en entorno Sandbox: solo se permiten acciones vinculadas a datos Demo.'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'sandbox_isolated' => true,
            'message' => $mensaje,
        ], 403);
    }
}
