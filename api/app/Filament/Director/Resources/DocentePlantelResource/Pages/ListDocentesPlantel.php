<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources\DocentePlantelResource\Pages;

use App\Filament\Director\Resources\DocentePlantelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * F5 · Listado de docentes del plantel del director para la convocatoria activa.
 */
class ListDocentesPlantel extends ListRecords
{
    protected static string $resource = DocentePlantelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Registrar Docente por Materia'),
        ];
    }
}
