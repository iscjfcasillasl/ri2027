<?php

declare(strict_types=1);

namespace App\Application\Ports\Outbound;

use App\Application\DTOs\Aspirantes\AspiranteRegistrationDTO;

interface AspiranteRepositoryPort
{
    public function yaInscritoEnConvocatoria(string $curp, string $codigoConvocatoria): bool;

    public function correoRegistradoPorOtroUsuario(string $correo, string $curp): bool;

    /**
     * Registra un aspirante de forma atómica en 5NF mediante Stored Procedures.
     *
     * @return array{folio_inscripcion: string, folio_participante: string, hash_contrasena: string}
     */
    public function registrarAspiranteAtomico(AspiranteRegistrationDTO $dto, string $folioInscripcion, string $folioParticipante, string $hashContrasena): array;
}
