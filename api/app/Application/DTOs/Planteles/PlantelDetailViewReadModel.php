<?php

namespace App\Application\DTOs\Planteles;

use App\Application\DTOs\ReadModelInterface;

final readonly class PlantelDetailViewReadModel implements ReadModelInterface
{
    public function __construct(
        public string $clavePlantel,
        public string $nombre,
        public ?string $nombreCorto,
        public ?string $siglas,
        public ?string $codigoSubsistema,
        public ?string $nombreSubsistema,
        public ?string $tipoSostenimiento,
        public ?string $idAsentamiento,
        public ?string $codigoPostal,
        public ?string $nombreAsentamiento,
        public ?string $tipoAsentamiento,
        public ?string $calleYNumero,
        public ?string $telefonoContacto,
        public ?string $correoContacto,
        public bool $activo,
        public ?string $logoSubsistema,
        public ?string $logoPlantel,
        public ?string $sitioWeb,
        public bool $participaEvento,
        public ?string $curpDirector,
        public ?string $nombreDirector
    ) {}

    public static function fromDatabaseRow(object $row): self
    {
        return new self(
            clavePlantel: (string) ($row->clave_plantel ?? ''),
            nombre: (string) ($row->nombre ?? $row->nombre_plantel ?? ''),
            nombreCorto: !empty($row->nombre_corto) ? (string) $row->nombre_corto : null,
            siglas: !empty($row->siglas_subsistema) ? (string) $row->siglas_subsistema : null,
            codigoSubsistema: !empty($row->codigo_subsistema) ? (string) $row->codigo_subsistema : null,
            nombreSubsistema: !empty($row->nombre_subsistema) ? (string) $row->nombre_subsistema : null,
            tipoSostenimiento: !empty($row->tipo_sostenimiento) ? (string) $row->tipo_sostenimiento : null,
            idAsentamiento: !empty($row->id_asentamiento) ? (string) $row->id_asentamiento : null,
            codigoPostal: !empty($row->codigo_postal) ? (string) $row->codigo_postal : null,
            nombreAsentamiento: !empty($row->nombre_asentamiento) ? (string) $row->nombre_asentamiento : null,
            tipoAsentamiento: !empty($row->tipo_asentamiento) ? (string) $row->tipo_asentamiento : null,
            calleYNumero: !empty($row->calle_y_numero) ? (string) $row->calle_y_numero : null,
            telefonoContacto: !empty($row->telefono_contacto) ? (string) $row->telefono_contacto : null,
            correoContacto: !empty($row->correo_contacto) ? (string) $row->correo_contacto : null,
            activo: (bool) ($row->activo ?? true),
            logoSubsistema: !empty($row->logo_subsistema) ? (string) $row->logo_subsistema : null,
            logoPlantel: !empty($row->logo_plantel) ? (string) $row->logo_plantel : null,
            sitioWeb: !empty($row->sitio_web) ? (string) $row->sitio_web : null,
            participaEvento: (bool) ($row->participa_evento ?? false),
            curpDirector: !empty($row->curp_director_actual) ? (string) $row->curp_director_actual : null,
            nombreDirector: !empty($row->nombre_director) ? (string) $row->nombre_director : null
        );
    }
}
