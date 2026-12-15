<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ReactivoAuditoriaResource\Pages;

use App\Filament\Admin\Resources\ReactivoAuditoriaResource;
use Filament\Resources\Pages\ListRecords;

class ListReactivosAuditoria extends ListRecords
{
    protected static string $resource = ReactivoAuditoriaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
