<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlantillaReconocimientoResource\Pages;
use App\Models\CatTipoDocumentoExpedido;
use App\Models\Convocatoria;
use App\Models\PlantillaReconocimiento;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PlantillaReconocimientoResource extends Resource
{
    protected static ?string $model = PlantillaReconocimiento::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static UnitEnum | string | null $navigationGroup = 'Certificación y Diplomas';

    protected static ?string $navigationLabel = 'Plantillas de Reconocimientos';

    protected static ?string $modelLabel = 'Plantilla de Reconocimiento / Diploma';

    protected static ?string $pluralModelLabel = 'Plantillas de Reconocimientos y Diplomas';

    protected static ?string $slug = 'plantillas-reconocimientos';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación y Tipo de Documento')
                    ->description('Definición básica y vinculación con la convocatoria oficial.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('codigo_plantilla')
                                ->label('Código de Plantilla (PK)')
                                ->disabled(fn (string $operation): bool => $operation === 'edit')
                                ->required()
                                ->fontFamily('mono')
                                ->placeholder('Ej. PLANTILLA-DIP-2027')
                                ->extraInputAttributes(['style' => 'text-transform: uppercase;']),

                            Select::make('codigo_tipo_documento')
                                ->label('Tipo de Documento')
                                ->options(fn () => CatTipoDocumentoExpedido::query()->where('activo', true)->pluck('nombre', 'codigo_tipo_documento'))
                                ->required(),

                            Select::make('codigo_convocatoria')
                                ->label('Convocatoria Oficial')
                                ->options(fn () => Convocatoria::query()->where('activo', true)->pluck('nombre', 'codigo_convocatoria'))
                                ->required(),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('nombre_plantilla')
                                ->label('Nombre Oficial de la Plantilla')
                                ->required()
                                ->placeholder('Ej. Diploma Oficial de Ganador Reto Iguana 2027'),

                            Select::make('orientacion')
                                ->label('Orientación de Página')
                                ->options([
                                    'HORIZONTAL' => 'Horizontal (Paisaje / Diploma Estándar)',
                                    'VERTICAL' => 'Vertical (Retrato / Constancia Oficial)',
                                ])
                                ->default('HORIZONTAL')
                                ->required(),
                        ]),
                    ]),

                Section::make('Diseño Institucional (Encabezado, Fondo y Pie de Página)')
                    ->description('Carga de elementos gráficos oficiales y personalización visual.')
                    ->schema([
                        Grid::make(3)->schema([
                            FileUpload::make('ruta_encabezado')
                                ->label('Encabezado Institucional (SEP / TecNM / ITNN)')
                                ->image()
                                ->disk('public')
                                ->directory('plantillas/encabezados')
                                ->helperText('Logotipos oficiales alineados. Formato PNG/WEBP transparente.'),

                            FileUpload::make('ruta_fondo')
                                ->label('Fondo Oficial / Papel Seguridad')
                                ->image()
                                ->disk('public')
                                ->directory('plantillas/fondos')
                                ->helperText('Marco perimetral, sellos de agua o texturas de seguridad.'),

                            FileUpload::make('ruta_pie_pagina')
                                ->label('Pie de Página / Pleca Institucional')
                                ->image()
                                ->disk('public')
                                ->directory('plantillas/pie_paginas')
                                ->helperText('Pleca inferior gubernamental o institucional TecNM.'),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('color_texto_principal')
                                ->label('Color Texto Principal (HEX)')
                                ->default('#1b396a')
                                ->placeholder('#1b396a'),

                            TextInput::make('color_texto_acento')
                                ->label('Color Texto Acento (HEX)')
                                ->default('#b45309')
                                ->placeholder('#b45309'),

                            TextInput::make('fuente_familia')
                                ->label('Familia Tipográfica')
                                ->default('Inter, sans-serif')
                                ->required(),
                        ]),
                    ]),

                Section::make('Textos Formales del Documento')
                    ->description('Contenido oficial, motivo de reconocimiento y validez académica.')
                    ->schema([
                        Textarea::make('texto_introductorio')
                            ->label('Texto Introductorio / Encabezamiento')
                            ->rows(3)
                            ->default('El Tecnológico Nacional de México a través del Instituto Tecnológico del Norte de Nayarit y el Comité Académico de la Olimpiada Regional del Conocimiento:'),

                        Textarea::make('texto_motivo')
                            ->label('Texto de Motivo o Distinción')
                            ->rows(3)
                            ->default('Por su brillante desempeño intelectual, dedicación y haber obtenido una posición de honor en la Gran Final Presencial.'),

                        Textarea::make('texto_legal_acreditacion')
                            ->label('Texto Legal de Acreditación y Validez')
                            ->rows(2)
                            ->default('Documento oficial con validez curricular expedido bajo sello digital SHA-256 y validación pública mediante código QR institucional.'),
                    ]),

                Section::make('Firmas Digitales de Autoridades y Sellos')
                    ->description('Metadatos de las autoridades escolares que expiden el diploma.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('nombre_firmante_1')
                                ->label('Nombre Autoridad 1')
                                ->default('M.C. Dirección General ITNN'),

                            TextInput::make('cargo_firmante_1')
                                ->label('Cargo Oficial Autoridad 1')
                                ->default('Director General del ITNN'),

                            FileUpload::make('ruta_sello_o_firma_1')
                                ->label('Firma / Rúbrica Digital Autoridad 1')
                                ->image()
                                ->disk('public')
                                ->directory('plantillas/firmas')
                                ->columnSpanFull(),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('nombre_firmante_2')
                                ->label('Nombre Autoridad 2')
                                ->default('Dr. Coordinación Académica'),

                            TextInput::make('cargo_firmante_2')
                                ->label('Cargo Oficial Autoridad 2')
                                ->default('Presidente del Comité Evaluador Reto Iguana'),

                            FileUpload::make('ruta_sello_o_firma_2')
                                ->label('Firma / Rúbrica Digital Autoridad 2')
                                ->image()
                                ->disk('public')
                                ->directory('plantillas/firmas')
                                ->columnSpanFull(),
                        ]),

                        TextInput::make('algoritmo_firma')
                            ->label('Algoritmo Criptográfico de Integridad')
                            ->default('SHA256withRSA')
                            ->disabled(),
                    ]),

                Section::make('Código QR y Enlace de Validación Pública')
                    ->description('Garantía de autenticidad y consulta de documento en línea.')
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('incluye_codigo_qr')
                                ->label('Incluir Código QR de Verificación Inviolable')
                                ->default(true),

                            TextInput::make('url_validacion_base')
                                ->label('Ruta Base de Verificación Pública')
                                ->default('/verificar-documento')
                                ->required(),
                        ]),

                        Toggle::make('activo')
                            ->label('Plantilla Activa para Expedición')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_plantilla')
                    ->label('Código')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->width('150px'),

                TextColumn::make('nombre_plantilla')
                    ->label('Plantilla')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('tipoDocumento.nombre')
                    ->label('Tipo de Documento')
                    ->badge()
                    ->color('info')
                    ->wrap(),

                TextColumn::make('convocatoria.nombre')
                    ->label('Convocatoria')
                    ->limit(30),

                TextColumn::make('orientacion')
                    ->label('Orientación')
                    ->badge()
                    ->color('gray')
                    ->width('100px'),

                IconColumn::make('incluye_codigo_qr')
                    ->label('QR')
                    ->boolean()
                    ->alignCenter()
                    ->width('60px'),

                IconColumn::make('activo')
                    ->label('Activa')
                    ->boolean()
                    ->alignCenter()
                    ->width('70px'),
            ])
            ->actions([
                EditAction::make()
                    ->label('Configurar Diseño'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlantillaReconocimientos::route('/'),
            'create' => Pages\CreatePlantillaReconocimiento::route('/create'),
            'edit' => Pages\EditPlantillaReconocimiento::route('/{record}/edit'),
        ];
    }
}
