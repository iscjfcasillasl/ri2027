<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources\DocentePlantelResource\Pages;

use App\Filament\Director\Resources\DocentePlantelResource;
use App\Models\Docente;
use App\Services\Planteles\DocentePlantelService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * F5 · Alta de docente por materia desde el panel Director (PLA-046).
 * Delegación total en {@see DocentePlantelService}; sólo se muestra el
 * correo y el enlace/token de activación (nunca contraseñas).
 */
class CreateDocentePlantel extends CreateRecord
{
    protected static string $resource = DocentePlantelResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $usuario = auth()->user();
        $convocatoria = DocentePlantelResource::convocatoriaActiva();
        $clavePlantel = DocentePlantelResource::clavePlantelDelUsuario();

        if ($usuario === null || $convocatoria === null || $clavePlantel === null) {
            throw ValidationException::withMessages([
                'data.curp' => 'No existe una convocatoria activa o un plantel asignado al director autenticado.',
            ]);
        }

        $persona = [
            'curp' => strtoupper(trim((string) $data['curp'])),
            'nombre' => trim((string) $data['nombre']),
            'primer_apellido' => trim((string) $data['primer_apellido']),
            'segundo_apellido' => filled($data['segundo_apellido'] ?? null) ? trim((string) $data['segundo_apellido']) : null,
            'correo_electronico' => strtolower(trim((string) $data['correo_electronico'])),
            'telefono' => filled($data['telefono'] ?? null) ? trim((string) $data['telefono']) : null,
            'cedula_profesional' => filled($data['cedula_profesional'] ?? null) ? trim((string) $data['cedula_profesional']) : null,
            'fecha_nacimiento' => filled($data['fecha_nacimiento'] ?? null) ? (string) $data['fecha_nacimiento'] : null,
            'codigo_genero' => filled($data['codigo_genero'] ?? null) ? (string) $data['codigo_genero'] : null,
        ];

        $materias = array_values(array_filter((array) ($data['materias'] ?? []), fn ($materia): bool => filled($materia)));

        try {
            $resumen = app(DocentePlantelService::class)->registrarEnConvocatoria(
                (string) $convocatoria->codigo_convocatoria,
                $clavePlantel,
                $persona,
                $materias,
                (string) $usuario->curp,
            );
        } catch (DomainException $excepcion) {
            Notification::make()
                ->title('No se pudo registrar al docente')
                ->body($excepcion->getMessage())
                ->danger()
                ->persistent()
                ->send();

            throw ValidationException::withMessages(['data.curp' => $excepcion->getMessage()]);
        }

        $cuerpo = "Docente: {$persona['nombre']} {$persona['primer_apellido']}\n"
            . "Correo de acceso: {$resumen['correo_acceso']}";

        $cuerpo .= ! empty($resumen['token_activacion'])
            ? "\nEnlace de activación: " . url('/activar-cuenta/' . $resumen['token_activacion'])
            : "\nLa cuenta de acceso ya existía: no se generó un token nuevo.";

        Notification::make()
            ->title('Docente registrado en la convocatoria')
            ->body($cuerpo)
            ->success()
            ->persistent()
            ->send();

        return Docente::query()->findOrFail($persona['curp']);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
