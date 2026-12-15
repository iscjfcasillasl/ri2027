<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\EvaluadorPlantelResource\Pages;

use App\Filament\Admin\Resources\EvaluadorPlantelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEvaluadoresPlantel extends ListRecords
{
    protected static string $resource = EvaluadorPlantelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Registrar Nuevo Docente Evaluador'),
        ];
    }
}
