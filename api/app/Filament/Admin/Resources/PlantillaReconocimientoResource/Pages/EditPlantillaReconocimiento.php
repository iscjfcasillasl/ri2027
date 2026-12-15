<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantillaReconocimientoResource\Pages;

use App\Filament\Admin\Resources\PlantillaReconocimientoResource;
use Filament\Resources\Pages\EditRecord;

class EditPlantillaReconocimiento extends EditRecord
{
    protected static string $resource = PlantillaReconocimientoResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
