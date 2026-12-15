<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantillaReconocimientoResource\Pages;

use App\Filament\Admin\Resources\PlantillaReconocimientoResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlantillaReconocimiento extends CreateRecord
{
    protected static string $resource = PlantillaReconocimientoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
