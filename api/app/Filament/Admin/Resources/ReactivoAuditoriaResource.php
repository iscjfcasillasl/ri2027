<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ReactivoAuditoriaResource\Pages;
use App\Models\Reactivo;
use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

use UnitEnum;

class ReactivoAuditoriaResource extends Resource
{
    protected static ?string $model = Reactivo::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static UnitEnum | string | null $navigationGroup = 'Comité Evaluador';

    protected static ?string $navigationLabel = 'Auditoría de Reactivos Críticos';

    protected static ?string $modelLabel = 'Reactivo';

    protected static ?string $pluralModelLabel = 'Banco de Reactivos y Auditoría Colegiada';

    protected static ?string $slug = 'auditoria-reactivos';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['asignatura', 'metrica', 'plantelAutor', 'opciones', 'autorDocente.persona']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('clave_reactivo')
                    ->label('Clave del Reactivo')
                    ->disabled(),

                TextInput::make('codigo_asignatura')
                    ->label('Asignatura')
                    ->disabled(),

                Textarea::make('planteamiento')
                    ->label('Planteamiento de la Pregunta')
                    ->rows(4)
                    ->disabled(),

                Textarea::make('justificacion')
                    ->label('Justificación Pedagógica y Técnica Colegiada')
                    ->rows(4)
                    ->helperText('Explicación formal del sustento científico de la respuesta correcta.'),

                Select::make('codigo_estado')
                    ->label('Estado Colegiado')
                    ->options([
                        'APRO' => 'Aprobado para Examen',
                        'REVI' => 'En Revisión por Comité',
                        'OBSO' => 'Dado de Baja / Obsoleto',
                        'BORR' => 'En Redacción',
                    ])
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clave_reactivo')
                    ->label('Clave')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('asignatura.nombre')
                    ->label('Asignatura')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('planteamiento')
                    ->label('Planteamiento')
                    ->limit(45)
                    ->tooltip(fn ($record) => $record->planteamiento)
                    ->searchable(),

                TextColumn::make('metrica.tasa_error')
                    ->label('% Error')
                    ->sortable()
                    ->formatStateUsing(function ($state, $record) {
                        $tasa = $record->metrica?->tasa_error;
                        if ($tasa === null) {
                            return '0.0%';
                        }
                        return number_format((float) $tasa, 1) . '%';
                    })
                    ->badge()
                    ->color(fn ($record) => ($record->metrica?->es_critico || (float) ($record->metrica?->tasa_error ?? 0) >= 75.0) ? 'danger' : 'success'),

                TextColumn::make('metrica.es_critico')
                    ->label('Alerta Psicométrica')
                    ->badge()
                    ->formatStateUsing(function ($state, $record) {
                        $esCritico = $record->metrica?->es_critico || ((float) ($record->metrica?->tasa_error ?? 0) >= 75.0);
                        return $esCritico ? 'CRÍTICO (≥75% Error)' : 'Estable';
                    })
                    ->color(fn ($record) => ($record->metrica?->es_critico || (float) ($record->metrica?->tasa_error ?? 0) >= 75.0) ? 'danger' : 'success'),

