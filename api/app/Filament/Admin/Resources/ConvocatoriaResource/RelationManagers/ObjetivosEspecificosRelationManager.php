<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ObjetivosEspecificosRelationManager extends RelationManager
{
    protected static string $relationship = 'objetivosEspecificos';

    protected static ?string $title = 'Objetivos Específicos (5NF)';

    protected static ?string $modelLabel = 'Objetivo Específico';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('orden')
                    ->label('Orden de Presentación')
                    ->numeric()
                    ->default(1)
                    ->required(),

                Textarea::make('objetivo_especifico')
                    ->label('Descripción del Objetivo Específico')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('objetivo_especifico')
            ->columns([
                TextColumn::make('orden')
                    ->label('Orden')
                    ->sortable()
                    ->width('80px'),

                TextColumn::make('objetivo_especifico')
                    ->label('Objetivo Específico / Particular')
                    ->wrap()
                    ->searchable(),
            ])
            ->defaultSort('orden', 'asc')
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo Objetivo'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
