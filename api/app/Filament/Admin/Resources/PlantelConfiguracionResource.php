<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages;
use App\Filament\Admin\Resources\PlantelConfiguracionResource\RelationManagers;
use App\Models\CatSubsistema;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Services\Planteles\CoordinadorPlantelService;
use App\Services\Planteles\DirectorPlantelService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class PlantelConfiguracionResource extends Resource
{
    /**
     * Modelo base: PlantelMedioSuperior para listar a los planteles participantes y al plantel sede ITNN.
     */
    protected static ?string $model = PlantelMedioSuperior::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión Académica';

    protected static ?string $navigationLabel = 'Configuración de Planteles';

    protected static ?string $modelLabel = 'Configuración de Plantel';

    protected static ?string $pluralModelLabel = 'Configuración de Planteles';

    protected static ?string $slug = 'configuracion-planteles';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select('planteles_medio_superior.*')
            ->selectSub(
                DB::table('vw_planteles_medio_superior_detalle as vpmsd')
                    ->select('vpmsd.municipio')
                    ->whereColumn('vpmsd.clave_plantel', 'planteles_medio_superior.clave_plantel')
                    ->limit(1),
                'municipio_vista'
            )
            ->with(['configuracion.director', 'configuracion.enlace', 'catSubsistema', 'historicoDirectores.director.persona'])
            ->where('activo', true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // =============================================================
                // SECCIÓN 1: IDENTIDAD Y UBICACIÓN DEL PLANTEL
                // =============================================================
                Section::make('Identidad y Ubicación del Plantel')
                    ->description('Datos de acreditación oficial, clave de centro de trabajo (CCT) y domicilio postal.')
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        TextInput::make('clave_plantel')
                            ->label('Clave de Centro de Trabajo (CCT)')
                            ->disabled()
                            ->required()
                            ->maxLength(30)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase; font-weight: bold; font-family: monospace;'])
                            ->columnSpan(['default' => 1, 'md' => 3]),

                        TextInput::make('nombre')
                            ->label('Nombre Oficial del Plantel')
                            ->required()
                            ->maxLength(250)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase; font-weight: bold;'])
                            ->columnSpan(['default' => 1, 'md' => 6]),

                        Select::make('codigo_subsistema')
                            ->label('Subsistema Educativo')
                            ->options(fn () => CatSubsistema::query()->where('activo', true)->pluck('nombre_subsistema', 'codigo_subsistema'))
                            ->searchable()
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 3]),

                        TextInput::make('codigo_postal')
                            ->label('Código Postal')
                            ->length(5)
                            ->live(onBlur: true)
                            ->columnSpan(['default' => 1, 'md' => 3]),

                        Select::make('id_asentamiento')
                            ->label('Colonia / Asentamiento (SEPOMEX)')
                            ->options(function ($get) {
                                $cp = $get('codigo_postal');
                                if (empty($cp)) {
                                    return [];
                                }
                                return DB::table('vw_cat_asentamientos')
                                    ->where('id_cp', $cp)
                                    ->pluck('nombre_asentamiento', 'id_asentamiento');
                            })
                            ->searchable()
                            ->columnSpan(['default' => 1, 'md' => 5]),
                    ]),

                // =============================================================
                // SECCIÓN 2: DIRECTOR(A) ACTUAL EN FUNCIONES
                // =============================================================
                Section::make('Director(a) Actual en Funciones')
                    ->description('Titular vigente de la dirección del plantel para firmas oficiales y constancias.')
                    ->relationship('configuracion')
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        TextInput::make('grado_academico_director')
                            ->label('Grado (DR., M.C., ING., LIC.)')
                            ->default('ING.')
                            ->maxLength(25)
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 3]),

                        Select::make('curp_director_actual')
                            ->label('Persona Titular de la Dirección')
                            ->options(fn () => Persona::query()
                                ->selectRaw("curp, CONCAT(curp, ' — ', nombre, ' ', primer_apellido, IFNULL(CONCAT(' ', segundo_apellido), '')) as full_name")
                                ->orderBy('primer_apellido')
                                ->limit(250)
                                ->pluck('full_name', 'curp'))
                            ->searchable()
                            ->columnSpan(['default' => 1, 'md' => 9])
                            ->helperText('Persona registrada en la plataforma con perfil directivo.'),
                    ]),

                // =============================================================
                // SECCIÓN 3: IDENTIDAD GRÁFICA DIFERENCIADA (ITNN VS PLANTEL NMS)
                // =============================================================
                Section::make('Identidad Gráfica y Activos Visuales')
                    ->description('Emblemas oficiales. En planteles participantes solo se gestiona su propio logotipo; la portada hero es exclusiva del ITNN Sede.')
                    ->relationship('configuracion')
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        FileUpload::make('ruta_logotipo')
                            ->label(fn ($get) => ($get('clave_plantel') === '18DIT0005W' || (bool) $get('es_sede_itnn'))
                                ? 'Logotipo Oficial del ITNN (Sede Anfitriona)'
                                : 'Logotipo Institucional Propio del Plantel NMS')
                            ->image()
                            ->disk('public')
                            ->directory('planteles/logos')
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('1:1')
                            ->maxSize(2048)
                            ->columnSpan(fn ($get) => ($get('clave_plantel') === '18DIT0005W' || (bool) $get('es_sede_itnn')) ? 6 : 12)
                            ->helperText('Formato PNG o WEBP con fondo transparente en proporción cuadrada.'),

                        // PORTADA EXCLUSIVA PARA EL ITNN (Oculta para planteles de Nivel Medio Superior)
                        FileUpload::make('ruta_portada_itnn')
                            ->label('Imagen de Portada Oficial del Portal (Exclusivo ITNN)')
                            ->image()
                            ->disk('public')
                            ->directory('portadas-itnn')
                            ->visible(fn ($get): bool => $get('clave_plantel') === '18DIT0005W' || (bool) $get('es_sede_itnn'))
                            ->columnSpan(['default' => 1, 'md' => 6])
                            ->helperText('Banner Hero de la Olimpiada en alta resolución para la cabecera institucional.'),

                        FileUpload::make('ruta_fachada')
                            ->label('Fotografía de Fachada / Campus')
                            ->image()
                            ->disk('public')
                            ->directory('planteles/fachadas')
                            ->maxSize(4096)
                            ->columnSpan(['default' => 1, 'md' => 12])
                            ->helperText('Vista panorámica o frontis del plantel educativo.'),
                    ]),

                // =============================================================
                // SECCIÓN 4: MEDIOS DE CONTACTO Y VINCULACIÓN OFICIAL
                // =============================================================
                Section::make('Medios de Contacto y Canales Oficiales')
                    ->description('Teléfonos a 10 dígitos, correo electrónico de enlace y sitio web.')
                    ->relationship('configuracion')
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        TextInput::make('calle_y_numero')
                            ->label('Calle y Número (Domicilio Oficial)')
                            ->maxLength(180)
                            ->placeholder('Av. Insurgentes 456')
                            ->columnSpan(['default' => 1, 'md' => 12]),

                        TextInput::make('telefono_principal')
                            ->label('Teléfono Oficial (10 dígitos)')
                            ->tel()
                            ->mask('9999999999')
                            ->length(10)
                            ->placeholder('3192330440')
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        TextInput::make('telefono_secundario')
                            ->label('Teléfono Secundario')
                            ->tel()
                            ->mask('9999999999')
                            ->length(10)
                            ->placeholder('3192330441')
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        TextInput::make('telefono_contacto')
                            ->label('Teléfono de Contacto / Enlace')
                            ->tel()
                            ->maxLength(20)
                            ->placeholder('3191234567 ext. 102')
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        TextInput::make('correo_contacto')
                            ->label('Correo Electrónico Oficial')
                            ->email()
                            ->maxLength(120)
                            ->placeholder('contacto@plantel.edu.mx')
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        TextInput::make('sitio_web')
                            ->label('Página Web Institucional')
                            ->url()
                            ->placeholder('https://plantel.edu.mx')
                            ->columnSpan(['default' => 1, 'md' => 6]),

                        Select::make('curp_enlace_academico')
                            ->label('Enlace Académico / Tutor de Vinculación')
                            ->options(fn () => Persona::query()
                                ->selectRaw("curp, CONCAT(curp, ' — ', nombre, ' ', primer_apellido, IFNULL(CONCAT(' ', segundo_apellido), '')) as full_name")
                                ->orderBy('primer_apellido')
                                ->limit(200)
                                ->pluck('full_name', 'curp'))
                            ->searchable()
                            ->columnSpan(['default' => 1, 'md' => 6]),

                        Textarea::make('notas_institucionales')
                            ->label('Observaciones de Vinculación y Sede')
                            ->rows(2)
                            ->columnSpan(['default' => 1, 'md' => 12]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('configuracion.ruta_logotipo')
                    ->label('Logo')
                    ->disk('public')
                    ->circular()
                    ->state(function (Model $record): ?string {
                        if ($record->clave_plantel === '18DIT0005W') {
                            return asset('images/logos/logo_itnn.png');
                        }
                        return $record->configuracion?->ruta_logotipo;
                    })
                    ->defaultImageUrl(fn (Model $record) => $record->clave_plantel === '18DIT0005W' ? asset('images/logos/logo_itnn.png') : null)
                    ->width(40),

                TextColumn::make('clave_plantel')
                    ->label('CCT')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->width('120px'),

                TextColumn::make('nombre')
                    ->label('Plantel de Educación')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('catSubsistema.siglas')
                    ->label('Subsistema')
                    ->badge()
                    ->color(fn (Model $record): string => $record->clave_plantel === '18DIT0005W' ? 'primary' : 'info')
                    ->sortable()
                    ->placeholder('EMS')
                    ->width('110px'),

                TextColumn::make('municipio_vista')
                    ->label('Municipio')
                    ->getStateUsing(fn (Model $record): string => (string) ($record->getAttribute('municipio_vista') ?? ''))
                    ->placeholder('Nayarit')
                    ->width('140px'),

                TextColumn::make('director_activo_nombre')
                    ->label('Director(a) Actual')
                    ->getStateUsing(function (Model $record): string {
                        $dir = $record->historicoDirectores?->firstWhere('codigo_estado', 'ACT');
                        if ($dir?->director?->persona) {
                            return $dir->director->persona->nombre_completo;
                        }
                        if ($record->configuracion?->director) {
                            return $record->configuracion->director->nombre_completo;
                        }
                        return 'Sin asignar';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Sin asignar' => 'gray',
                        default => 'success',
                    })
                    ->searchable(false)
                    ->wrap(),

                TextColumn::make('tipo_sede')
                    ->label('Tipo de Sede')
                    ->badge()
                    ->getStateUsing(fn (Model $record): string => $record->clave_plantel === '18DIT0005W' ? 'SEDE ITNN' : 'PLANTEL PARTICIPANTE')
                    ->color(fn (string $state): string => match ($state) {
                        'SEDE ITNN' => 'warning',
                        default => 'gray',
                    })
                    ->width('140px'),

                TextColumn::make('configuracion.correo_contacto')
                    ->label('Contacto Oficial')
                    ->placeholder('Sin capturar')
                    ->limit(25),
            ])
            ->filters([
                SelectFilter::make('codigo_subsistema')
                    ->label('Filtrar por Subsistema')
                    ->options(fn () => CatSubsistema::query()->where('activo', true)->pluck('nombre_subsistema', 'codigo_subsistema')),
            ])
            ->actions([
                EditAction::make()
                    ->label('Configurar'),

                Action::make('designar_director')
                    ->label('Designar director')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->modalHeading('Designar / crear director(a) del plantel')
                    ->modalDescription('Crea o actualiza la persona, el periodo vigente en el historial de directores, la cuenta de acceso con rol DIR_PLANT y el enlace de activación.')
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel('Designar director(a)')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('curp')
                                    ->label('CURP del director(a)')
                                    ->length(18)
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                    ->placeholder('ABCD850101HNNXXX01'),

                                TextInput::make('correo')
                                    ->label('Correo institucional')
                                    ->email()
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('nombre')
                                    ->label('Nombre(s)')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('primer_apellido')
                                    ->label('Primer apellido')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('segundo_apellido')
                                    ->label('Segundo apellido')
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('telefono')
                                    ->label('Teléfono')
                                    ->tel()
                                    ->maxLength(20),

                                Select::make('codigo_genero')
                                    ->label('Género')
                                    ->options([
                                        'M' => 'Masculino',
                                        'F' => 'Femenino',
                                        'X' => 'No binario / Otro',
                                    ]),

                                DatePicker::make('fecha_inicio')
                                    ->label('Fecha de inicio del mandato')
                                    ->default(now()),

                                TextInput::make('oficio_designacion')
                                    ->label('Oficio de designación')
                                    ->maxLength(100)
                                    ->placeholder('OF-SEMS-2026-089')
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->action(function (Model $record, array $data, Action $action): void {
                        try {
                            $resultado = app(DirectorPlantelService::class)->designar(
                                (string) $record->clave_plantel,
                                (string) $data['curp'],
                                $data,
                            );
                        } catch (DomainException $excepcion) {
                            Notification::make()
                                ->title('No fue posible designar al director(a)')
                                ->body($excepcion->getMessage())
                                ->danger()
                                ->send();

                            $action->halt();

                            return;
                        }

                        $mensaje = (string) ($resultado['mensaje'] ?? 'Designación registrada.');

                        if (! empty($resultado['token_activacion'])) {
                            $mensaje .= ' Enlace de activación de la cuenta: '
                                . url('/activar-cuenta/' . $resultado['token_activacion']);
                        }

                        Notification::make()
                            ->title($resultado['cuenta_creada'] ? 'Director(a) designado(a) y cuenta creada' : 'Director(a) designado(a)')
                            ->body($mensaje)
                            ->success()
                            ->persistent()
                            ->send();
                    }),

                Action::make('designar_coordinador')
                    ->label('Designar coordinador')
                    ->icon('heroicon-o-user-group')
                    ->color('info')
                    ->modalHeading('Designar / crear coordinador(a) del plantel')
                    ->modalDescription('Crea o actualiza la persona, el periodo vigente en plantel_coordinadores y la cuenta de acceso con rol COORD. El coordinador validará a los aspirantes de este plantel y asignará su número de control.')
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel('Designar coordinador(a)')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('curp')
                                    ->label('CURP del coordinador(a)')
                                    ->length(18)
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                                    ->placeholder('ABCD850101HNNXXX01'),

                                TextInput::make('correo')
                                    ->label('Correo institucional')
                                    ->email()
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('nombre')
                                    ->label('Nombre(s)')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('primer_apellido')
                                    ->label('Primer apellido')
                                    ->required()
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('segundo_apellido')
                                    ->label('Segundo apellido')
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                                TextInput::make('telefono')
                                    ->label('Teléfono')
                                    ->tel()
                                    ->maxLength(20),

                                Select::make('codigo_genero')
                                    ->label('Género')
                                    ->options([
                                        'M' => 'Masculino',
                                        'F' => 'Femenino',
                                        'X' => 'No binario / Otro',
                                    ]),

                                DatePicker::make('fecha_inicio')
                                    ->label('Fecha de inicio de la coordinación')
                                    ->default(now()),

                                TextInput::make('oficio_designacion')
                                    ->label('Oficio de designación')
                                    ->maxLength(100)
                                    ->placeholder('OF-SEMS-2026-090')
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->action(function (Model $record, array $data, Action $action): void {
                        try {
                            $resultado = app(CoordinadorPlantelService::class)->designar(
                                (string) $record->clave_plantel,
                                (string) $data['curp'],
                                $data,
                            );
                        } catch (DomainException $excepcion) {
                            Notification::make()
                                ->title('No fue posible designar al coordinador(a)')
                                ->body($excepcion->getMessage())
                                ->danger()
                                ->send();

                            $action->halt();

                            return;
                        }

                        $mensaje = (string) ($resultado['mensaje'] ?? 'Coordinación registrada.');

                        if (! empty($resultado['token_activacion'])) {
                            $mensaje .= ' Enlace de activación de la cuenta: '
                                . url('/activar-cuenta/' . $resultado['token_activacion']);
                        }

                        Notification::make()
                            ->title($resultado['cuenta_creada'] ? 'Coordinador(a) designado(a) y cuenta creada' : 'Coordinador(a) designado(a)')
                            ->body($mensaje)
                            ->success()
                            ->persistent()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\DirectoresPeriodosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlantelConfiguracions::route('/'),
            'edit' => Pages\EditPlantelConfiguracion::route('/{record}/edit'),
        ];
    }
}
