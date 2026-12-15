<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\Pages;

use App\Filament\Admin\Resources\ConvocatoriaResource;
use Filament\Resources\Pages\EditRecord;

class EditConvocatoria extends EditRecord
{
    protected static string $resource = ConvocatoriaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function afterSave(): void
    {
        try {
            $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_CONVOCATORIAS);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            app(\App\Services\ConvocatoriaPublicadaService::class)->invalidarCache();
            \App\Models\PerfilColorConvocatoria::invalidarCache();
        } catch (\Throwable) {
            // Sin caché activa
        }
    }
}
