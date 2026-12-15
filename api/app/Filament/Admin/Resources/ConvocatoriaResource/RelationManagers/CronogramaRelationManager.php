<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CronogramaRelationManager extends RelationManager
{
    protected static string $relationship = 'cronogramaRelacional';

    protected static ?string $title = 'Periodos y Fases Oficiales de la Convocatoria';

    protected static ?string $modelLabel = 'Periodo / Fase de Convocatoria';

    protected static ?string $pluralModelLabel = 'Periodos y Fases de Convocatoria';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo_cronograma')
                    ->label('Clave / Código del Cronograma')
                    ->required()
                    ->maxLength(30)
                    ->default(fn () => 'CRON-' . date('Y') . '-' . strtoupper(Str::random(4)))
                    ->disabled(fn (string $operation): bool => $operation === 'edit'),

                Select::make('codigo_tipo_actividad')
                    ->label('Tipo de Actividad / Fase Oficial')
                    ->relationship('tipoActividad', 'nombre')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('titulo_actividad')
                    ->label('Título de la Actividad')
                    ->required()
                    ->maxLength(150),

                DatePicker::make('fecha_inicio')
                    ->label('Fecha de Inicio')
                    ->required(),

                DatePicker::make('fecha_fin')
                    ->label('Fecha de Conclusión')
                    ->required()
                    ->afterOrEqual('fecha_inicio')
                    ->helperText('Debe ser igual o posterior a la fecha de inicio (Constraint chk_cronograma_fechas)'),

                Select::make('modalidad')
                    ->label('Modalidad')
                    ->options([
                        'EN_LINEA' => 'En Línea / Virtual',
                        'PRESENCIAL' => 'Presencial',
                        'HIBRIDA' => 'Híbrida',
                    ])
                    ->default('EN_LINEA')
                    ->required(),

                TextInput::make('sede_o_enlace')
                    ->label('Sede Presencial o Enlace Virtual')
                    ->maxLength(255),

                TextInput::make('orden')
                    ->label('Orden de Ejecución')
                    ->numeric()
                    ->default(1)
                    ->required(),

                Toggle::make('es_hito_critico')
                    ->label('Hito Crítico Institucional')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo_actividad')
            ->columns([
                TextColumn::make('orden')
                    ->label('Orden')
                    ->sortable()
                    ->width('70px'),

                TextColumn::make('titulo_actividad')
                    ->label('Actividad Oficial')
                    ->weight('bold')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('tipoActividad.nombre')
                    ->label('Fase Oficial')
                    ->badge()
                    ->color('info'),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Conclusión')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('modalidad')
                    ->label('Modalidad')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'PRESENCIAL' => 'warning',
                        'HIBRIDA' => 'success',
                        default => 'primary',
                    }),

                IconColumn::make('es_hito_critico')
                    ->label('Hito Crítico')
                    ->boolean(),
            ])
            ->defaultSort('orden', 'asc')
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar Actividad'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
