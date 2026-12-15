<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\EvaluadorPlantelResource\Pages;

use App\Filament\Admin\Resources\EvaluadorPlantelResource;
use App\Models\Docente;
use App\Models\HistorialDocentePlantel;
use App\Models\Persona;
use App\Models\User;
use App\Services\ActivacionCuentaService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateEvaluadorPlantel extends CreateRecord
{
    protected static string $resource = EvaluadorPlantelResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $curp = strtoupper(trim($data['curp']));

            // 1-3. Registrar identidad, perfil docente e histórico por SP 5FN
            DB::statement('CALL sp_guardar_evaluador_plantel(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $curp,
                trim($data['nombre']),
                trim($data['primer_apellido']),
                !empty($data['segundo_apellido']) ? trim($data['segundo_apellido']) : null,
                strtolower(trim($data['correo_electronico'])),
                !empty($data['telefono']) ? trim($data['telefono']) : null,
                $data['clave_plantel_adscripcion'],
                !empty($data['cedula_profesional']) ? trim($data['cedula_profesional']) : null,
                trim($data['especialidad']),
            ]);

            $docente = Docente::where('curp', $curp)->firstOrFail();

            // 4. Crear o preparar la cuenta de acceso
            $user = User::firstOrNew(['curp' => $curp]);
            $user->correo_acceso = strtolower(trim($data['correo_electronico']));
            if (!$user->exists) {
                $user->contrasena_hash = Hash::make(Str::random(32));
            }
            $user->codigo_rol = 'DOC_EVAL';
            $user->activo = true;
            $user->cuenta_confirmada = false;
            $user->save();

            // 5. Generar enlace de activación y confirmación de cuenta
            $activacionService = app(ActivacionCuentaService::class);
            $enlaceActivacion = $activacionService->generarEnlaceActivacion($user);

            Notification::make()
                ->title('Docente Evaluador Registrado')
                ->body("Se ha generado el enlace de activación para {$user->correo_acceso}:\n{$enlaceActivacion}")
                ->success()
                ->persistent()
                ->send();

            return $docente;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
