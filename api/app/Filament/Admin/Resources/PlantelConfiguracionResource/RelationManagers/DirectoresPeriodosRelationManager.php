<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PlantelConfiguracionResource\RelationManagers;

use App\Models\Director;
use App\Models\HistorialDirectorPlantel;
use App\Models\Persona;
use App\Models\PlantelConfiguracion;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DirectoresPeriodosRelationManager extends RelationManager
{
    protected static string $relationship = 'historicoDirectores';

    protected static ?string $title = 'Historial de Directores y Periodos de Mandato';

    protected static ?string $modelLabel = 'Periodo de Director';

    protected static ?string $pluralModelLabel = 'Historial de Directores';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('es_nuevo_director')
                    ->label('¿El director no está registrado en el sistema? (Dar de alta nueva persona y director)')
                    ->default(false)
                    ->live()
                    ->columnSpanFull(),

                Select::make('curp')
                    ->label('Seleccionar Director Registrado en la Plataforma')
                    ->options(fn () => Persona::query()
                        ->selectRaw("curp, CONCAT(curp, ' — ', nombre, ' ', primer_apellido, IFNULL(CONCAT(' ', segundo_apellido), '')) as full_name")
                        ->orderBy('primer_apellido')
                        ->limit(200)
                        ->pluck('full_name', 'curp'))
                    ->searchable()
                    ->required(fn ($get) => !$get('es_nuevo_director'))
                    ->hidden(fn ($get) => (bool) $get('es_nuevo_director'))
                    ->columnSpanFull(),

                Grid::make(2)
                    ->schema([
                        TextInput::make('nuevo_curp')
                            ->label('CURP Oficial (18 caracteres)')
                            ->length(18)
                            ->required(fn ($get) => (bool) $get('es_nuevo_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('nombre')
                            ->label('Nombre(s)')
                            ->required(fn ($get) => (bool) $get('es_nuevo_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('primer_apellido')
                            ->label('Primer Apellido')
                            ->required(fn ($get) => (bool) $get('es_nuevo_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('segundo_apellido')
                            ->label('Segundo Apellido')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('correo_institucional')
                            ->label('Correo Electrónico Oficial')
                            ->email()
                            ->required(fn ($get) => (bool) $get('es_nuevo_director')),

                        TextInput::make('telefono_oficina')
                            ->label('Teléfono de Oficina / Directo')
                            ->tel(),
                    ])
                    ->hidden(fn ($get) => !(bool) $get('es_nuevo_director')),

                Grid::make(2)
                    ->schema([
                        DatePicker::make('fecha_inicio')
                            ->label('Fecha de Inicio de Mandato')
                            ->default(now())
                            ->required(),

                        DatePicker::make('fecha_fin')
                            ->label('Fecha de Conclusión (Dejar en blanco si está en funciones)'),

                        Select::make('codigo_estado')
                            ->label('Estatus del Mandato')
                            ->options([
                                'ACT' => 'Director(a) Activo / En Funciones',
                                'HIST' => 'Mandato Concluido / Histórico',
                            ])
                            ->default('ACT')
                            ->required(),

                        TextInput::make('oficio_designacion')
                            ->label('Oficio de Nombramiento / Acta de Asignación')
                            ->placeholder('Ej. OF-SEMS-2026-089')
                            ->maxLength(100),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('curp')
            ->columns([
                TextColumn::make('curp')
                    ->label('CURP')
                    ->fontFamily('mono')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('director.persona.nombre_completo')
                    ->label('Director(a) / Autoridad')
                    ->searchable()
                    ->default(fn (Model $record) => DB::table('vw_personas_identidad')->where('curp', $record->curp)->value('nombre') ?? 'Director Asignado')
                    ->weight('bold'),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Conclusión')
                    ->date('d/m/Y')
                    ->placeholder('En funciones')
                    ->sortable(),

                TextColumn::make('codigo_estado')
                    ->label('Estatus')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACT' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'ACT' => 'En Funciones (Activo)',
                        'HIST' => 'Mandato Concluido',
                        default => $state,
                    }),

                TextColumn::make('oficio_designacion')
                    ->label('Nombramiento')
                    ->limit(25)
                    ->placeholder('Sin registro'),

                TextColumn::make('director.correo_institucional')
                    ->label('Correo')
                    ->placeholder('No capturado'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar / Asignar Periodo de Director')
                    ->modalHeading('Registrar Periodo Directivo en el Plantel')
                    ->using(function (array $data, RelationManager $livewire): Model {
                        return DB::transaction(function () use ($data, $livewire) {
                            $clavePlantel = $livewire->getOwnerRecord()->clave_plantel;
                            $curpFinal = $data['es_nuevo_director'] ?? false 
                                ? strtoupper(trim($data['nuevo_curp'])) 
                                : strtoupper(trim($data['curp']));

                            $nombreDir = !empty($data['es_nuevo_director']) ? strtoupper(trim($data['nombre'])) : null;
                            $primerAp = !empty($data['es_nuevo_director']) ? strtoupper(trim($data['primer_apellido'])) : null;
                            $segundoAp = !empty($data['es_nuevo_director']) && !empty($data['segundo_apellido']) ? strtoupper(trim($data['segundo_apellido'])) : null;

                            DB::statement('CALL sp_registrar_periodo_director_5fn(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                                $curpFinal,
                                $clavePlantel,
                                $nombreDir,
                                $primerAp,
                                $segundoAp,
                                !empty($data['correo_institucional']) ? strtolower(trim($data['correo_institucional'])) : null,
                                $data['telefono_oficina'] ?? null,
                                $data['fecha_inicio'],
                                $data['fecha_fin'] ?? null,
                                $data['codigo_estado'] ?? 'ACT',
                                $data['oficio_designacion'] ?? null,
                            ]);

                            return HistorialDirectorPlantel::where('curp', $curpFinal)
                                ->where('clave_plantel', $clavePlantel)
                                ->where('fecha_inicio', $data['fecha_inicio'])
                                ->firstOrFail();
                        });
                    }),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }
}
