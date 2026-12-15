<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages;

use App\Filament\Admin\Resources\PlantelConfiguracionResource;
use Filament\Resources\Pages\EditRecord;

class EditPlantelConfiguracion extends EditRecord
{
    protected static string $resource = PlantelConfiguracionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Prohibido eliminar planteles e historiales de autoridades
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
