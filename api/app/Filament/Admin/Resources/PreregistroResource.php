<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PreregistroResource\Pages;
use App\Models\Vistas\VwPreregistroDetalle;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class PreregistroResource extends Resource
{
    // Modelo inmutable vinculado estrictamente a la vista SQL
    protected static ?string $model = VwPreregistroDetalle::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Inscripciones Plantel EMS';

    protected static ?string $modelLabel = 'Inscripción Oficial EMS';

    protected static ?string $pluralModelLabel = 'Inscripciones por Plantel EMS';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión Convocatoria';

    protected static ?int $navigationSort = 2;

    /**
     * Regla de Inmutabilidad Zero-Trust: Prohibido borrar registros desde la plataforma web.
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        $ejes = DB::table('vw_cat_ejes_conocimiento_activos')
            ->pluck('nombre', 'codigo_eje')
            ->toArray();

        return $schema
            ->components([
                TextInput::make('curp')
                    ->label('CURP Oficial (18 posiciones)')
                    ->required()
                    ->length(18)
                    ->extraInputAttributes(['class' => 'uppercase font-mono']),

                TextInput::make('nombres')
                    ->label('Nombre(s)')
                    ->required()
                    ->maxLength(80)
                    ->extraInputAttributes(['class' => 'uppercase']),

                TextInput::make('primer_apellido')
                    ->label('Primer Apellido')
                    ->required()
                    ->maxLength(60)
                    ->extraInputAttributes(['class' => 'uppercase']),

                TextInput::make('segundo_apellido')
                    ->label('Segundo Apellido')
                    ->maxLength(60)
                    ->extraInputAttributes(['class' => 'uppercase']),

                TextInput::make('correo_electronico')
                    ->label('Correo Electrónico')
                    ->email()
                    ->required()
                    ->maxLength(120),

                TextInput::make('telefono_contacto')
                    ->label('Teléfono (10 dígitos)')
                    ->tel()
                    ->required()
                    ->length(10),

                Select::make('cve_institucion')
                    ->label('Plantel de Procedencia')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => DB::table('vw_planteles_medio_superior_detalle')
                        ->where('activo', 1)
                        ->whereNull('deleted_at')
                        ->where(function ($q) use ($search): void {
                            $q->where('nombre_plantel', 'like', "%{$search}%")
                                ->orWhere('clave_plantel', 'like', "%{$search}%");
                        })
                        ->orderBy('nombre_plantel')
                        ->limit(50)
                        ->pluck('nombre_plantel', 'clave_plantel')
                        ->toArray())
                    ->getOptionLabelUsing(fn ($value): ?string => $value
                        ? (DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $value)->value('nombre_plantel') ?? (string) $value)
                        : null)
                    ->required(),

                Select::make('cve_categoria')
                    ->label('Categoría / Eje Oficial')
                    ->options($ejes)
                    ->required(),

                TextInput::make('nombre_equipo')
                    ->label('Nombre del Equipo')
                    ->default('Equipo Oficial')
                    ->maxLength(80)
                    ->extraInputAttributes(['class' => 'uppercase']),

                TextInput::make('nombre_asesor')
                    ->label('Docente Asesor')
                    ->maxLength(120)
                    ->extraInputAttributes(['class' => 'uppercase']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_preregistro')
                    ->label('Folio')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('curp')
                    ->label('CURP')
                    ->fontFamily('mono')
                    ->searchable(),

                TextColumn::make('nombre_completo')
                    ->label('Aspirante / Participante')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('nombre_institucion')
                    ->label('Plantel de Origen')
                    ->limit(30)
                    ->wrap(),

                TextColumn::make('siglas_subsistema')
                    ->label('Subsistema')
                    ->badge()
                    ->color('info'),

                TextColumn::make('nombre_categoria')
                    ->label('Eje / Categoría')
                    ->badge()
                    ->color('success'),

                TextColumn::make('estado_registro')
                    ->label('Estado')
                    ->badge()
                    ->colors([
                        'warning' => 'IR',
                        'success' => 'CF',
                        'danger' => 'IC',
                    ]),

                TextColumn::make('fecha_registro')
                    ->label('Fecha Registro')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('fecha_registro', 'desc')
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPreregistros::route('/'),
            'create' => Pages\CreatePreregistro::route('/create'),
            'view' => Pages\ViewPreregistro::route('/{record}'),
        ];
    }
}
