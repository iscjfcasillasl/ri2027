<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources\ValidacionAspiranteResource\Pages;

use App\Filament\Director\Resources\ValidacionAspiranteResource;
use Filament\Resources\Pages\ListRecords;

/**
 * F5 · Bandeja de validación de aspirantes del coordinador de plantel.
 */
class ListValidacionAspirantes extends ListRecords
{
    protected static string $resource = ValidacionAspiranteResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
