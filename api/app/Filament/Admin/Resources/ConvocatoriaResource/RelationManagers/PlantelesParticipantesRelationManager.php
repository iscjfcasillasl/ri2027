<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Services\CatalogoPostalService;
use App\Services\Planteles\DirectorPlantelService;
use App\Services\Planteles\InscripcionPlantelConvocatoriaService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * PLANTELES PARTICIPANTES POR CONVOCATORIA · Fase F4 (UI Admin).
 *
 * La tabla se alimenta del pivote `convocatoria_planteles_participantes` y
 * resuelve cada fila como un plantel de EMS (pertenece a muchos planteles).
 * Toda la lógica de negocio (inscripción, validación, baja y designación de
 * director) se delega en InscripcionPlantelConvocatoriaService y
 * DirectorPlantelService; el RelationManager solo orquesta UI y notificaciones.
 */
class PlantelesParticipantesRelationManager extends RelationManager
{
    /**
     * La tabla se renderiza junto con la página (sin placeholder diferido):
     * así las acciones de inscripción/edición quedan disponibles desde el
     * primer render del panel administrativo.
     */
    protected static bool $isLazy = false;

    protected static string $relationship = 'plantelesParticipantes';

    protected static ?string $title = 'Planteles participantes';

    protected static ?string $modelLabel = 'Plantel participante';

    protected static ?string $pluralModelLabel = 'Planteles participantes';

    /**
     * Relación dinámica al pivote (no requiere modificar el modelo Convocatoria).
     */
    public function getRelationship(): Relation | Builder
    {
        return $this->getOwnerRecord()
            ->belongsToMany(
                PlantelMedioSuperior::class,
                'convocatoria_planteles_participantes',
                'codigo_convocatoria',
                'clave_plantel',
            )
            ->withPivot([
                'codigo_estado',
                'curp_director_responsable',
                'fecha_registro',
                'fecha_validacion',
                'curp_valido_por',
                'observaciones',
            ]);
    }