                TextColumn::make('metrica.total_aplicaciones')
                    ->label('Aplicado')
                    ->alignCenter()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? "{$state} veces" : '0'),

                TextColumn::make('codigo_estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'APRO' => 'success',
                        'REVI' => 'warning',
                        'OBSO' => 'danger',
                        'BORR' => 'gray',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'APRO' => 'Aprobado',
                        'REVI' => 'En Revisión',
                        'OBSO' => 'Baja / Obsoleto',
                        'BORR' => 'Borrador',
                        default => $state,
                    }),

                TextColumn::make('plantelAutor.nombre')
                    ->label('Plantel Autor')
                    ->limit(22)
                    ->tooltip(fn ($record) => $record->plantelAutor?->nombre ?? 'N/A'),

                TextColumn::make('autorDocente.persona.nombre_completo')
                    ->label('Docente Autor')
                    ->limit(20)
                    ->placeholder('N/A'),
            ])
            ->filters([
                Filter::make('solo_criticos')
                    ->label('Solo Reactivos Críticos (≥75% Error)')
                    ->query(fn (Builder $query): Builder => $query->whereHas('metrica', function (Builder $q) {
                        $q->where('es_critico', true)
                          ->orWhere('tasa_error', '>=', 75.0);
                    })),

                SelectFilter::make('codigo_estado')
                    ->label('Estado de Aprobación')
                    ->options([
                        'APRO' => 'Aprobado para Examen',
                        'REVI' => 'En Revisión por Comité',
                        'OBSO' => 'Dado de Baja / Obsoleto',
                        'BORR' => 'En Redacción',
                    ]),

                SelectFilter::make('codigo_asignatura')
                    ->label('Asignatura')
                    ->relationship('asignatura', 'nombre'),
            ])
            ->actions([
                Action::make('revision_colegiada')
                    ->label('Revisión Colegiada')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('primary')
                    ->modalHeading(fn (Reactivo $record) => "Auditoría Colegiada - Reactivo {$record->clave_reactivo}")
                    ->modalWidth('4xl')
                    ->form(fn (Reactivo $record) => [
                        Placeholder::make('planteamiento_vista')
                            ->label('Planteamiento del Reactivo')
                            ->content(function () use ($record) {
                                $imgHtml = !empty($record->ruta_imagen)
                                    ? "<div class='mt-2'><img src='" . e(asset($record->ruta_imagen)) . "' alt='Estímulo de pregunta' class='max-h-48 rounded-lg border object-contain'></div>"
                                    : '';
                                return new HtmlString(nl2br(e($record->planteamiento)) . $imgHtml);
                            }),

                        Placeholder::make('opciones_vista')
                            ->label('Opciones de Respuesta')
                            ->content(function () use ($record) {
                                $opcionesHtml = '<div class="space-y-2 mt-1">';
                                foreach ($record->opciones as $opcion) {
                                    $esCorrecta = $opcion->es_correcta;
                                    $clase = $esCorrecta 
                                        ? 'p-2 rounded bg-teal-50 border border-teal-300 font-semibold text-teal-800'
                                        : 'p-2 rounded bg-gray-50 border border-gray-200 text-gray-700';
                                    $marca = $esCorrecta ? ' [CORRECTA OFICIAL]' : '';
                                    $imgOp = !empty($opcion->ruta_imagen)
                                        ? "<div class='mt-1'><img src='" . e(asset($opcion->ruta_imagen)) . "' alt='Imagen opción' class='max-h-24 rounded border object-contain'></div>"
                                        : '';
                                    $opcionesHtml .= "<div class='{$clase}'><strong>Inciso {$opcion->letra_opcion}:</strong> " . e($opcion->texto_opcion) . " {$marca}{$imgOp}</div>";
                                }
                                $opcionesHtml .= '</div>';
                                return new HtmlString($opcionesHtml);
                            }),

                        Placeholder::make('metricas_auditoria')
                            ->label('Métricas Psicométricas Registradas')
                            ->content(function () use ($record) {
                                $metrica = $record->metrica;
                                $tasa = $metrica ? number_format((float) $metrica->tasa_error, 1) . '%' : 'Sin aplicaciones';
                                $aplicaciones = $metrica?->total_aplicaciones ?? 0;
                                $errores = $metrica?->total_errores ?? 0;
                                $aciertos = $metrica?->total_aciertos ?? 0;
                                $alerta = ($metrica?->es_critico || ((float) ($metrica?->tasa_error ?? 0) >= 75.0))
                                    ? '<span class="text-red-600 font-bold">ALERTA: Reactivo Crítico (Tasa de error ≥ 75%). Requiere revisión colegiada de redacción o ambigüedad.</span>'
                                    : '<span class="text-green-600 font-semibold">Parámetros psicométricos dentro de norma.</span>';

                                return new HtmlString("
                                    <div class='bg-amber-50 p-3 rounded-lg border border-amber-200 text-sm space-y-1'>
                                        <div><strong>Total Evaluaciones:</strong> {$aplicaciones} | <strong>Aciertos:</strong> {$aciertos} | <strong>Errores:</strong> {$errores}</div>
                                        <div><strong>Tasa de Error:</strong> {$tasa}</div>
                                        <div>{$alerta}</div>
                                    </div>
                                ");
                            }),

                        Textarea::make('justificacion')
                            ->label('Justificación Técnica / Argumentación de Respuesta')
                            ->rows(5)
                            ->default($record->justificacion)
                            ->helperText('Argumentación oficial del comité que sustenta la resolución correcta del problema.'),
                    ])
                    ->action(function (Reactivo $record, array $data) {
                        $record->justificacion = $data['justificacion'] ?? $record->justificacion;
                        $record->save();

                        Notification::make()
                            ->title('Justificación Colegiada Actualizada')
                            ->body("La justificación del reactivo {$record->clave_reactivo} ha sido guardada.")
                            ->success()
                            ->send();
                    }),

                Action::make('aprobar_reactivo')
                    ->label('Aprobar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aprobar Reactivo para Exámenes')
                    ->modalDescription('¿Confirma que este reactivo cumple con los estándares de validez del Comité Evaluador?')
                    ->action(function (Reactivo $record) {
                        $record->update([
                            'codigo_estado' => 'APRO',
                            'fecha_aprobacion' => now(),
                        ]);

                        Notification::make()
                            ->title('Reactivo Aprobado')
                            ->body("El reactivo {$record->clave_reactivo} ha sido aprobado para el banco activo.")
                            ->success()
                            ->send();
                    }),

                Action::make('marcar_revision')
                    ->label('En Revisión')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Reactivo $record) {
                        $record->update(['codigo_estado' => 'REVI']);

                        Notification::make()
                            ->title('Reactivo Puesto en Revisión')
                            ->warning()
                            ->send();
                    }),

                Action::make('dar_de_baja')
                    ->label('Dar de Baja')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Dar de Baja Reactivo por Falla Crítica o Sesgo')
                    ->modalDescription('El reactivo quedará excluido permanentemente del ensamble de exámenes.')
                    ->action(function (Reactivo $record) {
                        $record->update(['codigo_estado' => 'OBSO']);

                        Notification::make()
                            ->title('Reactivo Dado de Baja')
                            ->body("El reactivo {$record->clave_reactivo} ha sido catalogado como obsoleto.")
                            ->danger()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkAction::make('aprobar_lote')
                    ->label('Aprobación Colegiada Masiva')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update([
                            'codigo_estado' => 'APRO',
                            'fecha_aprobacion' => now(),
                        ]);

                        Notification::make()
                            ->title('Lote Aprobado')
                            ->body("Se han aprobado {$records->count()} reactivos colegiadamente.")
                            ->success()
                            ->send();
                    }),

                BulkAction::make('revision_lote')
                    ->label('Enviar Lote a Revisión')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update(['codigo_estado' => 'REVI']);

                        Notification::make()
                            ->title('Lote en Revisión')
                            ->body("Se han enviado {$records->count()} reactivos a revisión.")
                            ->warning()
                            ->send();
                    }),

                BulkAction::make('baja_lote')
                    ->label('Baja Masiva de Críticos')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each->update(['codigo_estado' => 'OBSO']);

                        Notification::make()
                            ->title('Baja Masiva Completada')
                            ->body("Se han dado de baja {$records->count()} reactivos.")
                            ->danger()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReactivosAuditoria::route('/'),
        ];
    }
}
