<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\DocumentoExpedidoResource\Pages;

use App\Filament\Admin\Resources\DocumentoExpedidoResource;
use App\Models\DocumentoExpedido;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateDocumentoExpedido extends CreateRecord
{
    protected static string $resource = DocumentoExpedidoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $curpExpedidor = auth()->user()?->curp ?? 'ADMI010101HNNSXX01';

        $res = DB::select('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @folio, @sello, @qr)', [
            $data['codigo_plantilla'],
            $data['tipo_destinatario'],
            $data['curp_destinatario'] ?? null,
            $data['clave_plantel_destinatario'] ?? null,
            strtoupper(trim($data['nombre_impreso_destinatario'])),
            trim($data['texto_distincion']),
            $curpExpedidor,
        ]);

        $folio = $res[0]->folio ?? null;

        return DocumentoExpedido::findOrFail($folio);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
