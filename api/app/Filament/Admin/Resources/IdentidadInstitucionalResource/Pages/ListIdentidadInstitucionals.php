<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\IdentidadInstitucionalResource\Pages;

use App\Filament\Admin\Resources\IdentidadInstitucionalResource;
use Filament\Resources\Pages\ListRecords;

class ListIdentidadInstitucionals extends ListRecords
{
    protected static string $resource = IdentidadInstitucionalResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
