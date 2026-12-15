<?php

declare(strict_types=1);

namespace App\Filament\Director\Resources;

use App\Filament\Director\Resources\DocentePlantelResource\Pages;
use App\Models\Docente;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * F5 · Alta y consulta de docentes por materia/categoría en el panel Director (PLA-046).
 *
 * - Visible para directores de plantel (DIR_PLANT/DIR_EMS) y administración.
 * - El listado queda acotado al plantel del director autenticado y a la
 *   convocatoria activa; las materias se filtran por los ejes convocados.
 * - El alta delega toda la transacción en {@see DocentePlantelService} y sólo
 *   muestra el correo/token de activación (nunca contraseñas).
 */
class DocentePlantelResource extends Resource
{
    protected static ?string $model = Docente::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static UnitEnum | string | null $navigationGroup = 'Gestión de Plantel';

    protected static ?string $navigationLabel = 'Docentes por Materia';

    protected static ?string $modelLabel = 'Docente de Plantel';

    protected static ?string $pluralModelLabel = 'Docentes por Materia / Categoría';

    protected static ?string $slug = 'docentes-plantel';

    public static function canViewAny(): bool
    {
        return static::tieneRol(['DIR_PLANT', 'DIR_EMS', 'ADM', 'SUPER_ADMIN']);
    }

