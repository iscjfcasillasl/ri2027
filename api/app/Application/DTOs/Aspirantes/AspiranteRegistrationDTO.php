<?php

declare(strict_types=1);

namespace App\Application\DTOs\Aspirantes;

final readonly class AspiranteRegistrationDTO
{
    /**
     * @param array<int, string> $codigosEjes
     */
    public function __construct(
        public string $curp,
        public string $nombre,
        public string $primerApellido,
        public ?string $segundoApellido,
        public string $codigoGenero,
        public ?string $fechaNacimiento,
        public string $telefono,
        public string $correoElectronico,
        public string $codigoPostal,
        public string $idAsentamiento,
        public string $calle,
        public string $numeroExterior,
        public ?string $numeroInterior,
        public string $clavePlantel,
        public int $semestre,
        public ?float $promedioGeneral,
        public string $codigoConvocatoria,
        public array $codigosEjes,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            curp: strtoupper(trim((string) ($data['curp'] ?? ''))),
            nombre: mb_strtoupper(trim((string) ($data['nombre'] ?? '')), 'UTF-8'),
            primerApellido: mb_strtoupper(trim((string) ($data['primer_apellido'] ?? '')), 'UTF-8'),
            segundoApellido: !empty($data['segundo_apellido']) ? mb_strtoupper(trim((string) $data['segundo_apellido']), 'UTF-8') : null,
            codigoGenero: (string) ($data['codigo_genero'] ?? 'M'),
            fechaNacimiento: !empty($data['fecha_nacimiento']) ? (string) $data['fecha_nacimiento'] : null,
            telefono: trim((string) ($data['telefono'] ?? '3110000000')),
            correoElectronico: strtolower(trim((string) ($data['correo_electronico'] ?? ''))),
            codigoPostal: trim((string) ($data['codigo_postal'] ?? '')),
            idAsentamiento: (string) ($data['id_asentamiento'] ?? '00001'),
            calle: mb_strtoupper(trim((string) ($data['calle'] ?? 'CONOCIDO')), 'UTF-8'),
            numeroExterior: mb_strtoupper(trim((string) ($data['numero_exterior'] ?? 'S/N')), 'UTF-8'),
            numeroInterior: !empty($data['numero_interior']) ? mb_strtoupper(trim((string) $data['numero_interior']), 'UTF-8') : null,
            clavePlantel: (string) ($data['clave_plantel'] ?? ''),
            semestre: (int) ($data['semestre'] ?? 6),
            promedioGeneral: isset($data['promedio_general']) ? (float) $data['promedio_general'] : null,
            codigoConvocatoria: (string) ($data['codigo_convocatoria'] ?? 'CONV2027'),
            codigosEjes: (array) ($data['codigos_ejes'] ?? ['MAT']),
        );
    }
}
