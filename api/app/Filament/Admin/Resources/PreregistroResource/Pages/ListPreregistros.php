<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PreregistroResource\Pages;

use App\Filament\Admin\Resources\PreregistroResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPreregistros extends ListRecords
{
    protected static string $resource = PreregistroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuevo Pre-Registro'),
        ];
    }
}
