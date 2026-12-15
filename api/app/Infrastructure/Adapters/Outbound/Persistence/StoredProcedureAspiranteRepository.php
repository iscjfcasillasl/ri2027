<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapters\Outbound\Persistence;

use App\Application\DTOs\Aspirantes\AspiranteRegistrationDTO;
use App\Application\Ports\Outbound\AspiranteRepositoryPort;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;
use Illuminate\Support\Facades\DB;

final class StoredProcedureAspiranteRepository implements AspiranteRepositoryPort
{
    use HandlesStoredProcedureCalls;

    public function yaInscritoEnConvocatoria(string $curp, string $codigoConvocatoria): bool
    {
        return DB::table('vw_inscripciones_aspirantes')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->where('curp_alumno', strtoupper(trim($curp)))
            ->exists();
    }

    public function correoRegistradoPorOtroUsuario(string $correo, string $curp): bool
    {
        $emailNormalizado = strtolower(trim($correo));
        $curpNormalizada = strtoupper(trim($curp));

        return DB::table('vw_cuentas_acceso_identidad')
            ->where('correo_acceso', $emailNormalizado)
            ->where('curp', '!=', $curpNormalizada)
            ->exists() || DB::table('vw_personas_identidad')
            ->where('correo_electronico', $emailNormalizado)
            ->where('curp', '!=', $curpNormalizada)
            ->exists();
    }

    public function registrarAspiranteAtomico(
        AspiranteRegistrationDTO $dto,
        string $folioInscripcion,
        string $folioParticipante,
        string $hashContrasena
    ): array {
        return DB::transaction(function () use ($dto, $folioInscripcion, $folioParticipante, $hashContrasena): array {
            // 1. Alta o actualización de Persona física en 5NF
            $this->executeMutationSp('sp_guardar_aspirante_persona', [
                $dto->curp,
                $dto->nombre,
                $dto->primerApellido,
                $dto->segundoApellido,
                $dto->codigoGenero,
                $dto->fechaNacimiento,
                $dto->telefono,
                $dto->correoElectronico,
                $dto->codigoPostal,
                $dto->idAsentamiento,
                $dto->calle,
                $dto->numeroExterior,
                $dto->numeroInterior,
            ]);

            // 2. Registro académico e inscripción oficial con folios compactos
            $this->executeMutationSp('sp_registrar_aspirante_academico_inscripcion', [
                $dto->curp,
                $dto->semestre,
                $dto->clavePlantel,
                $dto->codigoConvocatoria,
                $folioInscripcion,
                $folioParticipante,
            ]);

            // 3. Ejes de conocimiento seleccionados
            $this->executeMutationSp('sp_limpiar_ejes_inscripcion', [$folioInscripcion]);
            foreach ($dto->codigosEjes as $eje) {
                $this->executeMutationSp('sp_asociar_eje_inscripcion', [$folioInscripcion, $eje, null]);
            }

            // 4. Cuenta de acceso institucional para el alumno
            $this->executeMutationSp('sp_crear_o_actualizar_cuenta_aspirante', [
                $dto->curp,
                $dto->correoElectronico,
                $hashContrasena,
            ]);

            return [
                'folio_inscripcion' => $folioInscripcion,
                'folio_participante' => $folioParticipante,
                'hash_contrasena' => $hashContrasena,
            ];
        });
    }
}
