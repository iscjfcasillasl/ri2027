<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages;

use App\Filament\Admin\Resources\PlantelConfiguracionResource;
use Filament\Resources\Pages\ListRecords;

class ListPlantelConfiguracions extends ListRecords
{
    protected static string $resource = PlantelConfiguracionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
