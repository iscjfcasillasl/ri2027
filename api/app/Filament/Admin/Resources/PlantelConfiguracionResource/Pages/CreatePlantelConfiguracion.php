<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages;

use App\Filament\Admin\Resources\PlantelConfiguracionResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlantelConfiguracion extends CreateRecord
{
    protected static string $resource = PlantelConfiguracionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
