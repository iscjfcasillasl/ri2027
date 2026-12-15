<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources;

use App\Filament\Director\Resources\ValidacionAspiranteResource\Pages;
use App\Models\Inscripcion;
use App\Services\Planteles\CoordinadorPlantelService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * F5 · Validación de aspirantes por el coordinador de plantel (PLA-046).
 *
 * - Visible para coordinadores de plantel (COORD) y administración.
 * - La tabla se lee de la vista `vw_alumnos_coordinador_plantel` (sólo lectura)
 *   acotada a la convocatoria activa y al plantel del coordinador vigente.
 * - Toda escritura se delega a {@see CoordinadorPlantelService::validarInscripcion()}
 *   (estado CONF + número de control EMS + auditoría), nunca al ORM sobre la vista.
 */
class ValidacionAspiranteResource extends Resource
{
    protected static ?string $model = Inscripcion::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión de Plantel';

    protected static ?string $navigationLabel = 'Validación de Aspirantes';

    protected static ?string $modelLabel = 'Aspirante por Validar';

    protected static ?string $pluralModelLabel = 'Aspirantes por Validar';

    protected static ?string $slug = 'validacion-aspirantes';

    public static function canViewAny(): bool
    {
        return static::tieneRol(['COORD', 'ADM', 'SUPER_ADMIN']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Convocatoria vigente con la que opera el panel (memoizada por petición HTTP).
     */
    public static function convocatoriaActiva(): ?object
    {
        static $porRequest = [];
        $reqId = spl_object_id(request());
        if (array_key_exists($reqId, $porRequest)) {
            return $porRequest[$reqId];
        }

        return $porRequest[$reqId] = DB::table('vw_convocatorias_activas')
            ->orderByDesc('anio')
            ->orderByDesc('fecha_evento')
            ->orderByDesc('codigo_convocatoria')
            ->first();
    }

    /**
     * Periodo vigente del coordinador autenticado (memoizado por petición y CURP).
     *
     * @return array<string, mixed>|null
     */
    public static function coordinadorVigente(): ?array
    {
        static $porRequest = [];
        $usuario = auth()->user();

        if ($usuario === null) {
            return null;
        }

        $llave = spl_object_id(request()) . '|' . (string) $usuario->curp;
        if (array_key_exists($llave, $porRequest)) {
            return $porRequest[$llave];
        }

        try {
            return $porRequest[$llave] = app(CoordinadorPlantelService::class)->coordinadorVigente((string) $usuario->curp);
        } catch (DomainException) {
            return $porRequest[$llave] = null;
        }
    }

    public static function getEloquentQuery(): Builder
    {
        // Lectura exclusiva sobre la vista; los CCT y folios se resuelven con el
        // alias `inscripciones` para conservar la clave primaria del modelo.
        $query = Inscripcion::query()->from('vw_alumnos_coordinador_plantel as inscripciones');

        $convocatoria = static::convocatoriaActiva();

        if ($convocatoria === null) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('inscripciones.codigo_convocatoria', $convocatoria->codigo_convocatoria);

        // La administración consulta toda la convocatoria; el coordinador sólo su plantel vigente.
        if (static::tieneRol(['ADM', 'SUPER_ADMIN'])) {
            return $query;
        }

        $periodo = static::coordinadorVigente();

        if ($periodo === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('inscripciones.clave_plantel', $periodo['clave_plantel']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_inscripcion')
                    ->label('Folio')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('nombre_completo')
                    ->label('Nombre del Aspirante')
                    ->searchable(['nombre', 'primer_apellido', 'segundo_apellido'])
                    ->sortable(),

                TextColumn::make('curp_alumno')
                    ->label('CURP')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('nombre_plantel')
                    ->label('Plantel EMS')
                    ->limit(28)
                    ->tooltip(fn (Inscripcion $record): ?string => $record->nombre_plantel),

                TextColumn::make('nombre_convocatoria')
                    ->label('Convocatoria')
                    ->limit(24)
                    ->toggleable(),

                TextColumn::make('estado_inscripcion')
                    ->label('Estado')
                    ->badge()
                    ->color(fn ($state): string => match ((string) $state) {
                        'CONF' => 'success',
                        'REG' => 'warning',
                        'OB' => 'danger',
                        'IC' => 'gray',
                        default => 'info',
                    })
                    ->formatStateUsing(fn ($state): string => match ((string) $state) {
                        'CONF' => 'Confirmada',
                        'REG' => 'Registrada',
                        'OB' => 'Observada',
                        'IC' => 'Cancelada',
                        default => (string) $state,
                    }),

                TextColumn::make('numero_control_ems')
                    ->label('Número de Control')
                    ->badge()
                    ->color(fn ($state): string => filled($state) ? 'success' : 'gray')
                    ->placeholder('Sin asignar')
                    ->copyable(),

                TextColumn::make('ejes_inscritos')
                    ->label('Ejes inscritos')
                    ->limit(28)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('folio_inscripcion')
            ->recordUrl(null)
            ->filters([
                SelectFilter::make('estado_inscripcion')
                    ->label('Estado de la inscripción')
                    ->options([
                        'REG' => 'Registrada',
                        'CONF' => 'Confirmada',
                        'OB' => 'Observada',
                        'IC' => 'Cancelada',
                    ]),
            ])
            ->actions([
                Action::make('validar_identidad')
                    ->label('Validar identidad y asignar número de control')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->schema([
                        TextInput::make('numero_control_ems')
                            ->label('Número de control EMS')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('Ej. ITNN-2027-0001')
                            ->helperText('Único por plantel; se resguarda con historial y auditoría.'),
                    ])
                    ->modalHeading('Validar identidad del aspirante')
                    ->modalDescription('Se confirma que el aspirante pertenece a su plantel y se registra su número de control EMS (estado CONF).')
                    ->modalSubmitActionLabel('Validar y asignar')
                    ->visible(fn (Inscripcion $record): bool => static::coordinadorVigente() !== null
                        && (string) $record->estado_inscripcion !== 'CONF')
                    ->action(function (array $data, Inscripcion $record): void {
                        try {
                            $resultado = app(CoordinadorPlantelService::class)->validarInscripcion(
                                (string) $record->folio_inscripcion,
                                (string) auth()->user()?->curp,
                                ['numero_control_ems' => $data['numero_control_ems'] ?? null],
                            );

                            Notification::make()
                                ->title('Inscripción validada y número de control asignado')
                                ->body("Folio {$resultado['folio']} confirmado. Número de control EMS: {$resultado['numero_control_ems']}.")
                                ->success()
                                ->send();
                        } catch (DomainException $excepcion) {
                            Notification::make()
                                ->title('No se pudo validar la inscripción')
                                ->body($excepcion->getMessage())
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('observar')
                    ->label('Observar')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Marcar inscripción como observada')
                    ->modalDescription('El aspirante quedará con estado OB y deberá corregir sus datos antes de la validación.')
                    ->visible(fn (Inscripcion $record): bool => static::coordinadorVigente() !== null
                        && (string) $record->estado_inscripcion !== 'CONF')
                    ->action(function (Inscripcion $record): void {
                        DB::statement('CALL sp_observar_inscripcion(?)', [$record->folio_inscripcion]);

                        Notification::make()
                            ->title('Inscripción marcada como observada')
                            ->body("El aspirante con folio {$record->folio_inscripcion} requiere corrección de datos.")
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListValidacionAspirantes::route('/'),
        ];
    }

    /**
     * @param  array<int, string>  $roles
     */
    protected static function tieneRol(array $roles): bool
    {
        $usuario = auth()->user();

        return $usuario !== null && in_array((string) $usuario->codigo_rol, $roles, true);
    }
}
