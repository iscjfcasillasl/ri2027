<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources;

use App\Filament\Director\Resources\InscripcionDirectorResource\Pages;
use App\Models\Inscripcion;
use App\Services\AsignadorExamenService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InscripcionDirectorResource extends Resource
{
    protected static ?string $model = Inscripcion::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Aspirantes de mi Plantel';

    protected static ?string $modelLabel = 'Aspirante Inscrito';

    protected static ?string $pluralModelLabel = 'Inscripciones de Alumnos EMS';

    protected static ?string $slug = 'inscripciones-plantel';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['alumno.persona', 'plantel', 'ejesInscritos', 'examenes', 'evaluacionesPsicometricas']);

        $user = auth()->user();

        // Si el usuario tiene un plantel asignado como Director, aislar estrictamente sus datos
        if ($user && $user->clave_plantel_asignada) {
            $query->where('clave_plantel', $user->clave_plantel_asignada);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('folio_inscripcion')
                    ->label('Folio de Inscripción')
                    ->disabled(),
                TextInput::make('curp_alumno')
                    ->label('CURP del Aspirante')
                    ->disabled(),
                TextInput::make('clave_plantel')
                    ->label('Clave CCT del Plantel')
                    ->disabled(),
                Select::make('codigo_estado')
                    ->label('Estado de Validación')
                    ->options([
                        'REG' => 'Registrada / Pendiente de Validación',
                        'CONF' => 'Confirmada / Validada',
                        'OBS' => 'Observada / Requiere Ajuste',
                        'CANC' => 'Cancelada',
                    ])
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_participante_evento')
                    ->label('Folio Evento')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->badge()
                    ->color('info')
                    ->placeholder('Pendiente'),

                TextColumn::make('folio_inscripcion')
                    ->label('Folio')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('curp_alumno')
                    ->label('CURP Aspirante')
                    ->searchable(),

                TextColumn::make('alumno.persona.nombre_completo')
                    ->label('Nombre del Alumno')
                    ->searchable(['nombre', 'primer_apellido', 'segundo_apellido']),

                TextColumn::make('plantel.nombre')
                    ->label('Plantel EMS')
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->plantel?->nombre),

                TextColumn::make('alumno.semestre')
                    ->label('Semestre')
                    ->alignCenter(),

                TextColumn::make('alumno.promedio_general')
                    ->label('Promedio')
                    ->alignCenter(),

                TextColumn::make('codigo_estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'CONF' => 'success',
                        'REG' => 'warning',
                        'OBS' => 'danger',
                        'CANC' => 'gray',
                        default => 'info',
                    }),

                TextColumn::make('examenes_count')
                    ->counts('examenes')
                    ->label('Exámenes')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),

                TextColumn::make('fecha_inscripcion')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('codigo_estado')
                    ->label('Estado de Inscripción')
                    ->options([
                        'REG' => 'Registrada',
                        'CONF' => 'Confirmada / Validada',
                        'OBS' => 'Observada',
                        'CANC' => 'Cancelada',
                    ]),
            ])
            ->actions([
                Action::make('validar')
                    ->label('Validar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validar Inscripción de Aspirante')
                    ->modalDescription('¿Confirma que los datos escolares y la adscripción al plantel son fidedignos?')
                    ->action(function (Inscripcion $record) {
                        $record->update(['codigo_estado' => 'CONF']);
                        $folio = app(\App\Services\RegistroParticipanteService::class)->asegurarFolioParticipante($record);

                        Notification::make()
                            ->title('Inscripción Validada y Folio Asignado')
                            ->body("El aspirante con folio {$record->folio_inscripcion} ha sido validado. Folio de Evento: {$folio}")
                            ->success()
                            ->send();
                    }),

                Action::make('asignar_examen')
                    ->label('Asignar Examen')
                    ->icon('heroicon-o-sparkles')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Asignar Examen con Exclusión Estricta')
                    ->modalDescription('Se generará el examen cronometrado garantizando que ningún reactivo provenga de docentes de su mismo plantel.')
                    ->visible(fn (Inscripcion $record) => $record->codigo_estado === 'CONF')
                    ->action(function (Inscripcion $record, AsignadorExamenService $asignador) {
                        $ejes = $record->ejesInscritos;
                        if ($ejes->isEmpty()) {
                            $ejeDefecto = \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')->value('codigo_eje') ?? 'MATEMATICAS';
                            $asignador->asignarExamenParaInscripcion($record->folio_inscripcion, (string) $ejeDefecto);
                        } else {
                            foreach ($ejes as $eje) {
                                $asignador->asignarExamenParaInscripcion($record->folio_inscripcion, $eje->codigo_eje);
                            }
                        }

                        Notification::make()
                            ->title('Examen Asignado con Éxito')
                            ->body("El examen cronometrado ha sido ensamblado aplicando la regla de exclusión por plantel.")
                            ->success()
                            ->send();
                    }),

                Action::make('observar')
                    ->label('Observar')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Inscripcion $record) {
                        $record->update(['codigo_estado' => 'OBS']);

                        Notification::make()
                            ->title('Inscripción Marcada como Observada')
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkAction::make('validar_lote')
                    ->label('Validar Seleccionados')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn ($records) => $records->each->update(['codigo_estado' => 'CONF'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInscripcionesDirector::route('/'),
        ];
    }
}
