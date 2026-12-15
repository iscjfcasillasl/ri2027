<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\IdentidadInstitucionalResource\Pages;
use App\Models\IdentidadInstitucional;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IdentidadInstitucionalResource extends Resource
{
    protected static ?string $model = IdentidadInstitucional::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-academic-cap';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión Académica';

    protected static ?string $navigationLabel = 'Identidad Institucional ITNN';

    protected static ?string $modelLabel = 'Configuración Institucional ITNN';

    protected static ?string $pluralModelLabel = 'Identidad Institucional ITNN';

    protected static ?string $slug = 'identidad-institucional';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos Oficiales del Instituto Tecnológico')
                    ->description('Metadatos formales del Tecnológico Nacional de México Campus Norte de Nayarit.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('codigo_institucion')
                                ->label('Código Institución')
                                ->disabled(fn (string $operation): bool => $operation === 'edit')
                                ->required()
                                ->fontFamily('mono')
                                ->default('ITNN'),

                            TextInput::make('siglas')
                                ->label('Siglas Oficiales')
                                ->required()
                                ->default('ITNN'),

                            TextInput::make('vigencia_anio')
                                ->label('Año de Vigencia')
                                ->numeric()
                                ->default(2027)
                                ->required(),
                        ]),

                        TextInput::make('nombre_oficial')
                            ->label('Nombre Oficial de la Institución')
                            ->required()
                            ->default('Instituto Tecnológico del Norte de Nayarit'),

                        TextInput::make('lema')
                            ->label('Lema Institucional Oficial')
                            ->default('Ciencia, Tecnología e Innovación para el Desarrollo — ¡Somos Iguanas, Somos Tec!')
                            ->required(),
                    ]),

                Section::make('Logotipos Institucionales y Dimensiones CLS')
                    ->description('Carga y ajuste dimensional de los emblemas oficiales para portal y correos.')
                    ->schema([
                        Grid::make(3)->schema([
                            FileUpload::make('ruta_logotipo_png')
                                ->label('Logotipo Oficial PNG')
                                ->image()
                                ->disk('public')
                                ->directory('images/logos')
                                ->helperText('Emblema principal ITNN en formato PNG transparente.'),

                            TextInput::make('ruta_logotipo_svg')
                                ->label('Ruta / Archivo SVG')
                                ->default('/img/logo_itnn.svg'),

                            TextInput::make('ruta_logotipo_webp')
                                ->label('Ruta / Archivo WebP')
                                ->default('/img/logo_itnn.webp'),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('dimension_ancho')
                                ->label('Ancho Despliegue (px)')
                                ->numeric()
                                ->default(200),

                            TextInput::make('dimension_alto')
                                ->label('Alto Despliegue (px)')
                                ->numeric()
                                ->default(52),
                        ]),
                    ]),

                Section::make('Domicilio Legal y Canales de Contacto')
                    ->description('Ubicación física del campus, conmutador y enlaces institucionales.')
                    ->schema([
                        TextInput::make('direccion_fiscal')
                            ->label('Dirección Oficial de la Sede')
                            ->default('Carretera Ruiz-San Pedro km 3.5, C.P. 63400, Ruiz, Nayarit, México.')
                            ->required(),

                        Grid::make(2)->schema([
                            TextInput::make('telefono_contacto')
                                ->label('Teléfono Conmutador')
                                ->tel()
                                ->default('3192330440')
                                ->required(),

                            TextInput::make('correo_contacto')
                                ->label('Correo Electrónico Institucional')
                                ->email()
                                ->default('contacto@nortenayarit.tecnm.mx')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('enlace_portal_oficial')
                                ->label('Portal Web Oficial')
                                ->url()
                                ->default('https://nortenayarit.tecnm.mx'),

                            TextInput::make('enlace_transparencia')
                                ->label('Portal de Transparencia')
                                ->url()
                                ->default('https://www.plataformadetransparencia.org.mx'),

                            TextInput::make('redes_sociales_usuario')
                                ->label('Usuario en Redes Oficiales')
                                ->default('@ITNNayaritOficial'),
                        ]),

                        TextInput::make('texto_legal_derechos')
                            ->label('Texto Legal de Reserva de Derechos')
                            ->default('© 2026-2027 Instituto Tecnológico del Norte de Nayarit • Tecnológico Nacional de México.'),

                        Toggle::make('activo')
                            ->label('Configuración Activa y Vigente')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('ruta_logotipo_png')
                    ->label('Logotipo')
                    ->state(function (IdentidadInstitucional $record): string {
                        if ($record->codigo_institucion === 'RETO_IGUANA') {
                            return asset('images/logos/logo-reto-iguana.png');
                        }
                        return asset('images/logos/logo_itnn.png');
                    })
                    ->width(48),

                TextColumn::make('codigo_institucion')
                    ->label('Código')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->width('90px'),

                TextColumn::make('nombre_oficial')
                    ->label('Institución')
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('siglas')
                    ->label('Siglas')
                    ->badge()
                    ->color('primary')
                    ->width('80px'),

                TextColumn::make('telefono_contacto')
                    ->label('Teléfono')
                    ->width('120px'),

                TextColumn::make('correo_contacto')
                    ->label('Correo')
                    ->limit(30),

                TextColumn::make('vigencia_anio')
                    ->label('Ciclo')
                    ->badge()
                    ->color('warning')
                    ->width('80px'),

                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->width('70px'),
            ])
            ->actions([
                EditAction::make()
                    ->label('Modificar Identidad'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIdentidadInstitucionals::route('/'),
            'edit' => Pages\EditIdentidadInstitucional::route('/{record}/edit'),
        ];
    }
}
