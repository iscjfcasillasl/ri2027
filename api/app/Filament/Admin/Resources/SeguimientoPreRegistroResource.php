<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SeguimientoPreRegistroResource\Pages;
use App\Mail\NotificacionPreRegistroMailable;
use App\Models\Inscripcion;
use App\Models\PlantelMedioSuperior;
use App\Models\Subsistema;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

class SeguimientoPreRegistroResource extends Resource
{
    protected static ?string $model = Inscripcion::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static UnitEnum | string | null $navigationGroup = 'Comité Organizador';

    protected static ?string $navigationLabel = 'Seguimiento Pre-Registros';

    protected static ?string $modelLabel = 'Inscripción Institucional EMS';

    protected static ?string $pluralModelLabel = 'Inscripciones por Plantel EMS';

    protected static ?string $slug = 'seguimiento-pre-registros';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'alumno.persona',
                'alumno.cuentaAcceso',
                'plantel.subsistema',
                'convocatoria',
                'evaluacionesPsicometricas'
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_inscripcion')
                    ->label('Folio Oficial')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->color('primary'),

                TextColumn::make('curp_alumno')
                    ->label('CURP')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('alumno.persona.nombre_completo')
                    ->label('Nombre del Aspirante')
                    ->searchable(['nombre', 'primer_apellido', 'segundo_apellido'])
                    ->sortable(),

                TextColumn::make('plantel.nombre')
                    ->label('Plantel de Procedencia')
                    ->searchable()
                    ->limit(24)
                    ->tooltip(fn ($record) => $record->plantel?->nombre ?? 'N/A'),

                TextColumn::make('plantel.subsistema.siglas')
                    ->label('Subsistema')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('alumno.semestre')
                    ->label('Semestre')
                    ->badge()
                    ->color(fn ($state) => $state == 6 ? 'warning' : 'gray')
                    ->formatStateUsing(fn ($state) => $state ? "{$state}º Sem" : 'N/A')
                    ->sortable(),

                TextColumn::make('codigo_convocatoria')
                    ->label('Convocatoria')
                    ->badge()
                    ->color('success'),

                TextColumn::make('fecha_inscripcion')
                    ->label('Fecha Pre-Registro')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('codigo_estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'CONF' => 'success',
                        'REG' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'CONF' => 'Confirmada',
                        'REG' => 'Pre-Registrado',
                        default => $state,
                    }),
            ])
            ->filters([
                SelectFilter::make('codigo_convocatoria')
                    ->label('Convocatoria')
                    ->options([
                        'CONV2027' => 'Edición 2027',
                        'CONV-2026' => 'Edición 2026',
                    ]),

                SelectFilter::make('clave_plantel')
                    ->label('Plantel EMS')
                    ->searchable()
                    ->relationship('plantel', 'nombre'),
            ])
            ->actions([
                Action::make('reenviar_correo')
                    ->label('Reenviar Notificación')
                    ->icon('heroicon-o-envelope')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Reenviar Notificación Institucional de Pre-Registro')
                    ->modalDescription('Se enviará nuevamente el correo oficial con el folio y el enlace de diagnóstico vocacional.')
                    ->action(function (Inscripcion $record) {
                        $persona = $record->alumno?->persona;
                        $correo = $record->alumno?->cuentaAcceso?->correo_acceso ?? $persona?->correo_electronico;

                        if (!$correo) {
                            Notification::make()
                                ->title('Sin Correo Registrado')
                                ->body('El alumno no cuenta con un correo electrónico asociado.')
                                ->warning()
                                ->send();
                            return;
                        }

                        try {
                            Mail::to($correo)->send(new NotificacionPreRegistroMailable(
                                $persona?->nombre_completo ?? 'Aspirante',
                                $record->curp_alumno,
                                $record->folio_inscripcion,
                                $record->plantel?->nombre ?? 'Plantel EMS',
                                url("/evaluacion-vocacional/{$record->folio_inscripcion}")
                            ));

                            Notification::make()
                                ->title('Notificación Enviada')
                                ->body("Se envió el correo institucional a: {$correo}")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error en el Envío')
                                ->body('No fue posible conectar con el servidor de correo institucional.')
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('ver_diagnostico')
                    ->label('Diagnóstico Vocacional')
                    ->icon('heroicon-o-academic-cap')
                    ->color('success')
                    ->url(fn (Inscripcion $record) => url("/evaluacion-vocacional/{$record->folio_inscripcion}"))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSeguimientoPreRegistros::route('/'),
        ];
    }
}
