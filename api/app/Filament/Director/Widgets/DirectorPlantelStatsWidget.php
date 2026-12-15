<?php

declare(strict_types=1);

namespace App\Filament\Director\Widgets;

use App\Models\Examen;
use App\Models\Inscripcion;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DirectorPlantelStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $clavePlantel = $user?->clave_plantel_asignada;

        $queryInscripciones = Inscripcion::query();
        $queryExamenes = Examen::query();

        if ($clavePlantel) {
            $queryInscripciones->where('clave_plantel', $clavePlantel);
            $queryExamenes->where('clave_plantel_alumno', $clavePlantel);
        }

        $totalInscritos = (clone $queryInscripciones)->count();
        $validadas = (clone $queryInscripciones)->where('codigo_estado', 'CONF')->count();
        $pendientes = (clone $queryInscripciones)->where('codigo_estado', 'REG')->count();
        $examenesAsignados = $queryExamenes->count();

        return [
            Stat::make('Total Aspirantes del Plantel', (string) $totalInscritos)
                ->description('Alumnos registrados en Reto Iguana')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),

            Stat::make('Inscripciones Validadas', (string) $validadas)
                ->description('Aprobadas por la Dirección EMS')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('Inscripciones Pendientes', (string) $pendientes)
                ->description('En espera de revisión escolar')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Exámenes Asignados', (string) $examenesAsignados)
                ->description('Con Regla de Exclusión por Plantel')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('info'),
        ];
    }
}
