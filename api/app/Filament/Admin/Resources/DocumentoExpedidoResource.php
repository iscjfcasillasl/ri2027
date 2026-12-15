<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\DocumentoExpedidoResource\Pages;
use App\Models\DocumentoExpedido;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\PlantillaReconocimiento;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DocumentoExpedidoResource extends Resource
{
    protected static ?string $model = DocumentoExpedido::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-check-badge';

    protected static UnitEnum | string | null $navigationGroup = 'Certificación y Diplomas';

    protected static ?string $navigationLabel = 'Documentos Foliados y Diplomas';

    protected static ?string $modelLabel = 'Documento Expedido Foliado';

    protected static ?string $pluralModelLabel = 'Documentos Expedidos Foliados';

    protected static ?string $slug = 'documentos-expedidos';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Expedición Oficial y Folio Inviolable')
                    ->description('Datos de certificación académica expedidos por el ITNN.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('folio_documento')
                                ->label('Folio Oficial del Certificado')
                                ->disabled()
                                ->fontFamily('mono')
                                ->weight('bold'),

                            Select::make('codigo_plantilla')
                                ->label('Plantilla de Diseño')
                                ->options(fn () => PlantillaReconocimiento::query()->pluck('nombre_plantilla', 'codigo_plantilla'))
                                ->disabled(fn (string $operation): bool => $operation !== 'create')
                                ->required(),

                            Select::make('tipo_destinatario')
                                ->label('Tipo de Destinatario')
                                ->options([
                                    'ALUMNO' => 'Estudiante / Sustentante',
                                    'DOCENTE' => 'Profesor / Asesor Académico',
                                    'PLANTEL' => 'Institución EMS Participante',
                                ])
                                ->disabled(fn (string $operation): bool => $operation !== 'create')
                                ->required(),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('nombre_impreso_destinatario')
                                ->label('Nombre Completo Oficial a Imprimir')
                                ->required()
                                ->extraInputAttributes(['style' => 'text-transform: uppercase; font-weight: bold;']),

                            TextInput::make('texto_distincion')
                                ->label('Distinción, Premio o Mérito Obtenido')
                                ->required()
                                ->placeholder('Ej. 1er Lugar en Matemáticas y Razonamiento Lógico'),
                        ]),

                        Grid::make(2)->schema([
                            Select::make('curp_destinatario')
                                ->label('CURP del Titular (Alumno o Docente)')
                                ->options(fn () => Persona::query()
                                    ->selectRaw("curp, CONCAT(curp, ' — ', nombre, ' ', primer_apellido, IFNULL(CONCAT(' ', segundo_apellido), '')) as full_name")
                                    ->orderBy('primer_apellido')
                                    ->limit(200)
                                    ->pluck('full_name', 'curp'))
                                ->searchable(),

                            Select::make('clave_plantel_destinatario')
                                ->label('Plantel EMS de Adscripción / Origen')
                                ->options(fn () => PlantelMedioSuperior::query()->where('activo', true)->orderBy('nombre')->limit(200)->pluck('nombre', 'clave_plantel'))
                                ->searchable(),
                        ]),
                    ]),

                Section::make('Firma Digital Criptográfica y Código QR')
                    ->description('Garantía de integridad matemática y validación pública en tiempo real.')
                    ->schema([
                        TextInput::make('sello_digital_hash')
                            ->label('Sello Digital (Hash SHA-256 Inviolable)')
                            ->disabled()
                            ->fontFamily('mono'),

                        Textarea::make('cadena_original_firma')
                            ->label('Cadena Original de Certificación')
                            ->disabled()
                            ->rows(3)
                            ->fontFamily('mono'),

                        Grid::make(2)->schema([
                            TextInput::make('codigo_qr_contenido')
                                ->label('URL de Validación QR')
                                ->disabled(),

                            TextInput::make('fecha_expedicion')
                                ->label('Fecha y Hora de Emisión')
                                ->disabled(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_documento')
                    ->label('Folio Oficial')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->width('170px'),

                TextColumn::make('tipoDocumento.nombre')
                    ->label('Tipo de Documento')
                    ->badge()
                    ->color('info')
                    ->wrap(),

                TextColumn::make('tipo_destinatario')
                    ->label('Destinatario')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ALUMNO' => 'primary',
                        'DOCENTE' => 'success',
                        'PLANTEL' => 'warning',
                        default => 'gray',
                    })
                    ->width('110px'),

                TextColumn::make('nombre_impreso_destinatario')
                    ->label('Titular / Reconocido')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('texto_distincion')
                    ->label('Distinción')
                    ->wrap(),

                TextColumn::make('plantilla.nombre_plantilla')
                    ->label('Plantilla')
                    ->limit(25),

                TextColumn::make('fecha_expedicion')
                    ->label('Expedición')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->width('130px'),

                TextColumn::make('codigo_estado')
                    ->label('Estatus')
                    ->badge()
                    ->color('success')
                    ->width('90px'),
            ])
            ->filters([
                SelectFilter::make('tipo_destinatario')
                    ->label('Filtrar por Destinatario')
                    ->options([
                        'ALUMNO' => 'Alumnos / Sustentantes',
                        'DOCENTE' => 'Docentes / Asesores',
                        'PLANTEL' => 'Escuelas Participantes',
                    ]),
            ])
            ->actions([
                ViewAction::make()
                    ->label('Ver Certificado'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocumentosExpedidos::route('/'),
            'create' => Pages\CreateDocumentoExpedido::route('/create'),
            'view' => Pages\ViewDocumentoExpedido::route('/{record}'),
        ];
    }
}
