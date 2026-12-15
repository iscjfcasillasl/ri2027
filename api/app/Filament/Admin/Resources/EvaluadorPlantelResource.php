<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EvaluadorPlantelResource\Pages;
use App\Models\Docente;
use App\Models\PlantelMedioSuperior;
use App\Services\ActivacionCuentaService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EvaluadorPlantelResource extends Resource
{
    protected static ?string $model = Docente::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión Académica';

    protected static ?string $navigationLabel = 'Evaluadores de Plantel';

    protected static ?string $modelLabel = 'Docente Evaluador';

    protected static ?string $pluralModelLabel = 'Docentes Evaluadores por Plantel';

    protected static ?string $slug = 'evaluadores-plantel';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['persona', 'plantel', 'cuentaAcceso']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('curp')
                    ->label('CURP del Docente Evaluador')
                    ->required()
                    ->length(18)
                    ->regex('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/')
                    ->placeholder('AAAA000000XXXXXX00')
                    ->extraInputAttributes(['style' => 'text-transform: uppercase']),

                TextInput::make('nombre')
                    ->label('Nombre(s)')
                    ->required(),

                TextInput::make('primer_apellido')
                    ->label('Primer Apellido')
                    ->required(),

                TextInput::make('segundo_apellido')
                    ->label('Segundo Apellido'),

                TextInput::make('correo_electronico')
                    ->label('Correo Electrónico Institucional')
                    ->email()
                    ->required()
                    ->helperText('A este correo se vinculará la cuenta de acceso y la activación MFA.'),

                TextInput::make('telefono')
                    ->label('Teléfono / WhatsApp de Contacto')
                    ->tel(),

                Select::make('clave_plantel_adscripcion')
                    ->label('Plantel EMS de Adscripción')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => DB::table('vw_planteles_medio_superior_detalle')
                        ->where('activo', 1)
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
                    ->required()
                    ->helperText('Plantel donde labora el docente; sus reactivos serán excluidos para alumnos de este plantel.'),

                TextInput::make('cedula_profesional')
                    ->label('Cédula Profesional'),

                TextInput::make('especialidad')
                    ->label('Especialidad Disciplinar (Eje Temático)')
                    ->placeholder('Ej. Matemáticas, Física, Química, Biología')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('curp')
                    ->label('CURP')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('persona.nombre_completo')
                    ->label('Nombre Completo')
                    ->searchable(['nombre', 'primer_apellido', 'segundo_apellido'])
                    ->sortable(),

                TextColumn::make('plantel.nombre')
                    ->label('Plantel EMS')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->plantel?->nombre ?? 'N/A'),

                TextColumn::make('especialidad')
                    ->label('Especialidad')
                    ->badge()
                    ->color('info'),

                TextColumn::make('cuentaAcceso.correo_acceso')
                    ->label('Correo Acceso')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('cuentaAcceso.cuenta_confirmada')
                    ->label('Estado Activación')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state) => $state ? 'Confirmada' : 'Pendiente'),

                TextColumn::make('cuentaAcceso.mfa_activo')
                    ->label('MFA (2FA)')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn ($state) => $state ? 'Habilitado' : 'Pendiente'),
            ])
            ->filters([
                SelectFilter::make('clave_plantel_adscripcion')
                    ->label('Filtrar por Plantel')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => DB::table('vw_planteles_medio_superior_detalle')
                        ->where('activo', 1)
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
                        : null),
            ])
            ->actions([
                Action::make('reenviar_enlace_activacion')
                    ->label('Generar Enlace Activación')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Generar Enlace de Confirmación y Activación')
                    ->modalDescription('Se generará un enlace para que el docente cree su contraseña segura (8-14 caracteres) y configure su verificación MFA.')
                    ->action(function (Docente $record, ActivacionCuentaService $activacionService) {
                        $cuenta = $record->cuentaAcceso;
                        if (!$cuenta) {
                            Notification::make()
                                ->title('Sin Cuenta de Acceso')
                                ->body("No se encontró una cuenta de acceso para la CURP {$record->curp}.")
                                ->danger()
                                ->send();
                            return;
                        }

                        $enlace = $activacionService->generarEnlaceActivacion($cuenta);

                        Notification::make()
                            ->title('Enlace de Activación Generado')
                            ->body("Enlace listo para enviar:\n{$enlace}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvaluadoresPlantel::route('/'),
            'create' => Pages\CreateEvaluadorPlantel::route('/crear'),
        ];
    }
}
