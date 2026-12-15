<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\DocumentoExpedidoResource\Pages;

use App\Filament\Admin\Resources\DocumentoExpedidoResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDocumentoExpedido extends ViewRecord
{
    protected static string $resource = DocumentoExpedidoResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
