<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources\InscripcionDirectorResource\Pages;

use App\Filament\Director\Resources\InscripcionDirectorResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListInscripcionesDirector extends ListRecords
{
    protected static string $resource = InscripcionDirectorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportar_excel')
                ->label('Exportar a Excel (.CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(route('exportar.pre_registros.excel'))
                ->openUrlInNewTab(),

            Action::make('exportar_pdf')
                ->label('Cédula Oficial para Impresión (PDF)')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->url(route('exportar.pre_registros.pdf'))
                ->openUrlInNewTab(),
        ];
    }
}
