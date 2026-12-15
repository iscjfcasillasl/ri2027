<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Models\Alumno;
use App\Models\Inscripcion;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EstadisticasPreRegistroOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $totalPreRegistros = Inscripcion::count();
        $preRegistros2027 = Inscripcion::where('codigo_convocatoria', 'CONV2027')->count();
        
        $candidatos6to = Inscripcion::whereHas('alumno', function ($q) {
            $q->where('semestre', 6);
        })->count();

        $plantelesRepresentados = Inscripcion::distinct('clave_plantel')->count('clave_plantel');

        return [
            Stat::make('Total Pre-Registros', (string) $totalPreRegistros)
                ->description('Aspirantes registrados en el sistema')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),

            Stat::make('Edición 2027 Activa', (string) $preRegistros2027)
                ->description('Inscripciones CONV2027')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('success'),

            Stat::make('Candidatos 6º Semestre', (string) $candidatos6to)
                ->description('Pase directo y beca 100% ITNN')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('warning'),

            Stat::make('Planteles Concursantes', (string) $plantelesRepresentados)
                ->description('Escuelas EMS participantes')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('info'),
        ];
    }
}
