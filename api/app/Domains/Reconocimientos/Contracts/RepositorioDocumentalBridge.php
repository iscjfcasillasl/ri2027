<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Contracts;

interface RepositorioDocumentalBridge
{
    /**
     * Busca un documento en el repositorio central unificado (v3.4 + legado documentos_expedidos)
     * sin exponer datos personales sensibles ni claves DRM.
     *
     * @return array<string, mixed>|null
     */
    public function consultarVerificacionPublica(string $codigo): ?array;

    /**
     * Registra un evento de auditoría de acceso o descarga vía procedimiento almacenado.
     */
    public function registrarAcceso(
        ?string $emisionId,
        ?string $plantillaId,
        string $tipoEvento,
        ?string $usuarioCurp = null,
        ?string $rolUsuario = null,
        ?string $ipOrigen = null,
        ?string $userAgent = null,
        ?string $detalle = null,
    ): void;
}
