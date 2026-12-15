<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\IdentidadInstitucionalResource\Pages;

use App\Filament\Admin\Resources\IdentidadInstitucionalResource;
use Filament\Resources\Pages\EditRecord;

class EditIdentidadInstitucional extends EditRecord
{
    protected static string $resource = IdentidadInstitucionalResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
