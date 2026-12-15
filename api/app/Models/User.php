<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject, FilamentUser
{
    use HasFactory, Notifiable;

    protected $table = 'cuentas_acceso';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    private ?string $plantelResuelto = null;
    private bool $plantelYaResuelto = false;

    protected $fillable = [
        'curp',
        'correo_acceso',
        'contrasena_hash',
        'codigo_rol',
        'activo',
        'ultimo_acceso',
        'mfa_secreto',
        'mfa_activo',
        'mfa_codigo_recuperacion',
        'token_sesion_activa',
        'token_activacion',
        'fecha_expiracion_token',
        'cuenta_confirmada',
        'google_id',
        'avatar_url',
        'foto_personal_url',
        'metodo_autenticacion',
        'codigo_mfa_correo',
        'fecha_expiracion_mfa_correo',
    ];

    protected $hidden = [
        'contrasena_hash',
        'mfa_secreto',
        'mfa_codigo_recuperacion',
        'codigo_mfa_correo',
        'token_sesion_activa',
        'token_activacion',
        'remember_token',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'mfa_activo' => 'boolean',
        'cuenta_confirmada' => 'boolean',
        'fecha_expiracion_token' => 'datetime',
        'fecha_expiracion_mfa_correo' => 'datetime',
        'ultimo_acceso' => 'datetime',
        'fecha_creacion' => 'datetime',
    ];

    protected $appends = [
        'name',
        'email',
        'gender',
        'initials',
        'theme_mode',
        'sidebar_collapsed',
        'avatar_style',
        'tipo_usuario',
        'foto_personal_url',
        'avatar_efectivo',
        'tipo_avatar_efectivo',
        'origen_avatar_etiqueta',
    ];




    public function getAuthIdentifierName(): string
    {
        return 'curp';
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->contrasena_hash;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // No-op para esquema relacional sin columna remember_token
    }

    public function getEmailAttribute(): ?string
    {
        return $this->correo_acceso;
    }

    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['correo_acceso'] = $value;
    }

    public function getPasswordAttribute(): ?string
    {
        return $this->contrasena_hash;
    }

    public function setPasswordAttribute(string $value): void
    {
        $this->attributes['contrasena_hash'] = password_needs_rehash($value, PASSWORD_BCRYPT) ? bcrypt($value) : $value;
    }

    public function getNameAttribute(): string
    {
        return $this->persona?->nombre_completo ?? (string) $this->correo_acceso;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        $rol = strtoupper(trim((string) ($this->rol_activo ?? $this->codigo_rol ?? '')));

        if ($panel->getId() === 'director') {
            return in_array($rol, [
                'SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD',
                'DIR_EMS', 'DIR_PLANT', 'DIRECTOR_EMS',
                'COORD', 'COORD_EMS', 'COORD_PLANT',
                'DPTO_PLAN', 'DPTO_VINC', 'DPTO_ACAD',
            ], true);
        }

        if ($panel->getId() === 'admin') {
            return in_array($rol, [
                'SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD',
                'COORD', 'DOC_EVAL', 'EVALUADOR',
                'DPTO_PLAN', 'DPTO_VINC', 'DPTO_ACAD',
            ], true);
        }

        return false;
    }

    public function getClavePlantelAsignadaAttribute(): ?string
    {
        if (isset($this->attributes['clave_plantel_asignada']) && trim((string) $this->attributes['clave_plantel_asignada']) !== '') {
            return (string) $this->attributes['clave_plantel_asignada'];
        }

        if ($this->plantelYaResuelto) {
            return $this->plantelResuelto;
        }

        // 0. Asignación RBAC multi-plantel vigente (vista autorizada)
        try {
            $rbacPlantel = \Illuminate\Support\Facades\DB::table('vw_rbac_usuario_planteles')
                ->where('curp', $this->curp)
                ->orderByDesc('es_principal')
                ->value('clave_plantel');

            if (!empty($rbacPlantel)) {
                $this->plantelYaResuelto = true;
                return $this->plantelResuelto = (string) $rbacPlantel;
            }
        } catch (\Throwable $e) {
            // Fallback seguro si la vista aún no existe en contexto de test parcial
        }

        // 1. Historial Directores
        $historial = HistorialDirectorPlantel::where('curp', $this->curp)
            ->where(function ($q) {
                $q->whereNull('fecha_fin')->orWhere('codigo_estado', 'ACT');
            })
            ->first();

        if ($historial?->clave_plantel) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = (string) $historial->clave_plantel;
        }

        // 2. Planteles Detalle / Configuración (Director actual o Sede)
        $dirActual = \Illuminate\Support\Facades\DB::table('vw_planteles_detalle_completo')
            ->where('curp_director_actual', $this->curp)
            ->value('clave_plantel');

        if ($dirActual) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = (string) $dirActual;
        }

        // 3. Coordinadores de Plantel
        $coord = \Illuminate\Support\Facades\DB::table('vw_plantel_coordinadores_coordinador')
            ->where('curp_coordinador', $this->curp)
            ->where('codigo_estado', 'ACT')
            ->value('clave_plantel');

        if ($coord) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = (string) $coord;
        }

        // 4. Docentes
        $docente = \Illuminate\Support\Facades\DB::table('vw_docentes_docente')
            ->where('curp', $this->curp)
            ->first();

        if ($docente?->clave_plantel_adscripcion) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = (string) $docente->clave_plantel_adscripcion;
        }

        // 5. Inscripciones Alumnos
        $inscripcion = \Illuminate\Support\Facades\DB::table('vw_inscripciones_aspirantes')
            ->where('curp_alumno', $this->curp)
            ->first();

        if ($inscripcion?->clave_plantel) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = (string) $inscripcion->clave_plantel;
        }

        // 6. Fallback por rol si es personal o directivo de ITNN Sede
        $rolesItnnSede = [
            'SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'DIRECTOR_ITNN',
            'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN',
            'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD',
            'DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC', 'COMITE_CB',
            'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT',
        ];
        if (in_array(strtoupper((string) $this->codigo_rol), $rolesItnnSede, true)) {
            $this->plantelYaResuelto = true;
            return $this->plantelResuelto = '18DIT0005W';
        }

        $this->plantelYaResuelto = true;
        $this->plantelResuelto = null;

        return null;
    }

    public function getTipoUsuarioAttribute(): string
    {
        return match (strtoupper((string) $this->codigo_rol)) {
            'SUPER_ADMIN', 'ADM' => 'super_admin',
            'DIR_ITNN', 'DIRECTOR_ITNN' => 'director_itnn',
            'DIR_EMS', 'DIR_PLANT', 'DIRECTOR_EMS' => 'director_ems',
            'COORD', 'COORD_EMS', 'COORD_PLANT', 'COORDINADOR' => 'coordinador_ems',
            'DOC_EVAL', 'EVALUADOR' => 'evaluador',
            'DOC_EMS', 'DOCENTE' => 'docente_ems',
            'DOC_ORIENT', 'ORIENTADOR' => 'orientador_vocacional',
            'DOC_ASESOR' => 'asesor_ems',
            'ALUM', 'ALUMNO', 'STUDENT' => 'alumno',
            'DPTO_VINC', 'VINCULACION' => 'personal_itnn_vinculacion',
            'DPTO_PLAN', 'PLANEACION' => 'personal_itnn_planeacion',
            'DPTO_ACAD', 'DESARROLLO_ACADEMICO' => 'personal_itnn_desarrollo_academico',
            'SUB_ACAD', 'SUBDIRECCION_ACADEMICA' => 'personal_itnn_subdireccion_academica',
            'SUB_ADM' => 'personal_itnn_subdireccion_administrativa',
            'SUB_PLAN' => 'personal_itnn_subdireccion_planeacion',
            'DPTO_PPP' => 'personal_itnn_proyectos_politicas',
            'DPTO_DEP' => 'personal_itnn_extraescolares',
            'DPTO_ESC' => 'personal_itnn_servicios_escolares',
            'COMITE_CB' => 'personal_itnn_ciencias_basicas',
            'DPTO_ING' => 'personal_itnn_ingenierias',
            'DPTO_FIN' => 'personal_itnn_recursos_financieros',
            'DPTO_RH' => 'personal_itnn_recursos_humanos',
            'DPTO_MAT' => 'personal_itnn_recursos_materiales',
            default => 'usuario_general',
        };
    }

    public function esSuperAdmin(): bool
    {
        return in_array($this->codigo_rol, ['SUPER_ADMIN', 'ADM'], true);
    }

    public function esDirectorItnn(): bool
    {
        return $this->codigo_rol === 'DIR_ITNN';
    }

    public function esDirectorEms(): bool
    {
        return in_array($this->codigo_rol, ['DIR_EMS', 'DIR_PLANT'], true);
    }

    public function esEvaluador(): bool
    {
        return $this->codigo_rol === 'DOC_EVAL';
    }

    public function esAlumno(): bool
    {
        return $this->codigo_rol === 'ALUM';
    }

    public function esPersonalItnn(): bool
    {
        return in_array(strtoupper((string) $this->codigo_rol), [
            'DIR_ITNN', 'DIRECTOR_ITNN',
            'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN',
            'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD',
            'DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC', 'COMITE_CB',
            'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT',
        ], true);
    }

    public function getRolEtiquetaAttribute(): string
    {
        return match (strtoupper((string) $this->codigo_rol)) {
            'SUPER_ADMIN', 'ADM' => 'Super Administrador',
            'DIR_ITNN', 'DIRECTOR_ITNN' => 'Director(a) Plantel ITNN',
            'DIR_EMS', 'DIR_PLANT', 'DIRECTOR_EMS' => 'Director(a) Plantel EMS',
            'COORD', 'COORD_EMS', 'COORD_PLANT', 'COORDINADOR' => 'Coordinador(a) Plantel EMS',
            'DOC_EVAL', 'EVALUADOR' => 'Docente Evaluador / Jurado',
            'DOC_EMS', 'DOCENTE' => 'Docente EMS',
            'DOC_ORIENT', 'ORIENTADOR' => 'Orientador(a) Vocacional',
            'DOC_ASESOR' => 'Docente Asesor EMS',
            'ALUM', 'ALUMNO', 'STUDENT' => 'Alumno Sustentante',
            'DPTO_VINC', 'VINCULACION' => 'Depto. Gestión Tecnológica y Vinculación ITNN',
            'DPTO_PLAN', 'PLANEACION' => 'Depto. Planeación ITNN',
            'DPTO_ACAD', 'DESARROLLO_ACADEMICO' => 'Depto. Desarrollo Académico ITNN',
            'SUB_ACAD', 'SUBDIRECCION_ACADEMICA' => 'Subdirección Académica ITNN',
            'SUB_ADM' => 'Subdirección de Servicios Administrativos ITNN',
            'SUB_PLAN' => 'Subdirección de Planeación y Vinculación ITNN',
            'DPTO_PPP' => 'Depto. Planeación, Programación y Presupuestación ITNN',
            'DPTO_DEP' => 'Depto. Actividades Extraescolares ITNN',
            'DPTO_ESC' => 'Depto. Servicios Escolares ITNN',
            'COMITE_CB' => 'Depto. / Comité de Ciencias Básicas ITNN',
            'DPTO_ING' => 'Depto. Ingenierías y Ciencias de la Tierra ITNN',
            'DPTO_FIN' => 'Depto. Recursos Financieros ITNN',
            'DPTO_RH' => 'Depto. Recursos Humanos ITNN',
            'DPTO_MAT' => 'Depto. Recursos Materiales y Servicios ITNN',
            default => 'Perfil Institucional',
        };
    }


    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'codigo_rol', 'codigo_rol');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'codigo_rol', 'codigo_rol');
    }

    public function getRoleIdAttribute(): ?string
    {
        return $this->codigo_rol;
    }

    public function getLastLoginAtAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->ultimo_acceso;
    }

    public function setLastLoginAtAttribute($value): void
    {
        $this->attributes['ultimo_acceso'] = $value;
    }

    public function preferencias(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PreferenciaUsuario::class, 'curp', 'curp');
    }

    public function getGenderAttribute(): ?string
    {
        return $this->persona?->codigo_genero;
    }

    public function getInitialsAttribute(): string
    {
        return static::getUserInitials($this->name);
    }

    /**
     * Extrae de forma limpia y robusta las iniciales a partir del nombre completo,
     * ignorando artículos y preposiciones (ej. "Departamento de Computo" -> "DC", "Juan Pérez" -> "JP").
     */
    public static function getUserInitials(?string $name): string
    {
        if (empty($name)) {
            return 'U';
        }

        // Limpiar espacios dobles o saltos y pasar a mayúsculas
        $clean = trim(preg_replace('/\s+/', ' ', mb_strtoupper($name, 'UTF-8')));
        $rawWords = explode(' ', $clean);

        if (count($rawWords) === 0 || empty($rawWords[0])) {
            return 'U';
        }

        // Filtrar preposiciones y partículas comunes en español
        $stopWords = ['DE', 'DEL', 'LA', 'LAS', 'LOS', 'Y', 'E', 'SAN', 'SANTA'];
        $words = array_values(array_filter($rawWords, fn($w) => !in_array($w, $stopWords, true)));

        if (empty($words)) {
            $words = $rawWords;
        }

        if (count($words) === 1) {
            return mb_substr($words[0], 0, 1, 'UTF-8');
        }

        // Toma la inicial del primer nombre y del primer apellido (o término significativo)
        $first = mb_substr($words[0], 0, 1, 'UTF-8');
        $second = mb_substr($words[1], 0, 1, 'UTF-8');

        return $first . $second;
    }

    public function getThemeModeAttribute(): string
    {
        return $this->preferencias?->codigo_modo_tema ?? 'system';
    }

    public function getSidebarCollapsedAttribute(): bool
    {
        return (bool) ($this->preferencias?->sidebar_colapsado ?? false);
    }

    public function getAvatarStyleAttribute(): string
    {
        return $this->preferencias?->codigo_estilo_avatar ?? 'auto';
    }

    public function getFotoPersonalUrlAttribute(): ?string
    {
        $foto = $this->attributes['foto_personal_url'] ?? null;
        if (!empty($foto)) {
            return str_starts_with($foto, 'http') ? $foto : asset($foto);
        }
        return null;
    }

    /**
     * Resuelve el avatar efectivo respetando primero el modo elegido por el usuario (PLA-130)
     * y luego la jerarquía de precedencia institucional:
     * 'iniciales' | 'genero' | 'teki' | 'imagen' | 'auto'.
     */
    public function getAvatarEfectivoAttribute(): ?string
    {
        $estilo = $this->avatar_style;

        if ($estilo === 'iniciales' || $estilo === 'genero') {
            return null;
        }

        if ($estilo === 'teki') {
            return asset('images/optimized/teki-oficial.webp');
        }

        if ($estilo === 'google') {
            $av = (string) ($this->attributes['avatar_url'] ?? '');
            if ($av === '') {
                return null;
            }
            return str_starts_with($av, 'http') ? $av : asset(ltrim($av, '/'));
        }

        if (!empty($this->attributes['foto_personal_url'])) {
            $foto = $this->attributes['foto_personal_url'];
            return str_starts_with($foto, 'http') ? $foto : asset(ltrim($foto, '/'));
        }

        if (!empty($this->attributes['avatar_url'])) {
            $av = (string) $this->attributes['avatar_url'];
            return str_starts_with($av, 'http') ? $av : asset(ltrim($av, '/'));
        }

        return null;
    }

    /**
     * Determina el tipo de avatar activo para la interfaz:
     * 'personal' | 'google' | 'teki' | 'genero_masculino' | 'genero_femenino' | 'iniciales'
     */
    public function getTipoAvatarEfectivoAttribute(): string
    {
        $estilo = $this->avatar_style;

        if ($estilo === 'iniciales') {
            return 'iniciales';
        }

        if ($estilo === 'teki') {
            return 'teki';
        }

        if ($estilo === 'google' && !empty($this->attributes['avatar_url'])) {
            return 'google';
        }

        if ($estilo !== 'genero') {
            if (!empty($this->attributes['foto_personal_url'])) {
                return 'personal';
            }

            if (!empty($this->attributes['avatar_url'])) {
                return 'google';
            }
        }

        $genero = strtoupper(trim((string) ($this->persona?->codigo_genero ?? $this->attributes['gender'] ?? '')));
        if (in_array($genero, ['M', 'H', 'MASCULINO', 'HOMBRE', 'MALE'], true)) {
            return 'genero_masculino';
        }

        if (in_array($genero, ['F', 'MUJER', 'FEMENINO', 'FEMALE'], true)) {
            return 'genero_femenino';
        }

        return 'iniciales';
    }

    /**
     * Etiqueta institucional para el origen del avatar.
     */
    public function getOrigenAvatarEtiquetaAttribute(): string
    {
        return match ($this->tipo_avatar_efectivo) {
            'personal'         => 'Fotografía Personal',
            'google'           => 'Cuenta Google Workspace',
            'teki'             => 'Avatar Oficial Tekí',
            'genero_masculino' => 'Avatar Institucional Masculino',
            'genero_femenino'  => 'Avatar Institucional Femenino',
            default            => 'Monograma Institucional',
        };
    }


    public function setClavePlantelAsignadaAttribute(?string $value): void
    {
        $this->attributes['clave_plantel_asignada'] = $value;
        $this->plantelResuelto = $value;
        $this->plantelYaResuelto = $value !== null && trim($value) !== '';
    }

    public function getJWTIdentifier()
    {
        return $this->curp;
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'rol' => $this->codigo_rol,
        ];
    }
}
