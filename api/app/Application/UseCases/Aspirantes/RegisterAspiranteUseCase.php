<?php

declare(strict_types=1);

namespace App\Application\UseCases\Aspirantes;

use App\Application\DTOs\Aspirantes\AspiranteRegistrationDTO;
use App\Application\Ports\Outbound\AspiranteRepositoryPort;
use App\Domain\Exceptions\DomainPersistenceException;
use App\Services\RegistroParticipanteService;
use DomainException;

final readonly class RegisterAspiranteUseCase
{
    public function __construct(
        private AspiranteRepositoryPort $aspiranteRepository,
        private RegistroParticipanteService $registroParticipanteService,
    ) {
    }

    /**
     * @return array{
     *     folio: string,
     *     folio_participante: string,
     *     curp: string,
     *     nombre_completo: string,
     *     correo: string
     * }
     */
    public function execute(AspiranteRegistrationDTO $dto): array
    {
        if ($this->aspiranteRepository->yaInscritoEnConvocatoria($dto->curp, $dto->codigoConvocatoria)) {
            throw new DomainException("Ya existe un pre-registro formal para esta CURP en la edición actual del Reto Iguana.");
        }

        if ($this->aspiranteRepository->correoRegistradoPorOtroUsuario($dto->correoElectronico, $dto->curp)) {
            throw new DomainException("Este correo electrónico ya se encuentra registrado por otro usuario en la plataforma.");
        }

        $folioInscripcion = $this->registroParticipanteService->generarFolioInscripcion(
            $dto->codigoConvocatoria,
            $dto->curp
        );

        $folioParticipante = $this->registroParticipanteService->generarFolioParticipante(
            $dto->codigoConvocatoria,
            $dto->curp
        );

        $hashContrasena = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);

        $this->aspiranteRepository->registrarAspiranteAtomico(
            $dto,
            $folioInscripcion,
            $folioParticipante,
            $hashContrasena
        );

        $nombreCompleto = trim("{$dto->nombre} {$dto->primerApellido}" . ($dto->segundoApellido ? " {$dto->segundoApellido}" : ''));

        return [
            'folio' => $folioInscripcion,
            'folio_participante' => $folioParticipante,
            'curp' => $dto->curp,
            'nombre_completo' => $nombreCompleto,
            'correo' => $dto->correoElectronico,
        ];
    }
}
