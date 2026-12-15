<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\SeguimientoPreRegistroResource\Pages;

use App\Filament\Admin\Resources\SeguimientoPreRegistroResource;
use App\Filament\Admin\Widgets\EstadisticasPreRegistroOverview;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListSeguimientoPreRegistros extends ListRecords
{
    protected static string $resource = SeguimientoPreRegistroResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportar_excel_global')
                ->label('Exportar Todo a Excel (.CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(route('exportar.pre_registros.excel'))
                ->openUrlInNewTab(),

            Action::make('exportar_pdf_global')
                ->label('Cédula Oficial PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->url(route('exportar.pre_registros.pdf'))
                ->openUrlInNewTab(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            EstadisticasPreRegistroOverview::class,
        ];
    }
}