    /**
     * El pivote no tiene política propia; el acceso ya está restringido por el
     * panel administrativo y por la autorización del Resource de Convocatorias.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['catSubsistema', 'configuracion']))
            ->columns([
                TextColumn::make('clave_plantel')
                    ->label('CCT')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->width('130px'),

                TextColumn::make('nombre')
                    ->label('Plantel de EMS')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('subsistema')
                    ->label('Subsistema')
                    ->badge()
                    ->color('info')
                    ->getStateUsing(fn (PlantelMedioSuperior $record): string => (string) ($record->catSubsistema?->siglas ?? $record->codigo_subsistema ?? 'EMS'))
                    ->width('110px'),

                TextColumn::make('estado_participacion')
                    ->label('Estado')
                    ->badge()
                    ->getStateUsing(fn (PlantelMedioSuperior $record): string => $this->estadoParticipacion($record))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'PROP' => 'Propuesto',
                        'CONF' => 'Confirmado',
                        'BAJA' => 'Baja',
                        'RECH' => 'Rechazado',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'CONF' => 'success',
                        'BAJA', 'RECH' => 'danger',
                        default => 'warning',
                    })
                    ->width('120px'),

                TextColumn::make('director_vigente')
                    ->label('Director(a) vigente')
                    ->badge()
                    ->getStateUsing(fn (PlantelMedioSuperior $record): string => $this->nombreDirectorVigente($record))
                    ->color(fn (string $state): string => $state === 'Sin asignar' ? 'gray' : 'success')
                    ->wrap(),

                TextColumn::make('completitud')
                    ->label('Completitud')
                    ->badge()
                    ->getStateUsing(fn (PlantelMedioSuperior $record): string => $this->completitudDatos($record))
                    ->color(fn (string $state): string => match (true) {
                        str_starts_with($state, '4/4') => 'success',
                        str_starts_with($state, '3/4') => 'warning',
                        default => 'danger',
                    })
                    ->width('130px'),

                TextColumn::make('pivot.observaciones')
                    ->label('Observaciones')
                    ->getStateUsing(fn (PlantelMedioSuperior $record): string => (string) ($this->pivotParticipacion($record)?->observaciones ?? 'Sin observaciones'))
                    ->limit(40)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nombre')
            ->headerActions([
                $this->accionInscribirPlantel(),
            ])
            ->actions([
                $this->accionEditarDatosPlantel(),
                $this->accionValidarParticipacion(),
                $this->accionDarDeBajaParticipacion(),
            ])
            ->emptyStateIcon('heroicon-o-building-library')
            ->emptyStateHeading('Sin planteles participantes')
            ->emptyStateDescription('Inscriba el primer plantel de Educación Media Superior a esta convocatoria con el botón «Inscribir plantel».');
    }

    // ---------------------------------------------------------------------
    // Acciones
    // ---------------------------------------------------------------------

    /**
     * Wizard institucional «Inscribir plantel» (ancho 7xl, 5 pasos).
     *
     * Paso 1 Plantel · Paso 2 Ubicación (catálogo postal) · Paso 3 Contacto y
     * logotipo · Paso 4 Director (búsqueda/alta + correo de activación) ·
     * Paso 5 Confirmación. Toda la persistencia se delega en
     * {@see InscripcionPlantelConvocatoriaService}.
     */
    private function accionInscribirPlantel(): Action
    {
        return Action::make('inscribir')
            ->label('Inscribir plantel')
            ->icon('heroicon-o-plus-circle')
            ->color('primary')
            ->modalHeading('Inscribir plantel en la convocatoria')
            ->modalDescription('Complete el asistente: plantel, ubicación postal, contacto y director(a) responsable. Se enviará el correo de activación al director.')
            ->modalWidth('7xl')
            ->modalSubmitActionLabel('Inscribir y enviar activación')
            ->steps([
                Step::make('Plantel')
                    ->description('Seleccione el CCT del plantel EMS a inscribir.')
                    ->schema([
                        Select::make('clave_plantel')
                            ->label('Plantel de EMS (CCT o nombre)')
                            ->placeholder('Escriba al menos 2 caracteres para buscar…')
                            ->searchable()
                            ->required()
                            ->live()
                            ->columnSpanFull()
                            ->getSearchResultsUsing(function (string $search): array {
                                $resultados = app(InscripcionPlantelConvocatoriaService::class)
                                    ->buscarPlantel($search, 20);

                                return collect($resultados)
                                    ->mapWithKeys(fn (array $plantel): array => [
                                        $plantel['clave_plantel'] => $this->etiquetaPlantel((string) $plantel['clave_plantel']),
                                    ])
                                    ->all();
                            })
                            ->getOptionLabelUsing(fn (?string $value): ?string => $this->etiquetaPlantel((string) $value))
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $this->cargarDatosPlantel((string) $state, $set);
                            }),

                        Placeholder::make('datos_padron')
                            ->label('Datos actuales del padrón institucional')
                            ->content(fn (Get $get): HtmlString => $this->resumenPlantelPadron($get))
                            ->columnSpanFull(),
                    ]),

                Step::make('Ubicación')
                    ->description('El plantel ya trae una ubicación del padrón; puede conservarla o actualizarla con el catálogo postal.')
                    ->schema([
                        Select::make('asentamiento_busqueda')
                            ->label('Buscar asentamiento, localidad o código postal')
                            ->placeholder('Ej. Tepic, Centro o 63000')
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->columnSpanFull()
                            ->getSearchResultsUsing(fn (string $search): array => $this->opcionesAsentamientos($search))
                            ->getOptionLabelUsing(fn (?string $value): ?string => $this->etiquetaAsentamiento((string) $value))
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $this->resolverAsentamiento((string) $state, $set);
                            })
                            ->helperText('Si no selecciona un asentamiento se conserva la ubicación actual del plantel.'),

                        Hidden::make('id_asentamiento'),
                        Hidden::make('asentamiento_nombre'),
                        Hidden::make('municipio_ubicacion'),
                        Hidden::make('estado_ubicacion'),
                        Hidden::make('ciudad_ubicacion'),

                        TextInput::make('codigo_postal')
                            ->label('Código postal oficial')
                            ->length(5)
                            ->mask('99999')
                            ->readOnly()
                            ->dehydrated(),

                        TextInput::make('calle_y_numero')
                            ->label('Calle y número (domicilio oficial)')
                            ->maxLength(180)
                            ->placeholder('Av. Insurgentes 456'),

                        Placeholder::make('resumen_ubicacion')
                            ->label('Ubicación que se guardará')
                            ->content(fn (Get $get): HtmlString => $this->resumenUbicacion($get))
                            ->columnSpanFull(),
                    ]),

                Step::make('Contacto y logotipo')
                    ->description('Datos de contacto institucional del plantel (opcionales, salvo el correo de contacto).')
                    ->schema([
                        TextInput::make('telefono_contacto')
                            ->label('Teléfono de contacto / enlace')
                            ->tel()
                            ->maxLength(20),

                        TextInput::make('telefono_principal')
                            ->label('Teléfono oficial (10 dígitos)')
                            ->tel()
                            ->mask('9999999999')
                            ->length(10),

                        TextInput::make('correo_contacto')
                            ->label('Correo electrónico de contacto')
                            ->email()
                            ->maxLength(150),

                        TextInput::make('sitio_web')
                            ->label('Sitio web institucional')
                            ->url()
                            ->maxLength(255),

                        TextInput::make('ruta_logotipo')
                            ->label('Ruta o URL del logotipo del plantel')
                            ->maxLength(255)
                            ->placeholder('images/planteles/18TST0001A.png')
                            ->helperText('Ruta relativa al disco público o URL del emblema del plantel.'),

                        Textarea::make('observaciones')
                            ->label('Observaciones de la participación')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),

                Step::make('Director')
                    ->description('Busque una persona ya registrada o regístrela. El correo electrónico es obligatorio en ambos casos.')
                    ->schema([
                        Hidden::make('registrar_director')
                            ->default(true),

                        Select::make('persona_director')
                            ->label('Buscar persona registrada (CURP, nombre o correo)')
                            ->placeholder('Escriba al menos 2 caracteres…')
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director') && ! (bool) $get('registrar_persona_nueva'))
                            ->getSearchResultsUsing(fn (string $search): array => $this->personasParaDirector($search))
                            ->getOptionLabelUsing(fn (?string $value): ?string => $this->etiquetaPersona((string) $value))
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $this->autocompletarDirector((string) $state, $set);
                            })
                            ->helperText('Máximo 20 coincidencias. Al elegirla se autocompletan sus datos.')
                            ->columnSpanFull(),

                        Toggle::make('registrar_persona_nueva')
                            ->label('La persona no existe: registrarla')
                            ->default(false)
                            ->live()
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->columnSpanFull(),

                        TextInput::make('curp_director')
                            ->label('CURP del director(a)')
                            ->length(18)
                            ->required(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;'])
                            ->placeholder('ABCD850101HNNXXX01'),

                        TextInput::make('nombre_director')
                            ->label('Nombre(s)')
                            ->required(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('primer_apellido_director')
                            ->label('Primer apellido')
                            ->required(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('segundo_apellido_director')
                            ->label('Segundo apellido')
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                        TextInput::make('correo_director')
                            ->label('Correo electrónico del director(a)')
                            ->email()
                            ->maxLength(150)
                            ->required(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->helperText('Obligatorio en ambos casos: es el destino del correo de activación/confirmación.'),

                        TextInput::make('telefono_director')
                            ->label('Teléfono del director(a)')
                            ->tel()
                            ->maxLength(20)
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director')),

                        Select::make('codigo_genero_director')
                            ->label('Género')
                            ->options(fn (): array => DB::table('vw_cat_generos')
                                ->orderBy('codigo_genero')
                                ->pluck('nombre', 'codigo_genero')
                                ->all())
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director')),

                        DatePicker::make('fecha_nacimiento_director')
                            ->label('Fecha de nacimiento')
                            ->maxDate(now())
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director')),

                        DatePicker::make('fecha_inicio_director')
                            ->label('Fecha de inicio del mandato')
                            ->default(now())
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director')),

                        TextInput::make('oficio_designacion_director')
                            ->label('Oficio de designación')
                            ->maxLength(100)
                            ->placeholder('OF-SEMS-2026-089')
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director')),

                        Placeholder::make('nota_correo_director')
                            ->content(fn (): HtmlString => new HtmlString(
                                '<div>Se enviará un correo de activación/confirmación al director(a) con el enlace para crear su contraseña segura cuando la cuenta sea nueva.</div>'
                            ))
                            ->visible(fn (Get $get): bool => (bool) $get('registrar_director'))
                            ->columnSpanFull(),
                    ]),

                Step::make('Confirmar')
                    ->description('Revise el resumen antes de inscribir el plantel.')
                    ->schema([
                        Placeholder::make('resumen_confirmacion')
                            ->hiddenLabel()
                            ->content(fn (Get $get): HtmlString => $this->resumenConfirmacion($get))
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data, RelationManager $livewire, Action $action): void {
                $convocatoria = $livewire->getOwnerRecord();
                $codigoConvocatoria = (string) $convocatoria->codigo_convocatoria;
                $clavePlantel = (string) ($data['clave_plantel'] ?? '');

                try {
                    $director = $this->directorDesdeFormulario($data);
                } catch (ValidationException $excepcion) {
                    Notification::make()
                        ->title('Datos del director(a) incompletos')
                        ->body((string) collect($excepcion->errors())->flatten()->first())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                try {
                    $resultado = app(InscripcionPlantelConvocatoriaService::class)
                        ->inscribir(
                            $codigoConvocatoria,
                            $clavePlantel,
                            $this->datosPlantelDesdeFormulario($data),
                            $director,
                        );
                } catch (DomainException $excepcion) {
                    Notification::make()
                        ->title('No fue posible inscribir el plantel')
                        ->body($excepcion->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                $ubicacion = $this->actualizarUbicacionSiCambio($clavePlantel, $data);
                $plantel = PlantelMedioSuperior::query()->find($clavePlantel);

                [$correoEnviado, $correoDestino, $enlaceActivacion, $errorCorreo] = $this->enviarCorreoDirector(
                    $resultado['director'] ?? null,
                    $data,
                    $convocatoria,
                    $plantel,
                );

                Notification::make()
                    ->title('Plantel inscrito correctamente')
                    ->body($this->mensajeInscripcion($resultado, $ubicacion, $correoEnviado, $correoDestino, $enlaceActivacion, $errorCorreo))
                    ->success()
                    ->persistent()
                    ->send();

                $livewire->resetTable();
            });
    }

    private function accionEditarDatosPlantel(): Action
    {
        return Action::make('editar_datos')
            ->label('Editar datos')
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->modalHeading('Actualizar datos del plantel')
            ->modalDescription('Actualice la ubicación con el catálogo postal y los datos de contacto. La participación en la convocatoria se conserva.')
            ->modalWidth('6xl')
            ->modalSubmitActionLabel('Guardar cambios')
            ->fillForm(fn (PlantelMedioSuperior $record): array => [
                'asentamiento_busqueda' => $record->id_asentamiento,
                'codigo_postal' => $record->codigo_postal,
                'id_asentamiento' => $record->id_asentamiento,
                'calle_y_numero' => $record->configuracion?->calle_y_numero,
                'telefono_contacto' => $record->configuracion?->telefono_contacto,
                'telefono_principal' => $record->configuracion?->telefono_principal,
                'correo_contacto' => $record->configuracion?->correo_contacto,
                'sitio_web' => $record->configuracion?->sitio_web,
                'ruta_logotipo' => $record->configuracion?->ruta_logotipo,
                'observaciones' => $this->pivotParticipacion($record)?->observaciones,
            ])
            ->schema([
                Select::make('asentamiento_busqueda')
                    ->label('Ubicación del plantel (código postal, asentamiento o localidad)')
                    ->placeholder('Ej. Tepic, Centro o 63000')
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->columnSpanFull()
                    ->getSearchResultsUsing(fn (string $search): array => $this->opcionesAsentamientos($search))
                    ->getOptionLabelUsing(fn (?string $value): ?string => $this->etiquetaAsentamiento((string) $value))
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $this->resolverAsentamiento((string) $state, $set);
                    })
                    ->helperText('Seleccione otra ubicación sólo si necesita corregirla; el padrón ya trae código postal y asentamiento.'),

                Hidden::make('id_asentamiento'),
                Hidden::make('asentamiento_nombre'),
                Hidden::make('municipio_ubicacion'),
                Hidden::make('estado_ubicacion'),
                Hidden::make('ciudad_ubicacion'),

                TextInput::make('codigo_postal')
                    ->label('Código postal')
                    ->length(5)
                    ->mask('99999')
                    ->readOnly(),

                TextInput::make('calle_y_numero')
                    ->label('Calle y número (domicilio oficial)')
                    ->maxLength(180)
                    ->placeholder('Av. Insurgentes 456'),

                Placeholder::make('resumen_ubicacion_edicion')
                    ->label('Ubicación que se guardará')
                    ->content(fn (Get $get): HtmlString => $this->resumenUbicacion($get))
                    ->columnSpanFull(),

                TextInput::make('telefono_contacto')
                    ->label('Teléfono de contacto / enlace')
                    ->tel()
                    ->maxLength(20),

                TextInput::make('telefono_principal')
                    ->label('Teléfono oficial (10 dígitos)')
                    ->tel()
                    ->mask('9999999999')
                    ->length(10),

                TextInput::make('correo_contacto')
                    ->label('Correo electrónico de contacto')
                    ->email()
                    ->maxLength(150),

                TextInput::make('sitio_web')
                    ->label('Sitio web institucional')
                    ->url()
                    ->maxLength(255),

                TextInput::make('ruta_logotipo')
                    ->label('Ruta o URL del logotipo del plantel')
                    ->maxLength(255)
                    ->placeholder('images/planteles/18TST0001A.png'),

                Textarea::make('observaciones')
                    ->label('Observaciones de la participación')
                    ->rows(2)
                    ->maxLength(500)
                    ->columnSpanFull(),
            ])
            ->action(function (array $data, PlantelMedioSuperior $record, RelationManager $livewire, Action $action): void {
                try {
                    $servicio = app(InscripcionPlantelConvocatoriaService::class);

                    $servicio->inscribir(
                        (string) $livewire->getOwnerRecord()->codigo_convocatoria,
                        (string) $record->clave_plantel,
                        $this->datosPlantelDesdeFormulario($data),
                    );

                    $nuevoAsentamiento = (string) ($data['id_asentamiento'] ?? '');
                    $nuevoCodigoPostal = (string) ($data['codigo_postal'] ?? '');

                    if (
                        $nuevoAsentamiento !== ''
                        && $nuevoCodigoPostal !== ''
                        && ($nuevoAsentamiento !== (string) $record->id_asentamiento
                            || $nuevoCodigoPostal !== (string) $record->codigo_postal)
                    ) {
                        $servicio->actualizarUbicacionPlantel(
                            (string) $record->clave_plantel,
                            $nuevoCodigoPostal,
                            $nuevoAsentamiento,
                        );
                    }
                } catch (DomainException $excepcion) {
                    Notification::make()
                        ->title('No fue posible actualizar los datos del plantel')
                        ->body($excepcion->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Datos del plantel actualizados')
                    ->body("Se actualizó la ubicación y la configuración del plantel {$record->clave_plantel}.")
                    ->success()
                    ->send();

                $livewire->resetTable();
            });
    }

    private function accionValidarParticipacion(): Action
    {
        return Action::make('validar')
            ->label('Validar')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Validar participación del plantel')
            ->modalDescription('La participación pasará a estado Confirmado (CONF) y se registrará la CURP del usuario validador.')
            ->modalSubmitActionLabel('Sí, validar participación')
            ->visible(fn (PlantelMedioSuperior $record): bool => $this->estadoParticipacion($record) !== 'CONF')
            ->action(function (PlantelMedioSuperior $record, RelationManager $livewire, Action $action): void {
                $curpUsuario = $this->curpUsuarioActual();

                if ($curpUsuario === null) {
                    Notification::make()
                        ->title('Sesión requerida')
                        ->body('No fue posible identificar al usuario autenticado para registrar la validación.')
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                try {
                    app(InscripcionPlantelConvocatoriaService::class)
                        ->validar(
                            (string) $livewire->getOwnerRecord()->codigo_convocatoria,
                            (string) $record->clave_plantel,
                            $curpUsuario,
                        );
                } catch (DomainException $excepcion) {
                    Notification::make()
                        ->title('No fue posible validar la participación')
                        ->body($excepcion->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Participación validada')
                    ->body("El plantel {$record->clave_plantel} quedó en estado Confirmado (CONF).")
                    ->success()
                    ->send();

                $livewire->resetTable();
            });
    }

    private function accionDarDeBajaParticipacion(): Action
    {
        return Action::make('dar_de_baja')
            ->label('Dar de baja')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Dar de baja la participación')
            ->modalDescription('La baja es lógica: el registro histórico del plantel en la convocatoria se conserva (estado BAJA).')
            ->modalSubmitActionLabel('Sí, dar de baja')
            ->visible(fn (PlantelMedioSuperior $record): bool => $this->estadoParticipacion($record) !== 'BAJA')
            ->action(function (PlantelMedioSuperior $record, RelationManager $livewire, Action $action): void {
                $curpUsuario = $this->curpUsuarioActual();

                try {
                    app(InscripcionPlantelConvocatoriaService::class)
                        ->darDeBaja(
                            (string) $livewire->getOwnerRecord()->codigo_convocatoria,
                            (string) $record->clave_plantel,
                            $curpUsuario,
                            'Baja registrada desde el panel administrativo.',
                        );
                } catch (DomainException $excepcion) {
                    Notification::make()
                        ->title('No fue posible dar de baja la participación')
                        ->body($excepcion->getMessage())
                        ->danger()
                        ->send();

                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Participación dada de baja')
                    ->body("El plantel {$record->clave_plantel} quedó en estado Baja (BAJA); su histórico se conserva.")
                    ->success()
                    ->send();

                $livewire->resetTable();
            });
    }

    // ---------------------------------------------------------------------
    // Campos de formulario
    // ---------------------------------------------------------------------

    /**
     * @return array<int, TextInput>
     */
    private function camposDatosPlantel(): array
    {
        return [
            TextInput::make('calle_y_numero')
                ->label('Calle y número')
                ->maxLength(180)
                ->placeholder('Av. Insurgentes 456'),

            TextInput::make('telefono_contacto')
                ->label('Teléfono de contacto')
                ->tel()
                ->maxLength(20),

            TextInput::make('telefono_principal')
                ->label('Teléfono oficial (10 dígitos)')
                ->tel()
                ->mask('9999999999')
                ->length(10),

            TextInput::make('correo_contacto')
                ->label('Correo electrónico de contacto')
                ->email()
                ->maxLength(150),

            TextInput::make('sitio_web')
                ->label('Sitio web institucional')
                ->url()
                ->maxLength(255),

            TextInput::make('ruta_logotipo')
                ->label('Ruta o URL del logotipo')
                ->maxLength(255)
                ->placeholder('images/planteles/18TST0001A.png')
                ->helperText('Ruta relativa al disco público o URL del emblema del plantel.'),
        ];
    }

    // ---------------------------------------------------------------------
    // Helpers de datos y presentación
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function datosPlantelDesdeFormulario(array $data): array
    {
        $campos = [
            'calle_y_numero',
            'telefono_contacto',
            'telefono_principal',
            'correo_contacto',
            'sitio_web',
            'ruta_logotipo',
            'observaciones',
        ];

        $datos = [];
        foreach ($campos as $campo) {
            if (array_key_exists($campo, $data) && $data[$campo] !== null && $data[$campo] !== '') {
                $datos[$campo] = $data[$campo];
            }
        }

        return $datos;
    }

    /**
     * Construye el arreglo del director (existente o nuevo) para el servicio.
     * El correo electrónico es obligatorio en ambos casos.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function directorDesdeFormulario(array $data): ?array
    {
        if (empty($data['registrar_director'])) {
            return null;
        }

        $curp = strtoupper(trim((string) ($data['curp_director'] ?? '')));

        if (preg_match('/^[A-Z0-9]{18}$/', $curp) !== 1) {
            throw ValidationException::withMessages([
                'curp_director' => 'La CURP del director(a) debe contener exactamente 18 caracteres alfanuméricos.',
            ]);
        }

        $correo = strtolower(trim((string) ($data['correo_director'] ?? '')));

        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                'correo_director' => 'El correo electrónico del director(a) es obligatorio, tanto para personas existentes como nuevas.',
            ]);
        }

        return array_filter([
            'curp' => $curp,
            'nombre' => $data['nombre_director'] ?? null,
            'primer_apellido' => $data['primer_apellido_director'] ?? null,
            'segundo_apellido' => $data['segundo_apellido_director'] ?? null,
            'correo' => $correo,
            'telefono' => $data['telefono_director'] ?? null,
            'codigo_genero' => $data['codigo_genero_director'] ?? null,
            'fecha_nacimiento' => $data['fecha_nacimiento_director'] ?? null,
            'fecha_inicio' => $data['fecha_inicio_director'] ?? null,
            'oficio_designacion' => $data['oficio_designacion_director'] ?? null,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');
    }

    // ---------------------------------------------------------------------
    // Helpers del wizard «Inscribir plantel»
    // ---------------------------------------------------------------------

    private function etiquetaPlantel(string $clavePlantel): ?string
    {
        $clavePlantel = trim($clavePlantel);

        if ($clavePlantel === '') {
            return null;
        }

        $plantel = PlantelMedioSuperior::query()
            ->where('clave_plantel', $clavePlantel)
            ->first(['clave_plantel', 'nombre', 'codigo_subsistema']);

        if ($plantel === null) {
            return $clavePlantel;
        }

        return sprintf('%s — %s (%s)', $plantel->clave_plantel, $plantel->nombre, $plantel->codigo_subsistema ?? 'EMS');
    }

    /**
     * Precarga en el estado del wizard la ubicación y los datos del padrón.
     */
    private function cargarDatosPlantel(string $clavePlantel, Set $set): void
    {
        $plantel = PlantelMedioSuperior::query()
            ->with('configuracion')
            ->where('clave_plantel', trim($clavePlantel))
            ->first();

        if ($plantel === null) {
            return;
        }

        $configuracion = $plantel->configuracion;

        // La ubicación ya no vive en planteles_medio_superior: se resuelve con
        // la vista consolidada (join a asentamientos/catálogos SEPOMEX).
        $detalleUbicacion = DB::table('vw_planteles_medio_superior_detalle')
            ->where('clave_plantel', (string) $plantel->clave_plantel)
            ->first();

        $codigoPostal = (string) ($plantel->codigo_postal ?? $configuracion?->codigo_postal ?? $detalleUbicacion->codigo_postal ?? '');
        $idAsentamiento = (string) ($plantel->id_asentamiento ?? $configuracion?->id_asentamiento ?? $detalleUbicacion->id_asentamiento ?? '');

        $set('codigo_postal', $codigoPostal !== '' ? $codigoPostal : null);
        $set('id_asentamiento', $idAsentamiento !== '' ? $idAsentamiento : null);
        $set('asentamiento_nombre', (string) ($detalleUbicacion->nombre_asentamiento ?? ''));
        $set('municipio_ubicacion', (string) ($detalleUbicacion->municipio ?? ''));
        $set('estado_ubicacion', (string) ($detalleUbicacion->estado ?? ''));
        $set('ciudad_ubicacion', (string) ($detalleUbicacion->localidad ?? ''));
        $set('calle_y_numero', $configuracion?->calle_y_numero);
        $set('telefono_contacto', $configuracion?->telefono_contacto);
        $set('telefono_principal', $configuracion?->telefono_principal);
        $set('correo_contacto', $configuracion?->correo_contacto);
        $set('sitio_web', $configuracion?->sitio_web);
        $set('ruta_logotipo', $configuracion?->ruta_logotipo);
    }

    /**
     * @return array<string, string>
     */
    private function opcionesAsentamientos(string $termino): array
    {
        $resultados = app(CatalogoPostalService::class)->buscarAsentamientosPorTermino($termino, 15);

        $opciones = [];
        foreach ($resultados as $resultado) {
            $opciones[(string) $resultado['id_asentamiento']] = (string) $resultado['descripcion_completa'];
        }

        return $opciones;
    }

    private function etiquetaAsentamiento(string $idAsentamiento): ?string
    {
        $idAsentamiento = trim($idAsentamiento);

        if ($idAsentamiento === '') {
            return null;
        }

        $detalle = app(CatalogoPostalService::class)->obtenerDetalleAsentamiento($idAsentamiento);

        if ($detalle === null) {
            return $idAsentamiento;
        }

        return sprintf(
            'CP %s • %s (%s), %s, %s',
            $detalle['codigo_postal'],
            $detalle['asentamiento'],
            $detalle['tipo_asentamiento'],
            $detalle['municipio'],
            $detalle['estado'],
        );
    }

    /**
     * Resuelve el asentamiento elegido y sincroniza código postal y ubicación.
     */
    private function resolverAsentamiento(string $idAsentamiento, Set $set): void
    {
        $detalle = app(CatalogoPostalService::class)->obtenerDetalleAsentamiento(trim($idAsentamiento));

        if ($detalle === null) {
            return;
        }

        $set('codigo_postal', (string) $detalle['codigo_postal']);
        $set('id_asentamiento', (string) $detalle['id_asentamiento']);
        $set('asentamiento_nombre', (string) $detalle['asentamiento']);
        $set('municipio_ubicacion', (string) $detalle['municipio']);
        $set('estado_ubicacion', (string) $detalle['estado']);
        $set('ciudad_ubicacion', (string) $detalle['ciudad']);
    }

    /**
     * @return array<string, string>
     */
    private function personasParaDirector(string $termino): array
    {
        $termino = trim($termino);

        if (mb_strlen($termino) < 2) {
            return [];
        }

        $patron = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $termino) . '%';

        return Persona::query()
            ->where(function ($consulta) use ($patron): void {
                $consulta->where('curp', 'like', $patron)
                    ->orWhere('nombre', 'like', $patron)
                    ->orWhere('primer_apellido', 'like', $patron)
                    ->orWhere('segundo_apellido', 'like', $patron)
                    ->orWhere('correo_electronico', 'like', $patron);
            })
            ->orderBy('primer_apellido')
            ->orderBy('nombre')
            ->limit(20)
            ->get(['curp', 'nombre', 'primer_apellido', 'segundo_apellido', 'correo_electronico'])
            ->mapWithKeys(function (Persona $persona): array {
                $nombreCompleto = trim(implode(' ', array_filter([
                    $persona->nombre,
                    $persona->primer_apellido,
                    $persona->segundo_apellido,
                ])));

                return [
                    (string) $persona->curp => sprintf(
                        '%s — %s%s',
                        $persona->curp,
                        $nombreCompleto,
                        filled($persona->correo_electronico) ? " ({$persona->correo_electronico})" : '',
                    ),
                ];
            })
            ->all();
    }

    private function etiquetaPersona(string $curp): ?string
    {
        $curp = strtoupper(trim($curp));

        if ($curp === '') {
            return null;
        }

        $persona = Persona::query()->find($curp, ['curp', 'nombre', 'primer_apellido', 'segundo_apellido', 'correo_electronico']);

        if ($persona === null) {
            return $curp;
        }

        return sprintf(
            '%s — %s%s',
            $persona->curp,
            trim(implode(' ', array_filter([$persona->nombre, $persona->primer_apellido, $persona->segundo_apellido]))),
            filled($persona->correo_electronico) ? " ({$persona->correo_electronico})" : '',
        );
    }

    /**
     * Autocompleta los campos del director con la persona elegida.
     */
    private function autocompletarDirector(string $curp, Set $set): void
    {
        $persona = Persona::query()->find(strtoupper(trim($curp)));

        if ($persona === null) {
            return;
        }

        $set('curp_director', (string) $persona->curp);
        $set('nombre_director', (string) $persona->nombre);
        $set('primer_apellido_director', (string) $persona->primer_apellido);
        $set('segundo_apellido_director', $persona->segundo_apellido);
        $set('correo_director', (string) ($persona->correo_electronico ?? ''));
        $set('telefono_director', $persona->telefono);
        $set('codigo_genero_director', $persona->codigo_genero);
        $set('fecha_nacimiento_director', $persona->fecha_nacimiento?->toDateString());
    }

    private function resumenPlantelPadron(Get $get): HtmlString
    {
        $clavePlantel = (string) ($get('clave_plantel') ?? '');
        $plantel = PlantelMedioSuperior::query()
            ->with(['catSubsistema', 'configuracion'])
            ->where('clave_plantel', trim($clavePlantel))
            ->first();

        if ($plantel === null) {
            return $this->lineasHtml(['Seleccione un plantel para consultar sus datos del padrón.']);
        }

        $configuracion = $plantel->configuracion;

        // Ubicación resuelta desde la vista consolidada (asentamiento SEPOMEX).
        $detalleUbicacion = DB::table('vw_planteles_medio_superior_detalle')
            ->where('clave_plantel', (string) $plantel->clave_plantel)
            ->first();

        $ubicacion = trim(implode(', ', array_filter([
            $detalleUbicacion->localidad ?? null,
            $detalleUbicacion->municipio ?? null,
            $detalleUbicacion->estado ?? null,
        ])));

        return $this->lineasHtml([
            'CCT: ' . $plantel->clave_plantel,
            'Subsistema: ' . ($plantel->catSubsistema?->siglas ?? $plantel->codigo_subsistema ?? 'EMS'),
            'Código postal actual: ' . ($plantel->codigo_postal ?: ($configuracion?->codigo_postal ?: 'Sin registrar')),
            'Ubicación del padrón: ' . ($ubicacion !== '' ? $ubicacion : 'Sin registrar'),
        ]);
    }

    private function resumenUbicacion(Get $get): HtmlString
    {
        $codigoPostal = (string) ($get('codigo_postal') ?? '');
        $asentamiento = (string) ($get('asentamiento_nombre') ?? '');
        $municipio = (string) ($get('municipio_ubicacion') ?? '');
        $estado = (string) ($get('estado_ubicacion') ?? '');
        $ciudad = (string) ($get('ciudad_ubicacion') ?? '');

        if ($codigoPostal === '' && $asentamiento === '') {
            return $this->lineasHtml(['Se conservará la ubicación actual del plantel (no se seleccionó un asentamiento nuevo).']);
        }

        return $this->lineasHtml(array_values(array_filter([
            $codigoPostal !== '' ? 'Código postal: ' . $codigoPostal : null,
            $asentamiento !== '' ? 'Asentamiento: ' . $asentamiento : null,
            $ciudad !== '' ? 'Ciudad: ' . $ciudad : null,
            $municipio !== '' ? 'Municipio: ' . $municipio : null,
            $estado !== '' ? 'Estado: ' . $estado : null,
        ])));
    }

    private function resumenConfirmacion(Get $get): HtmlString
    {
        $lineas = [
            'Plantel: ' . ($this->etiquetaPlantel((string) ($get('clave_plantel') ?? '')) ?? 'Sin seleccionar'),
        ];

        $codigoPostal = (string) ($get('codigo_postal') ?? '');
        if ($codigoPostal !== '') {
            $lineas[] = 'Código postal: ' . $codigoPostal;
        }

        if (filled($get('calle_y_numero'))) {
            $lineas[] = 'Calle y número: ' . (string) $get('calle_y_numero');
        }

        if (filled($get('correo_contacto'))) {
            $lineas[] = 'Correo de contacto: ' . (string) $get('correo_contacto');
        }

        if ((bool) $get('registrar_director')) {
            $lineas[] = 'Director(a): '
                . trim(implode(' ', array_filter([
                    (string) ($get('nombre_director') ?? ''),
                    (string) ($get('primer_apellido_director') ?? ''),
                    (string) ($get('segundo_apellido_director') ?? ''),
                ])))
                . ' — CURP ' . (string) ($get('curp_director') ?? 'sin capturar');
            $lineas[] = 'Correo del director(a): ' . (string) ($get('correo_director') ?? 'sin capturar');
        } else {
            $lineas[] = 'Director(a): sin designar en este momento.';
        }

        return $this->lineasHtml($lineas);
    }

    /**
     * @param  array<int, string>  $lineas
     */
    private function lineasHtml(array $lineas): HtmlString
    {
        $html = '';

        foreach ($lineas as $linea) {
            $html .= '<div>' . e($linea) . '</div>';
        }

        return new HtmlString($html);
    }

    /**
     * Actualiza la ubicación del plantel sólo si el usuario eligió un asentamiento distinto.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function actualizarUbicacionSiCambio(string $clavePlantel, array $data): ?array
    {
        $codigoPostal = trim((string) ($data['codigo_postal'] ?? ''));
        $idAsentamiento = trim((string) ($data['id_asentamiento'] ?? ''));

        if ($codigoPostal === '' || $idAsentamiento === '') {
            return null;
        }

        $plantel = PlantelMedioSuperior::query()->find($clavePlantel);

        if ($plantel === null) {
            return null;
        }

        if ((string) $plantel->codigo_postal === $codigoPostal && (string) $plantel->id_asentamiento === $idAsentamiento) {
            return null;
        }

        try {
            return app(InscripcionPlantelConvocatoriaService::class)
                ->actualizarUbicacionPlantel($clavePlantel, $codigoPostal, $idAsentamiento);
        } catch (DomainException $excepcion) {
            report($excepcion);

            return [
                'error' => $excepcion->getMessage(),
            ];
        }
    }

    /**
     * Envía el correo de activación/confirmación al director(a) sin perder la inscripción.
     *
     * @param  array<string, mixed>|null  $director
     * @param  array<string, mixed>  $data
     * @return array{0: bool, 1: ?string, 2: ?string, 3: ?string}
     */
    private function enviarCorreoDirector(?array $director, array $data, Model $convocatoria, ?PlantelMedioSuperior $plantel): array
    {
        if (! is_array($director)) {
            return [false, null, null, null];
        }

        $correo = trim((string) ($director['correo'] ?? $data['correo_director'] ?? ''));

        if ($correo === '') {
            return [false, null, null, 'No se envió el correo: el director(a) no tiene correo registrado.'];
        }

        $token = trim((string) ($director['token_activacion'] ?? ''));
        $enlace = $token !== '' ? url('/activar-cuenta/' . $token) : null;
        $cuentaNueva = (bool) ($director['cuenta_creada'] ?? false) || $enlace !== null;

        $nombreDirector = trim(implode(' ', array_filter([
            (string) ($data['nombre_director'] ?? ''),
            (string) ($data['primer_apellido_director'] ?? ''),
            (string) ($data['segundo_apellido_director'] ?? ''),
        ])));

        try {
            Mail::to($correo)->send(new ActivacionDirectorPlantelMailable(
                nombreDirector: $nombreDirector !== '' ? $nombreDirector : (string) $director['curp'],
                curp: (string) $director['curp'],
                correo: $correo,
                nombrePlantel: (string) ($plantel?->nombre ?? $data['clave_plantel'] ?? ''),
                clavePlantel: (string) ($data['clave_plantel'] ?? ''),
                codigoConvocatoria: (string) $convocatoria->codigo_convocatoria,
                nombreConvocatoria: (string) $convocatoria->nombre,
                enlaceActivacion: $enlace,
                cuentaNueva: $cuentaNueva,
            ));

            return [true, $correo, $enlace, null];
        } catch (Throwable $excepcion) {
            report($excepcion);

            return [false, $correo, $enlace, 'No fue posible enviar el correo: ' . $excepcion->getMessage()];
        }
    }

    private function estadoParticipacion(Model $record): string
    {
        return (string) ($record->pivot?->codigo_estado ?? $this->pivotParticipacion($record)?->codigo_estado ?? 'PROP');
    }

    private function pivotParticipacion(Model $record): ?object
    {
        if (! $record instanceof PlantelMedioSuperior) {
            return null;
        }

        return DB::table('vw_convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', (string) $this->getOwnerRecord()->codigo_convocatoria)
            ->where('clave_plantel', (string) $record->clave_plantel)
            ->first();
    }

    private function nombreDirectorVigente(Model $record): string
    {
        if (! $record instanceof PlantelMedioSuperior) {
            return 'Sin asignar';
        }

        $director = app(DirectorPlantelService::class)->directorVigente((string) $record->clave_plantel);

        return $director?->nombre_completo !== null && trim((string) $director->nombre_completo) !== ''
            ? (string) $director->nombre_completo
            : 'Sin asignar';
    }

    private function completitudDatos(Model $record): string
    {
        if (! $record instanceof PlantelMedioSuperior) {
            return '0/4 datos';
        }

        $configuracion = $record->configuracion;

        $indicadores = [
            filled($configuracion?->calle_y_numero),
            filled($configuracion?->telefono_contacto) || filled($configuracion?->telefono_principal),
            filled($configuracion?->correo_contacto),
            filled($configuracion?->ruta_logotipo),
        ];

        $completos = count(array_filter($indicadores));

        return "{$completos}/4 datos";
    }

    /**
     * @param  array<string, mixed>  $resultado
     */
    /**
     * @param  array<string, mixed>  $resultado
     * @param  array<string, mixed>|null  $ubicacion
     */
    private function mensajeInscripcion(
        array $resultado,
        ?array $ubicacion = null,
        bool $correoEnviado = false,
        ?string $correoDestino = null,
        ?string $enlaceActivacion = null,
        ?string $errorCorreo = null,
    ): string {
        $mensaje = "Plantel {$resultado['clave_plantel']} inscrito en la convocatoria {$resultado['codigo_convocatoria']} "
            . "con estado {$resultado['estado']}.";

        if (is_array($ubicacion)) {
            if (isset($ubicacion['error'])) {
                $mensaje .= ' No fue posible actualizar la ubicación: ' . $ubicacion['error'];
            } else {
                $mensaje .= sprintf(
                    ' Ubicación actualizada a CP %s, %s, %s, %s.',
                    $ubicacion['codigo_postal'] ?? '',
                    $ubicacion['asentamiento'] ?? '',
                    $ubicacion['municipio'] ?? '',
                    $ubicacion['estado'] ?? '',
                );
            }
        } else {
            $mensaje .= ' Se conservó la ubicación actual del plantel.';
        }

        $director = $resultado['director'] ?? null;

        if (is_array($director)) {
            $mensaje .= ' ' . ($director['mensaje'] ?? 'Director(a) responsable registrado.');

            if ($correoEnviado) {
                $mensaje .= " Correo de activación/confirmación enviado a {$correoDestino}.";
            } elseif ($correoDestino !== null) {
                $mensaje .= " No se pudo enviar el correo a {$correoDestino}.";
            }

            if ($errorCorreo !== null) {
                $mensaje .= ' ' . $errorCorreo;
            }

            if ($enlaceActivacion !== null) {
                $mensaje .= ' Enlace de activación (respaldo manual): ' . $enlaceActivacion;
            }
        }

        return $mensaje;
    }

    private function curpUsuarioActual(): ?string
    {
        $usuario = auth()->user();

        if ($usuario === null) {
            return null;
        }

        $curp = $usuario->curp ?? null;

        if ($curp === null && method_exists($usuario, 'getAuthIdentifier')) {
            $curp = $usuario->getAuthIdentifier();
        }

        if (! is_string($curp)) {
            return null;
        }

        $curp = strtoupper(trim($curp));

        return $curp === '' ? null : $curp;
    }
}
