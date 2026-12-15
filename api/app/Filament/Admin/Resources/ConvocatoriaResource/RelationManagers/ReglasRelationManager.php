<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReglasRelationManager extends RelationManager
{
    protected static string $relationship = 'convocatoriaReglas';

    protected static ?string $title = 'Reglas y Lineamientos Oficiales (5NF)';

    protected static ?string $modelLabel = 'Regla Asignada';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('codigo_regla')
                    ->label('Regla / Lineamiento Oficial del Catálogo')
                    ->relationship('regla', 'titulo')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('orden')
                    ->label('Orden de Aparición')
                    ->numeric()
                    ->default(1)
                    ->required(),

                Toggle::make('es_obligatoria')
                    ->label('Regla Obligatoria / Excluyente')
                    ->default(true),

                TextInput::make('parametro_especifico')
                    ->label('Parámetro / Especificación (ej. Máx. 3 alumnos por equipo)')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('codigo_regla')
            ->columns([
                TextColumn::make('orden')
                    ->label('Orden')
                    ->sortable()
                    ->width('70px'),

                TextColumn::make('regla.categoria')
                    ->label('Categoría')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('regla.titulo')
                    ->label('Regla Oficial')
                    ->wrap()
                    ->searchable()
                    ->weight('bold'),

                IconColumn::make('es_obligatoria')
                    ->label('Obligatoria')
                    ->boolean(),

                TextColumn::make('parametro_especifico')
                    ->label('Parámetro Específico')
                    ->placeholder('N/A')
                    ->wrap(),
            ])
            ->defaultSort('orden', 'asc')
            ->headerActions([
                CreateAction::make()
                    ->label('Asignar Regla'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
