<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PreregistroResource\Pages;

use App\Actions\Participantes\RegistrarParticipanteAction;
use App\Filament\Admin\Resources\PreregistroResource;
use App\Models\Convocatoria;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePreregistro extends CreateRecord
{
    protected static string $resource = PreregistroResource::class;

    /**
     * Intercepta la creación de Filament para delegarla soberanamente al Stored Procedure.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data['cve_convocatoria'] = Convocatoria::query()
            ->where('activo', 1)
            ->value('codigo_convocatoria') ?? 'CONV2027';

        $action = app(RegistrarParticipanteAction::class);
        $folio = $action->execute($data, request()->ip() ?? '127.0.0.1');

        Notification::make()
            ->title('Registro exitoso en Base de Datos')
            ->body("Se generó el folio oficial de certamen: {$folio}")
            ->success()
            ->send();

        // Retorna la instancia leída desde la VISTA SQL (Zero-Trust Data Layer)
        return static::getModel()::where('folio_preregistro', $folio)->firstOrFail();
    }
}
