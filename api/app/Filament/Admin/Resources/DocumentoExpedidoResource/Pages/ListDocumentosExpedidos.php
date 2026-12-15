<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\DocumentoExpedidoResource\Pages;

use App\Filament\Admin\Resources\DocumentoExpedidoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDocumentosExpedidos extends ListRecords
{
    protected static string $resource = DocumentoExpedidoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Expedir Nuevo Documento Foliado'),
        ];
    }
}
