<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;

use App\Models\CatCargoComite;
use App\Models\DetConvocatoriaComite;
use App\Models\Persona;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ComiteRelationManager extends RelationManager
{
    protected static string $relationship = 'comite';

    protected static ?string $title = 'Comité del Evento (Organizador, Evaluador y Técnico)';

    protected static ?string $modelLabel = 'Integrante del Comité';

    protected static ?string $pluralModelLabel = 'Integrantes del Comité';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('es_nueva_persona')
                    ->label('¿La persona no está registrada en el sistema? (Dar de alta en personas)')
                    ->default(false)
                    ->live()
                    ->columnSpanFull(),

                Select::make('curp')
                    ->label('Seleccionar Persona Registrada en la Plataforma')
                    ->options(fn () => Persona::query()
                        ->selectRaw("curp, CONCAT(curp, ' — ', nombre, ' ', primer_apellido, IFNULL(CONCAT(' ', segundo_apellido), '')) as full_name")
                        ->orderBy('primer_apellido')
                        ->limit(200)
                        ->pluck('full_name', 'curp'))
                    ->searchable()
                    ->required(fn ($get) => !$get('es_nueva_persona'))
                    ->hidden(fn ($get) => (bool) $get('es_nueva_persona'))
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->columnSpanFull(),

                Grid::make(2)
                    ->schema([
                        TextInput::make('nuevo_curp')
                            ->label('CURP Oficial (18 caracteres)')
                            ->length(18)
                            ->required(fn ($get) => (bool) $get('es_nueva_persona'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('nuevo_nombre')
                            ->label('Nombre(s)')
                            ->required(fn ($get) => (bool) $get('es_nueva_persona'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('nuevo_primer_apellido')
                            ->label('Primer Apellido')
                            ->required(fn ($get) => (bool) $get('es_nueva_persona'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('nuevo_segundo_apellido')
                            ->label('Segundo Apellido')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('nuevo_correo')
                            ->label('Correo Electrónico Oficial')
                            ->email()
                            ->required(fn ($get) => (bool) $get('es_nueva_persona')),

                        TextInput::make('nuevo_telefono')
                            ->label('Teléfono de Contacto (10 dígitos)')
                            ->tel(),
                    ])
                    ->hidden(fn ($get) => !(bool) $get('es_nueva_persona')),

                Grid::make(3)
                    ->schema([
                        Select::make('cve_cargo_comite')
                            ->label('Cargo en el Comité')
                            ->options(fn () => CatCargoComite::query()
                                ->where('es_activo', true)
                                ->orderBy('orden_jerarquico')
                                ->pluck('nombre_cargo', 'cve_cargo_comite'))
                            ->required()
                            ->searchable()
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->columnSpan(2),

                        TextInput::make('grado_academico')
                            ->label('Grado Académico')
                            ->default('M.C.')
                            ->placeholder('Ej. DR., M.C., ING., LIC.')
                            ->required()
                            ->maxLength(25),
                    ]),

                Grid::make(3)
                    ->schema([
                        TextInput::make('departamento_adscripcion')
                            ->label('Departamento o Área de Adscripción')
                            ->default('Depto. de Ciencias Básicas')
                            ->required()
                            ->maxLength(120)
                            ->columnSpan(2),

                        TextInput::make('orden_firma')
                            ->label('Orden de Firma / Jerarquía')
                            ->numeric()
                            ->default(1)
                            ->required(),
                    ]),

                Toggle::make('es_activo')
                    ->label('Integrante Activo en esta Convocatoria')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('curp')
            ->columns([
                TextColumn::make('orden_firma')
                    ->label('Orden')
                    ->sortable()
                    ->alignCenter()
                    ->width('70px'),

                TextColumn::make('integrante_nombre')
                    ->label('Integrante')
                    ->getStateUsing(fn (Model $record): string => $record->nombre_completo)
                    ->searchable(false)
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('curp')
                    ->label('CURP')
                    ->fontFamily('mono')
                    ->searchable()
                    ->width('160px'),

                TextColumn::make('cargo.nombre_cargo')
                    ->label('Cargo en Comité')
                    ->badge()
                    ->color('primary')
                    ->wrap(),

                TextColumn::make('cargo.tipoComite.nombre_tipo')
                    ->label('Tipo de Comité')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Comité Evaluador / Jurado' => 'warning',
                        'Comité Organizador' => 'info',
                        'Comité Honorífico / Presidium' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('departamento_adscripcion')
                    ->label('Adscripción')
                    ->wrap()
                    ->limit(35),

                IconColumn::make('cargo.aparece_en_constancias')
                    ->label('Firma Constancias')
                    ->boolean()
                    ->alignCenter()
                    ->width('110px'),

                IconColumn::make('es_activo')
                    ->label('Activo')
                    ->boolean()
                    ->alignCenter()
                    ->width('80px'),
            ])
            ->defaultSort('orden_firma', 'asc')
            ->filters([
                SelectFilter::make('cve_cargo_comite')
                    ->label('Filtrar por Cargo')
                    ->options(fn () => CatCargoComite::query()->pluck('nombre_cargo', 'cve_cargo_comite')),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar Integrante al Comité')
                    ->modalHeading('Registrar Integrante del Comité en Modal Asíncrono')
                    ->modalWidth('2xl')
                    ->using(function (array $data, RelationManager $livewire): Model {
                        return DB::transaction(function () use ($data, $livewire) {
                            $cveConvocatoria = $livewire->getOwnerRecord()->codigo_convocatoria;

                            $curpFinal = !empty($data['es_nueva_persona'])
                                ? strtoupper(trim($data['nuevo_curp']))
                                : strtoupper(trim($data['curp']));

                            // 1. Si es nueva persona, registrar en entidad maestra personas por SP
                            if (!empty($data['es_nueva_persona'])) {
                                DB::statement('CALL sp_guardar_aspirante_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                                    $curpFinal,
                                    strtoupper(trim($data['nuevo_nombre'])),
                                    strtoupper(trim($data['nuevo_primer_apellido'])),
                                    !empty($data['nuevo_segundo_apellido']) ? strtoupper(trim($data['nuevo_segundo_apellido'])) : null,
                                    null,
                                    null,
                                    $data['nuevo_telefono'] ?? null,
                                    strtolower(trim($data['nuevo_correo'])),
                                    null,
                                    null,
                                    null,
                                    null,
                                    null,
                                ]);
                            }

                            // 2. Ejecutar Stored Procedure sp_registrar_integrante_comite
                            DB::select('CALL sp_registrar_integrante_comite(?, ?, ?, ?, ?, ?, ?)', [
                                $cveConvocatoria,
                                $curpFinal,
                                $data['cve_cargo_comite'],
                                $data['grado_academico'] ?? 'M.C.',
                                $data['departamento_adscripcion'] ?? 'Depto. de Ciencias Básicas',
                                (int) ($data['orden_firma'] ?? 1),
                                !empty($data['es_activo']) ? 1 : 0,
                            ]);

                            // 3. Retornar modelo Eloquent
                            return DetConvocatoriaComite::where('cve_convocatoria', $cveConvocatoria)
                                ->where('curp', $curpFinal)
                                ->where('cve_cargo_comite', $data['cve_cargo_comite'])
                                ->firstOrFail();
                        });
                    }),
            ])
            ->actions([
                EditAction::make()
                    ->modalHeading('Actualizar Integrante del Comité')
                    ->modalWidth('2xl')
                    ->using(function (Model $record, array $data): Model {
                        return DB::transaction(function () use ($record, $data) {
                            DB::select('CALL sp_actualizar_integrante_comite(?, ?, ?, ?, ?, ?, ?)', [
                                $record->cve_convocatoria,
                                $record->curp,
                                $record->cve_cargo_comite,
                                $data['grado_academico'] ?? $record->grado_academico,
                                $data['departamento_adscripcion'] ?? $record->departamento_adscripcion,
                                (int) ($data['orden_firma'] ?? $record->orden_firma),
                                !empty($data['es_activo']) ? 1 : 0,
                            ]);

                            $record->refresh();
                            return $record;
                        });
                    }),

                DeleteAction::make()
                    ->label('Desactivar')
                    ->modalHeading('Desactivar Integrante del Comité')
                    ->modalDescription('¿Desea dar de baja lógica al integrante en esta convocatoria? (Se preservará la trazabilidad histórica)')
                    ->using(function (Model $record): void {
                        DB::select('CALL sp_eliminar_integrante_comite(?, ?, ?)', [
                            $record->cve_convocatoria,
                            $record->curp,
                            $record->cve_cargo_comite,
                        ]);
                    }),
            ]);
    }
}
