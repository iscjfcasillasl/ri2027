<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantillaReconocimientoResource\Pages;

use App\Filament\Admin\Resources\PlantillaReconocimientoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlantillaReconocimientos extends ListRecords
{
    protected static string $resource = PlantillaReconocimientoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nueva Plantilla de Reconocimiento'),
        ];
    }
}