    public static function canCreate(): bool
    {
        return static::tieneRol(['DIR_PLANT', 'DIR_EMS', 'ADM', 'SUPER_ADMIN'])
            && static::convocatoriaActiva() !== null
            && static::clavePlantelDelUsuario() !== null;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Convocatoria vigente con la que opera el panel (memoizada por petición HTTP).
     */
    public static function convocatoriaActiva(): ?object
    {
        static $porRequest = [];
        $reqId = spl_object_id(request());
        if (array_key_exists($reqId, $porRequest)) {
            return $porRequest[$reqId];
        }

        return $porRequest[$reqId] = DB::table('vw_convocatorias_activas')
            ->orderByDesc('anio')
            ->orderByDesc('fecha_evento')
            ->orderByDesc('codigo_convocatoria')
            ->first();
    }

    /**
     * Plantel del director autenticado (CCT) o `null` si no tiene adscripción.
     */
    public static function clavePlantelDelUsuario(): ?string
    {
        $usuario = auth()->user();

        if ($usuario === null) {
            return null;
        }

        $clave = $usuario->clave_plantel_asignada;

        return is_string($clave) && trim($clave) !== '' ? trim($clave) : null;
    }

    /**
     * Materias ofertables: sólo las de ejes convocados en la convocatoria activa.
     *
     * @return array<string, string>
     */
    public static function materiasDisponibles(): array
    {
        $convocatoria = static::convocatoriaActiva();

        if ($convocatoria === null) {
            return [];
        }

        $filas = DB::table('vw_convocatoria_asignaturas_activas')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('eje_activo', 1)
            ->orderBy('codigo_asignatura')
            ->get(['codigo_asignatura', 'nombre']);

        $opciones = [];

        foreach ($filas as $fila) {
            $opciones[$fila->codigo_asignatura] = "{$fila->codigo_asignatura} — {$fila->nombre}";
        }

        return $opciones;
    }

    /**
     * Materias ya registradas por un docente en la convocatoria activa (cargadas en bloque por petición).
     */
    public static function materiasDelDocente(string $curpDocente): string
    {
        static $mapaPorRequest = [];
        $convocatoria = static::convocatoriaActiva();

        if ($convocatoria === null) {
            return '';
        }

        $llave = spl_object_id(request()) . '|' . (string) $convocatoria->codigo_convocatoria;
        if (!isset($mapaPorRequest[$llave])) {
            $filas = DB::table('vw_docente_materias_asignadas')
                ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
                ->orderBy('codigo_asignatura')
                ->get(['curp_docente', 'codigo_asignatura']);

            $mapa = [];
            foreach ($filas as $fila) {
                $mapa[(string) $fila->curp_docente][] = (string) $fila->codigo_asignatura;
            }
            $mapaPorRequest[$llave] = $mapa;
        }

        return implode(', ', $mapaPorRequest[$llave][$curpDocente] ?? []);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['persona', 'plantel', 'cuentaAcceso']);

        $convocatoria = static::convocatoriaActiva();
        $clavePlantel = static::clavePlantelDelUsuario();

        if ($convocatoria === null) {
            return $query->whereRaw('1 = 0');
        }

        // Sólo docentes registrados en la convocatoria activa (y en el plantel del director).
        $query->whereExists(function ($subconsulta) use ($convocatoria, $clavePlantel): void {
            $subconsulta->select(DB::raw('1'))
                ->from('convocatoria_docentes_plantel as cdp')
                ->whereColumn('cdp.curp_docente', 'docentes.curp')
                ->where('cdp.codigo_convocatoria', $convocatoria->codigo_convocatoria);

            if ($clavePlantel !== null) {
                $subconsulta->where('cdp.clave_plantel', $clavePlantel);
            }
        });

        if ($clavePlantel === null && ! static::tieneRol(['ADM', 'SUPER_ADMIN'])) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('curp')
                    ->label('CURP del Docente')
                    ->required()
                    ->length(18)
                    ->regex('/^[A-Z0-9]{18}$/')
                    ->placeholder('AAAA000000XXXXXX00')
                    ->dehydrateStateUsing(fn ($state): string => strtoupper(trim((string) $state)))
                    ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                    ->helperText('La CURP es la identidad central: si ya existe se actualiza sin duplicar a la persona.'),

                TextInput::make('nombre')
                    ->label('Nombre(s)')
                    ->required()
                    ->maxLength(100),

                TextInput::make('primer_apellido')
                    ->label('Primer Apellido')
                    ->required()
                    ->maxLength(100),

                TextInput::make('segundo_apellido')
                    ->label('Segundo Apellido')
                    ->maxLength(100),

                TextInput::make('correo_electronico')
                    ->label('Correo Electrónico Institucional')
                    ->email()
                    ->required()
                    ->maxLength(150)
                    ->helperText('Con este correo se crea (si falta) la cuenta DOC_EVAL y el enlace de activación.'),

                TextInput::make('telefono')
                    ->label('Teléfono / WhatsApp')
                    ->tel()
                    ->maxLength(20),

                TextInput::make('cedula_profesional')
                    ->label('Cédula Profesional')
                    ->maxLength(30),

                DatePicker::make('fecha_nacimiento')
                    ->label('Fecha de Nacimiento')
                    ->maxDate(now()),

                Select::make('codigo_genero')
                    ->label('Género')
                    ->options(fn (): array => DB::table('vw_cat_generos')
                        ->orderBy('codigo_genero')
                        ->pluck('nombre', 'codigo_genero')
                        ->all()),

                TextInput::make('clave_plantel_mostrada')
                    ->label('Plantel de Adscripción')
                    ->default(fn (): string => (string) static::clavePlantelDelUsuario())
                    ->disabled()
                    ->dehydrated(false),

                Select::make('materias')
                    ->label('Materias / Categorías (ejes convocados)')
                    ->options(fn (): array => static::materiasDisponibles())
                    ->multiple()
                    ->searchable()
                    ->required()
                    ->helperText('Sólo se muestran materias cuyo eje está convocado en la convocatoria activa.'),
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

                TextColumn::make('persona.correo_electronico')
                    ->label('Correo')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('plantel.nombre')
                    ->label('Plantel EMS')
                    ->limit(28)
                    ->tooltip(fn (Docente $record): ?string => $record->plantel?->nombre),

                TextColumn::make('materias_activas')
                    ->label('Materias en la Convocatoria')
                    ->state(fn (Docente $record): string => static::materiasDelDocente($record->curp))
                    ->wrap()
                    ->placeholder('Sin materias registradas'),

                TextColumn::make('cuentaAcceso.cuenta_confirmada')
                    ->label('Cuenta')
                    ->badge()
                    ->color(fn ($state): string => $state ? 'success' : 'warning')
                    ->formatStateUsing(fn ($state): string => $state ? 'Activada' : 'Pendiente de activación'),

                TextColumn::make('cuentaAcceso.correo_acceso')
                    ->label('Correo de Acceso')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('curp')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDocentesPlantel::route('/'),
            'create' => Pages\CreateDocentePlantel::route('/crear'),
        ];
    }

    /**
     * @param  array<int, string>  $roles
     */
    protected static function tieneRol(array $roles): bool
    {
        $usuario = auth()->user();

        return $usuario !== null && in_array((string) $usuario->codigo_rol, $roles, true);
    }
}
