<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ConvocatoriaResource\Pages;
use App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;
use App\Models\Convocatoria;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ConvocatoriaResource extends Resource
{
    protected static ?string $model = Convocatoria::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Convocatoria Oficial';

    protected static ?string $modelLabel = 'Convocatoria';

    protected static ?string $pluralModelLabel = 'Convocatorias Oficiales';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión Convocatoria';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo_convocatoria')
                    ->label('Código Oficial')
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->required()
                    ->maxLength(20),

                TextInput::make('nombre')
                    ->label('Nombre del Evento')
                    ->required()
                    ->maxLength(120),

                TextInput::make('anio')
                    ->label('Año')
                    ->numeric()
                    ->required(),

                TextInput::make('lema')
                    ->label('Lema Oficial')
                    ->maxLength(200)
                    ->placeholder('Descubre tu talento, impulsa tu futuro'),

                TextInput::make('periodo')
                    ->label('Periodo')
                    ->maxLength(50)
                    ->placeholder('Enero - Junio 2027'),

                TextInput::make('institucion_convocante')
                    ->label('Institución Convocante')
                    ->maxLength(150),

                TextInput::make('sede_campus')
                    ->label('Sede de la Gran Final')
                    ->maxLength(120),

                Textarea::make('objetivo_general')
                    ->label('Objetivo General')
                    ->rows(4)
                    ->required(),

                DatePicker::make('fecha_inicio_inscripcion')
                    ->label('Inicio de Pre-Registro'),

                DatePicker::make('fecha_cierre_inscripcion')
                    ->label('Cierre de Pre-Registro'),

                DatePicker::make('fecha_evento')
                    ->label('Fecha Gran Final'),

                TextInput::make('correo_contacto')
                    ->label('Correo Oficial de Contacto')
                    ->email()
                    ->maxLength(120),

                TextInput::make('sitio_web')
                    ->label('Sitio Web')
                    ->url()
                    ->maxLength(200),

                Toggle::make('es_gratuita')
                    ->label('Inscripción 100% Gratuita')
                    ->default(true),

                Toggle::make('activo')
                    ->label('Publicada y Activa en el Portal')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_convocatoria')
                    ->label('Código')
                    ->fontFamily('mono')
                    ->sortable()
                    ->searchable()
                    ->width('130px'),

                TextColumn::make('nombre')
                    ->label('Convocatoria')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable()
                    ->alignCenter()
                    ->width('80px'),

                TextColumn::make('periodo')
                    ->label('Periodo')
                    ->alignCenter()
                    ->width('160px'),

                TextColumn::make('sede_campus')
                    ->label('Sede')
                    ->wrap(),

                IconColumn::make('es_gratuita')
                    ->label('Gratuita')
                    ->boolean()
                    ->alignCenter()
                    ->width('90px'),

                IconColumn::make('activo')
                    ->label('Activa')
                    ->boolean()
                    ->alignCenter()
                    ->width('90px'),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PlantelesParticipantesRelationManager::class,
            RelationManagers\ComiteRelationManager::class,
            RelationManagers\ObjetivosEspecificosRelationManager::class,
            RelationManagers\ReglasRelationManager::class,
            RelationManagers\CronogramaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConvocatorias::route('/'),
            'edit' => Pages\EditConvocatoria::route('/{record}/edit'),
        ];
    }
}
