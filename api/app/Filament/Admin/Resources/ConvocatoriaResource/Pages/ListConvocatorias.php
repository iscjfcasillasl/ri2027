<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\Pages;

use App\Filament\Admin\Resources\ConvocatoriaResource;
use Filament\Resources\Pages\ListRecords;

class ListConvocatorias extends ListRecords
{
    protected static string $resource = ConvocatoriaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
